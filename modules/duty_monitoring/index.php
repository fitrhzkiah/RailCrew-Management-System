<?php
require_once __DIR__ . '/../../includes/member4-auth.php';
require_once __DIR__ . '/../../includes/crew_scheduling.php';

requireAdmin();

$rules = getDutyRules($pdo);

$today = new DateTime('today');
$weekStart = clone $today;
$weekStart->modify('monday this week');

$weekEnd = clone $weekStart;
$weekEnd->modify('+7 days');

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM staff
    WHERE Employment_Status = 'Active'
");
$totalStaff = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM crew_assignment ca
    INNER JOIN train_run tr ON ca.Train_Run_ID = tr.Train_Run_ID
    WHERE ca.Assignment_Status <> 'Cancelled'
      AND tr.Departure_DateTime >= ?
      AND tr.Departure_DateTime < ?
");
$stmt->execute([
    $weekStart->format('Y-m-d H:i:s'),
    $weekEnd->format('Y-m-d H:i:s')
]);
$weeklyAssignments = (int)$stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT
        s.Staff_ID,
        s.Full_Name,
        ca.Assignment_ID,
        ca.Duty_Position,
        tr.Departure_DateTime,
        tr.Arrival_DateTime
    FROM crew_assignment ca
    INNER JOIN staff s ON ca.Staff_ID = s.Staff_ID
    INNER JOIN train_run tr ON ca.Train_Run_ID = tr.Train_Run_ID
    WHERE ca.Assignment_Status <> 'Cancelled'
    ORDER BY s.Full_Name, tr.Departure_DateTime
");
$records = $stmt->fetchAll();

$staffDays = [];
$staffRecords = [];

foreach ($records as $row) {
    $start = $row['Departure_DateTime'];
    $end = $row['Arrival_DateTime'];

    foreach (splitDutyByDay($start, $end) as $day => $hours) {
        $staffDays[$row['Staff_ID']][$day] =
            ($staffDays[$row['Staff_ID']][$day] ?? 0) + $hours;
    }

    $staffRecords[$row['Staff_ID']][] = $row;
}

$dailyWarnings = [];
$restWarnings = [];

foreach ($staffDays as $staffID => $days) {
    foreach ($days as $day => $hours) {
        if ($hours > (float)$rules['Max_Duty_Hours']) {
            $dailyWarnings[$staffID][$day] = $hours;
        }
    }
}

foreach ($staffRecords as $staffID => $items) {
    for ($i = 1; $i < count($items); $i++) {
        $previousEnd = new DateTime($items[$i - 1]['Arrival_DateTime']);
        $nextStart = new DateTime($items[$i]['Departure_DateTime']);

        if ($nextStart < $previousEnd) {
            continue;
        }

        $rest = (
            $nextStart->getTimestamp() - $previousEnd->getTimestamp()
        ) / 3600;

        if ($rest < (float)$rules['Min_Rest_Hours']) {
            $restWarnings[$staffID][] = [
                'previous' => $items[$i - 1],
                'next' => $items[$i],
                'rest' => $rest
            ];
        }
    }
}

$dailyWarningCount = count($dailyWarnings);
$restWarningCount = count($restWarnings);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Duty Hours & Rest Monitoring | RailCrew</title>
<link rel="stylesheet" href="../../css/member4.css">
<style>
.content{padding:25px}
.heading{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;margin:25px 0}
.card{background:white;padding:20px;border-radius:10px;box-shadow:0 2px 8px #00000010}
.card h2{font-size:28px;margin:8px 0}
.card p{color:#666;margin:0}
.links{display:flex;gap:12px;flex-wrap:wrap;margin:20px 0}
.btn{padding:11px 16px;border-radius:6px;text-decoration:none;display:inline-block}
.primary{background:#1d4ed8;color:white}
.secondary{background:#e5e7eb;color:#111827}
.warning{background:#fee2e2;color:#991b1b;padding:15px;border-radius:8px;margin:15px 0}
.ok{background:#dcfce7;color:#166534;padding:15px;border-radius:8px;margin:15px 0}
</style>
</head>
<body>
<div style="padding: 15px 25px"><a href="../../admin_dashboard.html">← Dashboard</a></div>

<div class="content">
    <div class="heading">
        <div>
            <h1>Duty Hours & Rest Monitoring</h1>
            <p>Monitor staff working hours and rest periods.</p>
        </div>
        <a class="btn primary" href="rules.php">Configure Duty Rules</a>
    </div>

    <div class="cards">
        <div class="card">
            <p>Active Staff</p>
            <h2><?= $totalStaff ?></h2>
        </div>

        <div class="card">
            <p>Assignments This Week</p>
            <h2><?= $weeklyAssignments ?></h2>
        </div>

        <div class="card">
            <p>Staff with Daily Hour Warnings</p>
            <h2><?= $dailyWarningCount ?></h2>
        </div>

        <div class="card">
            <p>Staff with Rest Warnings</p>
            <h2><?= $restWarningCount ?></h2>
        </div>
    </div>

    <h2>Current Scheduling Rules</h2>
    <div class="cards">
        <div class="card">
            <p>Maximum Duty Per Day</p>
            <h2><?= e($rules['Max_Duty_Hours']) ?> hours</h2>
        </div>
        <div class="card">
            <p>Minimum Rest Between Duties</p>
            <h2><?= e($rules['Min_Rest_Hours']) ?> hours</h2>
        </div>
    </div>

    <div class="links">
        <a class="btn primary" href="staff_duties.php">View Staff Duty Records</a>
        <a class="btn secondary" href="../../modules/assignments/index.php">Manage Crew Roster</a>
    </div>

    <?php if ($dailyWarningCount > 0): ?>
        <div class="warning">
            <strong>Daily duty-hour warnings detected.</strong>
            Some staff members have exceeded the configured daily duty-hour limit.
        </div>
    <?php else: ?>
        <div class="ok">
            No daily duty-hour violations were detected in the current assignment records.
        </div>
    <?php endif; ?>

    <?php if ($restWarningCount > 0): ?>
        <div class="warning">
            <strong>Insufficient rest warnings detected.</strong>
            Some staff members have less than the configured rest period between duties.
        </div>
    <?php else: ?>
        <div class="ok">
            No insufficient-rest warnings were detected in the current assignment records.
        </div>
    <?php endif; ?>

    <p>
        <small>
            Note: These monitoring results use scheduled train departure and arrival
            times. Actual attendance times are not yet used in these summary calculations.
        </small>
    </p>
</div>

</body>
</html>