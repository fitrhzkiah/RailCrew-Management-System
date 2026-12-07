
<?php
require_once 'includes/account-auth.php';
require_once 'includes/account-db.php';

date_default_timezone_set('Asia/Kuala_Lumpur');

// Admin-only access
$currentUser = requireRole($conn, 'Admin');
$admin_name = $currentUser['Full_Name'] ?? 'Admin';

// Search and filter
$search = trim($_GET['search'] ?? '');
$date = trim($_GET['date'] ?? '');
$status = trim($_GET['status'] ?? '');

// Retrieve attendance and shift records
$sql = "
    SELECT
        ca.Assignment_ID,
        ca.Assignment_Date,
        ca.Assignment_Status,
        ca.Duty_Position,
        s.Staff_ID,
        s.Full_Name,
        tr.Train_Run_ID,
        tr.Departure_DateTime,
        tr.Arrival_DateTime,
        tr.Run_Status,
        t.Train_Name,
        t.Train_Number,
        a.Attendance_ID,
        a.Sign_In_Time,
        a.Sign_Off_Time,
        a.Attendance_Status
    FROM crew_assignment ca
    JOIN staff s
        ON ca.Staff_ID = s.Staff_ID
    LEFT JOIN train_run tr
        ON ca.Train_Run_ID = tr.Train_Run_ID
    LEFT JOIN train t
        ON tr.Train_ID = t.Train_ID
    LEFT JOIN attendance a
        ON ca.Assignment_ID = a.Assignment_ID
    WHERE 1=1
";

$params = [];
$types = "";

if ($search !== '') {
    $sql .= " AND (s.Staff_ID LIKE ? OR s.Full_Name LIKE ?)";
    $keyword = "%$search%";
    $params[] = $keyword;
    $params[] = $keyword;
    $types .= "ss";
}

if ($date !== '') {
    $sql .= " AND ca.Assignment_Date = ?";
    $params[] = $date;
    $types .= "s";
}

if ($status !== '') {
    if ($status === 'Absent') {
        $sql .= " AND a.Attendance_ID IS NULL";
    } else {
        $sql .= " AND a.Attendance_Status = ?";
        $params[] = $status;
        $types .= "s";
    }
}

$sql .= " ORDER BY ca.Assignment_Date DESC, ca.Assignment_ID DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database query error: " . htmlspecialchars($conn->error));
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$records = [];

while ($row = $result->fetch_assoc()) {
    $records[] = $row;
}

$stmt->close();

// Calculate summary
$total = count($records);
$present = 0;
$late = 0;
$incomplete = 0;
$absent = 0;
$missingSignIn = 0;
$missingSignOff = 0;
$completedShifts = 0;

foreach ($records as $row) {

    if ($row['Attendance_ID'] === null) {
        $absent++;
        $missingSignIn++;
    } else {

        if ($row['Attendance_Status'] === 'Present') {
            $present++;
        } elseif ($row['Attendance_Status'] === 'Late') {
            $late++;
        } elseif ($row['Attendance_Status'] === 'Incomplete') {
            $incomplete++;
        }

        if (empty($row['Sign_In_Time'])) {
            $missingSignIn++;
        }

        if (empty($row['Sign_Off_Time'])) {
            $missingSignOff++;
        }
    }

    if (
        !empty($row['Sign_In_Time']) &&
        !empty($row['Sign_Off_Time'])
    ) {
        $completedShifts++;
    }
}

function displayValue($value) {
    return htmlspecialchars((string)($value ?? '-'));
}

