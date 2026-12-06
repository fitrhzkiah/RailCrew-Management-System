<?php

require_once __DIR__ . '/includes/account-auth.php';


$user = currentUser($conn);

if (!$user || $user['Account_Role'] !== 'Admin') {

    header("Location: login.html");
    exit();
}

$admin_name = $user['Full_Name'] ?? 'Admin';


$MIN_CREW_PER_RUN = 3;
$ALERT_DAYS_AHEAD = 7;
$CERT_EXPIRY_DAYS = 30;    

function fetch_value(mysqli $conn, string $sql, $default = 0) {
    try {
        $result = $conn->query($sql);
        if ($result && ($row = $result->fetch_row())) {
            return $row[0];
        }
    } catch (Throwable $e) {
    }
    return $default;
}

function fetch_rows(mysqli $conn, string $sql): array {
    try {
        $result = $conn->query($sql);
        if ($result) {
            return $result->fetch_all(MYSQLI_ASSOC);
        }
    } catch (Throwable $e) {
    }
    return [];
}

function status_class(string $status): string {
    return 'status-' . strtolower(str_replace(' ', '-', $status));
}

$total_staff    = fetch_value($conn, "SELECT COUNT(*) FROM staff");
$active_staff   = fetch_value($conn, "SELECT COUNT(*) FROM staff WHERE employment_status = 'Active'");
$inactive_staff = fetch_value($conn, "SELECT COUNT(*) FROM staff WHERE employment_status <> 'Active'");

