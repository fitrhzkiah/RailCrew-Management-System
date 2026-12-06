<?php
require_once __DIR__ . '/../../includes/member4-auth.php';
requireAdmin();

$member4Section = 'standby';
$member4Profile = currentUser($conn);
$error = '';

$staffId = trim($_POST['staff_id'] ?? '');
$startDate = trim($_POST['start_date'] ?? '');
$endDate = trim($_POST['end_date'] ?? '');
$status = trim($_POST['status'] ?? '');
$allowedStatuses = ['Available', 'On Call', 'Unavailable'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    if ($staffId === '' || $startDate === '' || $endDate === '' || $status === '') {
        $error = 'Please complete all fields.';
    } elseif (!in_array($status, $allowedStatuses, true)) {
        $error = 'Invalid availability status.';
    } else {
        $start = DateTime::createFromFormat('!Y-m-d', $startDate);
        $end = DateTime::createFromFormat('!Y-m-d', $endDate);
        $validStart = $start && $start->format('Y-m-d') === $startDate;
        $validEnd = $end && $end->format('Y-m-d') === $endDate;

        if (!$validStart || !$validEnd) {
            $error = 'Please enter valid standby dates.';
        } elseif ($endDate < $startDate) {
            $error = 'End date cannot be earlier than start date.';
        } else {
            $checkStaff = $pdo->prepare(
                "SELECT Staff_ID FROM staff
                 WHERE Staff_ID = ? AND Employment_Status = 'Active'"
            );
            $checkStaff->execute([$staffId]);

            if (!$checkStaff->fetch()) {
                $error = 'Please select an active staff member.';
            } else {
                $overlap = $pdo->prepare(
                    "SELECT Standby_ID FROM standby_crew
                     WHERE Staff_ID = ?
                       AND Standby_Start_Date <= ?
                       AND Standby_End_Date >= ?
                     LIMIT 1"
                );
                $overlap->execute([$staffId, $endDate, $startDate]);

                if ($overlap->fetch()) {
                    $error = 'This staff member already has a standby period during the selected dates.';
                } else {
                    try {
                        $pdo->beginTransaction();

                        $lastId = $pdo->query(
                            "SELECT MAX(CAST(SUBSTRING(Standby_ID, 3) AS UNSIGNED))
                             FROM standby_crew
                             WHERE Standby_ID REGEXP '^SB[0-9]+$'"
                        )->fetchColumn();
                        $standbyId = 'SB' . str_pad(((int)$lastId) + 1, 3, '0', STR_PAD_LEFT);

                        $insert = $pdo->prepare(
                            "INSERT INTO standby_crew
                             (Standby_ID, Staff_ID, Standby_Start_Date,
                              Standby_End_Date, Availability_Status)
                             VALUES (?, ?, ?, ?, ?)"
                        );
                        $insert->execute([$standbyId, $staffId, $startDate, $endDate, $status]);

                        $pdo->commit();
                        redirect('index.php?success=' . urlencode('Standby crew added successfully.'));
                    } catch (Throwable $ex) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        error_log($ex->getMessage());
                        $error = 'Unable to add record. Please try again.';
                    }
                }
            }
        }
    }
}

$staffList = $pdo->query(
    "SELECT Staff_ID, Full_Name, Department, Job_Position
     FROM staff
     WHERE Employment_Status = 'Active'
     ORDER BY Full_Name"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Standby Crew | RailCrew</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="../../css/style.css">
<link rel="stylesheet" href="../../css/member4.css">
</head>
<body class="member4">
<div class="main-container">
<?php require __DIR__ . '/../../includes/member4-sidebar.php'; ?>
<main class="main-content">
    <div class="navbar">
        <h2>Standby Crew</h2>
        <div class="admin-profile"><i class="fa-solid fa-circle-user"></i><span><?= e($member4Profile['Full_Name'] ?? 'Admin') ?></span></div>
    </div>
    <div class="page-content">
        <div class="page-heading">
            <div><h1>Add Standby Crew</h1><p>Add an active staff member to the standby list.</p></div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <section class="form-container">
            <form method="POST" class="member4-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                <div class="form-group">
                    <label for="staff_id">Staff Member</label>
                    <select name="staff_id" id="staff_id" required>
                        <option value="">Select Staff Member</option>
                        <?php foreach ($staffList as $staff): ?>
                            <option value="<?= e($staff['Staff_ID']) ?>" <?= $staffId === $staff['Staff_ID'] ? 'selected' : '' ?>>
                                <?= e($staff['Staff_ID'] . ' - ' . $staff['Full_Name'] . ' (' . $staff['Job_Position'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status">Availability Status</label>
                    <select name="status" id="status" required>
                        <option value="">Select Status</option>
                        <?php foreach ($allowedStatuses as $option): ?>
                            <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="start_date">Standby Start Date</label>
                    <input type="date" name="start_date" id="start_date" value="<?= e($startDate) ?>" required>
                </div>

                <div class="form-group">
                    <label for="end_date">Standby End Date</label>
                    <input type="date" name="end_date" id="end_date" value="<?= e($endDate) ?>" min="<?= e($startDate) ?>" required>
                </div>

                <div class="form-actions">
                    <a href="index.php" class="btn secondary">Cancel</a>
                    <button type="submit" class="btn primary">Save Standby Crew</button>
                </div>
            </form>
        </section>
    </div>
</main>
</div>
</body>
</html>
