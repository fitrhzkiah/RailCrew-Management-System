<?php
require_once __DIR__ . '/../../includes/member4-auth.php';
require_once __DIR__ . '/../../includes/crew_scheduling.php';

requireAdmin();

$rules = getDutyRules($pdo);

$staffID = trim($_GET['staff_id'] ?? '');
$from = trim($_GET['from'] ?? date('Y-m-d', strtotime('monday this week')));
$to = trim($_GET['to'] ?? date('Y-m-d', strtotime('sunday this week')));

$staffList = $pdo->query("
    SELECT Staff_ID, Full_Name
    FROM staff
    ORDER BY Full_Name
")->fetchAll();

$fromDate = DateTime::createFromFormat('!Y-m-d', $from);
$toDate = DateTime::createFromFormat('!Y-m-d', $to);

$validDates = $fromDate && $toDate
    && $fromDate->format('Y-m-d') === $from
    && $toDate->format('Y-m-d') === $to
    && $fromDate <= $toDate;

$records = [];
$dailyTotals = [];
$weeklyTotals = [];
$restWarnings = [];

if ($validDates) {
    $sql = "
        SELECT
            ca.Assignment_ID,
            ca.Staff_ID,
            ca.Duty_Position,
            ca.Assignment_Status,
            ca.Assignment_Date,
            s.Full_Name,
            t.Train_Number,
            r.Origin_Station,
            r.Destination_Station,

            CASE
                WHEN att.Actual_Start IS NOT NULL
                 AND att.Actual_End IS NOT NULL
                 AND att.Actual_End > att.Actual_Start
                THEN att.Actual_Start
                ELSE tr.Departure_DateTime
            END AS Duty_Start,

            CASE
                WHEN att.Actual_Start IS NOT NULL
                 AND att.Actual_End IS NOT NULL
                 AND att.Actual_End > att.Actual_Start
                THEN att.Actual_End
                ELSE tr.Arrival_DateTime
            END AS Duty_End

        FROM crew_assignment ca
        INNER JOIN staff s ON ca.Staff_ID = s.Staff_ID
        INNER JOIN train_run tr ON ca.Train_Run_ID = tr.Train_Run_ID
        INNER JOIN train t ON tr.Train_ID = t.Train_ID
        INNER JOIN route r ON tr.Route_ID = r.Route_ID

        LEFT JOIN (
            SELECT
                Assignment_ID,
                MIN(Sign_In_Time) AS Actual_Start,
                MAX(Sign_Off_Time) AS Actual_End
            FROM attendance
            GROUP BY Assignment_ID
        ) att ON ca.Assignment_ID = att.Assignment_ID

        WHERE ca.Assignment_Status <> 'Cancelled'
    ";

    $params = [];

    if ($staffID !== '') {
        $sql .= " AND ca.Staff_ID = ?";
        $params[] = $staffID;
    }

    $sql .= " ORDER BY s.Full_Name, tr.Departure_DateTime";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $allRecords = $stmt->fetchAll();

    $previousByStaff = [];

    foreach ($allRecords as $row) {
        $start = new DateTime($row['Duty_Start']);
        $end = new DateTime($row['Duty_End']);

        if ($end <= $start) {
            continue;
        }

        $row['Duty_Hours'] = (
            $end->getTimestamp() - $start->getTimestamp()
        ) / 3600;

        $row['Rest_Hours'] = null;
        $row['Warnings'] = [];

        $id = $row['Staff_ID'];

        // Calculate rest between consecutive duties.
        if (isset($previousByStaff[$id])) {
            $previousEnd = new DateTime(
                $previousByStaff[$id]['Duty_End']
            );

            $rest = (
                $start->getTimestamp() - $previousEnd->getTimestamp()
            ) / 3600;

            $row['Rest_Hours'] = $rest;

            if ($rest < (float)$rules['Min_Rest_Hours']) {
                $row['Warnings'][] = 'Insufficient rest';
            }
        }

        $previousByStaff[$id] = $row;

        // Calculate daily hours, including overnight duties.
        foreach (
            splitDutyByDay(
                $row['Duty_Start'],
                $row['Duty_End']
            ) as $day => $hours
        ) {
            $dailyTotals[$id][$day] =
                ($dailyTotals[$id][$day] ?? 0) + $hours;

            $weekStart = new DateTime($day);
            $weekStart->modify('monday this week');
            $weekKey = $weekStart->format('Y-m-d');

            $weeklyTotals[$id][$weekKey] =
                ($weeklyTotals[$id][$weekKey] ?? 0) + $hours;
        }

        // Keep records that overlap the selected date range.
        $rangeStart = new DateTime($from . ' 00:00:00');
        $rangeEnd = new DateTime($to . ' 23:59:59');

        if ($end >= $rangeStart && $start <= $rangeEnd) {
            $records[] = $row;
        }
    }

    // Add daily and weekly totals and limit warnings.
    foreach ($records as &$row) {
        $id = $row['Staff_ID'];
        $startDay = $row['Duty_Start'];
        $endDay = $row['Duty_End'];

        $row['Daily_Total'] = 0;
        $row['Weekly_Total'] = 0;

        $weekStart = new DateTime($startDay);
        $weekStart->modify('monday this week');
        $weekKey = $weekStart->format('Y-m-d');

        foreach (
            splitDutyByDay($startDay, $endDay) as $day => $hours
        ) {
            if (($dailyTotals[$id][$day] ?? 0) > (float)$rules['Max_Duty_Hours']) {
                $row['Warnings'][] = 'Daily duty limit exceeded';
            }

            if ($day === (new DateTime($startDay))->format('Y-m-d')) {
                $row['Daily_Total'] = $dailyTotals[$id][$day] ?? 0;
            }
        }

        $row['Weekly_Total'] = $weeklyTotals[$id][$weekKey] ?? 0;

        $row['Warnings'] = array_unique($row['Warnings']);
    }
    unset($row);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Duty Records | RailCrew</title>
<link rel="stylesheet" href="../../css/member4.css">
<style>
.content{padding:25px}
.filters{display:flex;gap:12px;flex-wrap:wrap;margin:20px 0;background:white;padding:18px;border-radius:10px}
.filters label{display:flex;flex-direction:column;gap:6px}
.filters input,.filters select{padding:10px;border:1px solid #ccc;border-radius:6px}
.btn{padding:10px 15px;border:0;border-radius:6px;text-decoration:none;display:inline-block;cursor:pointer}
.primary{background:#1d4ed8;color:white}
.secondary{background:#e5e7eb;color:#111827}
.table-wrap{overflow-x:auto;background:white;padding:10px;border-radius:10px}
table{width:100%;min-width:1100px;border-collapse:collapse}
th,td{padding:12px;border-bottom:1px solid #eee;text-align:left;font-size:13px}
th{background:#f3f4f6}
.warning{color:#b91c1c;font-weight:600}
.good{color:#15803d}
.invalid{background:#fee2e2;color:#991b1b;padding:12px;border-radius:6px}
</style>
</head>
<body>

<div class="content">
    <h1>Staff Duty Records</h1>
    <p>Review duty schedules, working hours and rest periods.</p>

    <form method="GET" class="filters">
        <label>
            Staff Member
            <select name="staff_id">
                <option value="">All Staff</option>
                <?php foreach ($staffList as $staff): ?>
                    <option value="<?= e($staff['Staff_ID']) ?>"
                        <?= $staffID === $staff['Staff_ID'] ? 'selected' : '' ?>>
                        <?= e($staff['Full_Name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            From Date
            <input type="date" name="from" value="<?= e($from) ?>" required>
        </label>

        <label>
            To Date
            <input type="date" name="to" value="<?= e($to) ?>" required>
        </label>

        <div style="align-self:end">
            <button class="btn primary" type="submit">Apply Filter</button>
            <a class="btn secondary" href="staff_duties.php">Reset</a>
        </div>
    </form>

    <?php if (!$validDates): ?>
        <div class="invalid">Please select a valid date range. The start date must not be after the end date.</div>
    <?php else: ?>

        <p>
            Current limits:
            <strong><?= e($rules['Max_Duty_Hours']) ?> hours per day</strong>
            and
            <strong><?= e($rules['Min_Rest_Hours']) ?> hours minimum rest</strong>.
        </p>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Staff</th>
                        <th>Train</th>
                        <th>Route</th>
                        <th>Duty Position</th>
                        <th>Duty Start</th>
                        <th>Duty End</th>
                        <th>Duty Hours</th>
                        <th>Rest Before</th>
                        <th>Weekly Total</th>
                        <th>Warnings</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$records): ?>
                    <tr><td colspan="11">No duty records found for this filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($records as $row): ?>
                        <tr>
                            <td>
                                <?= e($row['Full_Name']) ?><br>
                                <small><?= e($row['Staff_ID']) ?></small>
                            </td>
                            <td><?= e($row['Train_Number']) ?></td>
                            <td>
                                <?= e($row['Origin_Station']) ?>
                                to
                                <?= e($row['Destination_Station']) ?>
                            </td>
                            <td><?= e($row['Duty_Position']) ?></td>
                            <td><?= e(date('d M Y h:i A', strtotime($row['Duty_Start']))) ?></td>
                            <td><?= e(date('d M Y h:i A', strtotime($row['Duty_End']))) ?></td>
                            <td><?= number_format($row['Duty_Hours'], 2) ?> h</td>
                            <td>
                                <?= $row['Rest_Hours'] === null
                                    ? 'N/A'
                                    : number_format($row['Rest_Hours'], 2) . ' h' ?>
                            </td>
                            <td><?= number_format($row['Weekly_Total'], 2) ?> h</td>
                            <td>
                                <?php if ($row['Warnings']): ?>
                                    <span class="warning">
                                        <?= e(implode(', ', $row['Warnings'])) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="good">No warning</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="duty_details.php?id=<?= urlencode($row['Assignment_ID']) ?>">
                                    View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <p style="margin-top:20px">
        <a href="index.php">Back to Monitoring Dashboard</a>
    </p>
</div>

</body>
</html>