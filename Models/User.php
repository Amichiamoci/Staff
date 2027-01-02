<?php
namespace Amichiamoci\Models;

use Richie314\SimpleMvc\Users\User as BaseUser;
use Richie314\SimpleMvc\Utils\Cookie;

use Amichiamoci\Utils\{Security, Link};
use Amichiamoci\Models\Templates\DbEntity;


class User
extends BaseUser
implements DbEntity
{
    public static string $COOKIE_NAME = "LoginSession";
    public static string $USER_EMAIL = "user_email";
    public static string $USER_ID = "user_id";
    public static string $LOGIN_TIME = "login_time";
    public static string $SESSION_FLAG = "login_flag";
    public static string $SESSION_DB_ID = "login_db_id";
    public static string $USER_IS_ADMIN = "is_admin";

    
    public int $LoginTime = 0;
    public string $SessionFlag = "";
    public int $SessionDbId = 0;
    public bool $IsBanned = false;
    public string $Email;
    public Person $Person;
    public Parish $Parish;
    public array $Committees = [];
    public ?ShirtSize $ShirtSize = null;


    public function __construct(
        string|int $id, 
        string $name, 
        string|int|\DateTime|null $login_time, 
        bool $admin = false,
        bool $is_blocked = false
    ) {
        $this->Id = (int)$id;
        $this->Email = strtolower(trim($name));
        $this->Name = $this->Email;
        $this->Admin = $admin;

        if ($login_time !== null)
        {
            if ($login_time instanceof \DateTime) {
                $this->LoginTime = $login_time->getTimestamp();
            } elseif (is_string(value: $login_time)) {
                $this->LoginTime = (new \DateTime(datetime: $login_time))->getTimestamp();
            } else {
                $this->LoginTime = $login_time;
            }
        }
        $this->IsBanned = $is_blocked;
    }
    

    /** Ends the local login session and clears the session cookie. */
    public function Logout() : bool
    {
        $cookie = session_get_cookie_params();
        $_SESSION = [];
        $destroyed = session_destroy();
        $expired = Cookie::SetWithOptions(
            name: self::$COOKIE_NAME,
            value: '',
            exp: -3600,
            path: $cookie['path'],
            domain: $cookie['domain'],
            secure: $cookie['secure'],
            httpOnly: $cookie['httponly'],
            sameSite: $cookie['samesite'],
        );
        return $destroyed && $expired;
    }

    /** Starts the PHP session with the portal’s cookie and HTTPS settings. */
    private static function SessionStart() : bool
    {
        return session_start(options: [
            'name'            => self::$COOKIE_NAME,
            'cookie_lifetime' => '172800', // 48h
            'cookie_path'     => Link::InstallationPath() ?: '/',
            'cookie_secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || filter_var(Security::LoadEnvironmentOrFromFile(var: 'SESSION_COOKIE_SECURE'), FILTER_VALIDATE_BOOL),
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'use_strict_mode' => true,
        ]);
    }

    /** Inserts the database session record and returns its ID, or zero on failure. */
    private static function LogSessionStart(
        \mysqli $connection,
        int $id,
        string $flag,
        string $user_ip
    ) : int
    {
        if (!$connection)
            return 0;

        $result = $connection->execute_query(
            query: 'CALL StartSession(?, ?, ?);',
            params: [
                $id,
                $flag,
                $user_ip,
            ],
        );

        if (!$result)
        {
            $connection->next_result();
            return 0;
        }

        $ret = 0;
        if ($row = $result->fetch_assoc())
            $ret = (int)$row["session_id"];

        $result->close();
        $connection->next_result();
        return $ret;
    }
    

    /**
     * Verifies the credentials of an active account and starts a new recorded session.
     * Writes authenticated session values only after the database session is created.
     */
    public static function Login(
        \mysqli $connection, 
        string $email,
        string $password,
        string $user_agent,
        string $user_ip,
    ) : bool
    {
        return $password !== '' && self::LoginAccount($connection, $email, $password, $user_agent, $user_ip);
    }

    /** Starts a recorded portal session for an active account whose email the provider authenticated. */
    public static function LoginWithProviderEmail(
        \mysqli $connection,
        string $email,
        string $user_agent,
        string $user_ip,
    ): bool {
        return self::LoginAccount($connection, $email, null, $user_agent, $user_ip);
    }

    /** Shares account eligibility, session rotation and activity recording across login methods. */
    private static function LoginAccount(
        \mysqli $connection,
        string $email,
        #[\SensitiveParameter] ?string $password,
        string $user_agent,
        string $user_ip,
    ): bool {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 64) {
            return false;
        }

        $result = $connection->execute_query(
            query: 'SELECT `id`, `email`, `password`, `is_admin`
                FROM `user`
                WHERE `email` = ? AND `is_blocked` = 0',
            params: [$email],
        );
        $row = $result->fetch_assoc();
        $result->close();

        $id = (int)($row['id'] ?? 0);
        $admin = (int)($row['is_admin'] ?? 0) === 1;
        if (!$id || ($password === null && strcasecmp($email, $row['email']) !== 0) ||
            ($password !== null && !Security::TestPassword(password: trim($password), hash: $row['password']))) {
            return false;
        }

        if (session_status() !== PHP_SESSION_ACTIVE)
        {
            if (!self::SessionStart())
                return false;
            
            // Session was not active but it is now
        }

        if (!session_regenerate_id(true))
            return false;

        $flag = sha1(string: $user_agent . $user_ip);
        $sessionId = self::LogSessionStart(connection: $connection, id: $id, flag: $flag, user_ip: $user_ip);
        if ($sessionId === 0) {
            return false;
        }

        $_SESSION[self::$USER_ID] = $id;
        $_SESSION[self::$USER_EMAIL] = $email;
        $_SESSION[self::$LOGIN_TIME] = time();
        $_SESSION[self::$USER_IS_ADMIN] = $admin;
        $_SESSION[self::$SESSION_FLAG] = $flag;
        $_SESSION[self::$SESSION_DB_ID] = $sessionId;

        $user = new self($id, $email, time(), admin: $admin);
        $user->SessionDbId = $sessionId;
        $user->SessionFlag = $flag;
        $user->LoadProfileData($connection);
        $user->PutAdditionalInSession();
        return true;
    }

    /** Reconstructs the user from the existing PHP session, including its cached person and parish profile. */
    public static function LoadFromSession(): ?self
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !self::SessionStart())
            return null;

        if (!isset($_SESSION[self::$USER_ID]) || empty($_SESSION[self::$USER_ID]) ||
            !isset($_SESSION[self::$USER_EMAIL]) || empty($_SESSION[self::$USER_EMAIL]) ||
            !isset($_SESSION[self::$SESSION_FLAG]) || empty($_SESSION[self::$SESSION_FLAG]) ||
            !isset($_SESSION[self::$SESSION_DB_ID]) || $_SESSION[self::$SESSION_DB_ID] == 0 ||
            !isset($_SESSION[self::$LOGIN_TIME])
        )
            return null;

        $cachedUser = $_SESSION['user_cache'] ?? null;
        if ($cachedUser instanceof self &&
            isset($cachedUser->Person, $cachedUser->Parish) &&
            $cachedUser->Id === (int)$_SESSION[self::$USER_ID] &&
            $cachedUser->Email === $_SESSION[self::$USER_EMAIL] &&
            $cachedUser->SessionDbId === (int)$_SESSION[self::$SESSION_DB_ID] &&
            $cachedUser->SessionFlag === $_SESSION[self::$SESSION_FLAG]
        ) {
            return $cachedUser;
        }

        $user = new self(
            id:         $_SESSION[self::$USER_ID], 
            name:       $_SESSION[self::$USER_EMAIL], 
            login_time: $_SESSION[self::$LOGIN_TIME], 
            admin:      isset($_SESSION[self::$USER_IS_ADMIN]) && (bool)$_SESSION[self::$USER_IS_ADMIN],
        );
        $user->SessionDbId = (int)$_SESSION[self::$SESSION_DB_ID];
        $user->SessionFlag = $_SESSION[self::$SESSION_FLAG];

        return $user;
    }

    /** Loads the account’s complete person and parish plus current-edition participation. */
    public function LoadProfileData(\mysqli $connection): bool
    {
        $result = $connection->execute_query(
            'SELECT * FROM `current_user_profile` WHERE `user_id` = ?',
            [$this->Id],
        );
        $row = $result?->fetch_assoc();
        if ($row === null) {
            return false;
        }
        $this->applyProfile($row);
        return true;
    }

    /** Applies a current_user_profile row to this account. */
    private function applyProfile(array $row): void
    {
        $this->Person = Person::FromDbRow($row);
        $this->Parish = new Parish($row['parish_id'], $row['parish']);
        $this->Parish->Address = $row['parish_address'];
        $this->Parish->Website = $row['parish_website'];
        $this->Committees = array_values(array_filter(array_map('trim', explode(',', $row['committee_list'] ?? ''))));
        $this->ShirtSize = $row['shirt_size'] === null ? null : ShirtSize::from($row['shirt_size']);
    }

    /** Checks whether the user has the named committee in the current edition. */
    public function IsInCommittee(string $committee): bool
    {
        return $this->Admin || in_array(
            strtolower(trim($committee)),
            array_map(static fn(string $name): string => strtolower(trim($name)), $this->Committees),
            true,
        );
    }

    /** Reports whether the user has a shirt size in the current edition. */
    public function IsEnrolled(): bool
    {
        return $this->ShirtSize !== null;
    }

    /** Updates this user’s parish. */
    public function ChangeParish(\mysqli $connection, int $parishId): bool
    {
        $result = $connection->execute_query('UPDATE `user` SET `parish` = ? WHERE `id` = ?', [$parishId, $this->Id]);
        return (bool)$result;
    }

    /** Enrolls this user in an edition with a shirt size and committees. */
    public static function Participate(\mysqli $connection, int $userId, int $year, string $shirtSize, array $committees): bool
    {
        $result = (bool)$connection->execute_query('CALL `EnrollUser`(?, ?, ?, ?)', [
            $userId,
            $year,
            $shirtSize,
            implode(',', array_map('intval', $committees)),
        ]);
        $connection->next_result();
        return $result;
    }

    /** Refreshes only account access flags without reloading cached model data. */
    public function RefreshAccessState(\mysqli $connection): bool
    {
        // Require the backing session record to still exist, so that removing it
        // (for example after a password change) ends the session on the next request.
        $result = $connection->execute_query(
            'SELECT `u`.`is_admin`
             FROM `user` `u`
                INNER JOIN `login_session` `s` ON `s`.`user_id` = `u`.`id` AND `s`.`id` = ?
             WHERE `u`.`id` = ? AND `u`.`is_blocked` = 0',
            [$this->SessionDbId, $this->Id],
        );
        $row = $result?->fetch_assoc();
        if ($row === null) {
            return false;
        }
        $this->Admin = (bool)$row['is_admin'];
        $this->IsBanned = false;
        return true;
    }

    /** Caches the complete account profile in the active PHP session. */
    public function PutAdditionalInSession() : bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE)
            return false;
        $_SESSION['user_cache'] = $this;
        return true;
    }
    

    /** Returns the elapsed time since login in seconds. */
    public function TimeLogged() : int
    {
        return time() - $this->LoginTime;
    }

    /** Formats the elapsed login time for display. */
    public function TimeLoggedMessage(): string
    {
        $diff = (int)($this->TimeLogged() / 60);
        if ($diff < 3)
            return "adesso";

        if ($diff < 120)
            return "$diff minuti fa";

        $diff = (int)($diff / 60);
        if ($diff < 24)
            return "$diff ore fa";

        $diff = (int)($diff / 24);
        if ($diff === 1)
            return "ieri";

        return "$diff giorni fa";
    }

    /** Updates the in-memory activity timestamp. */
    public function UpdateLogTs(): void
    {
        $this->LoginTime = time();
    }

    /** Copies the activity timestamp into the active PHP session. */
    public function PutLogTsInSession() : bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE)
            return false;

        $_SESSION[self::$LOGIN_TIME] = $this->LoginTime;
        $_SESSION['user_cache'] = $this;
        return $this->LoginTime !== 0;
    }

    /** Refreshes the last activity time of the stored session. */
    public function UploadDbLog(\mysqli $connection): bool
    {
        if (!$connection || 
            $this->SessionDbId === 0 || 
            strlen(string: $this->SessionFlag) === 0
        )
            return false;

        $result = (bool)$connection->execute_query(
            query: 'CALL `UpdateSession`(?)',
            params: [ $this->SessionDbId ],
        );

        $connection->next_result();
        return $result;
    }

    /** Checks an account’s current password against the hash stored for its ID. */
    private function TestPassword(
        \mysqli $connection, 
        #[\SensitiveParameter] string $password,
    ) : bool
    {
        if (!$connection || empty($password))
            return false;

        $result = $connection->execute_query(
            query: 'CALL `GetUserPasswordFromId`(?)',
            params: [ $this->Id ],
        );

        if (!$result)
        {
            $connection->next_result();
            return false;
        }

        $test_ok = false;
        if ($row = $result->fetch_assoc())
        {
            $hash = $row["password"];
            $test_ok = Security::TestPassword(password: $password, hash: $hash);
        }

        $result->close();
        $connection->next_result();
        return $test_ok;
    }


    /** Hashes and stores a new account password without requiring the current password. */
    public function ForceSetNewPassword(
        \mysqli $connection, 
        #[\SensitiveParameter] ?string $new_password,
    ): bool {
        if (!$connection || !isset($new_password) || strlen(string: $new_password) < 6)
            return false;

        $new_hash = Security::Hash(str: $new_password);
        
        $result = $connection->execute_query(
            query: "CALL `SetUserPassword`(?, ?)",
            params:[$this->Id, $new_hash],
        );
        $ret = (bool)$result;

        $connection->next_result();

        if ($ret) {
            // End this account's other sessions, so a reset or recovery logs out existing devices.
            // When loaded without an active session (SessionDbId 0, e.g. an admin reset or a recovery
            // link) this removes every session; a self-service change keeps the current one.
            $connection->execute_query(
                'DELETE FROM `login_session`
                 WHERE `user_id` = ? AND `id` <> ?',
                [$this->Id, $this->SessionDbId],
            );
        }
        return $ret;
    }

    /** Changes the account password after verifying the current password. */
    public function ChangePassword(
        \mysqli $connection, 
        #[\SensitiveParameter] ?string $password, 
        #[\SensitiveParameter] ?string $new_password,
    ): bool
    {
        if (!$connection)
            return false;

        if (!$this->TestPassword(connection: $connection, password: $password))
            return false;
        
        return $this->ForceSetNewPassword(connection: $connection, new_password: $new_password);
    }

    /** Creates a user with a hashed password and the requested administrator status. */
    public static function Create(
        \mysqli $connection,
        string $email,
        #[\SensitiveParameter] string $password,
        bool $is_admin,
        int $person_id,
        int $parish_id,
    ): ?self
    {
        $email = strtolower(trim($email));
        if (
            !$connection ||
            filter_var($email, FILTER_VALIDATE_EMAIL) === false ||
            strlen($email) > 64 ||
            strlen(string: $password) < 6
        ) {
            return null;
        }

        $hash = Security::Hash(str: $password);
        $result = $connection->execute_query(
            query: 'INSERT INTO `user` (`email`, `password`, `is_admin`, `person_id`, `parish`)
                VALUES (?, ?, ?, ?, ?)',
            params: [
                $email,
                $hash,
                $is_admin ? '1' : '0',
                $person_id,
                $parish_id,
            ],
        );

        if (!$result || $connection->affected_rows !== 1)
            return null;

        $id = (int)$connection->insert_id;
        if (empty($id))
            return null;

        $user = new self(id: $id, name: $email, login_time: 0, admin: $is_admin);
        $user->LoadProfileData($connection);
        return $user;
    }

    /** Blocks a user account. */
    public static function Ban(\mysqli $connection, string|int|null $id) : bool
    {
        if (!$connection || empty($id))
            return false;

        $result = (bool)$connection->execute_query(
            query: 'CALL `BanUser`(?)',
            params: [ $id ],
        );

        $connection->next_result();
        return $result;
    }

    /** Unblocks a user account. */
    public static function Restore(\mysqli $connection, string|int|null $id) : bool
    {
        if (!$connection || empty($id))
            return false;

        $result = (bool)$connection->execute_query(
            query: 'CALL `RestoreUser`(?)',
            params: [ $id ],
        );

        $connection->next_result();
        return $result;
    }

    /** Deletes a user through the database routine. */
    public static function Delete(\mysqli $connection, int $target) : bool
    {
        if (!$connection || $target === 0)
            return false;

        try {
            $ret = (bool)$connection->query(query: "CALL `DeleteUser`($target)");
            $ret = $ret && $connection->affected_rows > 0;
            $connection->next_result();
            return $ret;
        } catch (\Throwable) {
            return false;
        }
    }

    /** Uses the linked person’s name when available and otherwise returns the email address. */
    public function Label() : string
    {
        return isset($this->Person) ? $this->Person->Name . ' ' . $this->Person->Surname : $this->Email;
    }

    /** Looks up an account by its ID. */
    public static function ById(\mysqli $connection, int $id): ?self
    {
        if (!$connection)
            return null;

        $result = $connection->query(query: "SELECT *
            FROM `user`
            WHERE `id` = $id");
        if (!$result || $result->num_rows === 0)
            return null;

        $row = $result->fetch_assoc();
        $user = new self(
            id:         $id,
            name:       $row["email"],
            login_time: 0,
            admin:      $row["is_admin"] == 1,
            is_blocked: $row["is_blocked"] == 1,
        );
        $user->LoadProfileData($connection);
        return $user;
    }

    /** Looks up an account by its normalized email address. */
    public static function ByEmail(\mysqli $connection, string $email): ?self
    {
        if (!$connection)
            return null;

        $email = strtolower(trim($email));

        $result = $connection->execute_query(
            query: "SELECT *
                FROM `user`
                WHERE `email` = ?",
            params: [$email],
        );
        if (!$result || $result->num_rows === 0)
            return null;

        $row = $result->fetch_assoc();
        $user = new self(
            id:         $row['id'],
            name:       $row["email"],
            login_time: 0,
            admin:      $row["is_admin"] == 1,
            is_blocked: $row["is_blocked"] == 1,
        );
        $user->LoadProfileData($connection);
        return $user;
    }

    /** Builds an account and its current profile from a joined directory row. */
    private static function fromDirectoryRow(array $row): self
    {
        $user = new self(
            id: $row['user_id'],
            name: $row['account_email'],
            login_time: $row['last_login_time'],
            admin: $row['is_admin'] == 1,
            is_blocked: $row['is_blocked'] == 1,
        );
        $user->applyProfile($row);
        return $user;
    }

    /** Lists current participants first, then orders each group by most recent login. */
    public static function All(\mysqli $connection): array
    {
        $result = $connection->query(
            'SELECT *
             FROM `user_directory`
             ORDER BY (`shirt_size` IS NOT NULL) DESC, `last_login_time` DESC, `user_id`',
        );
        if (!$result) {
            return [];
        }

        $users = [];
        foreach ($result as $row) {
            $users[] = self::fromDirectoryRow($row);
        }
        return $users;
    }

    /** Returns the latest 500 sessions, sharing one profile per account across sessions. */
    public static function Activity(\mysqli $connection): array
    {
        $result = $connection->query(
            'SELECT *
             FROM `user_sessions`
             ORDER BY `time_start` DESC, `session_id` DESC
             LIMIT 500',
        );
        if (!$result) {
            return [];
        }

        $users = [];
        $activity = [];
        foreach ($result as $row) {
            $user = $users[$row['user_id']] ??= self::fromDirectoryRow($row);
            $activity[] = new UserActivity($user, $row['time_start'], $row['time_log'], $row['user_flag'], $row['device_ip']);
        }
        return $activity;
    }

    /** Lists this account’s sessions with the most recent login first. */
    public function LoginList(\mysqli $connection): array
    {
        $result = $connection->execute_query(
            'SELECT `time_start`, `time_log`, `user_flag`, `device_ip`
             FROM `login_session`
             WHERE `user_id` = ?
             ORDER BY `time_start` DESC, `id` DESC',
            [$this->Id],
        );
        if (!$result) {
            return [];
        }

        $activity = [];
        foreach ($result as $row) {
            $activity[] = new UserActivity($this, $row['time_start'], $row['time_log'], $row['user_flag'], $row['device_ip']);
        }
        return $activity;
    }
}
