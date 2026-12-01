
<?php
require_once "includes/db_connect.php";

// ADD LEAVE APPLICATION
if (isset($_POST['add_leave'])) {

    $staff_id = $_POST['staff_id'];
    $leave_type = $_POST['leave_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $reason = $_POST['reason'];

    $result = mysqli_query($conn, "SELECT MAX(CAST(SUBSTRING(Leave_ID, 3) AS UNSIGNED)) AS last_id FROM leave_application");
$row = mysqli_fetch_assoc($result);

$next_id = ($row['last_id'] ?? 0) + 1;
$leave_id = "LV" . str_pad($next_id, 3, "0", STR_PAD_LEFT);

    $today = date("Y-m-d");
$reason = trim($reason);

$allowed_types = [
    "Annual Leave",
    "Medical Leave",
    "Emergency Leave",
    "Unpaid Leave"
];

$staff_check = mysqli_prepare(
    $conn,
    "SELECT Staff_ID FROM staff WHERE Staff_ID = ?"
);

mysqli_stmt_bind_param($staff_check, "s", $staff_id);
mysqli_stmt_execute($staff_check);
$staff_result = mysqli_stmt_get_result($staff_check);

if (mysqli_num_rows($staff_result) == 0) {
    echo "<script>alert('Invalid staff selected.');</script>";

} elseif (!in_array($leave_type, $allowed_types, true)) {
    echo "<script>alert('Invalid leave type.');</script>";

} elseif ($start_date < $today) {
    echo "<script>alert('Start date cannot be in the past.');</script>";

} elseif ($end_date < $start_date) {
    echo "<script>alert('End date must be after start date.');</script>";

} elseif ($reason == "" || strlen($reason) > 255) {
    echo "<script>alert('Please enter a valid reason (maximum 255 characters).');</script>";

} else {
        $sql = "INSERT INTO leave_application
        (Leave_ID, Staff_ID, Leave_Type, Start_Date, End_Date, Reason,
         Application_Status, Admin_Remarks, Application_Date)
        VALUES (?, ?, ?, ?, ?, ?, 'Pending', '', CURDATE())";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param(
    $stmt,
    "ssssss",
    $leave_id,
    $staff_id,
    $leave_type,
    $start_date,
    $end_date,
    $reason
);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: leave_requests.php?success=added");
            exit();
        } else {
            echo "Error: " . mysqli_error($conn);
        }
    }
}

// UPDATE APPLICATION STATUS
if (isset($_POST['update_status'])) {

    $leave_id = $_POST['leave_id'];
    $status = $_POST['status'];
    $remarks = $_POST['remarks'];

    $allowed_status = ['Pending', 'Approved', 'Rejected'];

    if (in_array($status, $allowed_status, true)) {
        $sql = "UPDATE leave_application
                SET Application_Status = ?, Admin_Remarks = ?
                WHERE Leave_ID = ?";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sss", $status, $remarks, $leave_id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: leave_requests.php?success=updated");
            exit();
        }
    }
}


// DELETE APPLICATION
if (isset($_POST['delete_leave'])) {

    $leave_id = $_POST['leave_id'];

    $sql = "DELETE FROM leave_application WHERE Leave_ID = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $leave_id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: leave_requests.php?success=deleted");
        exit();
    }
}

// GET STAFF LIST
$staff_query = mysqli_query(
    $conn,
    "SELECT Staff_ID, Full_Name FROM staff ORDER BY Full_Name"
);


// SEARCH AND FILTER LEAVE APPLICATIONS
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$sql = "SELECT l.*, s.Full_Name
        FROM leave_application l
        LEFT JOIN staff s ON l.Staff_ID = s.Staff_ID
        WHERE (s.Full_Name LIKE ? OR l.Leave_Type LIKE ?)";

$search_value = "%" . $search . "%";

if (in_array($status_filter, ['Pending', 'Approved', 'Rejected'], true)) {
    $sql .= " AND l.Application_Status = ?";
}

$sql .= " ORDER BY l.Application_Date DESC";

$stmt = mysqli_prepare($conn, $sql);

if (in_array($status_filter, ['Pending', 'Approved', 'Rejected'], true)) {
    mysqli_stmt_bind_param(
        $stmt,
        "sss",
        $search_value,
        $search_value,
        $status_filter
    );
} else {
    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $search_value,
        $search_value
    );
}


mysqli_stmt_execute($stmt);
$leave_query = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Leave Applications - RailCrew</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/leave_requests.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>

<div class="main-container">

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
    <li><a href="certification.php"><i class="fas fa-certificate"></i> Certification</a></li>
    <li><a href="#"><i class="fas fa-clock"></i> Duty Hours & Rest</a></li>
    <li><a href="#"><i class="fas fa-user-clock"></i> Standby Crew</a></li>
    <li><a href="leave_requests.php" class="active"><i class="fas fa-calendar-alt"></i> Leave Requests</a></li>
    <li><a href="#"><i class="fas fa-exchange-alt"></i> Crew Replacement</a></li>
    <li><a href="#"><i class="fas fa-cog"></i> Settings</a></li>
    <li><a href="#"><i class="fas fa-sign-out-alt"></i> Sign Out</a></li>
