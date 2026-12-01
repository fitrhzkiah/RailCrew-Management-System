<?php

require_once __DIR__ . '/includes/account-auth.php';

// Check admin access
$user = currentUser($conn);

if (!$user || $user['Account_Role'] !== 'Admin') {
    header("Location: login.html");
    exit();
}

$admin_name = $user['Full_Name'] ?? 'Admin';

$error = "";
$success = "";

// Department and Job Position options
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

// Default form values
$staff_id = "";
$full_name = "";
$email = "";
$phone = "";
$department = "";
$job_position = "";
$employment_status = "";

// Form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $staff_id = trim($_POST['staff_id'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $job_position = trim($_POST['job_position'] ?? '');
    $employment_status = trim($_POST['employment_status'] ?? '');

    // Validate required fields
    if (
        empty($staff_id) ||
        empty($full_name) ||
        empty($email) ||
        empty($phone) ||
        empty($department) ||
        empty($job_position) ||
        empty($employment_status)
    ) {

        $error = "Please complete all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (!isset($department_positions[$department])) {

        $error = "Please select a valid department.";

    } elseif (!in_array($job_position, $department_positions[$department], true)) {

        $error = "Please select a valid job position for the selected department.";

    } elseif (!in_array($employment_status, ['Active', 'Inactive'], true)) {

        $error = "Please select a valid employment status.";

    } else {

        // Check duplicate Staff ID
        $check_sql = "SELECT Staff_ID FROM staff WHERE Staff_ID = ?";

        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $staff_id);
        $check_stmt->execute();

        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {

            $error = "This Staff ID already exists. Please use another Staff ID.";

        } else {

            // Insert new staff
            $insert_sql = "
                INSERT INTO staff (
                    Staff_ID,
                    Full_Name,
                    Email,
                    Phone_Number,
                    Department,
                    Job_Position,
                    Employment_Status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ";

            $insert_stmt = $conn->prepare($insert_sql);

            $insert_stmt->bind_param(
                "sssssss",
                $staff_id,
                $full_name,
                $email,
                $phone,
                $department,
                $job_position,
                $employment_status
            );

            if ($insert_stmt->execute()) {

                $success = "New staff has been successfully registered.";

                // Clear form values
                $staff_id = "";
                $full_name = "";
                $email = "";
                $phone = "";
                $department = "";
                $job_position = "";
                $employment_status = "";

            } else {

                $error = "Unable to register staff. Please try again.";

            }

            $insert_stmt->close();

        }

        $check_stmt->close();

    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>RailCrew | Add New Staff</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/staff_add.css">

</head>

<body>

<div class="main-container">

    <!-- SIDEBAR -->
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
                <a href="staff_management.php" class="active">
                    <i class="fa-solid fa-id-card"></i>
                    <span>Staff Directory</span>
                </a>
            </li>

            <li>
                <a href="train.php">
                    <i class="fa-solid fa-train"></i>
                    <span>Train Fleet</span>
                </a>
            </li>

            <li>
                <a href="train-operations.php">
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
                <a href="attendance.php">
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

        <div class="navbar">

            <h2>Add New Staff</h2>

            <div class="admin-profile">
                <i class="fa-solid fa-circle-user"></i>
                <span><?= htmlspecialchars($admin_name) ?></span>
            </div>

        </div>


        <!-- PAGE HEADER -->
        <section class="page-header">

            <h1>Add New Staff</h1>

            <p>
                Register a new employee and add their information to the staff directory.
            </p>

        </section>


        <!-- ADD STAFF FORM -->
        <section class="add-staff-container">

            <div class="form-header">

                <h2>Staff Information</h2>

                <p>Please complete the following information to register a new staff member.</p>

            </div>


            <?php if (!empty($error)): ?>

                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>


            <?php if (!empty($success)): ?>

                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    <?= htmlspecialchars($success) ?>

                    <br><br>

                    <a href="staff_management.php">
                        Return to Staff Directory
                    </a>
                </div>

            <?php endif; ?>


            <form method="POST" action="" class="staff-form">

                <div class="form-group">

                    <label for="staff_id">Staff ID *</label>

                    <input
                        type="text"
                        id="staff_id"
                        name="staff_id"
                        placeholder="Example: ST021"
                        maxlength="10"
                        value="<?= htmlspecialchars($staff_id) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="full_name">Full Name *</label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        placeholder="Enter full name"
                        maxlength="100"
                        value="<?= htmlspecialchars($full_name) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="email">Email Address *</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="example@email.com"
                        maxlength="100"
                        value="<?= htmlspecialchars($email) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="phone">Phone Number *</label>

                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        placeholder="Example: 0123456789"
                        maxlength="20"
                        value="<?= htmlspecialchars($phone) ?>"
                        required
                    >

                </div>


                <!-- DEPARTMENT -->
                <div class="form-group">

                    <label for="department">Department *</label>

                    <select id="department" name="department" required>

                        <option value="">Select Department</option>

                        <?php foreach ($department_positions as $department_name => $positions): ?>

                            <option
                                value="<?= htmlspecialchars($department_name) ?>"
                                <?= ($department === $department_name) ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($department_name) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- JOB POSITION -->
                <div class="form-group">

                    <label for="job_position">Job Position *</label>

                    <select
                        id="job_position"
                        name="job_position"
                        required
                        disabled
                    >

                        <option value="">Select Department First</option>

                    </select>

                </div>


                <div class="form-group full-width">

                    <label for="employment_status">Employment Status *</label>

                    <select
                        id="employment_status"
                        name="employment_status"
                        required
                    >

                        <option value="">Select Employment Status</option>

                        <option value="Active"
                            <?= ($employment_status === 'Active') ? 'selected' : '' ?>>
                            Active
                        </option>

                        <option value="Inactive"
                            <?= ($employment_status === 'Inactive') ? 'selected' : '' ?>>
                            Inactive
                        </option>

                    </select>

                </div>


                <div class="form-actions">

                    <a href="#" class="cancel-btn" onclick="history.back(); return false;">
                        Cancel
                    </a>

                    <button type="submit" class="submit-btn">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Save Staff
                    </button>

                </div>

            </form>

        </section>

    </main>

</div>


<!-- DEPARTMENT-BASED JOB POSITION SCRIPT -->
<script>

const departmentPositions = <?= json_encode($department_positions) ?>;

const departmentSelect = document.getElementById('department');
const positionSelect = document.getElementById('job_position');

function updateJobPositions(selectedPosition = '') {

    const selectedDepartment = departmentSelect.value;

    // Reset job position dropdown
    positionSelect.innerHTML = '';

    if (!selectedDepartment || !departmentPositions[selectedDepartment]) {

        positionSelect.disabled = true;

        const option = document.createElement('option');
        option.value = '';
        option.textContent = 'Select Department First';

        positionSelect.appendChild(option);

        return;
    }

    positionSelect.disabled = false;

    // Default option
    const defaultOption = document.createElement('option');
    defaultOption.value = '';
    defaultOption.textContent = 'Select Job Position';

    positionSelect.appendChild(defaultOption);

    // Display positions based on selected department
    departmentPositions[selectedDepartment].forEach(position => {

        const option = document.createElement('option');

        option.value = position;
        option.textContent = position;

        if (position === selectedPosition) {
            option.selected = true;
        }

        positionSelect.appendChild(option);

    });

}

// Update when department changes
departmentSelect.addEventListener('change', function() {

    updateJobPositions();

});

// Initial setup
updateJobPositions(<?= json_encode($job_position) ?>);

</script>

</body>
</html>