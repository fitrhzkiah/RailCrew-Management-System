
<?php
require_once __DIR__ . '/includes/account-auth.php';

date_default_timezone_set('Asia/Kuala_Lumpur');
$conn->query("SET time_zone = '+08:00'");

// Check login
$user = currentUser($conn);

if (!$user) {
    header("Location: login.html");
    exit;
}

// Staff-only access
if ($user['Account_Role'] !== 'Staff') {
    header("Location: admin_dashboard.php");
    exit;
}

$csrfToken = csrfToken();

// Retrieve today's assignments
$sql = "
    SELECT
        ca.Assignment_ID,
        ca.Duty_Position,
        ca.Assignment_Date,
        ca.Assignment_Status,
        tr.Train_Run_ID,
        tr.Departure_DateTime,
        tr.Arrival_DateTime,
        t.Train_Number,
        t.Train_Name,
        r.Origin_Station,
        r.Destination_Station,
        a.Attendance_ID,
        a.Sign_In_Time,
        a.Sign_Off_Time,
        a.Attendance_Status
    FROM crew_assignment ca
    LEFT JOIN train_run tr
        ON ca.Train_Run_ID = tr.Train_Run_ID
    LEFT JOIN train t
        ON tr.Train_ID = t.Train_ID
    LEFT JOIN route r
        ON tr.Route_ID = r.Route_ID
    LEFT JOIN attendance a
        ON ca.Assignment_ID = a.Assignment_ID
    WHERE ca.Staff_ID = ?
      AND ca.Assignment_Date = CURDATE()
      AND (ca.Assignment_Status IS NULL
           OR ca.Assignment_Status != 'Cancelled')
    ORDER BY tr.Departure_DateTime ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user['Staff_ID']);
$stmt->execute();

$result = $stmt->get_result();
$assignments = [];

while ($row = $result->fetch_assoc()) {
    $assignments[] = $row;
}

$stmt->close();

