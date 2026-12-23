<?php

namespace Amichiamoci\Models;

use mysqli;

final class DashboardStatistics
{
    /** Groups enrollments by their most severe readiness issue and totals individual issues separately. */
    public static function RegistrationReadiness(mysqli $connection, int $year): array
    {
        $parishes = $connection->execute_query(
            'SELECT `id`, `name`, `enrolled`
             FROM `dashboard_enrollment_counts`
             WHERE `year` = ?
             ORDER BY `enrolled` DESC, `name`, `id`',
            [$year],
        )->fetch_all(MYSQLI_ASSOC);

        $rows = [];
        $counts = [
            'Certificati mancanti' => 0,
            'Tutori mancanti' => 0,
            'Documenti scaduti' => 0,
        ];
        foreach ($parishes as $row) {
            $id = (int)$row['id'];
            $issues = ParticipationIssue::ByParish($connection, $year, $id);
            $missingCertificate = 0;
            $missingGuardian = 0;
            $expiredDocument = 0;
            foreach ($issues as $issue) {
                $counts['Certificati mancanti'] += (int)($issue->Certificate !== null);
                $counts['Tutori mancanti'] += (int)($issue->Guardian !== null);
                $counts['Documenti scaduti'] += (int)($issue->DocumentExpiry !== null);
                if ($issue->Certificate !== null) {
                    ++$missingCertificate;
                } elseif ($issue->Guardian !== null) {
                    ++$missingGuardian;
                } elseif ($issue->DocumentExpiry !== null) {
                    ++$expiredDocument;
                }
            }
            $safe = (int)$row['enrolled'] - $missingCertificate - $missingGuardian - $expiredDocument;
            $rows[] = [
                'label' => $row['name'],
                'url' => "/staff/problems?parish=$id&year=$year",
                'values' => [$safe, $missingCertificate, $missingGuardian, $expiredDocument],
            ];
        }
        return [
            'rows' => $rows,
            'issues' => $counts,
        ];
    }

    /** Counts distinct people through the current year, separating first-time and returning participants. */
    public static function Participation(mysqli $connection, int $currentYear): array
    {
        $result = $connection->execute_query(
            'SELECT `year`, `total`, `first_time`
             FROM `dashboard_participation`
             WHERE `year` <= ?
             ORDER BY `year`',
            [$currentYear],
        );

        $rows = [];
        foreach ($result as $row) {
            $year = (int)$row['year'];
            $total = (int)$row['total'];
            $firstTime = (int)$row['first_time'];
            $rows[] = [
                'label' => $year === $currentYear ? "$year (finora)" : (string)$year,
                'values' => [$total, $firstTime, $total - $firstTime],
            ];
        }
        return $rows;
    }

    /** Counts shirts for participant and staff registrations in size order, with unassigned sizes last. */
    public static function ShirtDemand(mysqli $connection, int $edition): array
    {
        $result = $connection->execute_query(
            'SELECT `size`, `quantity`, `staff`
             FROM `dashboard_shirt_counts`
             WHERE `edition_year` = ?',
            [$edition],
        );

        $counts = array_fill_keys([...ShirtSize::All($connection), 'Da assegnare'], [0, 0]);
        foreach ($result as $row) {
            $size = strtoupper(trim($row['size'] ?? ''));
            $size = array_key_exists($size, $counts) ? $size : 'Da assegnare';
            $counts[$size][(int)$row['staff']] += (int)$row['quantity'];
        }

        $rows = [];
        foreach ($counts as $size => $values) {
            if (array_sum($values) > 0) {
                $rows[] = ['label' => $size, 'values' => $values];
            }
        }
        return $rows;
    }

    /** Groups tournaments by sport for the edition, including tournaments awaiting fixtures. */
    public static function TournamentReadiness(mysqli $connection, int $edition): array
    {
        $result = $connection->execute_query(
            'SELECT
                 `id`,
                 `name`,
                 `sport_id`,
                 `sport_name`,
                 `incomplete`,
                 `scheduled`,
                 `result`
             FROM `dashboard_tournament_readiness`
             WHERE `edition_year` = ?
             ORDER BY `sport_name`, `sport_id`, `incomplete` DESC, `scheduled` DESC, `name`, `id`',
            [$edition],
        );

        $groups = [];
        foreach ($result as $row) {
            $id = (int)$row['id'];
            $sportId = (int)$row['sport_id'];
            $groups[$sportId] ??= [
                'id' => $sportId,
                'name' => $row['sport_name'],
                'rows' => [],
            ];
            $groups[$sportId]['rows'][] = [
                'label' => $row['name'],
                'url' => "/sport/tournament?id=$id",
                'values' => [(int)$row['incomplete'], (int)$row['scheduled'], (int)$row['result']],
            ];
        }

        return array_values($groups);
    }
}
