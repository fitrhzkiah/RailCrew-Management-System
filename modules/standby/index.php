<?php
require_once __DIR__ . '/../../includes/member4-auth.php';
requireAdmin();

$member4Section = 'standby';
$member4Profile = currentUser($conn);

$search = trim($_GET['search'] ?? '');
$department = trim($_GET['department'] ?? '');
$position = trim($_GET['position'] ?? '');
$status = trim($_GET['status'] ?? '');
$allowedStatuses = ['Available', 'On Call', 'Unavailable'];
if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$departments = $pdo->query("SELECT DISTINCT Department FROM staff WHERE Department IS NOT NULL AND Department <> '' ORDER BY Department")->fetchAll(PDO::FETCH_COLUMN);
$positions = $pdo->query("SELECT DISTINCT Job_Position FROM staff WHERE Job_Position IS NOT NULL AND Job_Position <> '' ORDER BY Job_Position")->fetchAll(PDO::FETCH_COLUMN);

$sql = "SELECT sc.Standby_ID, sc.Staff_ID, sc.Standby_Start_Date,
               sc.Standby_End_Date, sc.Availability_Status,
               s.Full_Name, s.Email, s.Department, s.Job_Position,
               (SELECT COUNT(*) FROM certification c
                WHERE c.Staff_ID = sc.Staff_ID
                  AND c.Certification_Status = 'Valid'
                  AND c.Expiry_Date >= CURDATE()) AS Valid_Certifications
        FROM standby_crew sc
        INNER JOIN staff s ON s.Staff_ID = sc.Staff_ID
        WHERE (s.Full_Name LIKE ? OR sc.Staff_ID LIKE ?)";
$params = ["%{$search}%", "%{$search}%"];

if ($department !== '') {
    $sql .= ' AND s.Department = ?';
    $params[] = $department;
}
if ($position !== '') {
    $sql .= ' AND s.Job_Position = ?';
    $params[] = $position;
}
if ($status !== '') {
    $sql .= ' AND sc.Availability_Status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY sc.Standby_Start_Date DESC, s.Full_Name ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

$success = trim($_GET['success'] ?? '');
$error = trim($_GET['error'] ?? '');

function standbyStatusClass($status) {
    return match ($status) {
        'Available' => 'good',
        'On Call' => 'note',
        'Unavailable' => 'error',
        default => 'note'
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Standby Crew Management | RailCrew</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="../../css/style.css">
<link rel="stylesheet" href="../../css/member4.css">
</head>
<body class="member4">
<div class="main-container">
<?php require __DIR__ . '/../../includes/member4-sidebar.php'; ?>
<main class="main-content">
<div class="navbar"><h2>Standby Crew</h2><div class="admin-profile"><i class="fa-solid fa-circle-user"></i><span><?= e($member4Profile['Full_Name'] ?? 'Admin') ?></span></div></div>
<div class="page-content">
    <div class="page-heading">
        <div><h1>Standby Crew Management</h1><p>Manage standby crew availability and schedules.</p></div>
        <a href="add.php" class="btn primary">+ Add Standby Crew</a>
    </div>

    <?php if ($success !== ''): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <form method="GET" class="filter-form">
            <input type="text" name="search" placeholder="Search name or Staff ID" value="<?= e($search) ?>">
            <select name="department">
                <option value="">All Departments</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?= e($dept) ?>" <?= $department === $dept ? 'selected' : '' ?>><?= e($dept) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="position">
                <option value="">All Job Positions</option>
                <?php foreach ($positions as $pos): ?>
                    <option value="<?= e($pos) ?>" <?= $position === $pos ? 'selected' : '' ?>><?= e($pos) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="">All Status</option>
                <?php foreach ($allowedStatuses as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn primary">Search</button>
            <a href="index.php" class="btn secondary">Reset</a>
    </form>

    <div class="panel">
        <div class="page-heading"><div><h2>Standby Crew List</h2><p><?= count($records) ?> crew record(s) found</p></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr>
                    <th>Standby ID</th><th>Staff</th><th>Department</th><th>Job Position</th>
                    <th>Start Date</th><th>End Date</th><th>Availability</th><th>Valid Certificates</th><th>Actions</th>
                </tr></thead>
                <tbody>
                <?php if ($records): foreach ($records as $row): ?>
                    <tr>
                        <td><?= e($row['Standby_ID']) ?></td>
                        <td><strong><?= e($row['Full_Name']) ?></strong><br><small><?= e($row['Staff_ID']) ?></small></td>
                        <td><?= e($row['Department']) ?></td>
                        <td><?= e($row['Job_Position']) ?></td>
                        <td><?= e($row['Standby_Start_Date']) ?></td>
                        <td><?= e($row['Standby_End_Date']) ?></td>
                        <td><span class="status-badge <?= e(standbyStatusClass($row['Availability_Status'])) ?>"><?= e($row['Availability_Status']) ?></span></td>
                        <td><?= (int)$row['Valid_Certifications'] ?></td>
                        <td>
                            <a class="btn btn-edit" href="edit.php?id=<?= urlencode($row['Standby_ID']) ?>">Edit</a>
                            <form method="POST" action="delete.php" style="display:inline" onsubmit="return confirm('Are you sure you want to remove this standby crew record?');">
                                <input type="hidden" name="id" value="<?= e($row['Standby_ID']) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <button type="submit" class="btn btn-delete">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="9" style="text-align:center;padding:28px;">No standby crew found.</td></tr>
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