function e($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function formatDateTime($value) {
    if (!$value) {
        return 'Not recorded';
    }

    return date('d M Y, h:i A', strtotime($value));
}

function getAttendanceStatus($assignment) {
    if (empty($assignment['Sign_In_Time'])) {
        return ['Pending', 'pending'];
    }

    if (empty($assignment['Sign_Off_Time'])) {
        return ['Incomplete', 'incomplete'];
    }

    $status = $assignment['Attendance_Status'] ?: 'Present';

    return [$status, strtolower($status)];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>RailCrew | Crew Sign-In / Sign-Off</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
          rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/crew_attendance.css?v=11">

</head>

<body class="crew-attendance-page">

<div class="main-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-logo">
            <img src="image/logo.png" alt="RailCrew Logo">
        </div>

        <ul class="sidebar-menu">

            <li>
                <a href="leave_requests.php">
                    <i class="fa-solid fa-calendar-minus"></i>
                    <span>Leave Requests</span>
                </a>
            </li>

            <li>
                <a href="crew_attendance.php" class="active">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>Crew Sign In / Sign Off</span>
                </a>
            </li>

            <li>
                <a href="settings.html">
                    <i class="fa-solid fa-gear"></i>
                    <span>Settings</span>
                </a>
            </li>

            <li>
                <a href="#" id="logoutButton">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Sign Out</span>
                </a>
            </li>

        </ul>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- NAVBAR -->
        <div class="navbar">

            <h2>Crew Sign-In / Sign-Off</h2>

            <div class="admin-profile">
                <i class="fa-solid fa-circle-user"></i>
                <span><?= e($user['Full_Name']) ?></span>
            </div>

        </div>


        <!-- PAGE HEADER -->
        <section class="page-header">

            <h1>Crew Sign-In / Sign-Off</h1>

            <p>
                Record your attendance for today's assigned duties.
            </p>

        </section>


        <!-- STAFF INFORMATION -->
        <section class="crew-staff-card">

            <div class="crew-card-heading">

                <div class="crew-card-icon">
                    <i class="fa-solid fa-user"></i>
                </div>

                <div>
                    <h3>Staff Information</h3>
                    <p>Your registered staff information.</p>
                </div>

            </div>

            <div class="crew-info-grid">

                <div class="crew-info-item">
                    <small>Staff ID</small>
                    <strong><?= e($user['Staff_ID']) ?></strong>
                </div>

                <div class="crew-info-item">
                    <small>Staff Name</small>
                    <strong><?= e($user['Full_Name']) ?></strong>
                </div>

                <div class="crew-info-item">
                    <small>Department</small>
                    <strong><?= e($user['Department'] ?? 'Not available') ?></strong>
                </div>

                <div class="crew-info-item">
                    <small>Job Position</small>
                    <strong><?= e($user['Job_Position'] ?? 'Not available') ?></strong>
                </div>

            </div>

        </section>


        <!-- MESSAGE -->
        <div id="message" class="crew-message" role="alert"></div>


        <!-- ASSIGNED DUTIES -->
        <section class="crew-duty-section">

            <div class="crew-section-heading">

                <div>
                    <h2>Today's Assigned Duties</h2>
                    <p>View your train assignments and record attendance.</p>
                </div>

                <span class="crew-date">
                    <i class="fa-solid fa-calendar-day"></i>
                    <?= date('d M Y') ?>
                </span>

            </div>


            <?php if (count($assignments) > 0): ?>

                <?php foreach ($assignments as $assignment): ?>

                    <?php
                    [$status, $statusClass] =
                        getAttendanceStatus($assignment);
                    ?>

                    <div class="crew-assignment-card">

                        <!-- ASSIGNMENT HEADER -->
                        <div class="crew-assignment-heading">

                            <div class="crew-train-heading">

                                <div class="crew-train-icon">
                                    <i class="fa-solid fa-train"></i>
                                </div>

                                <div>
                                    <h3>
                                        Train Run:
                                        <?= e($assignment['Train_Run_ID']) ?>
                                    </h3>

                                    <p>
                                        <?= e($assignment['Train_Name'] ?: 'Train assignment') ?>
                                    </p>
                                </div>

                            </div>

                            <span class="crew-status <?= e($statusClass) ?>">
                                <?= e($status) ?>
                            </span>

                        </div>


                        <!-- TRAIN DETAILS -->
                        <div class="crew-details-heading">
                            <i class="fa-solid fa-circle-info"></i>
                            Assignment Details
                        </div>

                        <div class="crew-assignment-grid">

                            <div class="crew-info-item">
                                <small>Assignment ID</small>
                                <strong><?= e($assignment['Assignment_ID']) ?></strong>
                            </div>

                            <div class="crew-info-item">
                                <small>Train Number</small>
                                <strong><?= e($assignment['Train_Number'] ?: '-') ?></strong>
                            </div>

                            <div class="crew-info-item">
                                <small>Duty Position</small>
                                <strong><?= e($assignment['Duty_Position']) ?></strong>
                            </div>

                            <div class="crew-info-item">
                                <small>Train Name</small>
                                <strong><?= e($assignment['Train_Name'] ?: '-') ?></strong>
                            </div>

                            <div class="crew-info-item">
                                <small>Origin Station</small>
                                <strong><?= e($assignment['Origin_Station'] ?: '-') ?></strong>
                            </div>

                            <div class="crew-info-item">
                                <small>Destination Station</small>
                                <strong><?= e($assignment['Destination_Station'] ?: '-') ?></strong>
                            </div>

                            <div class="crew-info-item">
                                <small>Scheduled Departure</small>
                                <strong><?= e(formatDateTime($assignment['Departure_DateTime'])) ?></strong>
                            </div>

                            <div class="crew-info-item">
                                <small>Scheduled Arrival</small>
                                <strong><?= e(formatDateTime($assignment['Arrival_DateTime'])) ?></strong>
                            </div>

                        </div>


                        <!-- ATTENDANCE RECORDS -->
                        <div class="crew-time-section">

                            <div class="crew-details-heading">
                                <i class="fa-solid fa-clock"></i>
                                Attendance Records
                            </div>

                            <div class="crew-time-grid">

                                <div class="crew-time-box">

                                    <div class="crew-time-icon signin-icon">
                                        <i class="fa-solid fa-right-to-bracket"></i>
                                    </div>

                                    <div>
                                        <small>Sign-In Time</small>
                                        <strong>
                                            <?= e(formatDateTime($assignment['Sign_In_Time'])) ?>
                                        </strong>
                                    </div>

                                </div>


                                <div class="crew-time-box">

                                    <div class="crew-time-icon signoff-icon">
                                        <i class="fa-solid fa-right-from-bracket"></i>
                                    </div>

                                    <div>
                                        <small>Sign-Off Time</small>
                                        <strong>
                                            <?= e(formatDateTime($assignment['Sign_Off_Time'])) ?>
                                        </strong>
                                    </div>

                                </div>

                            </div>

                        </div>


                        <!-- BUTTONS -->
                        <div class="crew-attendance-actions">

                            <button
                                type="button"
                                class="crew-signin-btn"
                                onclick="recordAttendance('sign-in', <?= json_encode($assignment['Assignment_ID']) ?>)"
                                <?= !empty($assignment['Sign_In_Time']) ? 'disabled' : '' ?>
                            >
                                <i class="fa-solid fa-right-to-bracket"></i>

                                <?= !empty($assignment['Sign_In_Time'])
                                    ? 'Already Signed In'
                                    : 'Sign In' ?>
                            </button>


                            <button
                                type="button"
                                class="crew-signoff-btn"
                                onclick="recordAttendance('sign-off', <?= json_encode($assignment['Assignment_ID']) ?>)"
                                <?= empty($assignment['Sign_In_Time']) || !empty($assignment['Sign_Off_Time']) ? 'disabled' : '' ?>
                            >
                                <i class="fa-solid fa-right-from-bracket"></i>

                                <?= !empty($assignment['Sign_Off_Time'])
                                    ? 'Already Signed Off'
                                    : 'Sign Off' ?>
                            </button>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="crew-empty-state">

                    <div class="crew-empty-icon">
                        <i class="fa-solid fa-calendar-xmark"></i>
                    </div>

                    <h3>No Assigned Duties Today</h3>

                    <p>
                        You currently have no train assignments for today.
                    </p>

                </div>

            <?php endif; ?>

        </section>

    </main>

</div>


<script>
const csrfToken = <?= json_encode($csrfToken) ?>;


// SIGN IN / SIGN OFF
async function recordAttendance(action, assignmentId) {

    const confirmation = action === 'sign-in'
        ? 'Are you sure you want to sign in?'
        : 'Are you sure you want to sign off?';

    if (!confirm(confirmation)) {
        return;
    }

    const message = document.getElementById('message');

    const endpoint = action === 'sign-in'
        ? 'api/sign-in.php'
        : 'api/sign-off.php';

    try {

        const response = await fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                assignment_id: assignmentId,
                csrf_token: csrfToken
            })
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Attendance action failed.');
        }

        alert(data.message);
        window.location.reload();

    } catch (error) {

        message.textContent = error.message;
        message.className = 'crew-message error';

    }
}


// SIGN OUT
document.getElementById('logoutButton').addEventListener('click', async function(event) {

    event.preventDefault();

    if (!confirm('Are you sure you want to sign out?')) {
        return;
    }

    try {

        const response = await fetch('api/logout.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                csrf_token: csrfToken
            })
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Unable to sign out.');
        }

        window.location.replace(data.redirect);

    } catch (error) {

        const message = document.getElementById('message');
        message.textContent = error.message;
        message.className = 'crew-message error';

    }

});
</script>

</body>
</html>
