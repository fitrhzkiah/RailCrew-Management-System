<?php
require_once __DIR__ . '/../../includes/member4-auth.php';
require_once __DIR__ . '/../../includes/crew_scheduling.php';

requireAdmin();

$errors = [];

$staffStmt = $pdo->query("
    SELECT Staff_ID, Full_Name, Job_Position, Department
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

$selectedStaff = '';
$selectedRun = '';
$selectedPosition = '';
$selectedDate = '';
$selectedStatus = 'Assigned';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $selectedStaff = trim($_POST['staff_id'] ?? '');
    $selectedRun = trim($_POST['train_run_id'] ?? '');
    $selectedPosition = trim($_POST['duty_position'] ?? '');
    $selectedDate = trim($_POST['assignment_date'] ?? '');
    $selectedStatus = trim($_POST['assignment_status'] ?? 'Assigned');

    if ($selectedStaff === '' || $selectedRun === '' ||
        $selectedPosition === '' || $selectedDate === '') {
        $errors[] = 'Please complete all required fields.';
    }

    if (!in_array($selectedPosition, $positions, true)) {
        $errors[] = 'Invalid duty position selected.';
    }

    if (!in_array($selectedStatus, $statuses, true)) {
        $errors[] = 'Invalid assignment status selected.';
    }

    $dateObject = DateTime::createFromFormat('!Y-m-d', $selectedDate);

    if (!$dateObject || $dateObject->format('Y-m-d') !== $selectedDate) {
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
        $stmt->execute([$selectedRun, $selectedDate]);

        if ((int)$stmt->fetchColumn() === 0) {
            $errors[] = 'The selected train run is unavailable or its departure date does not match the assignment date.';
        }
    }

    // Only active roster assignments need to pass scheduling checks.
    if (!$errors && $selectedStatus !== 'Cancelled') {
        $check = checkCrewSchedule(
            $pdo,
            $selectedStaff,
            $selectedRun
        );

        $errors = array_merge($errors, $check['errors']);
    }

    if (!$errors) {
        try {
            $assignmentID = generateUniqueCrewID(
                $pdo,
                'crew_assignment',
                'Assignment_ID',
                'AS-'
            );

            $stmt = $pdo->prepare("
                INSERT INTO crew_assignment (
                    Assignment_ID,
                    Train_Run_ID,
                    Staff_ID,
                    Duty_Position,
                    Assignment_Date,
                    Assignment_Status
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $assignmentID,
                $selectedRun,
                $selectedStaff,
                $selectedPosition,
                $selectedDate,
                $selectedStatus
            ]);

            redirect('index.php?success=' . urlencode('Crew assignment created successfully.'));

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Unable to save the assignment. Please check the database and try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Crew Assignment | RailCrew</title>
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
<div class="navbar"><h2>Create Crew Assignment</h2><div class="admin-profile"><i class="fa-solid fa-circle-user"></i><span><?= e($member4Profile['Full_Name'] ?? 'Admin') ?></span></div></div>


<div class="form-container">
    <h1>Create Crew Assignment</h1>
    <p>Assign a staff member to a scheduled train run.</p>

    <?php if ($errors): ?>
        <div class="error-box">
            <strong>Please correct the following:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!$staffList): ?>
        <div class="error-box">There are no active staff members. Add active staff first.</div>
    <?php endif; ?>

    <?php if (!$trainRuns): ?>
        <div class="error-box">There are no available train runs. Add a train and route, then create a train run first.</div>
    <?php endif; ?>

    <form method="POST" class="member4-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <div class="form-group">
            <label id="staff-label" for="staff-select">Staff Member *</label>
            <select id="staff-select" name="staff_id" required>
                <option value="">Select staff member</option>
                <?php foreach ($staffList as $staff): ?>
                    <option value="<?= e($staff['Staff_ID']) ?>"
                        <?= $selectedStaff === $staff['Staff_ID'] ? 'selected' : '' ?>>
                        <?= e($staff['Full_Name']) ?>
                        — <?= e($staff['Job_Position']) ?>
                        (<?= e($staff['Staff_ID']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Train Run *</label>
            <select name="train_run_id" required>
                <option value="">Select train run</option>
                <?php foreach ($trainRuns as $run): ?>
                    <option value="<?= e($run['Train_Run_ID']) ?>"
                        <?= $selectedRun === $run['Train_Run_ID'] ? 'selected' : '' ?>>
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
            <label>Duty Position *</label>
            <select name="duty_position" required>
                <option value="">Select duty position</option>
                <?php foreach ($positions as $position): ?>
                    <option value="<?= e($position) ?>"
                        <?= $selectedPosition === $position ? 'selected' : '' ?>>
                        <?= e($position) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="help">The selected duty position is stored with the assignment.</p>
        </div>

        <div class="form-group">
            <label>Assignment Date *</label>
            <input type="date" name="assignment_date"
                   value="<?= e($selectedDate) ?>" required>
            <p class="help">This must match the train run's departure date.</p>
        </div>

        <div class="form-group">
            <label>Assignment Status *</label>
            <select name="assignment_status" required>
                <?php foreach ($statuses as $item): ?>
                    <option value="<?= e($item) ?>"
                        <?= $selectedStatus === $item ? 'selected' : '' ?>>
                        <?= e($item) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-actions"><button class="btn btn-primary" type="submit"
            <?= (!$staffList || !$trainRuns) ? 'disabled' : '' ?>>
            Save Assignment
        </button>

        <a class="btn btn-secondary" href="index.php">Cancel</a></div>
    </form>
</div>

</main>
</div>
<script src="../../js/member4-staff-search.js?v=1"></script>
</body>
</html>