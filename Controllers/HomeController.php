<?php

namespace Amichiamoci\Controllers;

use Richie314\SimpleMvc\Controllers\Attributes\RequireLogin;
use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\{
    Person,
    Committee,
    Message,
    Cron,
    Edition,
    InvitationSummary,
    Settings,
    Parish,
    MatchGame,
};
use Amichiamoci\Utils\{EventCalendar, LoginProvider, Security};

class HomeController
extends Controller
{
    #[RequireLogin]
    public function index(): StatusCode
    {
        $editions = Edition::All($this->DB);
        $year = (int)date('Y');
        $currentEdition = array_find($editions, static fn(Edition $edition): bool => $edition->Year === $year);

        return $this->Render(
            view: 'Home/index',
            title: 'Portale',
            data: [
                'parishes' => Parish::All(connection: $this->DB),
                'editions' => $editions,
                'current_edition' => $currentEdition,
                'live_matches' => MatchGame::Live($this->DB),
                'birthdays' => Person::NomiCompleannati(connection: $this->DB),
            ]
        );
    }


    /** Publishes the current edition's motto and status without login. */
    public function status(): StatusCode
    {
        $year = (int)date('Y');
        $edition = Edition::FromYear($this->DB, $year);
        // Nobody can register before the edition exists, whatever the switch says.
        $open = $edition !== null && Settings::Read($this->DB)['participants_enabled'];
        $edition ??= new Edition($year);

        // An APP_URL set to an empty string means that there is no app to advertise.
        $appUrl = trim(Security::LoadEnvironmentOrFromFile(var: 'APP_URL', default: 'https://app.amichiamoci.it'));

        // The response holds only public data, so pages on other sites may read it.
        header('Access-Control-Allow-Origin: *');
        return $this->Json([
            'year' => $year,
            'motto' => $edition->Motto,
            'status' => $edition->StatusMessage($open, $edition->ParticipantCount($this->DB)),
            'app_url' => $appUrl === '' ? null : $appUrl,
        ]);
    }

    #[RequireLogin(requireAdmin: true)]
    public function duplicate_emails(
        ?string $email = null,
        ?int $keeper = null,
        ?string $members = null,
        ?string $csrf_token = null,
    ): StatusCode
    {
        if ($this->IsPost()) {
            if (!$this->ValidAccountToken($csrf_token) || $email === null || trim($email) === '' || ($keeper ?? 0) <= 0 || $members === null) {
                return $this->BadRequest();
            }
            $resolved = Person::ResolveDuplicateEmail($this->DB, $email, $keeper, $members);
            $this->Message($resolved
                ? Message::Success('Indirizzo conservato per la persona selezionata.')
                : Message::Warn('Il gruppo è cambiato. Controlla l’elenco aggiornato.'));
            return $this->RedirectWithStatus($this->PathPrefix . '/duplicate_emails', StatusCode::SeeOther);
        }
        return $this->Render(
            view: 'Home/duplicate_emails',
            title: 'Email condivise',
            data: [
                'groups' => Person::DuplicateEmails($this->DB),
                'csrf_token' => $this->AccountToken(),
            ],
        );
    }
    
    #[RequireLogin(requireAdmin: true)]
    public function parrocchie(
        ?int $id = null,
        ?string $nome = null,
        ?string $indirizzo = null,
        ?string $website = null,
        ?string $operation = null,
        ?string $csrf_token = null,
    ): StatusCode {
        return $this->ManageDirectory(Parish::class, 'parrocchie', 'Parrocchie', $id, $nome, $operation, $csrf_token, $indirizzo, $website);
    }

    #[RequireLogin(requireAdmin: true)]
    public function commissioni(
        ?int $id = null,
        ?string $nome = null,
        ?string $operation = null,
        ?string $csrf_token = null,
    ): StatusCode {
        return $this->ManageDirectory(Committee::class, 'commissioni', 'Commissioni', $id, $nome, $operation, $csrf_token);
    }

    private function ManageDirectory(
        string $model,
        string $path,
        string $title,
        ?int $id,
        ?string $nome,
        ?string $operation,
        ?string $csrfToken,
        ?string $indirizzo = null,
        ?string $website = null,
    ): StatusCode {
        if ($id !== null && $id <= 0) {
            return $this->BadRequest();
        }
        $entry = $id === null ? null : $model::ById($this->DB, $id);
        if ($id !== null && $entry === null) {
            return $this->NotFound();
        }
        if ($this->IsPost()) {
            if (!$this->ValidAccountToken($csrfToken) || !in_array($operation, ['save', 'delete'], true)) {
                return $this->BadRequest();
            }
            if ($operation === 'delete') {
                if ($id === null) {
                    return $this->BadRequest();
                }
                $deleted = $model::Delete($this->DB, $id);
                $this->Message($deleted
                    ? Message::Success('Elemento eliminato.')
                    : Message::Warn('Impossibile eliminare: elemento ancora utilizzato.'));
            } else {
                $nome = trim($nome ?? '');
                $indirizzo = trim($indirizzo ?? '');
                $website = trim($website ?? '');
                if ($nome === '' || mb_strlen($nome) > 256 || mb_strlen($indirizzo) > 256 || mb_strlen($website) > 128
                    || ($website !== '' && (!filter_var($website, FILTER_VALIDATE_URL)
                        || !in_array(strtolower(parse_url($website, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true)))
                ) {
                    return $this->BadRequest();
                }
                if ($model === Parish::class) {
                    Parish::SaveDetails($this->DB, $id, $nome, $indirizzo === '' ? null : $indirizzo, $website === '' ? null : $website);
                } else {
                    $model::SaveName($this->DB, $id, $nome);
                }
                $this->Message(Message::Success('Elemento salvato.'));
            }
            return $this->RedirectWithStatus($this->PathPrefix . '/' . $path, StatusCode::SeeOther);
        }
        return $this->Render(
            view: 'Home/directory',
            title: $title,
            data: [
                'entries' => $model::All($this->DB),
                'entry' => $entry,
                'directory_path' => $path,
                'directory_title' => $title,
                'is_parish' => $model === Parish::class,
                'csrf_token' => $this->AccountToken(),
            ],
        );
    }

    #[RequireLogin(requireAdmin: true)]
    public function settings(
        ?string $csrf_token = null,
        ?string $name = null,
        ?string $enabled = null,
    ): StatusCode {
        if ($this->IsPost()) {
            if (!$this->ValidAccountToken($csrf_token)
                || !array_key_exists($name ?? '', Settings::Read($this->DB))
                || !in_array($enabled, ['0', '1'], true)
            ) {
                return $this->BadRequest();
            }

            Settings::Save($this->DB, $name, $enabled === '1');
            return $this->Json(object: [
                'saved' => true,
            ]);
        }

        $phpInfo = '';
        if (function_exists('phpinfo')) {
            ob_start();
            phpinfo(INFO_GENERAL);
            $phpInfo = ob_get_clean();
        }

        return $this->Render(
            view: 'Home/settings',
            title: 'Configurazione generale',
            data: Settings::Read($this->DB) + [
                'php_info' => $phpInfo,
                'crons' => Cron::fetchAllFromDb(connection: $this->DB),
                'login_providers' => LoginProvider::enabled(),
                'csrf_token' => $this->AccountToken(),
                'capture_address' => Security::LoadEnvironmentOrFromFile('CRON_CAPTURE_OUTGOING_ADDRESS') ?? '',
                'calendar_configured' => EventCalendar::IsConfigured(),
                'invitations' => InvitationSummary::Read($this->DB),
                'recaptcha_enabled' => !empty(RECAPTCHA_PUBLIC_KEY),
                'session_cookie_secure' => filter_var(
                    Security::LoadEnvironmentOrFromFile('SESSION_COOKIE_SECURE'),
                    FILTER_VALIDATE_BOOL,
                ),
            ],
        );
    }

    #[RequireLogin]
    public function about(): StatusCode
    {
        $root = dirname(__DIR__);
        $project = json_decode(file_get_contents($root . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        $installed = json_decode(file_get_contents($root . '/vendor/composer/installed.json'), true, flags: JSON_THROW_ON_ERROR);
        $packages = array_intersect_key(array_column($installed['packages'], 'version', 'name'), $project['require']);

        return $this->Render(
            view: 'Home/about',
            title: 'Informazioni sul portale',
            data: [
                'app_version' => $project['version'],
                'php_version' => PHP_VERSION,
                'domain' => DOMAIN,
                'packages' => $packages,
            ],
        );
    }

    public function credits(): StatusCode
    {
        $root = dirname(__DIR__);
        $project = json_decode(file_get_contents($root . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        $lock = json_decode(file_get_contents($root . '/composer.lock'), true, flags: JSON_THROW_ON_ERROR);

        return $this->Render(
            view: 'Home/credits',
            title: 'Crediti',
            data: [
                'repository' => $project['homepage'],
                'projectLicense' => $project['license'],
                'contributors' => $project['authors'],
                'technologies' => $project['extra']['credits'],
                'packages' => $lock['packages'],
            ],
        );
    }
}
