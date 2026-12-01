<?php

require_once __DIR__ . '/includes/account-auth.php';

$user = currentUser($conn);

if (!$user || $user['Account_Role'] !== 'Admin') {
    header("Location: login.html");
    exit();
}

$admin_name = $user['Full_Name'] ?? 'Admin';

$staff_id = $_GET['id'] ?? '';

if (empty($staff_id)) {
    header("Location: staff_management.php");
    exit();
}


// Department and Job Position mapping
$department_positions = [

    "Operations" => [
        "Train Driver",
        "Assistant Train Driver",
        "Train Controller",
        "Train Attendant",
        "Station Manager",
        "Station Supervisor",
        "Operations Manager"
    ],

    "Human Resources" => [
        "HR Manager",
        "HR Officer",
        "Recruitment Officer",
        "Training & Development Officer",
        "Payroll Officer"
    ],

    "Administration" => [
        "Administrative Manager",
        "Administrative Officer",
        "Administrative Assistant",
        "Records Officer",
        "Procurement Officer"
    ],

    "Engineering" => [
        "Railway Engineer",
        "Mechanical Engineer",
        "Electrical Engineer",
        "Maintenance Technician",
        "Signalling Technician",
        "Maintenance Supervisor"
    ]

];


// Retrieve staff information
$stmt = $conn->prepare("
    SELECT *
    FROM staff
    WHERE Staff_ID = ?
");

$stmt->bind_param("s", $staff_id);
$stmt->execute();

$result = $stmt->get_result();
$staff = $result->fetch_assoc();

$stmt->close();

if (!$staff) {
    header("Location: staff_management.php");
    exit();
}


$success_message = "";
$error_message = "";


// Default form values
$full_name = $staff['Full_Name'] ?? '';
$email = $staff['Email'] ?? '';
$phone = $staff['Phone_Number'] ?? '';
$department = $staff['Department'] ?? '';
$job_position = $staff['Job_Position'] ?? '';
$employment_status = $staff['Employment_Status'] ?? '';


// Update staff information
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['Full_Name'] ?? '');
    $email = trim($_POST['Email'] ?? '');
    $phone = trim($_POST['Phone_Number'] ?? '');
    $department = trim($_POST['Department'] ?? '');
    $job_position = trim($_POST['Job_Position'] ?? '');
    $employment_status = trim($_POST['Employment_Status'] ?? '');


    if (
        empty($full_name) ||
        empty($email) ||
        empty($phone) ||
        empty($department) ||
        empty($job_position) ||
        empty($employment_status)
    ) {

        $error_message = "Please complete all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error_message = "Please enter a valid email address.";

    } elseif (!in_array($employment_status, ['Active', 'Inactive'], true)) {

        $error_message = "Invalid employment status.";

    } elseif (!isset($department_positions[$department])) {

        $error_message = "Invalid department selected.";

    } elseif (
        !in_array($job_position, $department_positions[$department], true) &&
        !(
            $department === ($staff['Department'] ?? '') &&
            $job_position === ($staff['Job_Position'] ?? '')
        )
    ) {

        $error_message = "Please select a valid job position for the selected department.";

    } else {

        $update = $conn->prepare("
            UPDATE staff
            SET
                Full_Name = ?,
                Email = ?,
                Phone_Number = ?,
                Department = ?,
                Job_Position = ?,
                Employment_Status = ?
            WHERE Staff_ID = ?
        ");

        $update->bind_param(
            "sssssss",
            $full_name,
            $email,
            $phone,
            $department,
            $job_position,
            $employment_status,
            $staff_id
        );


        if ($update->execute()) {

            $success_message = "Staff information has been updated successfully.";

            $staff['Full_Name'] = $full_name;
            $staff['Email'] = $email;
            $staff['Phone_Number'] = $phone;
            $staff['Department'] = $department;
            $staff['Job_Position'] = $job_position;
            $staff['Employment_Status'] = $employment_status;

        } else {

            $error_message = "Unable to update staff information. Please try again.";

        }

        $update->close();

    }

}

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Staff | RailCrew</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/staff_edit.css">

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
                <h1>Edit Staff</h1>
                <p>Update the information of an existing staff member.</p>
            </div>

        </div>


        <!-- Edit Staff Form -->
        <div class="edit-staff-card">

            <h2 class="form-section-title">
                <i class="fa-solid fa-user-pen"></i>
                Staff Information
            </h2>


            <?php if (!empty($success_message)): ?>

                <div class="form-alert alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>

            <?php endif; ?>


            <?php if (!empty($error_message)): ?>

                <div class="form-alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>

            <?php endif; ?>


            <form method="POST">

                <div class="staff-form-grid">


                    <!-- Staff ID -->
                    <div class="form-group">

                        <label>Staff ID</label>

                        <input
                            type="text"
                            value="<?php echo htmlspecialchars($staff['Staff_ID']); ?>"
                            disabled
                        >

                        <span class="form-note">
                            Staff ID cannot be changed.
                        </span>

                    </div>


                    <!-- Full Name -->
                    <div class="form-group">

                        <label for="Full_Name">Full Name *</label>

                        <input
                            type="text"
                            id="Full_Name"
                            name="Full_Name"
                            value="<?php echo htmlspecialchars($full_name); ?>"
                            required
                        >

                    </div>


                    <!-- Email -->
                    <div class="form-group">

                        <label for="Email">Email Address *</label>

                        <input
                            type="email"
                            id="Email"
                            name="Email"
                            value="<?php echo htmlspecialchars($email); ?>"
                            required
                        >

                    </div>


                    <!-- Phone Number -->
                    <div class="form-group">

                        <label for="Phone_Number">Phone Number *</label>

                        <input
                            type="text"
                            id="Phone_Number"
                            name="Phone_Number"
                            value="<?php echo htmlspecialchars($phone); ?>"
                            required
                        >

                    </div>


                    <!-- Department -->
                    <div class="form-group">

                        <label for="Department">Department *</label>

                        <select id="Department" name="Department" required>

                            <option value="">Select Department</option>

                            <?php foreach ($department_positions as $department_option => $positions): ?>

                                <option
                                    value="<?php echo htmlspecialchars($department_option); ?>"
                                    <?php echo ($department === $department_option) ? 'selected' : ''; ?>
                                >
                                    <?php echo htmlspecialchars($department_option); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Job Position -->
                    <div class="form-group">

                        <label for="Job_Position">Job Position *</label>

                        <select id="Job_Position" name="Job_Position" required>

                            <option value="">Select Job Position</option>

                        </select>

                    </div>


                    <!-- Employment Status -->
                    <div class="form-group">

                        <label for="Employment_Status">Employment Status *</label>

                        <select id="Employment_Status" name="Employment_Status" required>

                            <option
                                value="Active"
                                <?php echo ($employment_status === 'Active') ? 'selected' : ''; ?>
                            >
                                Active
                            </option>

                            <option
                                value="Inactive"
                                <?php echo ($employment_status === 'Inactive') ? 'selected' : ''; ?>
                            >
                                Inactive
                            </option>

                        </select>

                    </div>


                </div>


                <!-- Form Actions -->
                <div class="form-actions">

                    <a href="#" class="back-btn" onclick="history.back(); return false;">
                        Cancel
                    </a>

                    <button type="submit" class="save-btn">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Save Changes
                    </button>

                </div>


            </form>

        </div>

    </main>

