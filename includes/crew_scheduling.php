<?php

/**
 * Shared functions for Crew Roster and Duty Monitoring.
 * Uses the existing RailCrew database tables.
 */

function getDutyRules(PDO $pdo) {
    $stmt = $pdo->query("
        SELECT *
        FROM duty_rule
        WHERE Rule_Status = 'Active'
        ORDER BY Created_At DESC
        LIMIT 1
    ");

    $rules = $stmt->fetch();

    if (!$rules) {
        return [
            'Max_Duty_Hours' => 8,
            'Min_Rest_Hours' => 12
        ];
    }

    return $rules;
}

/**
 * Split a duty interval into calendar-day portions.
 * This is important for overnight train runs.
 */
function splitDutyByDay($start, $end) {
    $startTime = new DateTime($start);
    $endTime = new DateTime($end);

    $dailyHours = [];

    while ($startTime < $endTime) {
        $day = $startTime->format('Y-m-d');

        $nextDay = clone $startTime;
        $nextDay->setTime(0, 0, 0);
        $nextDay->modify('+1 day');

        $periodEnd = ($endTime < $nextDay) ? $endTime : $nextDay;

        $seconds = $periodEnd->getTimestamp()
            - $startTime->getTimestamp();

        $dailyHours[$day] = ($dailyHours[$day] ?? 0)
            + ($seconds / 3600);

        $startTime = clone $periodEnd;
    }

    return $dailyHours;
}

/**
 * Find scheduling conflicts for a staff member.
 *
 * Checks:
 * - Overlapping assignments
 * - Minimum rest period
 * - Approved leave
 * - Maximum daily duty hours
 */
function checkCrewSchedule(
    PDO $pdo,
    $staffID,
    $trainRunID,
    $excludeAssignmentID = null
) {
    $errors = [];
    $warnings = [];

    $rules = getDutyRules($pdo);

    $stmt = $pdo->prepare("
        SELECT
            Train_Run_ID,
            Departure_DateTime,
            Arrival_DateTime,
            Run_Status
        FROM train_run
        WHERE Train_Run_ID = ?
        LIMIT 1
    ");
    $stmt->execute([$trainRunID]);
    $newRun = $stmt->fetch();

    if (!$newRun) {
        return ['errors' => ['Selected train run does not exist.'], 'warnings' => []];
    }

    $newStart = new DateTime($newRun['Departure_DateTime']);
    $newEnd = new DateTime($newRun['Arrival_DateTime']);

    if ($newEnd <= $newStart) {
        return ['errors' => ['Train arrival must be later than departure.'], 'warnings' => []];
    }

    // Check whether staff is active.
    $stmt = $pdo->prepare("
        SELECT Employment_Status
        FROM staff
        WHERE Staff_ID = ?
    ");
    $stmt->execute([$staffID]);
    $staff = $stmt->fetch();

    if (!$staff || $staff['Employment_Status'] !== 'Active') {
        $errors[] = 'The selected staff member is not active.';
    }

    // Check approved leave overlapping the train run.
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM leave_application
        WHERE Staff_ID = ?
          AND Application_Status = 'Approved'
          AND Start_Date <= ?
          AND End_Date >= ?
    ");
    $stmt->execute([
        $staffID,
        $newEnd->format('Y-m-d'),
        $newStart->format('Y-m-d')
    ]);

    if ((int)$stmt->fetchColumn() > 0) {
        $errors[] = 'This staff member has approved leave during the selected train run.';
    }

    // Get other assignments and their train-run times.
    $sql = "
        SELECT
            ca.Assignment_ID,
            ca.Train_Run_ID,
            ca.Assignment_Status,
            tr.Departure_DateTime,
            tr.Arrival_DateTime
        FROM crew_assignment ca
        INNER JOIN train_run tr
            ON ca.Train_Run_ID = tr.Train_Run_ID
        WHERE ca.Staff_ID = ?
          AND ca.Assignment_Status <> 'Cancelled'
    ";

    $params = [$staffID];

    if ($excludeAssignmentID !== null) {
        $sql .= " AND ca.Assignment_ID <> ?";
        $params[] = $excludeAssignmentID;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $dailyHours = splitDutyByDay(
        $newStart->format('Y-m-d H:i:s'),
        $newEnd->format('Y-m-d H:i:s')
    );

    foreach ($stmt->fetchAll() as $existing) {
        $oldStart = new DateTime($existing['Departure_DateTime']);
        $oldEnd = new DateTime($existing['Arrival_DateTime']);

        // Check overlapping times.
        if ($newStart < $oldEnd && $newEnd > $oldStart) {
            $errors[] = 'This staff member already has an overlapping train assignment.';
            continue;
        }

        // Check rest period between consecutive duties.
        if ($newStart >= $oldEnd) {
            $restHours = ($newStart->getTimestamp() - $oldEnd->getTimestamp()) / 3600;
        } elseif ($oldStart >= $newEnd) {
            $restHours = ($oldStart->getTimestamp() - $newEnd->getTimestamp()) / 3600;
        } else {
            continue;
        }

        if ($restHours < (float)$rules['Min_Rest_Hours']) {
            $errors[] = 'Insufficient rest period. Required: '
                . $rules['Min_Rest_Hours']
                . ' hours. Available: '
                . round($restHours, 2)
                . ' hours.';
        }

        // Include the existing duty in daily totals.
        foreach (
            splitDutyByDay(
                $oldStart->format('Y-m-d H:i:s'),
                $oldEnd->format('Y-m-d H:i:s')
            ) as $day => $hours
        ) {
            $dailyHours[$day] = ($dailyHours[$day] ?? 0) + $hours;
        }
    }

    foreach ($dailyHours as $day => $hours) {
        if ($hours > (float)$rules['Max_Duty_Hours']) {
            $errors[] = 'Maximum daily duty hours exceeded on '
                . $day
                . '. Total: '
                . round($hours, 2)
                . ' hours; limit: '
                . $rules['Max_Duty_Hours']
                . ' hours.';
        }
    }

    return [
        'errors' => array_unique($errors),
        'warnings' => $warnings
    ];
}

/**
 * Generate a unique ID for VARCHAR primary keys.
 */
function generateUniqueCrewID(PDO $pdo, $table, $column, $prefix) {
    $allowedTables = [
        'crew_assignment' => 'Assignment_ID'
    ];

    if (
        !isset($allowedTables[$table]) ||
        $allowedTables[$table] !== $column
    ) {
        throw new InvalidArgumentException('Invalid ID table or column.');
    }

    do {
        $id = $prefix . strtoupper(bin2hex(random_bytes(3)));

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM `$table` WHERE `$column` = ?"
        );
        $stmt->execute([$id]);

    } while ((int)$stmt->fetchColumn() > 0);

    return $id;
}

?>