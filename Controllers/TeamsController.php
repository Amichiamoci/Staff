<?php

namespace Amichiamoci\Controllers;

use Richie314\SimpleMvc\Controllers\Attributes\RequireLogin;
use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\{
    TeamRoster,
    Edition,
    EventParticipant,
    Parish,
    Settings,
    Sport,
    Team,
    Message,
    User,
};

class TeamsController
extends Controller
{
    #[RequireLogin]
    public function index(?int $church = null, ?int $year = null): StatusCode
    {
        assert($this->User instanceof User);
        if (empty($year))
            $year = (int)date(format: "Y");
        
        if (!isset($church))
            $church = $this->User->Parish->Id;

        if (empty($church))
            return $this->BadRequest();

        return $this->Render(
            view: 'Teams/index',
            title: 'Tutte le squadre',
            data: [
                'teams' => Team::FromParish(
                    connection: $this->DB, 
                    parish_id: $church, 
                    year: $year,
                ),
                'parish_id' => $church,
                'year' => $year,
                'parishes' => Parish::All(connection: $this->DB),
                'editions' => Edition::All(connection: $this->DB),
            ]
        );
    }

    #[RequireLogin]
    public function new(
        ?int $id = null,
        ?string $name = null,
        ?int $church = null,
        ?int $sport = null,
        ?int $edition = null,
        ?string $coaches = null,
        array $members = [],
    ): StatusCode
    {
        assert($this->User instanceof User);
        if (!$this->User->Admin && !Settings::Read($this->DB)['teams_enabled']) {
            return $this->NotAuthorized('La creazione e la modifica delle squadre sono riservate agli amministratori.');
        }

        if (!isset($church))
            $church = $this->User->Parish->Id;
        if (empty($church))
            return $this->BadRequest();

        if (!isset($edition))
            $edition = Edition::Current(connection: $this->DB);
        if (!isset($edition))
            return $this->NotFound();
        if ($edition instanceof Edition)
            $edition = $edition->Year;

        if ($this->IsPost())
        {
            if (empty($name) || empty($sport))
                return $this->BadRequest();

            $res = Team::Create(
                connection: $this->DB, 
                name: $name, 
                parish_id: $church, 
                sport_id: $sport, 
                members: implode(separator: ', ', array: $members), 
                edition_year: $edition,
                coaches: $coaches,
                team_id: $id,
            );
            if ($res)
            {
                if (empty($id))
                {
                    $this->Message(message: Message::Success(content: 'Squadra creata correttamente'));
                } else {   
                    $this->Message(message: Message::Success(content: 'Squadra MODIFICATA correttamente'));
                }
                return $this->index(church: $church);
            }
            
            if (empty($id))
            {
                $this->Message(message: Message::Error(content: 'Non è stato possibile creare la squadra'));
            } else {   
                $this->Message(message: Message::Error(content: 'Non è stato possibile MODIFICARE la squadra'));
            }
        }

        return $this->Render(
            view: 'Teams/create',
            title: 'Crea squadra',
            data: [
                'id' => $id,
                'name' => $name,
                'team_sport_id' => $sport,

                'parish' => $church,
                'parishes' => Parish::All(connection: $this->DB),

                'edition' => $edition,
                'editions' => Edition::All(connection: $this->DB),

                'sport' => Sport::All(connection: $this->DB),
                'participants' => EventParticipant::All(connection: $this->DB, edition_year: $edition),

                'members' => [],
                'coaches' => $coaches,
            ],
        );
    }

    #[RequireLogin]
    public function edit(
        ?int $id = null,
    ): StatusCode
    {
        assert($this->User instanceof User);
        if (!$this->User->Admin && !Settings::Read($this->DB)['teams_enabled']) {
            return $this->NotAuthorized('La creazione e la modifica delle squadre sono riservate agli amministratori.');
        }

        if (empty($id))
            return $this->BadRequest();

        $team = Team::ById(connection: $this->DB, id: $id);
        if ($team === null)
            return $this->NotFound();

        return $this->Render(
            view: 'Teams/create',
            title: 'Modifica squadra',
            data: [
                'id' => $team->Id,
                'name' => $team->Name,
                'team_sport_id' => $team->Sport->Id,

                'parish' => $team->Parish->Id,
                'parishes' => Parish::All(connection: $this->DB),

                'edition' => $team->Year,
                'editions' => Edition::All(connection: $this->DB),

                'sport' => Sport::All(connection: $this->DB),
                'participants' => EventParticipant::All(connection: $this->DB, edition_year: $team->Year),

                'members' => array_keys(array: $team->FullMembers()),
                'coaches' => $team->Coaches,
            ],
        );
    }

    #[RequireLogin(requireAdmin: true)]
    public function delete(?int $id = null, ?int $church = null, ?int $year = null): StatusCode
    {
        if ($this->IsPost())
        {
            if (empty($id)) 
                return $this->BadRequest();

            if (Team::Delete(connection: $this->DB, id: $id)) {
                $this->Message(message: Message::Success(content: 'Squadra correttamente eliminata'));
            } else {
                $this->Message(message: Message::Error(content: 'Impossibile eliminare la squadra'));
            }
        }

        return $this->index(church: $church, year: $year);
    }

    #[RequireLogin]
    public function list(?int $church = null, ?int $year = null): StatusCode
    {
        assert($this->User instanceof User);
        if (empty($year))
            $year = (int)date(format: "Y");
        
        if (!isset($church))
            $church = $this->User->Parish->Id;
        if (empty($church))
            return $this->BadRequest();

        return $this->Json(
            object: array_values(array: array_map(
                callback: function (Team $s): array {
                    return [
                        'id' => $s->Id,
                        'name' => $s->Name,
                        'sport' => $s->Sport->Name,
                    ];
                }, 
                array: Team::FromParish(
                    connection: $this->DB, 
                    parish_id: $church, 
                    year: $year)
            ))
        );
    }

    #[RequireLogin]
    public function sport(?int $sport, ?int $year): StatusCode
    {
        if (empty($sport) || empty($year))
            return $this->BadRequest();

        return $this->Json(
            object: array_values(array: array_map(
                callback: function (Team $s): array {
                    return [
                        'id' => $s->Id,
                        'name' => $s->Name,
                        'sport' => $s->Sport->Name,
                        'church' => $s->Parish->Name,
                    ];
                }, 
                array: Team::All(
                    connection: $this->DB, 
                    year: $year, 
                    sport_id: $sport
                )
            ))
        );
    }

    #[RequireLogin]
    public function details(?int $id): StatusCode
    {
        if (empty($id))
            return $this->BadRequest();

        $team = TeamRoster::ById(connection: $this->DB, id: $id);
        if ($team === null)
            return $this->NotFound();   

        return $this->Render(
            view: 'Teams/details',
            title: 'Distinta',
            data: [
                'team' => $team,
            ]
        );
    }
}