</div>


<!-- Dynamic Job Position -->
<script>

const departmentPositions = <?= json_encode($department_positions) ?>;

const departmentSelect = document.getElementById('Department');
const positionSelect = document.getElementById('Job_Position');

const currentPosition = <?= json_encode($job_position) ?>;
const currentDepartment = <?= json_encode($department) ?>;


function updateJobPositions(selectedPosition = '') {

    const selectedDepartment = departmentSelect.value;

    positionSelect.innerHTML = '';

    const defaultOption = document.createElement('option');
    defaultOption.value = '';
    defaultOption.textContent = 'Select Job Position';

    positionSelect.appendChild(defaultOption);


    if (!selectedDepartment || !departmentPositions[selectedDepartment]) {

        positionSelect.disabled = true;
        return;

    }

    positionSelect.disabled = false;


    departmentPositions[selectedDepartment].forEach(position => {

        const option = document.createElement('option');

        option.value = position;
        option.textContent = position;

        if (position === selectedPosition) {
            option.selected = true;
        }

        positionSelect.appendChild(option);

    });


    // Preserve existing legacy position if department has not changed
    if (
        selectedDepartment === currentDepartment &&
        selectedPosition &&
        !departmentPositions[selectedDepartment].includes(selectedPosition)
    ) {

        const legacyOption = document.createElement('option');

        legacyOption.value = selectedPosition;
        legacyOption.textContent = selectedPosition;
        legacyOption.selected = true;

        positionSelect.appendChild(legacyOption);

    }

}


// Update positions when department changes
departmentSelect.addEventListener('change', function() {

    updateJobPositions();

});


// Load existing job position when page opens
updateJobPositions(currentPosition);

</script>


</body>
</html>