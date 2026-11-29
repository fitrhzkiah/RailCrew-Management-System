<?php
require_once __DIR__ . '/../../includes/member4-auth.php';
require_once __DIR__ . '/../../includes/crew_scheduling.php';

requireAdmin();

$search = trim($_GET['search'] ?? '');
$date = trim($_GET['date'] ?? '');
$status = trim($_GET['status'] ?? '');

$sql = "
    SELECT
        ca.Assignment_ID,
        ca.Train_Run_ID,
        ca.Staff_ID,
        ca.Duty_Position,
        ca.Assignment_Date,
        ca.Assignment_Status,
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
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            ca.Assignment_ID LIKE ?
            OR s.Full_Name LIKE ?
            OR t.Train_Number LIKE ?
            OR ca.Duty_Position LIKE ?
        )
    ";

    $keyword = "%$search%";
    array_push($params, $keyword, $keyword, $keyword, $keyword);
}

if ($date !== '') {
    $sql .= " AND ca.Assignment_Date = ?";
    $params[] = $date;
}

if ($status !== '') {
    $sql .= " AND ca.Assignment_Status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY tr.Departure_DateTime DESC, s.Full_Name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assignments = $stmt->fetchAll();

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

function assignmentBadge($status) {
    $colours = [
        'Assigned' => '#dbeafe',
        'Confirmed' => '#dcfce7',
        'Completed' => '#e5e7eb',
        'Cancelled' => '#fee2e2'
    ];

    $colour = $colours[$status] ?? '#f3f4f6';

    return '<span style="background:' . $colour .
        ';padding:5px 10px;border-radius:12px;">' .
        htmlspecialchars($status) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Crew Roster & Assignment | RailCrew</title>
<link rel="stylesheet" href="../../css/member4.css">
<style>
.page-content {
    padding: 0;
    min-width: 0;
}

.main-content {
    min-width: 0;
}
.page-heading{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}
.filter-form{display:flex;gap:10px;flex-wrap:wrap;margin:20px 0}
.filter-form input,.filter-form select{padding:10px;border:1px solid #ccc;border-radius:6px}
.btn{display:inline-block;padding:9px 14px;border-radius:6px;text-decoration:none;border:0;cursor:pointer}
.btn-primary{background:#1d4ed8;color:white}
.btn-edit{background:#e0e7ff;color:#1e40af}
.btn-delete{background:#fee2e2;color:#991b1b}
.table-wrap{overflow-x:auto;background:white;border-radius:10px;padding:10px}
table{width:100%;border-collapse:collapse;min-width:950px}
th,td{padding:12px;border-bottom:1px solid #eee;text-align:left;font-size:14px}
th{background:#f3f4f6}
.alert{padding:12px;border-radius:6px;margin:12px 0}
.success{background:#dcfce7;color:#166534}
.error{background:#fee2e2;color:#991b1b}
@media(max-width:600px){.page-content{padding:12px}}
</style>
</head>
<body>

<div class="app-layout">

    <?php require __DIR__ . '/../../includes/member4-sidebar.php'; ?>

    <main class="main-content">

<div class="page-content">
    <div class="page-heading">
        <div>
            <h1>Crew Roster & Assignment</h1>
            <p>Manage staff assignments for scheduled train runs.</p>
        </div>

        <a class="btn btn-primary" href="create.php">+ Create Assignment</a>
    </div>

    <?php if ($success): ?>
        <div class="alert success">
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="GET" class="filter-form">
        <input
            type="text"
            name="search"
            placeholder="Search staff, train or assignment..."
            value="<?= e($search) ?>"
        >

        <input
            type="date"
            name="date"
            value="<?= e($date) ?>"
        >

        <select name="status">
            <option value="">All statuses</option>
            <?php foreach (['Assigned','Confirmed','Completed','Cancelled'] as $item): ?>
                <option value="<?= e($item) ?>"
                    <?= $status === $item ? 'selected' : '' ?>>
                    <?= e($item) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button class="btn btn-primary" type="submit">Filter</button>
        <a class="btn btn-edit" href="index.php">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Assignment ID</th>
                    <th>Staff Member</th>
                    <th>Train</th>
                    <th>Route</th>
                    <th>Duty Position</th>
                    <th>Departure</th>
                    <th>Arrival</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$assignments): ?>
                <tr>
                    <td colspan="9">No crew assignments found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($assignments as $row): ?>
                    <tr>
                        <td><?= e($row['Assignment_ID']) ?></td>
                        <td>
                            <strong><?= e($row['Full_Name']) ?></strong><br>
                            <small><?= e($row['Staff_ID']) ?></small>
                        </td>
                        <td><?= e($row['Train_Number']) ?></td>
                        <td>
                            <?= e($row['Origin_Station']) ?>
                            to
                            <?= e($row['Destination_Station']) ?>
                        </td>
                        <td><?= e($row['Duty_Position']) ?></td>
                        <td><?= e(date('d M Y, h:i A', strtotime($row['Departure_DateTime']))) ?></td>
                        <td><?= e(date('d M Y, h:i A', strtotime($row['Arrival_DateTime']))) ?></td>
                        <td><?= assignmentBadge($row['Assignment_Status']) ?></td>
                        <td>
                            <a class="btn btn-edit"
                               href="edit.php?id=<?= urlencode($row['Assignment_ID']) ?>">
                                Edit
                            </a>

                            <form method="POST"
                                  action="delete.php"
                                  style="display:inline"
                                  onsubmit="return confirm('Delete this assignment?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrfToken()) ?>">

                                <input type="hidden" name="id"
                                       value="<?= e($row['Assignment_ID']) ?>">

                                <button class="btn btn-delete" type="submit">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

     </main>

</div>     

</body>
</html>