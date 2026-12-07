<?php

namespace Amichiamoci\Controllers;

use Richie314\SimpleMvc\Controllers\Attributes\RequireLogin;

use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\{
    Person,
    PersonWithParticipation,
    Committee,
    Message,
    Cron,
    DashboardStatistics,
    Edition,
    Settings,
    User,
    Parish,
    MatchGame,
};
use Amichiamoci\Utils\{LoginProvider, Security};

class HomeController
extends Controller
{
    public function web_manifest(): StatusCode
    {
        $icons = [];
        foreach ([16, 32, 48, 64, 96, 128, 180, 192, 256, 512, 1024] as $size) {
            $icons[] = [
                'src' => "{$this->PathPrefix}/images/logo/icon-{$size}.png",
                'type' => 'image/png',
                'sizes' => "{$size}x{$size}",
            ];
        }
        $icons[] = [
            'src' => $this->PathPrefix . '/images/logo/icon.svg',
            'type' => 'image/svg+xml',
            'sizes' => 'any',
        ];

        return $this->Json(object: [
            'name' => 'Portale Staff ' . SITE_NAME,
            'short_name' => 'Portale Staff',
            'start_url' => $this->PathPrefix . '/',
            'display' => 'standalone',
            'background_color' => '#fff',
            'description' => 'Portale per staffisti di ' . SITE_NAME,
            'icons' => $icons,
        ]);
    }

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
                'churches' => Parish::All(connection: $this->DB),
                'editions' => $editions,
                'current_edition' => $currentEdition,
                'live_matches' => MatchGame::Live($this->DB),
                'birthdays' => Person::NomiCompleannati(connection: $this->DB),
            ]
        );
    }

    #[RequireLogin]
    public function dashboard_chart(?string $chart = null, ?int $year = null): StatusCode
    {
        assert($this->User instanceof User);
        if ($chart === 'history') {
            return $this->Json(object: ['rows' => DashboardStatistics::Participation($this->DB, (int)date('Y'))]);
        }

        if ($year === null || !in_array($chart, ['readiness', 'shirts', 'tournaments'], true)) {
            return $this->BadRequest();
        }

        $admin = $this->User->Admin;
        $parish = $admin ? null : $this->User->Parish->Id;
        
        $edition = Edition::FromYear($this->DB, $year);
        if ($edition === null) {
            return $this->NotFound();
        }

        $data = match ($chart) {
            'readiness' => DashboardStatistics::RegistrationReadiness($this->DB, $year, $parish),
            'shirts' => ['rows' => DashboardStatistics::ShirtDemand($this->DB, $edition->Year, $parish)],
            'tournaments' => ['groups' => DashboardStatistics::TournamentReadiness($this->DB, $edition->Year)],
        };

        return $this->Json(object: $data);
    }

    #[RequireLogin]
    public function statistics(): StatusCode
    {
        return $this->Render(
            view: 'Home/statistics',
            title: 'Statistiche',
            data: ['editions' => Edition::All($this->DB)],
        );
    }

    #[RequireLogin]
    public function stats(): StatusCode
    {
        return $this->Json(
            object: Person::GroupFrom(connection: $this->DB)
        );
    }

    #[RequireLogin]
    public function email_stats(): StatusCode
    {
        return $this->Json(
            object: Person::EmailProviders(connection: $this->DB)
        );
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

    #[RequireLogin]
    public function no_email(): StatusCode
    {
        return $this->Json(
            object: Person::WithoutEmail(connection: $this->DB)
        );
    }

    #[RequireLogin]
    public function church_stats(?int $year = null): StatusCode
    {
        if (empty($year))
            $year = (int)date(format: 'Y');

        return $this->Json(
            object: PersonWithParticipation::GroupByParish(
                connection: $this->DB, 
                year: $year
            ),
        );
    }

    #[RequireLogin]
    public function t_shirts(int $church, ?int $year = null): StatusCode
    {
        if (empty($year))
            $year = (int)date(format: "Y");

        return $this->Json(
            object: User::ShirtsForParish(
                connection: $this->DB, 
                parishId: $church, 
                year: $year,
            )
        );
    }

    #[RequireLogin]
    public function ages(?int $edition = null): StatusCode
    {
        if (empty($edition))
        {
            $edition = Edition::Current(connection: $this->DB);
            if (isset($edition))
            {
                $edition = $edition->Year;
                return $this->NotFound();
            }
        }
        if (empty($edition))
            return $this->NotFound();

        $ages = Edition::EtaPartecipanti(connection: $this->DB, year: $edition);
        return $this->Json(object: $ages);
    }

    #[RequireLogin(requireAdmin: true)]
    public function cron(): StatusCode
    {
        $crons = Cron::fetchAllFromDb(connection: $this->DB);
        return $this->Json(object: array_map(
            callback: function (Cron $cron): array {
                return [
                    'name' => $cron->Name,
                    'lastRun' => $cron->LastRun->format(format: 'Y-m-d H:i:s'),
                ];
            },
            array: $crons
        ));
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
                'login_providers' => LoginProvider::enabled(),
                'csrf_token' => $this->AccountToken(),
                'capture_address' => Security::LoadEnvironmentOrFromFile('CRON_CAPTURE_OUTGOING_ADDRESS') ?? '',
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

    #[RequireLogin]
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