</ul>
    </aside>

    <main class="main-content">

        <nav class="navbar">
            <h2>Leave Applications</h2>
            <div class="admin-profile">
                <i class="fas fa-user-circle"></i>
                Admin
            </div>
        </nav>

        <section class="page-header">
            <h1>Leave Applications</h1>
            <p>Manage and review staff leave applications.</p>
        </section>

        <?php if (isset($_GET['success'])): ?>
            <p>
                <?php
                if ($_GET['success'] == 'added') {
                    echo "Leave application added successfully.";
                } elseif ($_GET['success'] == 'updated') {
                    echo "Leave application updated successfully.";
                } elseif ($_GET['success'] == 'deleted') {
                    echo "Leave application deleted successfully.";
                }
                ?>
            </p>
        <?php endif; ?>

        <section class="card">
            <h3>Submit Leave Application</h3>

            <form method="POST" class="leave-form">

    <div class="form-group">
        <label>Staff Name</label>
        <select name="staff_id" required>
            <option value="">Select Staff</option>
            <?php while ($staff = mysqli_fetch_assoc($staff_query)): ?>
                <option value="<?php echo htmlspecialchars($staff['Staff_ID']); ?>">
                    <?php echo htmlspecialchars($staff['Full_Name']); ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>

    <div class="form-group">
        <label>Leave Type</label>
        <select name="leave_type" required>
            <option value="">Select Leave Type</option>
            <option value="Annual Leave">Annual Leave</option>
            <option value="Medical Leave">Medical Leave</option>
            <option value="Emergency Leave">Emergency Leave</option>
            <option value="Unpaid Leave">Unpaid Leave</option>
        </select>
    </div>

    <div class="form-group">
        <label>Start Date</label>
        <input type="date" name="start_date" required>
    </div>

    <div class="form-group">
        <label>End Date</label>
        <input type="date" name="end_date" required>
    </div>

    <div class="form-group full-width">
        <label>Reason</label>
        <textarea name="reason" required maxlength="255"></textarea>
    </div>

    <div class="form-actions">
        <button type="submit" name="add_leave" class="btn btn-primary">
            Submit Application
        </button>
    </div>

</form>
        </section>

        <br>

        <section class="card">
            <h3>All Leave Applications</h3>


<form method="GET" action="leave_requests.php" class="leave-filter">
    <input
        type="text"
        name="search"
        placeholder="Search staff name or leave type..."
        value="<?php echo htmlspecialchars($search); ?>"
    >

    <select name="status">
        <option value="">All Status</option>

        <option value="Pending"
            <?php if ($status_filter == 'Pending') echo 'selected'; ?>>
            Pending
        </option>

        <option value="Approved"
            <?php if ($status_filter == 'Approved') echo 'selected'; ?>>
            Approved
        </option>

        <option value="Rejected"
            <?php if ($status_filter == 'Rejected') echo 'selected'; ?>>
            Rejected
        </option>
    </select>

    <button type="submit" class="btn btn-primary">
        Search
    </button>

    <a href="leave_requests.php" class="btn btn-secondary">
        Reset
    </a>

</form>


            <div class="table-container">
                <table class="leave-table">
                    <thead>
                        <tr>
                            <th>Leave ID</th>
                            <th>Staff Name</th>
                            <th>Leave Type</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Reason</th>
                            <th>Application Date</th>
                            <th>Status</th>
                            <th>Admin Remarks</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($leave_query) > 0): ?>

                        <?php while ($leave = mysqli_fetch_assoc($leave_query)): ?>

                            <tr>
                                <td><?php echo htmlspecialchars($leave['Leave_ID']); ?></td>

                                <td><?php echo htmlspecialchars($leave['Full_Name'] ?? 'Unknown'); ?></td>

                                <td><?php echo htmlspecialchars($leave['Leave_Type']); ?></td>

                                <td><?php echo htmlspecialchars($leave['Start_Date']); ?></td>

                                <td><?php echo htmlspecialchars($leave['End_Date']); ?></td>

                                <td><?php echo htmlspecialchars($leave['Reason']); ?></td>

                                <td><?php echo htmlspecialchars($leave['Application_Date']); ?></td>

                                <td><?php echo htmlspecialchars($leave['Application_Status']); ?></td>

                                <td><?php echo htmlspecialchars($leave['Admin_Remarks']); ?></td>

                                <td>
                                    <form method="POST">
                                        <input type="hidden" name="leave_id"
                                            value="<?php echo htmlspecialchars($leave['Leave_ID']); ?>">

                                        <select name="status">
                                            <option value="Pending">Pending</option>
                                            <option value="Approved">Approved</option>
                                            <option value="Rejected">Rejected</option>
                                        </select>

                                        <input type="text" name="remarks"
                                            placeholder="Admin remarks">

                                        <button type="submit" name="update_status"
                                            class="btn btn-primary">
                                            Update
                                        </button>
                                    </form>

                                    <form method="POST"
                                        onsubmit="return confirm('Delete this application?');">

                                        <input type="hidden" name="leave_id"
                                            value="<?php echo htmlspecialchars($leave['Leave_ID']); ?>">

                                        <button type="submit" name="delete_leave"
                                            class="btn btn-secondary">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="10">No leave applications found.</td>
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
