<?php
require_once __DIR__ . '/../../includes/member4-auth.php';
require_once __DIR__ . '/../../includes/crew_scheduling.php';

requireAdmin();

$id = trim($_GET['id'] ?? '');

if ($id === '') {
    redirect('staff_duties.php');
}

$sql = "
    SELECT
        ca.Assignment_ID,
        ca.Staff_ID,
        ca.Duty_Position,
        ca.Assignment_Status,
        ca.Assignment_Date,
        s.Full_Name,
        s.Job_Position,
        t.Train_Number,
        r.Origin_Station,
        r.Destination_Station,
        tr.Departure_DateTime,
        tr.Arrival_DateTime
    FROM crew_assignment ca
    INNER JOIN staff s ON ca.Staff_ID = s.Staff_ID
    INNER JOIN train_run tr ON ca.Train_Run_ID = tr.Train_Run_ID
    INNER JOIN train t ON tr.Train_ID = t.Train_ID
    INNER JOIN route r ON tr.Route_ID = r.Route_ID
    WHERE ca.Assignment_ID = ?
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$assignment = $stmt->fetch();

if (!$assignment) {
    redirect('staff_duties.php');
}

$rules = getDutyRules($pdo);

$stmt = $pdo->prepare("
    SELECT
        ca.Assignment_ID,
        ca.Duty_Position,
        ca.Assignment_Status,
        t.Train_Number,
        r.Origin_Station,
        r.Destination_Station,
        tr.Departure_DateTime,
        tr.Arrival_DateTime
    FROM crew_assignment ca
    INNER JOIN train_run tr ON ca.Train_Run_ID = tr.Train_Run_ID
    INNER JOIN train t ON tr.Train_ID = t.Train_ID
    INNER JOIN route r ON tr.Route_ID = r.Route_ID
    WHERE ca.Staff_ID = ?
      AND ca.Assignment_Status <> 'Cancelled'
      AND tr.Departure_DateTime < ?
    ORDER BY tr.Departure_DateTime DESC
    LIMIT 1
");
$stmt->execute([
    $assignment['Staff_ID'],
    $assignment['Departure_DateTime']
]);
$previousDuty = $stmt->fetch();

$stmt = $pdo->prepare("
    SELECT
        ca.Assignment_ID,
        ca.Duty_Position,
        ca.Assignment_Status,
        t.Train_Number,
        r.Origin_Station,
        r.Destination_Station,
        tr.Departure_DateTime,
        tr.Arrival_DateTime
    FROM crew_assignment ca
    INNER JOIN train_run tr ON ca.Train_Run_ID = tr.Train_Run_ID
    INNER JOIN train t ON tr.Train_ID = t.Train_ID
    INNER JOIN route r ON tr.Route_ID = r.Route_ID
    WHERE ca.Staff_ID = ?
      AND ca.Assignment_Status <> 'Cancelled'
      AND tr.Departure_DateTime > ?
    ORDER BY tr.Departure_DateTime ASC
    LIMIT 1
");
$stmt->execute([
    $assignment['Staff_ID'],
    $assignment['Departure_DateTime']
]);
$nextDuty = $stmt->fetch();

$start = new DateTime($assignment['Departure_DateTime']);
$end = new DateTime($assignment['Arrival_DateTime']);

$dutyHours = ($end->getTimestamp() - $start->getTimestamp()) / 3600;

$previousRest = null;
$nextRest = null;

if ($previousDuty) {
    $previousEnd = new DateTime($previousDuty['Arrival_DateTime']);
    $previousRest = ($start->getTimestamp() - $previousEnd->getTimestamp()) / 3600;
}

if ($nextDuty) {
    $nextStart = new DateTime($nextDuty['Departure_DateTime']);
    $nextRest = ($nextStart->getTimestamp() - $end->getTimestamp()) / 3600;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Duty Details | RailCrew</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="../../css/style.css?v=staff-reference-3">
<link rel="stylesheet" href="../../css/member4.css?v=staff-reference-3">

</head>
<body class="member4">
<?php $member4Section = 'duty_monitoring'; $member4Profile = currentUser($conn); ?>
<div class="main-container">
<?php require __DIR__ . '/../../includes/member4-sidebar.php'; ?>
<main class="main-content">
<div class="navbar"><h2>Duty Details</h2><div class="admin-profile"><i class="fa-solid fa-circle-user"></i><span><?= e($member4Profile['Full_Name'] ?? 'Admin') ?></span></div></div>


<div class="container">
    <h1>Duty Details</h1>
    <p>Assignment ID: <strong><?= e($assignment['Assignment_ID']) ?></strong></p>

    <div class="panel">
        <h2>Staff and Train Information</h2>

        <div class="detail-grid">
            <div class="detail">
                <small>Staff Member</small>
                <strong><?= e($assignment['Full_Name']) ?></strong>
            </div>

            <div class="detail">
                <small>Staff ID</small>
                <strong><?= e($assignment['Staff_ID']) ?></strong>
            </div>

            <div class="detail">
                <small>Train Number</small>
                <strong><?= e($assignment['Train_Number']) ?></strong>
            </div>

            <div class="detail">
                <small>Duty Position</small>
                <strong><?= e($assignment['Duty_Position']) ?></strong>
            </div>

            <div class="detail">
                <small>Route</small>
                <strong>
                    <?= e($assignment['Origin_Station']) ?>
                    to
                    <?= e($assignment['Destination_Station']) ?>
                </strong>
            </div>

            <div class="detail">
                <small>Assignment Status</small>
                <strong><?= e($assignment['Assignment_Status']) ?></strong>
            </div>

            <div class="detail">
                <small>Duty Start</small>
                <strong><?= e(date('d M Y h:i A', strtotime($assignment['Departure_DateTime']))) ?></strong>
            </div>

            <div class="detail">
                <small>Duty End</small>
                <strong><?= e(date('d M Y h:i A', strtotime($assignment['Arrival_DateTime']))) ?></strong>
            </div>

            <div class="detail">
                <small>Duty Duration</small>
                <strong><?= number_format($dutyHours, 2) ?> hours</strong>
            </div>
        </div>
    </div>

    <div class="panel">
        <h2>Previous Duty</h2>

        <?php if ($previousDuty): ?>
            <p>
                <?= e($previousDuty['Train_Number']) ?>:
                <?= e($previousDuty['Origin_Station']) ?>
                to
                <?= e($previousDuty['Destination_Station']) ?>
            </p>
            <p>
                Ended:
                <?= e(date('d M Y h:i A', strtotime($previousDuty['Arrival_DateTime']))) ?>
            </p>
            <p>
                Rest before this duty:
                <strong><?= number_format($previousRest, 2) ?> hours</strong>
            </p>

            <?php if ($previousRest < (float)$rules['Min_Rest_Hours']): ?>
                <div class="warning">Warning: Insufficient rest before this duty.</div>
            <?php else: ?>
                <div class="good">Rest requirement satisfied.</div>
            <?php endif; ?>
        <?php else: ?>
            <p>No previous duty was found.</p>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>Upcoming Duty</h2>

        <?php if ($nextDuty): ?>
            <p>
                <?= e($nextDuty['Train_Number']) ?>:
                <?= e($nextDuty['Origin_Station']) ?>
                to
                <?= e($nextDuty['Destination_Station']) ?>
            </p>
            <p>
                Starts:
                <?= e(date('d M Y h:i A', strtotime($nextDuty['Departure_DateTime']))) ?>
            </p>
            <p>
                Rest after this duty:
                <strong><?= number_format($nextRest, 2) ?> hours</strong>
            </p>

            <?php if ($nextRest < (float)$rules['Min_Rest_Hours']): ?>
                <div class="warning">Warning: Insufficient rest before the next duty.</div>
            <?php else: ?>
                <div class="good">Rest requirement satisfied.</div>
            <?php endif; ?>
        <?php else: ?>
            <p>No upcoming duty was found.</p>
        <?php endif; ?>
    </div>

    <a href="staff_duties.php">Back to Staff Duty Records</a>
</div>

</main>
</div>
</body>
</html>