$upcoming_runs  = fetch_value($conn, "SELECT COUNT(*) FROM train_run
                                      WHERE status = 'Scheduled' AND departure_datetime >= NOW()");

$pending_leave  = fetch_value($conn, "SELECT COUNT(*) FROM leave_application WHERE status = 'Pending'");
$pending_replacements = fetch_value($conn, "SELECT COUNT(*) FROM crew_replacement WHERE status = 'Pending'");

$runs = fetch_rows($conn, "
    SELECT tr.train_run_id,
           t.train_name,
           r.origin_station,
           r.destination_station,
           tr.departure_datetime,
           tr.status,
           (SELECT COUNT(*) FROM crew_assignment ca
             WHERE ca.train_run_id = tr.train_run_id) AS crew_count
    FROM train_run tr
    JOIN train t ON tr.train_id = t.train_id
    JOIN route r ON tr.route_id = r.route_id
    WHERE tr.departure_datetime >= NOW()
      AND tr.status = 'Scheduled'
    ORDER BY tr.departure_datetime ASC
    LIMIT 5
");

$runs_fully_crewed = 0;
$runs_understaffed = 0;
$crew_summary = fetch_rows($conn, "
    SELECT tr.train_run_id,
           COUNT(ca.assignment_id) AS crew_count
    FROM train_run tr
    LEFT JOIN crew_assignment ca ON ca.train_run_id = tr.train_run_id
    WHERE tr.status = 'Scheduled' AND tr.departure_datetime >= NOW()
    GROUP BY tr.train_run_id
");
foreach ($crew_summary as $row) {
    if ((int)$row['crew_count'] >= $MIN_CREW_PER_RUN) {
        $runs_fully_crewed++;
    } else {
        $runs_understaffed++;
    }
}

$alerts = [];

$short_runs = fetch_rows($conn, "
    SELECT tr.train_run_id, tr.departure_datetime, COUNT(ca.assignment_id) AS crew_count
    FROM train_run tr
    LEFT JOIN crew_assignment ca ON ca.train_run_id = tr.train_run_id
    WHERE tr.status = 'Scheduled'
      AND tr.departure_datetime BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL $ALERT_DAYS_AHEAD DAY)
    GROUP BY tr.train_run_id, tr.departure_datetime
    HAVING crew_count < $MIN_CREW_PER_RUN
    ORDER BY tr.departure_datetime ASC
    LIMIT 5
");
foreach ($short_runs as $row) {
    $alerts[] = [
        'icon'    => 'fa-triangle-exclamation',
        'type'    => 'warning',
        'message' => "Train run {$row['train_run_id']} has only {$row['crew_count']} of {$MIN_CREW_PER_RUN} crew assigned.",
        'time'    => date('d M Y, h:i A', strtotime($row['departure_datetime'])),
    ];
}

$expiring = fetch_rows($conn, "
    SELECT s.full_name, c.certification_name, c.expiry_date
    FROM certification c
    JOIN staff s ON c.staff_id = s.staff_id
    WHERE c.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL $CERT_EXPIRY_DAYS DAY)
    ORDER BY c.expiry_date ASC
    LIMIT 3
");
foreach ($expiring as $row) {
    $alerts[] = [
        'icon'    => 'fa-certificate',
        'type'    => 'warning',
        'message' => "{$row['full_name']}'s {$row['certification_name']} is expiring soon.",
        'time'    => 'Expires ' . date('d M Y', strtotime($row['expiry_date'])),
    ];
}

if ($pending_leave > 0) {
    $alerts[] = [
        'icon'    => 'fa-calendar-minus',
        'type'    => 'info',
        'message' => "$pending_leave leave application(s) are waiting for review.",
        'time'    => 'Action needed',
    ];
}

if ($pending_replacements > 0) {
    $alerts[] = [
        'icon'    => 'fa-users-gear',
        'type'    => 'info',
        'message' => "$pending_replacements crew replacement request(s) are still pending.",
        'time'    => 'Action needed',
    ];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>RailCrew | Admin Dashboard</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>

<body>

<div class="main-container">

    <aside class="sidebar">

        <div class="sidebar-logo">
            <img src="image/logo.png" alt="RailCrew Logo">
        </div>

        <ul class="sidebar-menu">

            <li><a href="admin_dashboard.php" class="active">
                <i class="fa-solid fa-gauge-high"></i><span>Dashboard</span>
            </a></li>

            <li><a href="staff_management.php">
                <i class="fa-solid fa-id-card"></i><span>Staff Directory</span>
            </a></li>

            <li><a href="RailCrew/train_management.php">
                <i class="fa-solid fa-train"></i><span>Train Fleet</span>
            </a></li>

            <li><a href="RailCrew/train_run_management.php">
                <i class="fa-solid fa-route"></i><span>Train Operations</span>
            </a></li>

            <li><a href="crew-roster.php">
                <i class="fa-solid fa-clipboard-list"></i><span>Crew Scheduling</span>
            </a></li>

            <li><a href="attendance.php">
                <i class="fa-solid fa-calendar-check"></i><span>Attendance Records</span>
            </a></li>

            <li><a href="certification.php">
                <i class="fa-solid fa-certificate"></i><span>Certification</span>
            </a></li>

            <li><a href="duty-hours.php">
                <i class="fa-solid fa-clock"></i><span>Duty Hours &amp; Rest</span>
            </a></li>

            <li><a href="standby.php">
                <i class="fa-solid fa-user-clock"></i><span>Standby Crew</span>
            </a></li>

            <li><a href="leave.php">
                <i class="fa-solid fa-calendar-minus"></i><span>Leave Requests</span>
            </a></li>

            <li><a href="crew-replacement.php">
                <i class="fa-solid fa-users-gear"></i><span>Crew Replacement</span>
            </a></li>

            <li><a href="settings.php">
                <i class="fa-solid fa-gear"></i><span>Settings</span>
            </a></li>

            <li><a href="logout.php">
                <i class="fa-solid fa-right-from-bracket"></i><span>Sign Out</span>
            </a></li>

        </ul>

    </aside>

    <main class="main-content">

        <div class="navbar">
            <h2>Dashboard</h2>

            <div class="admin-profile">
                <i class="fa-solid fa-circle-user"></i>
                <span><?= htmlspecialchars($admin_name) ?></span>
            </div>
        </div>

        <section class="page-header">
            <h1>Welcome Back, <?= htmlspecialchars($admin_name) ?>!</h1>
            <p>Here's an overview of your railway operations today.</p>
        </section>

        <section class="dashboard-cards">

            <div class="dashboard-card">
                <div class="card-top">
                    <p>Total Registered Staff</p>
                    <div class="card-icon"><i class="fa-solid fa-users"></i></div>
                </div>
                <h2><?= (int)$total_staff ?></h2>
            </div>

            <div class="dashboard-card">
                <div class="card-top">
                    <p>Active Staff</p>
                    <div class="card-icon"><i class="fa-solid fa-user-check"></i></div>
                </div>
                <h2><?= (int)$active_staff ?></h2>
            </div>

            <div class="dashboard-card">
                <div class="card-top">
                    <p>Inactive Staff</p>
                    <div class="card-icon card-icon-red"><i class="fa-solid fa-user-slash"></i></div>
                </div>
                <h2><?= (int)$inactive_staff ?></h2>
            </div>

            <div class="dashboard-card">
                <div class="card-top">
                    <p>Upcoming Train Runs</p>
                    <div class="card-icon"><i class="fa-solid fa-train"></i></div>
                </div>
                <h2><?= (int)$upcoming_runs ?></h2>
            </div>

            <div class="dashboard-card">
                <div class="card-top">
                    <p>Pending Leave Applications</p>
                    <div class="card-icon card-icon-gold"><i class="fa-solid fa-calendar-minus"></i></div>
                </div>
                <h2><?= (int)$pending_leave ?></h2>
            </div>

            <div class="dashboard-card">
                <div class="card-top">
                    <p>Replacement Requests</p>
                    <div class="card-icon card-icon-gold"><i class="fa-solid fa-users-gear"></i></div>
                </div>
                <h2><?= (int)$pending_replacements ?></h2>
            </div>

        </section>

        <section class="quick-links">
            <a href="staff_management.php" class="btn btn-primary"><i class="fa-solid fa-id-card"></i> Manage Staff</a>
            <a href="train-operations.php" class="btn btn-primary"><i class="fa-solid fa-route"></i> Train Runs</a>
            <a href="crew-roster.php" class="btn btn-primary"><i class="fa-solid fa-clipboard-list"></i> Crew Roster</a>
            <a href="leave.php" class="btn btn-secondary"><i class="fa-solid fa-calendar-minus"></i> Leave Requests</a>
            <a href="crew-replacement.php" class="btn btn-secondary"><i class="fa-solid fa-users-gear"></i> Replacements</a>
        </section>

        <section class="dashboard-lower">

            <div class="dashboard-left">

                <div class="card train-section">
                    <h3>Upcoming Train Runs</h3>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Run ID</th>
                                    <th>Train</th>
                                    <th>Route</th>
                                    <th>Departure</th>
                                    <th>Crew</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>
                            <?php if (count($runs) > 0): ?>
                                <?php foreach ($runs as $row): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['train_run_id']) ?></td>
                                        <td><?= htmlspecialchars($row['train_name']) ?></td>
                                        <td><?= htmlspecialchars($row['origin_station']) ?> - <?= htmlspecialchars($row['destination_station']) ?></td>
                                        <td><?= date('d M, h:i A', strtotime($row['departure_datetime'])) ?></td>
                                        <td>
                                            <?php if ((int)$row['crew_count'] >= $MIN_CREW_PER_RUN): ?>
                                                <span class="status status-active"><?= (int)$row['crew_count'] ?> assigned</span>
                                            <?php else: ?>
                                                <span class="status status-inactive"><?= (int)$row['crew_count'] ?> / <?= $MIN_CREW_PER_RUN ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status <?= status_class($row['status']) ?>">
                                                <?= htmlspecialchars($row['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="empty-row">No upcoming train runs found.</td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- CREW SCHEDULING SUMMARY -->
                <div class="card crew-summary">
                    <h3>Crew Scheduling Summary</h3>

                    <div class="summary-grid">
                        <div class="summary-item">
                            <h4><?= (int)$upcoming_runs ?></h4>
                            <p>Scheduled Runs</p>
                        </div>
                        <div class="summary-item">
                            <h4 class="text-green"><?= $runs_fully_crewed ?></h4>
                            <p>Fully Crewed</p>
                        </div>
                        <div class="summary-item">
                            <h4 class="text-red"><?= $runs_understaffed ?></h4>
                            <p>Need More Crew</p>
                        </div>
                    </div>
                </div>

            </div>


            <!-- RIGHT COLUMN: NOTIFICATIONS -->
            <div class="card notification-section">
                <h3>Notifications &amp; Alerts</h3>

                <?php if (count($alerts) > 0): ?>
                    <?php foreach ($alerts as $alert): ?>
                        <div class="notification-item <?= $alert['type'] ?>">
                            <i class="fa-solid <?= $alert['icon'] ?>"></i>
                            <div>
                                <p><?= htmlspecialchars($alert['message']) ?></p>
                                <small><?= htmlspecialchars($alert['time']) ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-notification">
                        <i class="fa-solid fa-circle-check"></i>
                        <p>No new alerts at the moment.</p>
                    </div>
                <?php endif; ?>
            </div>

        </section>

    </main>

</div>

</body>
</html>