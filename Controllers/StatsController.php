<?php

namespace Amichiamoci\Controllers;

use Richie314\SimpleMvc\Controllers\Attributes\RequireLogin;
use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\{
    Person,
    PersonWithParticipation,
    ParticipationIssue,
    DashboardStatistics,
    Edition,
    User,
    Parish,
    Team,
};

class StatsController
extends Controller
{

    #[RequireLogin]
    public function index(): StatusCode
    {
        return $this->Render(
            view: 'Stats/index',
            title: 'Statistiche',
            data: [
                'parishes' => Parish::All($this->DB),
                'editions' => Edition::All($this->DB),
            ],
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
    public function origins(): StatusCode
    {
        return $this->Json(Person::GroupFrom($this->DB));
    }

    #[RequireLogin]
    public function email_providers(): StatusCode
    {
        return $this->Json(Person::EmailProviders($this->DB));
    }

    #[RequireLogin]
    public function people_without_email(): StatusCode
    {
        return $this->Json(Person::WithoutEmail(connection: $this->DB));
    }

    #[RequireLogin]
    public function parishes(?int $year = null): StatusCode
    {
        $year = $year ?: (int)date('Y');

        return $this->Json(PersonWithParticipation::GroupByParish($this->DB, $year));
    }

    #[RequireLogin]
    public function t_shirts(?int $parish = null, ?int $year = null): StatusCode
    {
        assert($this->User instanceof User);
        $year = $year ?: (int)date('Y');
        $parish ??= $this->User->Parish->Id;

        return $this->Json(Parish::Shirts($this->DB, $parish, $year));
    }

    #[RequireLogin]
    public function ages(?int $year = null): StatusCode
    {
        if (empty($year))
        {
            $edition = Edition::Current(connection: $this->DB);
            if (isset($edition))
            {
                $year = $edition->Year;
                return $this->NotFound();
            }
        }
        if (empty($year))
            return $this->NotFound();

        return $this->Json(Edition::EtaPartecipanti($this->DB, $year));
    }

    #[RequireLogin]
    public function teams_list(?int $parish = null, ?int $year = null): StatusCode
    {
        assert($this->User instanceof User);
        $year = $year ?: (int)date('Y');
        $parish ??= $this->User->Parish->Id;

        return $this->Json(
            array_values(array_map(
                callback: function (Team $s): array {
                    return [
                        'id'    => $s->Id,
                        'name'  => $s->Name,
                        'sport' => $s->Sport->Name,
                    ];
                }, 
                array: Team::FromParish($this->DB, $parish, $year)
            ))
        );
    }


    #[RequireLogin]
    public function participants_problems(?int $parish = null, ?int $year = null): StatusCode
    {
        assert($this->User instanceof User);
        $year = $year ?: (int)date('Y');
        $parish ??= $this->User->Parish->Id;

        return $this->Json(object: array_map(
            static fn(ParticipationIssue $issue): array => [
                'id' => $issue->PersonId,
                'name' => $issue->Name,
                'count' => $issue->ProblemCount(),
            ],
            ParticipationIssue::ByParish($this->DB, $year, $parish),
        ));
    }

}
