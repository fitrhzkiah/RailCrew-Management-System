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
<div class="navbar"><h2>Crew Scheduling</h2><div class="admin-profile"><i class="fa-solid fa-circle-user"></i><span><?= e($member4Profile['Full_Name'] ?? 'Admin') ?></span></div></div>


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
                    <td colspan="9" class="empty-row">No crew assignments found.</td>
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