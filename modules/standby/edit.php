
<?php
require_once __DIR__ . '/../../includes/member4-auth.php';

requireAdmin();

// Sidebar and profile settings
$member4Section = 'standby';
$member4Profile = currentUser($conn);

// Get Standby ID
$id = trim($_GET['id'] ?? $_POST['id'] ?? '');

if ($id === '') {
    redirect('index.php?error=' . urlencode('Invalid standby ID.'));
}

// Get existing standby record
$stmt = $pdo->prepare("
    SELECT
        sc.*,
        s.Full_Name,
        s.Department,
        s.Job_Position
    FROM standby_crew sc
    INNER JOIN staff s ON sc.Staff_ID = s.Staff_ID
    WHERE sc.Standby_ID = ?
");

$stmt->execute([$id]);
$record = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$record) {
    redirect('index.php?error=' . urlencode('Standby record not found.'));
}

$error = '';

$startDate = $record['Standby_Start_Date'];
$endDate = $record['Standby_End_Date'];
$status = $record['Availability_Status'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrfToken();

    $startDate = trim($_POST['start_date'] ?? '');
    $endDate = trim($_POST['end_date'] ?? '');
    $status = trim($_POST['status'] ?? '');

    // Validate required fields
    if (
        $startDate === '' ||
        $endDate === '' ||
        $status === ''
    ) {
        $error = 'Please complete all required fields.';

    } else {

        // Validate date format
        $startObject = DateTime::createFromFormat('!Y-m-d', $startDate);
        $endObject = DateTime::createFromFormat('!Y-m-d', $endDate);

        if (
            !$startObject ||
            $startObject->format('Y-m-d') !== $startDate ||
            !$endObject ||
            $endObject->format('Y-m-d') !== $endDate
        ) {
            $error = 'Please enter valid dates.';

        } elseif ($endDate < $startDate) {

            $error = 'End date cannot be earlier than start date.';

        } elseif (!in_array(
            $status,
            ['Available', 'On Call', 'Unavailable'],
            true
        )) {

            $error = 'Invalid availability status.';

        } else {

            // Check overlapping standby periods
            // Exclude the current record
            $overlap = $pdo->prepare("
                SELECT Standby_ID
                FROM standby_crew
                WHERE Staff_ID = ?
                  AND Standby_ID <> ?
                  AND Standby_Start_Date <= ?
                  AND Standby_End_Date >= ?
                LIMIT 1
            ");

            $overlap->execute([
                $record['Staff_ID'],
                $id,
                $endDate,
                $startDate
            ]);

            if ($overlap->fetch()) {

                $error = 'This staff member already has another standby period during the selected dates.';

            } else {

                try {

                    $update = $pdo->prepare("
                        UPDATE standby_crew
                        SET
                            Standby_Start_Date = ?,
                            Standby_End_Date = ?,
                            Availability_Status = ?
                        WHERE Standby_ID = ?
                    ");

                    $update->execute([
                        $startDate,
                        $endDate,
                        $status,
                        $id
                    ]);

                    redirect(
                        'index.php?success=' .
                        urlencode('Standby crew updated successfully.')
                    );

                } catch (Throwable $e) {

                    error_log($e->getMessage());

                    $error = 'Unable to update standby crew. Please try again.';
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Standby Crew | RailCrew</title>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
    >

    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/member4.css">

</head>

<body class="member4">

<div class="main-container">

    <?php require __DIR__ . '/../../includes/member4-sidebar.php'; ?>

    <main class="main-content">

        <!-- Top Navigation Bar -->
        <div class="navbar">

            <h2>Standby Crew</h2>

            <div class="admin-profile">

                <i class="fa-solid fa-circle-user"></i>

                <span>
                    <?= e($member4Profile['Full_Name'] ?? 'Admin') ?>
                </span>

            </div>

        </div>

        <!-- Main Page Content -->
        <div class="page-content">

            <div class="page-heading">

                <div>

                    <h1>Edit Standby Crew</h1>

                    <p>
                        Update standby crew availability and schedule.
                    </p>

                </div>

            </div>

            <?php if ($error !== ''): ?>

                <div class="alert error">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <div class="panel">

                <form method="POST" class="member4-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrfToken()) ?>"
                    >

                    <input
                        type="hidden"
                        name="id"
                        value="<?= e($id) ?>"
                    >

                    <!-- Standby ID -->
                    <div class="form-group">

                        <label for="standby_id">
                            Standby ID
                        </label>

                        <input
                            type="text"
                            id="standby_id"
                            value="<?= e($record['Standby_ID']) ?>"
                            readonly
                        >

                    </div>

                    <!-- Staff ID -->
                    <div class="form-group">

                        <label for="staff_id">
                            Staff ID
                        </label>

                        <input
                            type="text"
                            id="staff_id"
                            value="<?= e($record['Staff_ID']) ?>"
                            readonly
                        >

                    </div>

                    <!-- Staff Name -->
                    <div class="form-group">

                        <label for="staff_name">
                            Staff Name
                        </label>

                        <input
                            type="text"
                            id="staff_name"
                            value="<?= e($record['Full_Name']) ?>"
                            readonly
                        >

                    </div>

                    <!-- Department -->
                    <div class="form-group">

                        <label for="department">
                            Department
                        </label>

                        <input
                            type="text"
                            id="department"
                            value="<?= e($record['Department'] ?? '') ?>"
                            readonly
                        >

                    </div>

                    <!-- Start Date -->
                    <div class="form-group">

                        <label for="start_date">
                            Standby Start Date
                        </label>

                        <input
                            type="date"
                            name="start_date"
                            id="start_date"
                            value="<?= e($startDate) ?>"
                            required
                        >

                    </div>

                    <!-- End Date -->
                    <div class="form-group">

                        <label for="end_date">
                            Standby End Date
                        </label>

                        <input
                            type="date"
                            name="end_date"
                            id="end_date"
                            value="<?= e($endDate) ?>"
                            required
                        >

                    </div>

                    <!-- Availability Status -->
                    <div class="form-group">

                        <label for="status">
                            Availability Status
                        </label>

                        <select
                            name="status"
                            id="status"
                            required
                        >

                            <option
                                value="Available"
                                <?= $status === 'Available' ? 'selected' : '' ?>
                            >
                                Available
                            </option>

                            <option
                                value="On Call"
                                <?= $status === 'On Call' ? 'selected' : '' ?>
                            >
                                On Call
                            </option>

                            <option
                                value="Unavailable"
                                <?= $status === 'Unavailable' ? 'selected' : '' ?>
                            >
                                Unavailable
                            </option>

                        </select>

                    </div>

                    <!-- Buttons -->
                    <div class="form-actions">

                        <button
                            type="submit"
                            class="btn primary"
                        >
                            <i class="fa-solid fa-save"></i>
                            Update Standby Crew
                        </button>

                        <a
                            href="index.php"
                            class="btn secondary"
                        >
                            Cancel
                        </a>

                    </div>

                </form>

            </div>

        </div>

    </main>

</div>

</body>
</html>
