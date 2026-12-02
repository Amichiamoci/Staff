<?php

namespace Amichiamoci\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use mysqli_sql_exception;

use Richie314\SimpleMvc\Controllers\Attributes\RequireLogin;
use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\{Event, Message, Parish};

final class EventController extends Controller
{
    private function validSchedule(int $parish, string $start, string $label, int $showFoodNeeds): bool
    {
        if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}\z/', $start)) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $start, new DateTimeZone('Europe/Rome'));
        return $date && $date->format('Y-m-d\TH:i') === $start
            && $date->format('Y') >= 1000 && ($label === '' || in_array($label, Event::REGISTRATION_LABELS, true))
            && in_array($showFoodNeeds, [0, 1], true)
            && Parish::ById($this->DB, $parish) !== null;
    }

    #[RequireLogin(requireAdmin: true)]
    public function admin(?string $name = null, int $parish = 0, string $start = '', string $registration_label = '', int $show_food_needs = 0,
        ?int $withdraw = null, ?string $csrf_token = null): StatusCode
    {
        if ($this->IsPost()) {
            if (!$this->ValidAccountToken($csrf_token)) {
                return $this->BadRequest('Richiesta non valida.');
            }
            try {
                if ($withdraw !== null) {
                    if (!Event::Withdraw($this->DB, $withdraw)) {
                        return $this->NotFound();
                    }
                } else {
                    $name = trim($name ?? '');
                    if ($name === '' || mb_strlen($name) > 256 || !$this->validSchedule($parish, $start, $registration_label, $show_food_needs)) {
                        return $this->BadRequest('Verifica nome, luogo e data.');
                    }
                    Event::Propose($this->DB, $name, $parish, $start, $registration_label === '' ? null : $registration_label, (bool)$show_food_needs);
                }
            } catch (mysqli_sql_exception $error) {
                return match ($error->getCode()) {
                    1062 => $this->BadRequest('Evento già in programma.'),
                    1451 => $this->BadRequest('Un evento con iscrizioni deve rimanere in programma.'),
                    1452 => $this->BadRequest('Verifica edizione e parrocchia.'),
                    default => throw $error,
                };
            }
            return $this->RedirectWithStatus($this->PathPrefix . '/events/admin', StatusCode::SeeOther);
        }
        return $this->Render(view: 'Event/admin', title: 'Programma eventi', data: [
            'events' => Event::Navigation($this->DB),
            'catalog' => Event::All($this->DB),
            'parishes' => Parish::All($this->DB),
            'csrf' => $this->AccountToken(),
        ]);
    }

    #[RequireLogin(requireAdmin: true)]
    public function delete_registration(int $id, int $person_id, ?string $csrf_token = null): StatusCode
    {
        if (!$this->IsPost()) {
            $this->PostRequired();
        }
        if (!$this->ValidAccountToken($csrf_token)) {
            return $this->BadRequest('Richiesta non valida.');
        }
        if (!Event::DeleteRegistration($this->DB, $id, $person_id)) {
            return $this->NotFound();
        }
        return $this->RedirectWithStatus($this->PathPrefix . '/events/details?id=' . $id, StatusCode::SeeOther);
    }

    #[RequireLogin]
    public function details(int $id = 0, int $parish = 0, string $start = '', string $description = '',
        string $registration_label = '', int $show_food_needs = 0, ?string $csrf_token = null): StatusCode
    {
        $event = Event::Schedule($this->DB, $id)[0] ?? null;
        if ($event === null) {
            return $this->NotFound();
        }
        if ($this->IsPost()) {
            if (!$this->ValidAccountToken($csrf_token) || !$this->validSchedule($parish, $start, $registration_label, $show_food_needs)
                || strlen($description) > 65535) {
                return $this->BadRequest('Verifica i dati inviati.');
            }
            Event::Update($this->DB, $id, $parish, $start, $description, $registration_label === '' ? null : $registration_label, (bool)$show_food_needs);
            return $this->RedirectWithStatus($this->PathPrefix . '/events/details?id=' . $id, StatusCode::SeeOther);
        }
        $rows = Event::Registrations($this->DB, $id);
        $totals = [];
        $notes = 0;
        foreach ($rows as $row) {
            $key = $row['parish_id'] ?? 0;
            $totals[$key] ??= [
                'name' => $row['parish_name'] ?? 'Senza parrocchia',
                'count' => 0,
            ];
            $totals[$key]['count'] += $row['attendees'];
            $notes += (int)($row['food_needs'] !== null);
        }
        if ($event['show_food_needs'] && $notes > 0) {
            $this->Message(Message::Warn("Allergie o esigenze alimentari segnalate in $notes iscrizioni."));
        }
        return $this->Render(view: 'Event/details', title: 'Dettagli evento', data: [
            'event' => $event,
            'rows' => $rows,
            'totals' => $totals,
            'parishes' => Parish::All($this->DB),
            'csrf' => $this->AccountToken(),
        ]);
    }
}
