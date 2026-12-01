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
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="../../css/style.css?v=staff-reference-3">
<link rel="stylesheet" href="../../css/dashboard.css">
<link rel="stylesheet" href="../../css/member4.css?v=staff-reference-3">

</head>
<body class="member4">
<?php $member4Section = 'duty_monitoring'; $member4Profile = currentUser($conn); ?>
<div class="main-container">
<?php require __DIR__ . '/../../includes/member4-sidebar.php'; ?>
<main class="main-content">
<div class="navbar"><h2>Duty Hours &amp; Rest</h2><div class="admin-profile"><i class="fa-solid fa-circle-user"></i><span><?= e($member4Profile['Full_Name'] ?? 'Admin') ?></span></div></div>



<div class="content monitoring-content">
    <div class="heading">
        <div>
            <h1>Duty Hours & Rest Monitoring</h1>
            <p>Monitor staff working hours and rest periods.</p>
        </div>
        <a class="btn primary" href="rules.php">Configure Duty Rules</a>
    </div>

    <div class="dashboard-cards">
        <div class="dashboard-card"><div class="card-top"><p>Active Staff</p><div class="card-icon"><i class="fa-solid fa-users"></i></div></div>
            <h2><?= $totalStaff ?></h2>
        </div>

        <div class="dashboard-card"><div class="card-top"><p>Assignments This Week</p><div class="card-icon"><i class="fa-solid fa-clipboard-list"></i></div></div>
            <h2><?= $weeklyAssignments ?></h2>
        </div>

        <div class="dashboard-card"><div class="card-top"><p>Staff with Daily Hour Warnings</p><div class="card-icon"><i class="fa-solid fa-triangle-exclamation"></i></div></div>
            <h2><?= $dailyWarningCount ?></h2>
        </div>

        <div class="dashboard-card"><div class="card-top"><p>Staff with Rest Warnings</p><div class="card-icon"><i class="fa-solid fa-clock"></i></div></div>
            <h2><?= $restWarningCount ?></h2>
        </div>
    </div>

    <h2>Current Scheduling Rules</h2>
    <div class="dashboard-cards rules-cards">
        <div class="dashboard-card"><div class="card-top"><p>Maximum Duty Per Day</p><div class="card-icon"><i class="fa-solid fa-hourglass-half"></i></div></div>
            <h2><?= e($rules['Max_Duty_Hours']) ?> hours</h2>
        </div>
        <div class="dashboard-card"><div class="card-top"><p>Minimum Rest Between Duties</p><div class="card-icon"><i class="fa-solid fa-bed"></i></div></div>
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

</main>
</div>
</body>
</html>