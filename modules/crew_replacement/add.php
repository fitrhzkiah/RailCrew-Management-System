
<?php
require_once __DIR__ . '/../../includes/member4-auth.php';

requireAdmin();

$member4Section = 'crew_replacement';
$member4Profile = currentUser($conn);

$error = '';

$assignmentId = trim($_GET['assignment_id'] ?? $_POST['assignment_id'] ?? '');
$reason = trim($_POST['reason'] ?? '');

$allowedReasons = [
    'Unexpected absence',
    'Approved leave',
    'Emergency',
    'Other operational reasons'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrfToken();

    if ($assignmentId === '') {
        $error = 'Please select a crew assignment.';

    } elseif (!in_array($reason, $allowedReasons, true)) {
        $error = 'Please select a valid replacement reason.';

    } else {

        try {

            $pdo->beginTransaction();

            // Lock and check the selected assignment
            $check = $pdo->prepare("
                SELECT Assignment_ID
                FROM crew_assignment
                WHERE Assignment_ID = ?
                FOR UPDATE
            ");

            $check->execute([$assignmentId]);

            if (!$check->fetch()) {

                $error = 'Selected crew assignment was not found.';

            } else {

                // Prevent duplicate active requests
                $duplicate = $pdo->prepare("
                    SELECT Replacement_ID
                    FROM crew_replacement
                    WHERE Assignment_ID = ?
                    AND Replacement_Status IN ('Pending', 'Assigned')
                    LIMIT 1
                ");

                $duplicate->execute([$assignmentId]);

                if ($duplicate->fetch()) {

                    $error = 'An active replacement request already exists for this assignment.';

                } else {

                    // Generate Replacement ID
                    $lastId = $pdo->query("
                        SELECT MAX(
                            CAST(SUBSTRING(Replacement_ID, 3) AS UNSIGNED)
                        )
                        FROM crew_replacement
                        WHERE Replacement_ID LIKE 'RP%'
                    ")->fetchColumn();

                    $nextNumber = ((int)$lastId) + 1;

                    $replacementId = 'RP' .
                        str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

                    // Insert request
                    // Original_Staff_ID is not a column in the group database.
                    $insert = $pdo->prepare("
                        INSERT INTO crew_replacement (
                            Replacement_ID,
                            Assignment_ID,
                            Replacement_Staff_ID,
                            Replacement_Reason,
                            Request_Date,
                            Replacement_Status
                        )
                        VALUES (?, ?, NULL, ?, CURDATE(), 'Pending')
                    ");

                    $insert->execute([
                        $replacementId,
                        $assignmentId,
                        $reason
                    ]);
                }
            }

            if ($error === '') {

                $pdo->commit();

                redirect(
                    'index.php?success=' .
                    urlencode('Replacement request created successfully.')
                );

            } else {

                $pdo->rollBack();
            }

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            $error = 'Unable to create replacement request. Please try again.';
        }
    }
}

// Get assignments without active replacement requests
$assignments = $pdo->query("
    SELECT
        ca.Assignment_ID,
        ca.Staff_ID,
        ca.Train_Run_ID,
        ca.Duty_Position,
        ca.Assignment_Date,
        s.Full_Name

    FROM crew_assignment ca

    INNER JOIN staff s
        ON ca.Staff_ID = s.Staff_ID

    WHERE NOT EXISTS (
        SELECT 1
        FROM crew_replacement cr
        WHERE cr.Assignment_ID = ca.Assignment_ID
        AND cr.Replacement_Status IN ('Pending', 'Assigned')
    )

    ORDER BY ca.Assignment_Date DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Replacement Request | RailCrew</title>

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

        <div class="navbar">

            <h2>Crew Replacement</h2>

            <div class="admin-profile">

                <i class="fa-solid fa-circle-user"></i>

                <span>
                    <?= e($member4Profile['Full_Name'] ?? 'Admin') ?>
                </span>

            </div>

        </div>

        <div class="page-content">

            <div class="page-heading">

                <div>

                    <h1>Create Replacement Request</h1>

                    <p>
                        Submit a request to replace an assigned crew member.
                    </p>

                </div>

            </div>

            <div class="panel">

                <?php if ($error !== ''): ?>

                    <div class="alert error">
                        <?= e($error) ?>
                    </div>

                <?php endif; ?>

                <?php if (!$assignments): ?>

                    <div class="alert error">
                        No available crew assignments found.
                        Please check the Crew Assignment records.
                    </div>

                <?php else: ?>

                    <form method="POST" class="member4-form">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e(csrfToken()) ?>"
                        >

                        <div class="form-group">

                            <label for="assignment_id">
                                Crew Assignment
                            </label>

                            <select
                                name="assignment_id"
                                id="assignment_id"
                                required
                            >

                                <option value="">
                                    Select Crew Assignment
                                </option>

                                <?php foreach ($assignments as $assignment): ?>

                                    <option
                                        value="<?= e($assignment['Assignment_ID']) ?>"
                                        <?= $assignmentId === $assignment['Assignment_ID'] ? 'selected' : '' ?>
                                    >

                                        <?= e(
                                            $assignment['Assignment_ID'] . ' - ' .
                                            $assignment['Full_Name'] . ' (' .
                                            $assignment['Staff_ID'] . ') - ' .
                                            $assignment['Duty_Position'] . ' - ' .
                                            $assignment['Assignment_Date']
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="form-group">

                            <label for="reason">
                                Replacement Reason
                            </label>

                            <select
                                name="reason"
                                id="reason"
                                required
                            >

                                <option value="">
                                    Select Reason
                                </option>

                                <?php foreach ($allowedReasons as $item): ?>

                                    <option
                                        value="<?= e($item) ?>"
                                        <?= $reason === $item ? 'selected' : '' ?>
                                    >
                                        <?= e($item) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="form-actions">

                            <button
                                type="submit"
                                class="btn primary"
                            >
                                <i class="fa-solid fa-paper-plane"></i>
                                Submit Request
                            </button>

                            <a
                                href="index.php"
                                class="btn secondary"
                            >
                                Cancel
                            </a>

                        </div>

                    </form>

                <?php endif; ?>

            </div>

        </div>

    </main>

</div>

</body>
</html>
