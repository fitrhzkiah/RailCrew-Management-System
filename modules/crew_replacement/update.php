
<?php
require_once __DIR__ . '/../../includes/member4-auth.php';

requireAdmin();

$member4Section = 'crew_replacement';
$member4Profile = currentUser($conn);

$id = trim($_GET['id'] ?? $_POST['id'] ?? '');

if ($id === '') {
    redirect('index.php?error=' . urlencode('Invalid replacement ID.'));
}

$allowedNextStatuses = ['Assigned', 'Completed', 'Cancelled'];

$errorMessage = '';
$loadError = '';

// -------------------------
// Load Replacement Request
// -------------------------
function loadReplacementRequest(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare("
        SELECT
            cr.Replacement_ID,
            cr.Assignment_ID,
            cr.Replacement_Staff_ID,
            cr.Replacement_Reason,
            cr.Request_Date,
            cr.Replacement_Status,

            ca.Staff_ID AS Original_Staff_ID,
            ca.Duty_Position,
            ca.Assignment_Date,
            ca.Train_Run_ID,

            s.Full_Name AS Original_Staff_Name

        FROM crew_replacement cr

        INNER JOIN crew_assignment ca
            ON cr.Assignment_ID = ca.Assignment_ID

        INNER JOIN staff s
            ON ca.Staff_ID = s.Staff_ID

        WHERE cr.Replacement_ID = ?
        LIMIT 1
    ");

    $stmt->execute([$id]);

    $request = $stmt->fetch(PDO::FETCH_ASSOC);

    return $request ?: null;
}

try {
    $request = loadReplacementRequest($pdo, $id);

    if (!$request) {
        redirect('index.php?error=' . urlencode('Replacement request not found.'));
    }

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Unable to load replacement request.');
}

// -------------------------
// Load Eligible Standby Crew
// -------------------------
function getEligibleStandbyCrew(PDO $pdo, array $request): array
{
    $sql = "
        SELECT DISTINCT
            s.Staff_ID,
            s.Full_Name,
            s.Department,
            s.Job_Position

        FROM staff s

        INNER JOIN standby_crew sc
            ON sc.Staff_ID = s.Staff_ID

        WHERE
            s.Employment_Status = 'Active'

            -- Exclude original assigned staff
            AND s.Staff_ID <> ?

            -- Match replacement staff position
            AND s.Job_Position = ?

            -- Standby availability
            AND sc.Availability_Status = 'Available'

            -- Standby dates must cover assignment date
            AND sc.Standby_Start_Date <= ?
            AND sc.Standby_End_Date >= ?

            -- Certification must be valid on assignment date
            AND EXISTS (
                SELECT 1
                FROM certification cert
                WHERE cert.Staff_ID = s.Staff_ID
                  AND cert.Issue_Date <= ?
                  AND cert.Expiry_Date >= ?
            )

            -- Candidate must not have another assignment
            -- on the same date
            AND NOT EXISTS (
                SELECT 1
                FROM crew_assignment ca2
                WHERE ca2.Staff_ID = s.Staff_ID
                  AND ca2.Assignment_Date = ?
                  AND ca2.Assignment_ID <> ?
            )

        ORDER BY s.Full_Name ASC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $request['Original_Staff_ID'],
        $request['Duty_Position'],
        $request['Assignment_Date'],
        $request['Assignment_Date'],
        $request['Assignment_Date'],
        $request['Assignment_Date'],
        $request['Assignment_Date'],
        $request['Assignment_ID']
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// -------------------------
// Get Eligible Crew
// -------------------------
try {
    $eligibleCrew = getEligibleStandbyCrew($pdo, $request);

} catch (Throwable $e) {
    error_log($e->getMessage());

    $eligibleCrew = [];
    $loadError = 'Unable to load eligible standby crew.';
}

// -------------------------
// Handle Form Submission
// -------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrfToken();

    $newStatus = trim($_POST['status'] ?? '');
    $replacementStaffID = trim($_POST['replacement_staff_id'] ?? '');

    try {

        if (!in_array($newStatus, $allowedNextStatuses, true)) {
            throw new Exception('Invalid replacement status.');
        }

        $pdo->beginTransaction();

        // Lock replacement request
        $lockStmt = $pdo->prepare("
            SELECT
                Replacement_ID,
                Assignment_ID,
                Replacement_Staff_ID,
                Replacement_Status
            FROM crew_replacement
            WHERE Replacement_ID = ?
            FOR UPDATE
        ");

        $lockStmt->execute([$id]);

        $lockedRequest = $lockStmt->fetch(PDO::FETCH_ASSOC);

        if (!$lockedRequest) {
            throw new Exception('Replacement request not found.');
        }

        $currentStatus = $lockedRequest['Replacement_Status'];

        // -------------------------
        // Pending -> Assigned
        // -------------------------
        if ($currentStatus === 'Pending' && $newStatus === 'Assigned') {

            if ($replacementStaffID === '') {
                throw new Exception(
                    'Please select a replacement staff member.'
                );
            }

            // Reload assignment information
            $assignmentStmt = $pdo->prepare("
                SELECT
                    ca.Assignment_ID,
                    ca.Staff_ID AS Original_Staff_ID,
                    ca.Assignment_Date,
                    ca.Duty_Position

                FROM crew_assignment ca

                WHERE ca.Assignment_ID = ?

                LIMIT 1
            ");

            $assignmentStmt->execute([
                $lockedRequest['Assignment_ID']
            ]);

            $assignment = $assignmentStmt->fetch(PDO::FETCH_ASSOC);

            if (!$assignment) {
                throw new Exception('Crew assignment not found.');
            }

            // Recheck eligibility on the server
            $eligibilityRequest = [
                'Original_Staff_ID' => $assignment['Original_Staff_ID'],
                'Assignment_ID' => $assignment['Assignment_ID'],
                'Assignment_Date' => $assignment['Assignment_Date'],
                'Duty_Position' => $assignment['Duty_Position']
            ];

            $eligibleCrew = getEligibleStandbyCrew(
                $pdo,
                $eligibilityRequest
            );

            $isEligible = false;

            foreach ($eligibleCrew as $crew) {

                if (
                    (string)$crew['Staff_ID'] ===
                    (string)$replacementStaffID
                ) {
                    $isEligible = true;
                    break;
                }
            }

            if (!$isEligible) {
                throw new Exception(
                    'Selected staff is no longer eligible. Please select another standby crew member.'
                );
            }

            // Assign replacement staff
            $updateStmt = $pdo->prepare("
                UPDATE crew_replacement

                SET
                    Replacement_Staff_ID = ?,
                    Replacement_Status = 'Assigned'

                WHERE Replacement_ID = ?
            ");

            $updateStmt->execute([
                $replacementStaffID,
                $id
            ]);
        }

        // -------------------------
        // Assigned -> Completed
        // -------------------------
        elseif (
            $currentStatus === 'Assigned'
            && $newStatus === 'Completed'
        ) {

            $updateStmt = $pdo->prepare("
                UPDATE crew_replacement

                SET Replacement_Status = 'Completed'

                WHERE Replacement_ID = ?
            ");

            $updateStmt->execute([$id]);
        }

        // -------------------------
        // Pending / Assigned -> Cancelled
        // -------------------------
        elseif (
            in_array($currentStatus, ['Pending', 'Assigned'], true)
            && $newStatus === 'Cancelled'
        ) {

            $updateStmt = $pdo->prepare("
                UPDATE crew_replacement

                SET Replacement_Status = 'Cancelled'

                WHERE Replacement_ID = ?
            ");

            $updateStmt->execute([$id]);
        }

        else {
            throw new Exception(
                'This status change is not allowed.'
            );
        }

        $pdo->commit();

        redirect(
            'index.php?success=' .
            urlencode('Replacement request updated successfully.')
        );

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        $errorMessage = $e->getMessage();

        // Reload request after error
        try {
            $request = loadReplacementRequest($pdo, $id);

            if (!$request) {
                redirect('index.php?error=' . urlencode('Replacement request not found.'));
            }

            $eligibleCrew = getEligibleStandbyCrew(
                $pdo,
                $request
            );

        } catch (Throwable $ignored) {
            $eligibleCrew = [];
        }
    }
}

$currentStatus = $request['Replacement_Status'];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Update Crew Replacement</title>

    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/member4.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        .replacement-form-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 28px;
            max-width: 950px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .replacement-info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .info-item {
            background: #f8fafb;
            padding: 16px;
            border-radius: 8px;
        }

        .info-item label {
            display: block;
            color: #777;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .info-item strong {
            color: #263746;
            font-size: 15px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            font-weight: 600;
            color: #333;
        }

        .form-group select {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            background: white;
        }

        .form-help {
            color: #777;
            font-size: 13px;
            margin-top: 8px;
        }

        .form-alert {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .form-alert.error {
            background: #f8d7da;
            color: #721c24;
        }

        .form-alert.warning {
            background: #fff3cd;
            color: #856404;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            border-top: 1px solid #eee;
            padding-top: 22px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .btn-cancel,
        .btn-submit,
        .btn-complete,
        .btn-danger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
        }

        .btn-cancel {
            background: #e9ecef;
            color: #333;
        }

        .btn-submit,
        .btn-complete {
            background: #568f89;
            color: white;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-submit:hover,
        .btn-complete:hover {
            background: #447a74;
        }

        .btn-danger:hover {
            background: #bd2130;
        }

        @media (max-width: 650px) {
            .replacement-info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body class="member4">

<div class="main-container">

    <?php require __DIR__ . '/../../includes/member4-sidebar.php'; ?>

    <main class="main-content">

        <div class="navbar">
            <div class="navbar-title">
                <h2>Crew Replacement</h2>
            </div>

            <div class="navbar-profile">
                <i class="fas fa-user-circle"></i>

                <span>
                    <?= e($member4Profile['Full_Name'] ?? 'Admin') ?>
                </span>
            </div>
        </div>

        <div class="page-content">

            <div class="page-heading">
                <h1>Update Crew Replacement</h1>
                <p>Review and manage the selected replacement request.</p>
            </div>

            <div class="replacement-form-card">

                <?php if (!empty($errorMessage)): ?>
                    <div class="form-alert error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= e($errorMessage) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($loadError)): ?>
                    <div class="form-alert error">
                        <?= e($loadError) ?>
                    </div>
                <?php endif; ?>

                <h2>Replacement Request Information</h2>

                <div class="replacement-info-grid">

                    <div class="info-item">
                        <label>Replacement ID</label>
                        <strong><?= e($request['Replacement_ID']) ?></strong>
                    </div>

                    <div class="info-item">
                        <label>Assignment ID</label>
                        <strong><?= e($request['Assignment_ID']) ?></strong>
                    </div>

                    <div class="info-item">
                        <label>Original Crew</label>
                        <strong>
                            <?= e($request['Original_Staff_Name']) ?>
                            (<?= e($request['Original_Staff_ID']) ?>)
                        </strong>
                    </div>

                    <div class="info-item">
                        <label>Duty Position</label>
                        <strong><?= e($request['Duty_Position']) ?></strong>
                    </div>

                    <div class="info-item">
                        <label>Train Run</label>
                        <strong><?= e($request['Train_Run_ID'] ?? '-') ?></strong>
                    </div>

                    <div class="info-item">
                        <label>Assignment Date</label>
                        <strong><?= e($request['Assignment_Date']) ?></strong>
                    </div>

                    <div class="info-item">
                        <label>Request Date</label>
                        <strong><?= e($request['Request_Date']) ?></strong>
                    </div>

                    <div class="info-item">
                        <label>Replacement Reason</label>
                        <strong><?= e($request['Replacement_Reason']) ?></strong>
                    </div>

                    <div class="info-item">
                        <label>Current Status</label>
                        <strong><?= e($currentStatus) ?></strong>
                    </div>

                    <div class="info-item">
                        <label>Selected Replacement Staff</label>
                        <strong>
                            <?php if (!empty($request['Replacement_Staff_ID'])): ?>
                                <?= e($request['Replacement_Staff_ID']) ?>
                            <?php else: ?>
                                Not assigned yet
                            <?php endif; ?>
                        </strong>
                    </div>

                </div>

                <?php if ($currentStatus === 'Pending'): ?>

                    <h2>Assign Replacement Crew</h2>

                    <p class="form-help">
                        Select an eligible standby crew member for this assignment.
                    </p>

                    <?php if (empty($eligibleCrew)): ?>

                        <div class="form-alert warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            No eligible standby crew members found.
                            Please check staff position, availability,
                            standby dates and valid certifications.
                        </div>

                    <?php endif; ?>

                <?php elseif ($currentStatus === 'Assigned'): ?>

                    <h2>Manage Assigned Replacement</h2>

                    <div class="form-alert warning">
                        The replacement crew has been assigned.
                        You may mark this request as Completed or Cancelled.
                    </div>

                <?php endif; ?>

                <?php if (in_array($currentStatus, ['Pending', 'Assigned'], true)): ?>

                    <form method="POST" action="update.php">

                        <input type="hidden" name="id" value="<?= e($id) ?>">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e(csrfToken()) ?>"
                        >

                        <?php if ($currentStatus === 'Pending'): ?>

                            <div class="form-group">

                                <label for="replacement_staff_id">
                                    Replacement Staff Member *
                                </label>

                                <select
                                    name="replacement_staff_id"
                                    id="replacement_staff_id"
                                >

                                    <option value="">
                                        Select standby crew
                                    </option>

                                    <?php foreach ($eligibleCrew as $crew): ?>

                                        <option value="<?= e($crew['Staff_ID']) ?>">
                                            <?= e($crew['Full_Name']) ?>
                                            (<?= e($crew['Staff_ID']) ?>)
                                            - <?= e($crew['Job_Position']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <p class="form-help">
                                    Only active staff with matching job positions,
                                    suitable standby availability and valid
                                    certifications are displayed.
                                </p>

                            </div>

                            <div class="form-actions">

                                <a href="index.php" class="btn-cancel">
                                    Cancel
                                </a>

                                <button
                                    type="submit"
                                    name="status"
                                    value="Cancelled"
                                    class="btn-danger"
                                    formnovalidate
                                    onclick="return confirm('Cancel this replacement request?');"
                                >
                                    <i class="fas fa-times"></i>
                                    Cancel Request
                                </button>

                                <button
                                    type="submit"
                                    name="status"
                                    value="Assigned"
                                    class="btn-submit"
                                    <?= empty($eligibleCrew) ? 'disabled' : '' ?>
                                >
                                    <i class="fas fa-user-check"></i>
                                    Assign Crew
                                </button>

                            </div>

                        <?php elseif ($currentStatus === 'Assigned'): ?>

                            <div class="form-actions">

                                <a href="index.php" class="btn-cancel">
                                    Back
                                </a>

                                <button
                                    type="submit"
                                    name="status"
                                    value="Cancelled"
                                    class="btn-danger"
                                    onclick="return confirm('Cancel this assigned replacement?');"
                                >
                                    <i class="fas fa-times"></i>
                                    Cancel Replacement
                                </button>

                                <button
                                    type="submit"
                                    name="status"
                                    value="Completed"
                                    class="btn-complete"
                                    onclick="return confirm('Mark this replacement as completed?');"
                                >
                                    <i class="fas fa-check"></i>
                                    Mark as Completed
                                </button>

                            </div>

                        <?php endif; ?>

                    </form>

                <?php else: ?>

                    <div class="form-alert warning">
                        This request is <?= e($currentStatus) ?>.
                        No further status changes are available.
                    </div>

                    <div class="form-actions">
                        <a href="index.php" class="btn-cancel">
                            Back to Crew Replacement
                        </a>
                    </div>

                <?php endif; ?>

            </div>

        </div>

    </main>

</div>

</body>
</html>
