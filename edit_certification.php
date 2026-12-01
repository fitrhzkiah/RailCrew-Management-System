
<?php
require_once "includes/db_connect.php";

if (!isset($_GET['id'])) {
    die("Certification ID not found.");
}

$id = $_GET['id'];

$sql = "SELECT * FROM certification WHERE Certification_ID = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$certification = mysqli_fetch_assoc($result);

if (!$certification) {
    die("Certification record not found.");
}

$message = "";

if (isset($_POST['update'])) {

    $staff_id = $_POST['staff_id'];
    $name = trim($_POST['certification_name']);
    $organisation = trim($_POST['organisation']);
    $issue_date = $_POST['issue_date'];
    $expiry_date = $_POST['expiry_date'];
    $status = $_POST['status'];

    if ($issue_date > $expiry_date) {
        $message = "Expiry date must be after issue date.";
    } else {
        $sql = "UPDATE certification
                SET Staff_ID = ?,
                    Certification_Name = ?,
                    Issuing_Organisation = ?,
                    Issue_Date = ?,
                    Expiry_Date = ?,
                    Certification_Status = ?
                WHERE Certification_ID = ?";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "sssssss",
            $staff_id,
            $name,
            $organisation,
            $issue_date,
            $expiry_date,
            $status,
            $id
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: certification.php");
            exit();
        } else {
            $message = "Unable to update certification.";
        }
    }

    // Keep the submitted values in the form if validation fails
    $certification['Staff_ID'] = $staff_id;
    $certification['Certification_Name'] = $name;
    $certification['Issuing_Organisation'] = $organisation;
    $certification['Issue_Date'] = $issue_date;
    $certification['Expiry_Date'] = $expiry_date;
    $certification['Certification_Status'] = $status;
}

$staff_result = mysqli_query(
    $conn,
    "SELECT Staff_ID, Full_Name FROM staff ORDER BY Full_Name"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Certification - RailCrew</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/certification.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">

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
            <li><a href="index.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="#"><i class="fas fa-users"></i> Staff Directory</a></li>
            <li><a href="#"><i class="fas fa-train"></i> Train Fleet</a></li>
            <li><a href="#"><i class="fas fa-route"></i> Train Operations</a></li>
            <li><a href="#"><i class="fas fa-calendar"></i> Crew Scheduling</a></li>
            <li><a href="#"><i class="fas fa-clipboard-check"></i> Attendance Records</a></li>
            <li><a href="certification.php" class="active"><i class="fas fa-certificate"></i> Certification</a></li>
            <li><a href="#"><i class="fas fa-clock"></i> Duty Hours & Rest</a></li>
            <li><a href="#"><i class="fas fa-user-clock"></i> Standby Crew</a></li>
            <li><a href="leave_requests.php"><i class="fas fa-calendar-alt"></i> Leave Requests</a></li>
            <li><a href="#"><i class="fas fa-exchange-alt"></i> Crew Replacement</a></li>
            <li><a href="#"><i class="fas fa-cog"></i> Settings</a></li>
            <li><a href="#"><i class="fas fa-sign-out-alt"></i> Sign Out</a></li>
        </ul>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <nav class="navbar">
            <h2>Edit Certification</h2>

            <div class="admin-profile">
                <i class="fas fa-user-circle"></i>
                Admin
            </div>
        </nav>

        <section class="page-header">
            <h1>Edit Certification</h1>
            <p>Update the certification information for RailCrew staff members.</p>
        </section>

        <section class="card certification-form-card">

            <div class="certification-form-heading">
                <div>
                    <h3><i class="fas fa-edit"></i> Certification Details</h3>
                    <p>Make changes to the certification information below.</p>
                </div>
            </div>

            <?php if ($message != ""): ?>
                <p class="certification-error">
                    <?php echo htmlspecialchars($message); ?>
                </p>
            <?php endif; ?>

            <form method="POST" class="certification-form">

                <div class="form-group">
                    <label>Staff Name</label>
                    <select name="staff_id" required>
                        <?php while ($staff = mysqli_fetch_assoc($staff_result)) { ?>
                            <option value="<?php echo htmlspecialchars($staff['Staff_ID']); ?>"
                                <?php if ($staff['Staff_ID'] == $certification['Staff_ID']) echo "selected"; ?>>
                                <?php echo htmlspecialchars($staff['Full_Name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Certification Name</label>
                    <input type="text" name="certification_name"
                        value="<?php echo htmlspecialchars($certification['Certification_Name']); ?>"
                        placeholder="Enter certification name" required>
                </div>

                <div class="form-group">
                    <label>Issuing Organisation</label>
                    <input type="text" name="organisation"
                        value="<?php echo htmlspecialchars($certification['Issuing_Organisation']); ?>"
                        placeholder="Enter issuing organisation" required>
                </div>

                <div class="form-group">
                    <label>Issue Date</label>
                    <input type="date" name="issue_date"
                        value="<?php echo htmlspecialchars($certification['Issue_Date']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Expiry Date</label>
                    <input type="date" name="expiry_date"
                        value="<?php echo htmlspecialchars($certification['Expiry_Date']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Certification Status</label>
                    <select name="status" required>
                        <option value="Active" <?php if ($certification['Certification_Status'] == 'Active') echo 'selected'; ?>>Active</option>
                        <option value="Expired" <?php if ($certification['Certification_Status'] == 'Expired') echo 'selected'; ?>>Expired</option>
                        <option value="Pending" <?php if ($certification['Certification_Status'] == 'Pending') echo 'selected'; ?>>Pending</option>
                    </select>
                </div>

                <div class="certification-actions">

                    <a href="certification.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Cancel
                    </a>

                    <button type="submit" name="update" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Certification
                    </button>

                </div>

            </form>

        </section>

    </main>

</div>

</body>
</html>
