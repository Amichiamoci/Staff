<?php

namespace Amichiamoci\Controllers;

use DomainException;
use InvalidArgumentException;
use Throwable;

use Richie314\SimpleMvc\Controllers\Attributes\RequireLogin;
use Richie314\SimpleMvc\Http\{Method, StatusCode};
use Richie314\SimpleMvc\Utils\Security;

use Amichiamoci\Api\{Participants, Login, Sport, System};
use Amichiamoci\Models\Api\Token as ApiToken;
use Amichiamoci\Models\Event;
use Amichiamoci\Models\Message;
use Amichiamoci\Models\WebAppUser;
use Amichiamoci\Models\WebAppVerificationToken;
use Amichiamoci\Utils\Email;

class ApiController
extends Controller
{
    #[RequireLogin(requireAdmin: true)]
    public function delete_token(?int $id = null): StatusCode
    {
        if (!$this->IsPost()) {
            $this->PostRequired();
        }

        if (empty($id))
        {
            return $this->admin();
        }

        if (ApiToken::Delete(connection: $this->DB, id: $id))
        {
            $this->Message(message: Message::Success(content: 'Token correttamente eliminato'));
        } else {
            $this->Message(message: Message::Error(content: 'Non è stato possibile disabilitare il token'));
        }

        return $this->admin();
    }

    #[RequireLogin(requireAdmin: true)]
    public function admin(?string $token_name = null): StatusCode
    {
        header('Cache-Control: no-store');
        $generated_key = null;

        if ($this->IsPost() && isset($token_name))
        {
            $token_name = trim($token_name);
            if ($token_name === '' || mb_strlen($token_name) > 256) {
                return $this->BadRequest('Inserisci un nome applicazione da 1 a 256 caratteri.');
            }

            $new_token = ApiToken::New(connection: $this->DB, name: $token_name);
            if (isset($new_token))
            {
                $this->Message(
                    message: Message::Success(
                        content: "Token correttamente generato.")
                );
                $generated_key = $new_token->Key;
            } else {
                $this->Message(
                    message: Message::Error(content: "Impossibile generare il token!")
                );
            }
        }

        return $this->Render(
            view: 'Api/all',
            title: 'Token dell’applicazione web',
            data: [
                'route' => 'admin',
                'tokens' => ApiToken::All(connection: $this->DB),
                'usage' => ApiToken::Usage($this->DB),
                'new_key' => $generated_key,
            ],
        );
    }

    #[RequireLogin(requireAdmin: true)]
    public function usage(?string $card = null): StatusCode
    {
        header('Cache-Control: no-store');
        return match ($card) {
            'tokens'    => $this->Json(ApiToken::Ranking($this->DB, byIp: false)),
            'addresses' => $this->Json(ApiToken::Ranking($this->DB, byIp: true)),
            'recent'    => $this->Json(ApiToken::Recent($this->DB)),
            default     => $this->BadRequest(),
        };
    }

    #[RequireLogin(requireAdmin: true)]
    public function logins(int|string|null $page = null, ?string $email = null): StatusCode
    {
        try {
            $email = $email === null ? null : $this->sanitizeEmail($email);
            $page = $page === null ? 1 : $this->checkId($page, 'page');
        } catch (InvalidArgumentException) {
            return $this->BadRequest();
        }

        header('Cache-Control: no-store');
        $pageSize = 100;
        $offset = ($page - 1) * $pageSize;
        $rows = Login::recent($this->DB, $offset, $pageSize + 1, $email);

        return $this->Render(
            view: 'Api/logins',
            title: 'Accessi all’applicazione web',
            data: [
                'logins' => array_slice($rows, 0, $pageSize),
                'email' => $email,
                'next' => count($rows) > $pageSize ? $page + 1 : null,
                'page' => $page,
                'route' => 'logins',
            ],
        );
    }

    #[RequireLogin(requireAdmin: true)]
    public function users(int|string|null $page = null, ?string $email = null): StatusCode
    {
        try {
            $email = $email === null ? null : $this->sanitizeEmail($email);
            $page = $page === null ? 1 : $this->checkId($page, 'page');
        } catch (InvalidArgumentException) {
            return $this->BadRequest();
        }

        header('Cache-Control: no-store');
        $pageSize = 100;
        $offset = ($page - 1) * $pageSize;
        if ($email === null) {
            $title = 'Utenti dell’applicazione web';
            $rows = WebAppUser::page($this->DB, $offset, $pageSize + 1);
        } else {
            $title = 'Link di verifica e recupero';
            $rows = WebAppVerificationToken::history($this->DB, $email, $offset, $pageSize + 1);
        }

        return $this->Render(
            view: 'Api/users',
            title: $title,
            data: [
                'users' => array_slice($rows, 0, $pageSize),
                'email' => $email,
                'next' => count($rows) > $pageSize ? $page + 1 : null,
                'page' => $page,
                'route' => 'users',
            ],
        );
    }

    public function login(
        ?string $email = null,
        #[\SensitiveParameter] ?string $password = null,
        ?string $trusted_source = null,
        ?string $ipAddress = null,
    ): StatusCode {
        return $this->account(function (int $app, string $ip) use ($email, $password, $trusted_source, $ipAddress) {
            $email = $this->sanitizeEmail($email);
            $welcome = false;
            if ($trusted_source === 'OpenID' && $password === null) {
                $hash = WebAppUser::hashPassword(bin2hex(random_bytes(32)));
                $user = WebAppUser::lock($this->DB, $email, $hash);
                if (!$user['email_verified']) {
                    // Discard any password chosen before proof of mailbox ownership.
                    WebAppUser::replace($this->DB, $email, $hash);
                    $welcome = true;
                }
            } elseif ($trusted_source === null && $password !== null) {
                WebAppUser::authenticate($this->DB, $email, $password);
            } else {
                throw new InvalidArgumentException('Specificare una password oppure una fonte OpenID.');
            }
            $data = $this->signedIn($email, $app, $ipAddress ?? $ip);
            if ($welcome) {
                $this->sendAccountMail($email, 'Benvenuto su Amichiamoci', '<p>Il tuo account è attivo tramite OpenID.</p>');
            }
            return $data;
        });
    }

    public function register(?string $email = null, #[\SensitiveParameter] ?string $password = null, ?string $url_base = null): StatusCode
    {
        return $this->requestLink($email, $url_base, true, $password);
    }

    public function recover_password(?string $email = null, ?string $url_base = null): StatusCode
    {
        return $this->requestLink($email, $url_base);
    }

    private function requestLink(?string $email, ?string $base, bool $register = false, #[\SensitiveParameter] ?string $password = null): StatusCode
    {
        return $this->account(function (int $app) use ($email, $base, $register, $password) {
            $email = $this->sanitizeEmail($email);
            $base = rtrim($base ?? '', '/');
            if (!filter_var($base, FILTER_VALIDATE_URL)
                || !str_starts_with($base, 'https://') || strpbrk($base, '@?#') !== false) {
                throw new InvalidArgumentException('URL dell’applicazione non valido.');
            }
            $hash = $register ? WebAppUser::hashPassword($password) : null;
            $user = WebAppUser::lock($this->DB, $email, $hash);
            if ($hash !== null && !$user['email_verified']) {
                WebAppUser::replace($this->DB, $email, $hash, false);
                $purpose = 'register';
                $subject = 'Conferma la tua email e accedi';
            } elseif ($hash === null && $user && $user['email_verified']) {
                WebAppVerificationToken::revoke($this->DB, $email);
                $purpose = 'recover';
                $subject = 'Reimposta la password';
            } else {
                return [
                    'ok' => true,
                ];
            }
            $token = WebAppVerificationToken::issue($this->DB, $email, $app, $purpose);
            $body = $this->accountLinkEmail($purpose, "$base/#$purpose=$token");
            $this->sendAccountMail($email, $subject, $body);
            return [
                'ok' => true,
            ];
        });
    }

    public function verify(#[\SensitiveParameter] ?string $token = null, ?string $ipAddress = null): StatusCode
    {
        return $this->account(function (int $app, string $ip) use ($token, $ipAddress) {
            $email = WebAppVerificationToken::consume($this->DB, $token, $app, 'register');
            WebAppUser::verify($this->DB, $email);
            return $this->signedIn($email, $app, $ipAddress ?? $ip);
        });
    }

    public function change_password(
        ?string $email = null,
        #[\SensitiveParameter] ?string $old_password = null,
        #[\SensitiveParameter] ?string $new_password = null,
    ): StatusCode {
        return $this->account(function () use ($email, $old_password, $new_password) {
            $email = $this->sanitizeEmail($email);
            WebAppUser::authenticate($this->DB, $email, $old_password ?? '');
            WebAppUser::replace($this->DB, $email, WebAppUser::hashPassword($new_password));
            return [
                'ok' => true,
            ];
        });
    }

    public function reset_password(#[\SensitiveParameter] ?string $token = null, #[\SensitiveParameter] ?string $new_password = null): StatusCode
    {
        return $this->account(function (int $app) use ($token, $new_password) {
            $email = WebAppVerificationToken::consume($this->DB, $token, $app, 'recover');
            WebAppUser::replace($this->DB, $email, WebAppUser::hashPassword($new_password));
            return [
                'ok' => true,
            ];
        });
    }

    private function account(callable $action): StatusCode
    {
        return $this->respond(Method::Post, function (int $app, string $ip) use ($action) {
            $this->DB->begin_transaction();
            try {
                $data = $action($app, $ip);
                $this->DB->commit();
                return $data;
            } catch (Throwable $error) {
                $this->DB->rollback();
                throw $error;
            }
        });
    }

    private function signedIn(string $email, int $app, string $ip): array
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            throw new InvalidArgumentException('L’indirizzo IP deve essere un indirizzo IPv4 o IPv6 valido.');
        }
        $data = (new Participants($this->DB, $email))->myData();
        $data['email'] = $email;
        $data['session'] = Login::record($this->DB, $email, $app, $ip);
        return $data;
    }

    private function accountLinkEmail(string $purpose, #[\SensitiveParameter] string $url): string
    {
        ob_start();
        try {
            require dirname(__DIR__) . "/Views/Email/$purpose.php";
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private function sendAccountMail(string $email, string $subject, string $body): void
    {
        // Keep links out of the staff email archive.
        if (!Email::Send($email, $subject, $body)) {
            throw new \RuntimeException('Invio email non riuscito.');
        }
    }

    public function index(): StatusCode
    {
        return $this->respond(Method::Get, null);
    }

    public function edition(): StatusCode
    {
        $system = new System($this->DB, $this->Files());
        return $this->respond(Method::Get, fn() => $system->details());
    }

    public function events(): StatusCode
    {
        return $this->respond(Method::Get, fn() => Event::Schedule($this->DB));
    }

    public function register_event(
        ?string $session = null,
        int|string|null $event_id = null,
        int|string|null $person_id = null,
        int|string $attendees = 1,
        ?string $food_needs = null,
    ): StatusCode {
        return $this->withParticipants(Method::Post, $session, fn(Participants $people) => $people->registerEvent(
            $this->checkId($event_id, 'event_id'),
            $this->checkId($person_id, 'person_id'),
            $this->checkId($attendees, 'attendees'),
            $food_needs,
        ));
    }

    public function leaderboard(): StatusCode
    {
        $sport = new Sport($this->DB);
        return $this->respond(Method::Get, fn() => $sport->leaderboard());
    }

    public function tournaments(): StatusCode
    {
        $sport = new Sport($this->DB);
        return $this->respond(Method::Get, fn() => $sport->tournaments());
    }

    public function tournament_standings(int|string|null $tournament_id = null): StatusCode
    {
        $sport = new Sport($this->DB);
        return $this->respond(Method::Get, fn() => $sport->standings(
            $this->checkId($tournament_id, 'tournament_id'),
        ));
    }

    public function matches(int|string|null $tournament_id = null, int|string|null $team_id = null): StatusCode
    {
        $sport = new Sport($this->DB);
        return $this->respond(Method::Get, fn() => $sport->matches(
            $tournament_id === null ? null : $this->checkId($tournament_id, 'tournament_id'),
            $team_id === null ? null : $this->checkId($team_id, 'team_id'),
        ));
    }

    public function live_matches(): StatusCode
    {
        $sport = new Sport($this->DB);
        return $this->respond(Method::Get, fn() => $sport->liveMatches());
    }

    public function today_matches(int|string|null $parish_id = null): StatusCode
    {
        $sport = new Sport($this->DB);
        return $this->respond(Method::Get, fn() => $sport->todayMatches(
            $this->checkId($parish_id, 'parish_id'),
        ));
    }

    public function my_data(?string $session = null): StatusCode
    {
        return $this->withParticipants(Method::Get, $session, fn(Participants $participants) => $participants->myData());
    }

    public function my_matches(?string $session = null): StatusCode
    {
        $sport = new Sport($this->DB);
        return $this->respond(Method::Get, fn(int $tokenId) => $sport->myMatches(Login::email($this->DB, $tokenId, $session)));
    }

    public function parish_matches(int|string|null $parish_id = null): StatusCode
    {
        $sport = new Sport($this->DB);
        return $this->respond(Method::Get, fn() => $sport->parishMatches($this->checkId($parish_id, 'parish_id')));
    }

    public function teams(int|string|null $parish_id = null, int|string|null $tournament_id = null): StatusCode
    {
        return $this->respond(Method::Get, function () use ($parish_id, $tournament_id): array {
            if ($parish_id === null && $tournament_id === null) {
                throw new InvalidArgumentException('Specificare una parrocchia o un torneo.');
            }
            return (new Sport($this->DB))->teams(
                $parish_id === null ? null : $this->checkId($parish_id, 'parish_id'),
                $tournament_id === null ? null : $this->checkId($tournament_id, 'tournament_id'),
            );
        });
    }

    public function people(?string $session = null): StatusCode
    {
        return $this->withParticipants(Method::Post, $session, fn(Participants $participants) => $participants->people());
    }

    public function save_person(
        ?string $session = null,
        int|string|null $id = null,
        ?string $firstName = null,
        ?string $lastName = null,
        ?string $birthDate = null,
        ?string $birthPlace = null,
        ?string $phone = null,
        ?string $taxCode = null,
        int|string|null $documentTypeId = null,
        ?string $documentExpiry = null,
        ?string $documentUri = null,
    ): StatusCode {
        return $this->withParticipants(Method::Post, $session, fn(Participants $participants) => $participants->savePerson(
            firstName: $firstName ?? '',
            lastName: $lastName ?? '',
            birthDate: $birthDate ?? '',
            birthPlace: $birthPlace ?? '',
            taxCode: $taxCode ?? '',
            documentTypeId: $this->checkId($documentTypeId, 'documentTypeId'),
            documentExpiry: $documentExpiry ?? '',
            id: $id === null ? null : $this->checkId($id, 'id'),
            phone: $phone,
            documentUri: $documentUri,
        ));
    }

    public function participants(?string $session = null): StatusCode
    {
        return $this->withParticipants(Method::Post, $session, fn(Participants $participants) => $participants->participants());
    }

    public function save_participat(
        ?string $session = null,
        int|string|null $personId = null,
        int|string|null $editionYear = null,
        int|string|null $parishId = null,
        ?string $shirtSize = null,
        int|string|null $guardianId = null,
        ?string $certificateUri = null,
    ): StatusCode {
        return $this->save_participant($session, $personId, $editionYear, $parishId, $shirtSize, $guardianId, $certificateUri);
    }

    public function save_participant(
        ?string $session = null,
        int|string|null $personId = null,
        int|string|null $editionYear = null,
        int|string|null $parishId = null,
        ?string $shirtSize = null,
        int|string|null $guardianId = null,
        ?string $certificateUri = null,
    ): StatusCode {
        return $this->withParticipants(Method::Post, $session, fn(Participants $participants) => $participants->saveParticipant(
            personId: $this->checkId($personId, 'personId'),
            editionYear: $this->checkId($editionYear, 'editionYear'),
            parishId: $this->checkId($parishId, 'parishId'),
            shirtSize: $shirtSize ?? '',
            guardianId: $guardianId === null ? null : $this->checkId($guardianId, 'guardianId'),
            certificateUri: $certificateUri,
        ));
    }

    public function my_teams(?string $session = null): StatusCode
    {
        $sport = new Sport($this->DB);
        return $this->respond(Method::Get, fn(int $tokenId) => $sport->myTeams(Login::email($this->DB, $tokenId, $session)));
    }

    private function withParticipants(Method $method, ?string $session, callable $action): StatusCode
    {
        return $this->respond($method, fn(int $tokenId) => $action(
            new Participants($this->DB, Login::email($this->DB, $tokenId, $session)),
        ));
    }

    private function sanitizeEmail(?string $value): string
    {
        $email = strtolower(trim($value ?? ''));
        if (strlen($email) > 128 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('L’indirizzo email deve essere valido e non superare 128 byte.');
        }
        return $email;
    }

    private function checkId(int|string|null $value, string $name): int
    {
        if (is_string($value) && ctype_digit($value)) {
            $value = (int)$value;
        }
        if (!is_int($value) || $value < 1 || $value > 2147483647) {
            throw new InvalidArgumentException("L’identificativo $name deve essere un numero intero positivo.");
        }
        return $value;
    }

    private function respond(Method $method, ?callable $action): StatusCode
    {
        header('Cache-Control: no-store');

        try {
            $token = $_SERVER['HTTP_APP_BEARER'] ?? '';
            $clientIp = Security::GetIpAddress();
            $tokenId = ApiToken::Authenticate($this->DB, $token, $clientIp);
            if ($tokenId === null) {
                header('WWW-Authenticate: App-Bearer');
                return $this->Json(['error' => 'A valid App-Bearer token is required.'], StatusCode::NotAuthorized);
            }

            if ($action === null) {
                return $this->Json(['error' => 'Unknown API route.'], StatusCode::NotFound);
            }
            if ($this->RequestMethod !== $method) {
                return $this->Json(['error' => 'Unsupported method for this route.'], StatusCode::BadRequest);
            }

            return $this->Json($action($tokenId, $clientIp));
        } catch (InvalidArgumentException $error) {
            return $this->Json(['error' => $error->getMessage()], StatusCode::BadRequest);
        } catch (DomainException $error) {
            return $this->Json(['error' => $error->getMessage()], StatusCode::Forbidden);
        } catch (Throwable) {
            return $this->Json(['error' => 'The request could not be completed.'], StatusCode::ServerError);
        }
    }
}
