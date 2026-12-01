<?php
require_once __DIR__ . '/../../includes/member4-auth.php';
require_once __DIR__ . '/../../includes/crew_scheduling.php';

requireAdmin();

$id = trim($_GET['id'] ?? '');

if ($id === '') {
    redirect('index.php?error=' . urlencode('Assignment ID is missing.'));
}

$stmt = $pdo->prepare("
    SELECT *
    FROM crew_assignment
    WHERE Assignment_ID = ?
");
$stmt->execute([$id]);
$assignment = $stmt->fetch();

if (!$assignment) {
    redirect('index.php?error=' . urlencode('Assignment not found.'));
}

$errors = [];

$staffStmt = $pdo->query("
    SELECT Staff_ID, Full_Name, Job_Position
    FROM staff
    WHERE Employment_Status = 'Active'
    ORDER BY Full_Name
");
$staffList = $staffStmt->fetchAll();

$runStmt = $pdo->query("
    SELECT
        tr.Train_Run_ID,
        tr.Departure_DateTime,
        tr.Arrival_DateTime,
        tr.Run_Status,
        t.Train_Number,
        r.Origin_Station,
        r.Destination_Station
    FROM train_run tr
    INNER JOIN train t ON tr.Train_ID = t.Train_ID
    INNER JOIN route r ON tr.Route_ID = r.Route_ID
    WHERE tr.Run_Status NOT IN ('Cancelled', 'Completed')
       OR tr.Train_Run_ID = " . $pdo->quote($assignment['Train_Run_ID']) . "
    ORDER BY tr.Departure_DateTime
");
$trainRuns = $runStmt->fetchAll();

$positions = [
    'Train Driver',
    'Assistant Driver',
    'Train Conductor',
    'Train Attendant'
];

$statuses = [
    'Assigned',
    'Confirmed',
    'Completed',
    'Cancelled'
];

$staffID = $assignment['Staff_ID'];
$runID = $assignment['Train_Run_ID'];
$position = $assignment['Duty_Position'];
$date = $assignment['Assignment_Date'];
$status = $assignment['Assignment_Status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $staffID = trim($_POST['staff_id'] ?? '');
    $runID = trim($_POST['train_run_id'] ?? '');
    $position = trim($_POST['duty_position'] ?? '');
    $date = trim($_POST['assignment_date'] ?? '');
    $status = trim($_POST['assignment_status'] ?? '');

    if ($staffID === '' || $runID === '' || $position === '' || $date === '') {
        $errors[] = 'Please complete all required fields.';
    }

    if (!in_array($position, $positions, true)) {
        $errors[] = 'Invalid duty position.';
    }

    if (!in_array($status, $statuses, true)) {
        $errors[] = 'Invalid assignment status.';
    }

    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

    if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
        $errors[] = 'Please enter a valid assignment date.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM train_run
            WHERE Train_Run_ID = ?
              AND DATE(Departure_DateTime) = ?
              AND Run_Status NOT IN ('Cancelled', 'Completed')
        ");
        $stmt->execute([$runID, $date]);

        // Permit the original run if it has since been completed.
        $validRun = (int)$stmt->fetchColumn() > 0;

        if (!$validRun && $runID === $assignment['Train_Run_ID']
            && $date === $assignment['Assignment_Date']) {
            $validRun = true;
        }

        if (!$validRun) {
            $errors[] = 'The selected train run is unavailable or its date does not match.';
        }
    }

    if (!$errors && $status !== 'Cancelled') {
        $check = checkCrewSchedule(
            $pdo,
            $staffID,
            $runID,
            $id
        );

        $errors = array_merge($errors, $check['errors']);
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare("
                UPDATE crew_assignment
                SET
                    Staff_ID = ?,
                    Train_Run_ID = ?,
                    Duty_Position = ?,
                    Assignment_Date = ?,
                    Assignment_Status = ?
                WHERE Assignment_ID = ?
            ");

            $stmt->execute([
                $staffID,
                $runID,
                $position,
                $date,
                $status,
                $id
            ]);

            redirect('index.php?success=' . urlencode('Assignment updated successfully.'));

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Unable to update the assignment.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Crew Assignment | RailCrew</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="../../css/style.css?v=staff-reference-3">
<link rel="stylesheet" href="../../css/member4.css?v=staff-reference-3">

</head>
<body class="member4">
<?php $member4Section = 'assignments'; $member4Profile = currentUser($conn); ?>
<div class="main-container">
<?php require __DIR__ . '/../../includes/member4-sidebar.php'; ?>
<main class="main-content">
<div class="navbar"><h2>Edit Crew Assignment</h2><div class="admin-profile"><i class="fa-solid fa-circle-user"></i><span><?= e($member4Profile['Full_Name'] ?? 'Admin') ?></span></div></div>


<div class="form-container">
    <h1>Edit Crew Assignment</h1>
    <p>Assignment ID: <strong><?= e($id) ?></strong></p>

    <?php if ($errors): ?>
        <div class="error-box">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" class="member4-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <div class="form-group">
            <label id="staff-label" for="staff-select">Staff Member *</label>
            <select id="staff-select" name="staff_id" required>
                <option value="">Select staff member</option>
                <?php foreach ($staffList as $staff): ?>
                    <option value="<?= e($staff['Staff_ID']) ?>"
                        <?= $staffID === $staff['Staff_ID'] ? 'selected' : '' ?>>
                        <?= e($staff['Full_Name']) ?>
                        — <?= e($staff['Job_Position']) ?>
                        (<?= e($staff['Staff_ID']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Train Run</label>
            <select name="train_run_id" required>
                <?php foreach ($trainRuns as $run): ?>
                    <option value="<?= e($run['Train_Run_ID']) ?>"
                        <?= $runID === $run['Train_Run_ID'] ? 'selected' : '' ?>>
                        <?= e($run['Train_Number']) ?>
                        |
                        <?= e($run['Origin_Station']) ?>
                        to
                        <?= e($run['Destination_Station']) ?>
                        |
                        <?= e(date('d M Y h:i A', strtotime($run['Departure_DateTime']))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Duty Position</label>
            <select name="duty_position" required>
                <?php foreach ($positions as $item): ?>
                    <option value="<?= e($item) ?>"
                        <?= $position === $item ? 'selected' : '' ?>>
                        <?= e($item) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Assignment Date</label>
            <input type="date" name="assignment_date"
                   value="<?= e($date) ?>" required>
        </div>

        <div class="form-group">
            <label>Assignment Status</label>
            <select name="assignment_status" required>
                <?php foreach ($statuses as $item): ?>
                    <option value="<?= e($item) ?>"
                        <?= $status === $item ? 'selected' : '' ?>>
                        <?= e($item) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-actions"><button type="submit" class="btn btn-primary">Update Assignment</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a></div>
    </form>
</div>

</main>
</div>
<script src="../../js/member4-staff-search.js?v=1"></script>
</body>
</html>