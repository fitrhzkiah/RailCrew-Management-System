
<?php
require_once __DIR__ . '/../../includes/member4-auth.php';

requireAdmin();

$member4Section = 'crew_replacement';
$member4Profile = currentUser($conn);

// -------------------------
// Search and Filter
// -------------------------
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$allowedStatuses = ['Pending', 'Assigned', 'Completed', 'Cancelled'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

// -------------------------
// Statistics
// -------------------------
try {
    $totalStmt = $pdo->query("
        SELECT COUNT(*) FROM crew_replacement
    ");
    $totalRequests = (int)$totalStmt->fetchColumn();

    $pendingStmt = $pdo->query("
        SELECT COUNT(*) FROM crew_replacement
        WHERE Replacement_Status = 'Pending'
    ");
    $pendingRequests = (int)$pendingStmt->fetchColumn();

    $assignedStmt = $pdo->query("
        SELECT COUNT(*) FROM crew_replacement
        WHERE Replacement_Status = 'Assigned'
    ");
    $assignedRequests = (int)$assignedStmt->fetchColumn();

    $completedStmt = $pdo->query("
        SELECT COUNT(*) FROM crew_replacement
        WHERE Replacement_Status = 'Completed'
    ");
    $completedRequests = (int)$completedStmt->fetchColumn();

    // -------------------------
    // Main Crew Assignment List
    // -------------------------
    $sql = "
        SELECT
            ca.Assignment_ID,
            ca.Staff_ID,
            ca.Duty_Position,
            ca.Assignment_Date,
            ca.Assignment_Status,

            s.Full_Name AS Current_Crew_Name,

            tr.Train_Run_ID,

            cr.Replacement_ID,
            cr.Replacement_Staff_ID,
            cr.Replacement_Reason,
            cr.Request_Date,
            cr.Replacement_Status,

            rs.Full_Name AS Replacement_Crew_Name

        FROM crew_assignment ca

        INNER JOIN staff s
            ON ca.Staff_ID = s.Staff_ID

        LEFT JOIN train_run tr
            ON ca.Train_Run_ID = tr.Train_Run_ID

        LEFT JOIN crew_replacement cr
            ON ca.Assignment_ID = cr.Assignment_ID

        LEFT JOIN staff rs
            ON cr.Replacement_Staff_ID = rs.Staff_ID

        WHERE 1 = 1
    ";

    $params = [];

    if ($search !== '') {
        $sql .= "
            AND (
                ca.Assignment_ID LIKE ?
                OR ca.Staff_ID LIKE ?
                OR s.Full_Name LIKE ?
                OR ca.Train_Run_ID LIKE ?
                OR tr.Train_Run_ID LIKE ?
                OR cr.Replacement_ID LIKE ?
                OR rs.Full_Name LIKE ?
            )
        ";

        $keyword = '%' . $search . '%';

        $params = array_merge($params, [
            $keyword,
            $keyword,
            $keyword,
            $keyword,
            $keyword,
            $keyword,
            $keyword
        ]);
    }

    if ($statusFilter !== '') {
        $sql .= " AND cr.Replacement_Status = ?";
        $params[] = $statusFilter;
    }

    $sql .= "
        ORDER BY ca.Assignment_Date DESC, ca.Assignment_ID ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    error_log($e->getMessage());
    $rows = [];
    $totalRequests = 0;
    $pendingRequests = 0;
    $assignedRequests = 0;
    $completedRequests = 0;
    $pageError = 'Unable to load crew replacement records.';
}

$successMessage = $_GET['success'] ?? '';
$errorMessage = $_GET['error'] ?? '';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Crew Replacement Management</title>

    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/member4.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        .replacement-page {
            width: 100%;
        }

        .replacement-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin: 25px 0;
        }

        .replacement-stat-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .replacement-stat-card h3 {
            margin: 0 0 18px;
            font-size: 18px;
            color: #263746;
        }

        .replacement-stat-card .stat-number {
            font-size: 36px;
            font-weight: 700;
            color: #263746;
        }

        .replacement-toolbar {
            display: flex;
            gap: 15px;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .replacement-toolbar form {
            display: flex;
            gap: 15px;
            width: 100%;
            align-items: center;
            flex-wrap: wrap;
        }

        .replacement-toolbar input,
        .replacement-toolbar select {
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            min-width: 150px;
        }

        .replacement-toolbar input {
            flex: 2;
        }

        .replacement-toolbar select {
            flex: 1;
        }

        .replacement-search-btn {
            background: #568f89;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 13px 25px;
            cursor: pointer;
            font-weight: 600;
        }

        .replacement-reset-btn {
            background: #e9ecef;
            color: #333;
            border: none;
            border-radius: 8px;
            padding: 13px 20px;
            text-decoration: none;
            cursor: pointer;
        }

        .replacement-list-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .replacement-list-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .replacement-list-header h2 {
            margin: 0 0 5px;
            color: #263746;
        }

        .replacement-list-header p {
            margin: 0;
            color: #777;
            font-size: 14px;
        }

        .add-replacement-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #568f89;
            color: white !important;
            padding: 13px 20px;
            border-radius: 8px;
            text-decoration: none !important;
            font-weight: 600;
            white-space: nowrap;
        }

        .add-replacement-btn:hover {
            background: #447a74;
        }

        .replacement-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .replacement-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1100px;
        }

        .replacement-table th {
            background: #263946;
            color: white;
            padding: 15px;
            text-align: left;
            font-size: 13px;
            white-space: nowrap;
        }

        .replacement-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }

        .replacement-table tbody tr:hover {
            background: #f8fafb;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-assigned {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .replacement-action-btn {
            display: inline-block;
            padding: 7px 12px;
            background: #568f89;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            white-space: nowrap;
        }

        .replacement-action-btn:hover {
            background: #447a74;
        }

        .replacement-alert {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        .replacement-alert.success {
            background: #d4edda;
            color: #155724;
        }

        .replacement-alert.error {
            background: #f8d7da;
            color: #721c24;
        }

        .empty-row {
            text-align: center;
            color: #777;
            padding: 25px !important;
        }

        @media (max-width: 900px) {
            .replacement-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 550px) {
            .replacement-stats {
                grid-template-columns: 1fr;
            }

            .replacement-list-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .add-replacement-btn {
                width: 100%;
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

        <div class="page-content replacement-page">

            <div class="page-heading">
                <h1>Crew Replacement Management</h1>
                <p>Manage crew replacement requests and assignments.</p>
            </div>

            <?php if (!empty($successMessage)): ?>
                <div class="replacement-alert success">
                    <i class="fas fa-check-circle"></i>
                    <?= e($successMessage) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errorMessage)): ?>
                <div class="replacement-alert error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= e($errorMessage) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($pageError)): ?>
                <div class="replacement-alert error">
                    <?= e($pageError) ?>
                </div>
            <?php endif; ?>

            <!-- Statistics -->
            <div class="replacement-stats">

                <div class="replacement-stat-card">
                    <h3>Total Requests</h3>
                    <div class="stat-number">
                        <?= $totalRequests ?>
                    </div>
                </div>

                <div class="replacement-stat-card">
                    <h3>Pending</h3>
                    <div class="stat-number">
                        <?= $pendingRequests ?>
                    </div>
                </div>

                <div class="replacement-stat-card">
                    <h3>Assigned</h3>
                    <div class="stat-number">
                        <?= $assignedRequests ?>
                    </div>
                </div>

                <div class="replacement-stat-card">
                    <h3>Completed</h3>
                    <div class="stat-number">
                        <?= $completedRequests ?>
                    </div>
                </div>

            </div>

            <!-- Search and Filter -->
            <div class="replacement-toolbar">

                <form method="GET" action="index.php">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search Assignment ID, Staff or Train Run"
                        value="<?= e($search) ?>"
                    >

                    <select name="status">
                        <option value="">All Request Status</option>

                        <?php foreach ($allowedStatuses as $status): ?>
                            <option
                                value="<?= e($status) ?>"
                                <?= $statusFilter === $status ? 'selected' : '' ?>
                            >
                                <?= e($status) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <button type="submit" class="replacement-search-btn">
                        <i class="fas fa-search"></i> Search
                    </button>

                    <a href="index.php" class="replacement-reset-btn">
                        Reset
                    </a>

                </form>

            </div>

            <!-- Crew Assignment List -->
            <div class="replacement-list-card">

                <div class="replacement-list-header">

                    <div>
                        <h2>Crew Assignment List</h2>
                        <p><?= count($rows) ?> record(s) found</p>
                    </div>

                    <a href="add.php" class="add-replacement-btn">
                        <i class="fas fa-plus"></i>
                        Add Replacement Request
                    </a>

                </div>

                <div class="replacement-table-wrapper">

                    <table class="replacement-table">

                        <thead>
                            <tr>
                                <th>Assignment ID</th>
                                <th>Current Crew</th>
                                <th>Duty Position</th>
                                <th>Train Run</th>
                                <th>Assignment Date</th>
                                <th>Replacement Staff</th>
                                <th>Reason</th>
                                <th>Request Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($rows)): ?>

                            <tr>
                                <td colspan="9" class="empty-row">
                                    No crew assignments found.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($rows as $row): ?>

                                <?php
                                $status = $row['Replacement_Status'] ?? '';

                                $statusClass = '';

                                switch ($status) {
                                    case 'Pending':
                                        $statusClass = 'status-pending';
                                        break;

                                    case 'Assigned':
                                        $statusClass = 'status-assigned';
                                        break;

                                    case 'Completed':
                                        $statusClass = 'status-completed';
                                        break;

                                    case 'Cancelled':
                                        $statusClass = 'status-cancelled';
                                        break;
                                }
                                ?>

                                <tr>

                                    <td>
                                        <?= e($row['Assignment_ID']) ?>
                                    </td>

                                    <td>
                                        <?= e($row['Current_Crew_Name']) ?>
                                        <br>
                                        <small>
                                            <?= e($row['Staff_ID']) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <?= e($row['Duty_Position']) ?>
                                    </td>

                                    <td>
                                        <?= e($row['Train_Run_ID'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= e($row['Assignment_Date']) ?>
                                    </td>

                                    <td>
                                        <?php if (!empty($row['Replacement_Crew_Name'])): ?>
                                            <?= e($row['Replacement_Crew_Name']) ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?= e($row['Replacement_Reason'] ?? '-') ?>
                                    </td>

                                    <td>

                                        <?php if ($status !== ''): ?>

                                            <span class="status-badge <?= e($statusClass) ?>">
                                                <?= e($status) ?>
                                            </span>

                                        <?php else: ?>

                                            <span>-</span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?php if (empty($row['Replacement_ID'])): ?>

                                            <a
                                                href="add.php?assignment_id=<?= urlencode($row['Assignment_ID']) ?>"
                                                class="replacement-action-btn"
                                            >
                                                <i class="fas fa-plus"></i> Add
                                            </a>

                                        <?php elseif (in_array($status, ['Pending', 'Assigned'], true)): ?>

                                            <a
                                                href="update.php?id=<?= urlencode($row['Replacement_ID']) ?>"
                                                class="replacement-action-btn"
                                            >
                                                <i class="fas fa-edit"></i> Update
                                            </a>

                                        <?php else: ?>

                                            <span>-</span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </main>

</div>

</body>
</html>
