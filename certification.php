

<?php
require_once "includes/db_connect.php";

// Get certification records and staff names
$sql = "SELECT certification.*, staff.Full_Name
        FROM certification
        LEFT JOIN staff
        ON certification.Staff_ID = staff.Staff_ID
        ORDER BY certification.Expiry_Date ASC";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Certification - RailCrew</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/certification.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>

<div class="main-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-logo">
            <img src="image/logo.png" alt="RailCrew Logo">
        </div>

        <ul class="sidebar-menu">

            <li><a href="index.php">
                <i class="fas fa-chart-line"></i> Dashboard
            </a></li>

            <li><a href="#">
                <i class="fas fa-users"></i> Staff Directory
            </a></li>

            <li><a href="trainmanage/train_management.php">
                <i class="fas fa-train"></i> Train Fleet
            </a></li>

            <li><a href="trainmanage/train_run_management.php">
                <i class="fas fa-route"></i> Train Operations
            </a></li>

            <li><a href="#">
                <i class="fas fa-calendar-alt"></i> Crew Scheduling
            </a></li>

            <li><a href="#">
                <i class="fas fa-clipboard-check"></i> Attendance Records
            </a></li>

            <li><a href="certification.php" class="active">
                <i class="fas fa-certificate"></i> Certification
            </a></li>

            <li><a href="#">
                <i class="fas fa-clock"></i> Duty Hours & Rest
            </a></li>

            <li><a href="#">
                <i class="fas fa-user-clock"></i> Standby Crew
            </a></li>

            <li><a href="leave_requests.php">
                <i class="fas fa-calendar-minus"></i> Leave Requests
            </a></li>

            <li><a href="#">
                <i class="fas fa-exchange-alt"></i> Crew Replacement
            </a></li>

            <li><a href="#">
                <i class="fas fa-cog"></i> Settings
            </a></li>

            <li><a href="#">
                <i class="fas fa-sign-out-alt"></i> Sign Out
            </a></li>

        </ul>
    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- NAVBAR -->
        <nav class="navbar">

            <h2>Certification</h2>

            <div class="admin-profile">
                <i class="fas fa-user-circle"></i>
                Admin
            </div>

        </nav>


        <!-- PAGE HEADER -->
        <section class="page-header">

            <h1>Certification Management</h1>

            <p>
                Manage, monitor and review staff certifications.
            </p>

        </section>


        <!-- CERTIFICATION RECORDS -->
        <section class="card">

            <div class="certification-heading">
                <div>
                    <h3>Certification Records</h3>
                    <p>View and manage all staff certification records.</p>
                </div>

                <a href="add_certification.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Certification
                </a>
            </div>


            <div class="table-container">

                <table class="certification-table">

                    <thead>
                        <tr>
                            <th>Certification ID</th>
                            <th>Staff Name</th>
                            <th>Certification Name</th>
                            <th>Issuing Organisation</th>
                            <th>Issue Date</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($result && mysqli_num_rows($result) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($row['Certification_ID']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['Full_Name'] ?? 'Not Assigned'); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['Certification_Name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['Issuing_Organisation']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['Issue_Date']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['Expiry_Date']); ?>
                            </td>

                            <td>
                                <span class="status">
                                    <?php echo htmlspecialchars($row['Certification_Status']); ?>
                                </span>
                            </td>

                            <td>
                                <div class="certification-actions">

                                    <a href="edit_certification.php?id=<?php echo urlencode($row['Certification_ID']); ?>"
                                       class="btn btn-primary">
                                        Edit
                                    </a>

                                    <a href="delete_certification.php?id=<?php echo urlencode($row['Certification_ID']); ?>"
                                       class="btn btn-secondary"
                                       onclick="return confirm('Are you sure you want to delete this certification?');">
                                        Delete
                                    </a>

                                </div>
                            </td>

                        </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="empty-row">
                                No certification records found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>


