<?php

require_once __DIR__ . '/includes/account-auth.php';

$user = currentUser($conn);

if (!$user || $user['Account_Role'] !== 'Admin') {
    header("Location: login.html");
    exit();
}

$admin_name = $user['Full_Name'] ?? 'Admin';

// Get Staff ID from URL
$staff_id = $_GET['id'] ?? '';

if (empty($staff_id)) {
    header("Location: staff_management.php");
    exit();
}

// Retrieve staff information
$stmt = $conn->prepare("
    SELECT
        Staff_ID,
        Full_Name,
        Email,
        Phone_Number,
        Department,
        Job_Position,
        Employment_Status
    FROM staff
    WHERE Staff_ID = ?
");

$stmt->bind_param("s", $staff_id);
$stmt->execute();

$result = $stmt->get_result();
$staff = $result->fetch_assoc();

$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Staff Details | RailCrew</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/staff_view.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">

</head>

<body>

<div class="main-container">

    <!-- Sidebar -->
    <aside class="sidebar">

        <div class="sidebar-logo">
            <img src="image/logo.png" alt="RailCrew Logo">
        </div>

        <ul class="sidebar-menu">

            <li>
                <a href="admin_dashboard.php">
                    <i class="fa-solid fa-gauge"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="active">
                <a href="staff_management.php">
                    <i class="fa-solid fa-users"></i>
                    <span>Staff Management</span>
                </a>
            </li>

            <li>
                <a href="train.php">
                    <i class="fa-solid fa-train"></i>
                    <span>Train Management</span>
                </a>
            </li>

            <li>
                <a href="train-operations.php">
                    <i class="fa-solid fa-gears"></i>
                    <span>Train Operations</span>
                </a>
            </li>

            <li>
                <a href="crew-roster.php">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span>Crew Roster</span>
                </a>
            </li>

            <li>
                <a href="attendance.php">
                    <i class="fa-solid fa-clipboard-check"></i>
                    <span>Attendance</span>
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
                    <span>Duty Hours & Rest</span>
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
                    <span>Leave Management</span>
                </a>
            </li>

            <li>
                <a href="crew-replacement.php">
                    <i class="fa-solid fa-people-arrows"></i>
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
                    <span>Logout</span>
                </a>
            </li>

        </ul>

    </aside>


    <!-- Main Content -->
    <main class="main-content">

        <!-- Navbar -->
        <div class="navbar">

            <div class="navbar-left">
                <h3>RailCrew Management System</h3>
            </div>

            <div class="navbar-right">
                <i class="fa-solid fa-user-circle"></i>
                <span><?php echo htmlspecialchars($admin_name); ?></span>
            </div>

        </div>


        <!-- Page Header -->
        <div class="page-header">

            <div>
                <h1>Staff Details</h1>
                <p>View complete information about the selected staff member.</p>
            </div>

        </div>


        <?php if ($staff): ?>

            <div class="staff-view-card">

                <div class="staff-view-header">

                    <div>

                        <h2>
                            <i class="fa-solid fa-user"></i>
                            <?php echo htmlspecialchars($staff['Full_Name'] ?? ''); ?>
                        </h2>

                        <p class="staff-id-label">
                            Staff ID: <?php echo htmlspecialchars($staff['Staff_ID']); ?>
                        </p>

                    </div>


                    <div>

                        <?php if ($staff['Employment_Status'] === 'Active'): ?>

                            <span class="status-badge status-active">
                                <i class="fa-solid fa-circle-check"></i>
                                Active
                            </span>

                        <?php else: ?>

                            <span class="status-badge status-inactive">
                                <i class="fa-solid fa-circle-xmark"></i>
                                Inactive
                            </span>

                        <?php endif; ?>

                    </div>

                </div>


                <!-- Staff Information -->
                <div class="staff-details-grid">

                    <div class="detail-item">

                        <span class="detail-label">
                            <i class="fa-solid fa-id-card"></i>
                            Staff ID
                        </span>

                        <div class="detail-value">
                            <?php echo htmlspecialchars($staff['Staff_ID']); ?>
                        </div>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            <i class="fa-solid fa-user"></i>
                            Full Name
                        </span>

                        <div class="detail-value">
                            <?php echo htmlspecialchars($staff['Full_Name'] ?? '-'); ?>
                        </div>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            <i class="fa-solid fa-envelope"></i>
                            Email Address
                        </span>

                        <div class="detail-value">
                            <?php echo htmlspecialchars($staff['Email'] ?? '-'); ?>
                        </div>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            <i class="fa-solid fa-phone"></i>
                            Phone Number
                        </span>

                        <div class="detail-value">
                            <?php echo htmlspecialchars($staff['Phone_Number'] ?? '-'); ?>
                        </div>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            <i class="fa-solid fa-building"></i>
                            Department
                        </span>

                        <div class="detail-value">
                            <?php echo htmlspecialchars($staff['Department'] ?? '-'); ?>
                        </div>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            <i class="fa-solid fa-briefcase"></i>
                            Job Position
                        </span>

                        <div class="detail-value">
                            <?php echo htmlspecialchars($staff['Job_Position'] ?? '-'); ?>
                        </div>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            <i class="fa-solid fa-toggle-on"></i>
                            Employment Status
                        </span>

                        <div class="detail-value">
                            <?php echo htmlspecialchars($staff['Employment_Status'] ?? '-'); ?>
                        </div>

                    </div>

                </div>


                <!-- Action Buttons -->
                <div class="staff-view-actions">

                    <a href="staff_management.php" class="back-btn">
                        Back to Staff Directory
                    </a>

                    <a href="staff_edit.php?id=<?php echo urlencode($staff['Staff_ID']); ?>" class="edit-btn">
                        <i class="fa-solid fa-pen-to-square"></i>
                        Edit Staff
                    </a>

                </div>

            </div>


        <?php else: ?>

            <div class="not-found">

                <i class="fa-solid fa-user-slash"></i>

                <h3>Staff Record Not Found</h3>

                <p>The selected staff record does not exist or may have been removed.</p>

                <a href="staff_management.php" class="back-btn">
                    Back to Staff Directory
                </a>

            </div>

        <?php endif; ?>

    </main>

</div>

</body>
</html>