function displayStatus($row) {
    if ($row['Attendance_ID'] === null) {
        return 'Absent';
    }

    return $row['Attendance_Status'] ?: 'Incomplete';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>RailCrew | Attendance Records</title>

    <!-- Google Fonts: same as Admin Dashboard -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <!-- Shared website stylesheet -->
    <link rel="stylesheet" href="css/style.css">

    <!-- Attendance page stylesheet -->
    <link rel="stylesheet" href="css/attendance.css">
</head>

<body>

<div class="main-container">

    <!-- SIDEBAR: same as Admin Dashboard -->
    <aside class="sidebar">

        <div class="sidebar-logo">
            <img src="image/logo.png" alt="RailCrew Logo">
        </div>

        <ul class="sidebar-menu">

            <li>
                <a href="admin_dashboard.php">
                    <i class="fa-solid fa-gauge-high"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li>
                <a href="staff_management.php">
                    <i class="fa-solid fa-id-card"></i>
                    <span>Staff Directory</span>
                </a>
            </li>

            <li>
                <a href="trainmanage/train_management.php">
                    <i class="fa-solid fa-train"></i>
                    <span>Train Fleet</span>
                </a>
            </li>

            <li>
                <a href="trainmanage/train_run_management.php">
                    <i class="fa-solid fa-route"></i>
                    <span>Train Operations</span>
                </a>
            </li>

            <li>
                <a href="crew-roster.php">
                    <i class="fa-solid fa-clipboard-list"></i>
                    <span>Crew Scheduling</span>
                </a>
            </li>

            <li>
                <a href="attendance.php" class="active">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>Attendance Records</span>
                </a>
            </li>

            <li>
                <a href="certification.php">
                    <i class="fa-solid fa-certificate"></i>
                    <span>Certification</span>
                </a>
            </li>

            <li>
                <a href="duty-hours.php">
                    <i class="fa-solid fa-clock"></i>
                    <span>Duty Hours &amp; Rest</span>
                </a>
            </li>

            <li>
                <a href="standby.php">
                    <i class="fa-solid fa-user-clock"></i>
                    <span>Standby Crew</span>
                </a>
            </li>

            <li>
                <a href="leave.php">
                    <i class="fa-solid fa-calendar-minus"></i>
                    <span>Leave Requests</span>
                </a>
            </li>

            <li>
                <a href="crew-replacement.php">
                    <i class="fa-solid fa-users-gear"></i>
                    <span>Crew Replacement</span>
                </a>
            </li>

            <li>
                <a href="settings.php">
                    <i class="fa-solid fa-gear"></i>
                    <span>Settings</span>
                </a>
            </li>

            <li>
                <a href="logout.php">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Sign Out</span>
                </a>
            </li>

        </ul>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- NAVBAR: same as Admin Dashboard -->
        <div class="navbar">
            <h2>Attendance Records</h2>

            <div class="admin-profile">
                <i class="fa-solid fa-circle-user"></i>
                <span><?= htmlspecialchars($admin_name) ?></span>
            </div>
        </div>

        <div class="attendance-page">

            <!-- PAGE HEADER -->
            <section class="page-header">
                <h1>Attendance &amp; Shift Records</h1>
                <p>
                    Review crew attendance, monitor completed shifts
                    and identify missing attendance records.
                </p>
            </section>

            <!-- SUMMARY CARDS -->
            <section class="dashboard-cards">

                <div class="dashboard-card">
                    <div class="card-top">
                        <p>Total Assignments</p>
                        <div class="card-icon">
                            <i class="fa-solid fa-clipboard-list"></i>
                        </div>
                    </div>
                    <h2><?= $total ?></h2>
                </div>

                <div class="dashboard-card">
                    <div class="card-top">
                        <p>Present</p>
                        <div class="card-icon">
                            <i class="fa-solid fa-user-check"></i>
                        </div>
                    </div>
                    <h2><?= $present ?></h2>
                </div>

                <div class="dashboard-card">
                    <div class="card-top">
                        <p>Late</p>
                        <div class="card-icon card-icon-gold">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                    </div>
                    <h2><?= $late ?></h2>
                </div>

                <div class="dashboard-card">
                    <div class="card-top">
                        <p>Absent</p>
                        <div class="card-icon card-icon-red">
                            <i class="fa-solid fa-user-xmark"></i>
                        </div>
                    </div>
                    <h2><?= $absent ?></h2>
                </div>

                <div class="dashboard-card">
                    <div class="card-top">
                        <p>Incomplete</p>
                        <div class="card-icon card-icon-gold">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>
                    </div>
                    <h2><?= $incomplete ?></h2>
                </div>

                <div class="dashboard-card">
                    <div class="card-top">
                        <p>Completed Shifts</p>
                        <div class="card-icon">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                    </div>
                    <h2><?= $completedShifts ?></h2>
                </div>

            </section>

            <!-- SEARCH AND FILTER -->
            <section class="section attendance-section">

                <div class="section-title">
                    <h2>Search and Filter Records</h2>
                </div>

                <form method="GET" class="attendance-filters">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search Staff ID or Name"
                        value="<?= displayValue($search) ?>"
                    >

                    <input
                        type="date"
                        name="date"
                        value="<?= displayValue($date) ?>"
                    >

                    <select name="status">
                        <option value="">All Statuses</option>

                        <option value="Present"
                            <?= $status === 'Present' ? 'selected' : '' ?>>
                            Present
                        </option>

                        <option value="Late"
                            <?= $status === 'Late' ? 'selected' : '' ?>>
                            Late
                        </option>

                        <option value="Absent"
                            <?= $status === 'Absent' ? 'selected' : '' ?>>
                            Absent
                        </option>

                        <option value="Incomplete"
                            <?= $status === 'Incomplete' ? 'selected' : '' ?>>
                            Incomplete
                        </option>
                    </select>

                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        Search
                    </button>

                    <a href="attendance.php" class="btn btn-secondary">
                        <i class="fa-solid fa-rotate-left"></i>
                        Reset
                    </a>

                </form>

            </section>

            <!-- ATTENDANCE RECORDS -->
            <section class="section attendance-section">

                <div class="section-title">
                    <h2>Attendance Records</h2>
                    <span class="record-count">
                        <?= $total ?> record(s)
                    </span>
                </div>

                <?php if ($total > 0): ?>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Assignment ID</th>
                                <th>Staff ID</th>
                                <th>Staff Name</th>
                                <th>Train Run ID</th>
                                <th>Train Name</th>
                                <th>Train Number</th>
                                <th>Duty Position</th>
                                <th>Assignment Date</th>
                                <th>Sign-In Time</th>
                                <th>Sign-Off Time</th>
                                <th>Attendance Status</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($records as $row): ?>

                            <?php
                            $currentStatus = displayStatus($row);
                            $statusClass = strtolower($currentStatus);
                            ?>

                            <tr>
                                <td><?= displayValue($row['Assignment_ID']) ?></td>
                                <td><?= displayValue($row['Staff_ID']) ?></td>
                                <td><?= displayValue($row['Full_Name']) ?></td>
                                <td><?= displayValue($row['Train_Run_ID']) ?></td>
                                <td><?= displayValue($row['Train_Name']) ?></td>
                                <td><?= displayValue($row['Train_Number']) ?></td>
                                <td><?= displayValue($row['Duty_Position']) ?></td>
                                <td><?= displayValue($row['Assignment_Date']) ?></td>
                                <td><?= displayValue($row['Sign_In_Time']) ?></td>
                                <td><?= displayValue($row['Sign_Off_Time']) ?></td>

                                <td>
                                    <span class="attendance-status <?= displayValue($statusClass) ?>">
                                        <?= displayValue($currentStatus) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php else: ?>

                    <p class="empty">
                        No attendance or assignment records found.
                    </p>

                <?php endif; ?>

            </section>

            <!-- HISTORICAL AND COMPLETED SHIFT RECORDS -->
            <section class="section attendance-section">

                <div class="section-title">
                    <h2>Historical and Completed Shift Records</h2>
                </div>

                <?php if ($total > 0): ?>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Staff ID</th>
                                <th>Staff Name</th>
                                <th>Train Run ID</th>
                                <th>Train Number</th>
                                <th>Duty Position</th>
                                <th>Assignment Date</th>
                                <th>Scheduled Departure</th>
                                <th>Scheduled Arrival</th>
                                <th>Actual Sign-In</th>
                                <th>Actual Sign-Off</th>
                                <th>Shift Status</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($records as $row): ?>

                            <?php
                            $completed = !empty($row['Sign_In_Time']) &&
                                         !empty($row['Sign_Off_Time']);
                            ?>

                            <tr>
                                <td><?= displayValue($row['Staff_ID']) ?></td>
                                <td><?= displayValue($row['Full_Name']) ?></td>
                                <td><?= displayValue($row['Train_Run_ID']) ?></td>
                                <td><?= displayValue($row['Train_Number']) ?></td>
                                <td><?= displayValue($row['Duty_Position']) ?></td>
                                <td><?= displayValue($row['Assignment_Date']) ?></td>
                                <td><?= displayValue($row['Departure_DateTime']) ?></td>
                                <td><?= displayValue($row['Arrival_DateTime']) ?></td>
                                <td><?= displayValue($row['Sign_In_Time']) ?></td>
                                <td><?= displayValue($row['Sign_Off_Time']) ?></td>

                                <td>
                                    <span class="attendance-status <?= $completed ? 'completed' : 'incomplete' ?>">
                                        <?= $completed ? 'Completed' : 'Incomplete' ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php else: ?>

                    <p class="empty">No shift records found.</p>

                <?php endif; ?>

            </section>

            <!-- MISSING ATTENDANCE RECORDS -->
            <section class="section attendance-section">

                <div class="section-title">
                    <h2>Missing Attendance Records</h2>
                </div>

                <div class="missing-grid">

                    <div class="missing-item">
                        <div class="missing-icon">
                            <i class="fa-solid fa-right-to-bracket"></i>
                        </div>
                        <div>
                            <p>Missing Sign-In Records</p>
                            <h3><?= $missingSignIn ?></h3>
                        </div>
                    </div>

                    <div class="missing-item">
                        <div class="missing-icon">
                            <i class="fa-solid fa-right-from-bracket"></i>
                        </div>
                        <div>
                            <p>Missing Sign-Off Records</p>
                            <h3><?= $missingSignOff ?></h3>
                        </div>
                    </div>

                </div>

            </section>

            <!-- ATTENDANCE REPORT -->
            <section class="section attendance-section report-section">

                <div>
                    <h2>Attendance Report</h2>
                    <p>
                        Generate a printable report using the current
                        search and filter results.
                    </p>
                </div>

                <button
                    type="button"
                    class="btn btn-primary report-btn"
                    onclick="window.print()"
                >
                    <i class="fa-solid fa-print"></i>
                    Print / Save Report
                </button>

            </section>

        </div>

    </main>

</div>

</body>
</html>
