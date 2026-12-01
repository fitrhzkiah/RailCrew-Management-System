```php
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

$created_username = "";
$temporary_password = "";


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


// Generate username based on full name
function generateUsername($conn, $full_name)
{
    // Convert name to lowercase
    $base_username = strtolower(trim($full_name));

    // Convert accented characters where possible
    if (function_exists('iconv')) {

        $converted = iconv(
            'UTF-8',
            'ASCII//TRANSLIT//IGNORE',
            $base_username
        );

        if ($converted !== false) {
            $base_username = strtolower($converted);
        }
    }

    // Remove spaces, symbols and special characters
    $base_username = preg_replace('/[^a-z0-9]/', '', $base_username);

    // Fallback if name does not produce a valid username
    if (empty($base_username)) {
        $base_username = 'staff';
    }

    // Limit username length
    $base_username = substr($base_username, 0, 40);

    $username = $base_username;
    $counter = 2;

    // Check duplicate username
    while (true) {

        $check_username = $conn->prepare("
            SELECT Account_ID
            FROM user_account
            WHERE Username = ?
            LIMIT 1
        ");

        $check_username->bind_param("s", $username);
        $check_username->execute();

        $exists = $check_username->get_result()->num_rows > 0;

        $check_username->close();

        if (!$exists) {
            break;
        }

        $suffix = (string) $counter;

        $username = substr(
            $base_username,
            0,
            50 - strlen($suffix)
        ) . $suffix;

        $counter++;
    }

    return $username;
}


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

    } elseif (strlen($staff_id) > 10) {

        $error = "Staff ID cannot exceed 10 characters.";

    } elseif (strlen($full_name) > 100) {

        $error = "Full name cannot exceed 100 characters.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (!isset($department_positions[$department])) {

        $error = "Please select a valid department.";

    } elseif (!in_array($job_position, $department_positions[$department], true)) {

        $error = "Please select a valid job position for the selected department.";

    } elseif (!in_array($employment_status, ['Active', 'Inactive'], true)) {

        $error = "Please select a valid employment status.";

    } else {

        try {

            // Check duplicate Staff ID
            $check_staff = $conn->prepare("
                SELECT Staff_ID
                FROM staff
                WHERE Staff_ID = ?
                LIMIT 1
            ");

            $check_staff->bind_param("s", $staff_id);
            $check_staff->execute();

            $staff_exists = $check_staff->get_result()->num_rows > 0;

            $check_staff->close();


            // Check whether this Staff ID already has an account
            $check_account = $conn->prepare("
                SELECT Account_ID
                FROM user_account
                WHERE Staff_ID = ?
                LIMIT 1
            ");

            $check_account->bind_param("s", $staff_id);
            $check_account->execute();

            $account_exists = $check_account->get_result()->num_rows > 0;

            $check_account->close();


            if ($staff_exists) {

                $error = "This Staff ID already exists. Please use another Staff ID.";

            } elseif ($account_exists) {

                $error = "A login account for this Staff ID already exists.";

            } else {

                // Generate unique Account ID
                do {

                    $account_id = 'UA' . strtoupper(bin2hex(random_bytes(4)));

                    $check_id = $conn->prepare("
                        SELECT Account_ID
                        FROM user_account
                        WHERE Account_ID = ?
                        LIMIT 1
                    ");

                    $check_id->bind_param("s", $account_id);
                    $check_id->execute();

                    $id_exists = $check_id->get_result()->num_rows > 0;

                    $check_id->close();

                } while ($id_exists);


                // Generate username based on staff name
                $username = generateUsername($conn, $full_name);


                // Generate temporary password
                $temporary_password = rtrim(
                    strtr(
                        base64_encode(random_bytes(12)),
                        '+/',
                        '-_'
                    ),
                    '='
                );


                // Hash temporary password
                $password_hash = password_hash(
                    $temporary_password,
                    PASSWORD_DEFAULT
                );


                // Start database transaction
                $conn->begin_transaction();


                // Insert staff information
                $insert_staff = $conn->prepare("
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
                ");

                $insert_staff->bind_param(
                    "sssssss",
                    $staff_id,
                    $full_name,
                    $email,
                    $phone,
                    $department,
                    $job_position,
                    $employment_status
                );

                if (!$insert_staff->execute()) {
                    throw new Exception("Unable to register staff information.");
                }

                $insert_staff->close();


                // Create login account
                $insert_account = $conn->prepare("
                    INSERT INTO user_account (
                        Account_ID,
                        Staff_ID,
                        Username,
                        Password_Hash,
                        Account_Role,
                        Account_Status
                    )
                    VALUES (?, ?, ?, ?, 'Staff', 'Active')
                ");

                $insert_account->bind_param(
                    "ssss",
                    $account_id,
                    $staff_id,
                    $username,
                    $password_hash
                );

                if (!$insert_account->execute()) {
                    throw new Exception("Unable to create staff login account.");
                }

                $insert_account->close();


                // Commit both insertions
                $conn->commit();


                $success = "Staff has been successfully registered and login account created.";

                $created_username = $username;


                // Clear form values
                $staff_id = "";
                $full_name = "";
                $email = "";
                $phone = "";
                $department = "";
                $job_position = "";
                $employment_status = "";

            }

        } catch (Throwable $e) {

            // Rollback if anything fails
            $conn->rollback();

            $error = "Unable to register staff and create login account. Please try again.";

        }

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

                    <strong>Login Account Details</strong>

                    <br><br>

                    Username:
                    <strong><?= htmlspecialchars($created_username) ?></strong>

                    <br>

                    Temporary Password:
                    <strong><?= htmlspecialchars($temporary_password) ?></strong>

                    <br><br>

                    <small>
                        Please copy these login details and provide them to the staff member.
                        The temporary password will not be displayed again after leaving this page.
                    </small>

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

    const defaultOption = document.createElement('option');
    defaultOption.value = '';
    defaultOption.textContent = 'Select Job Position';

    positionSelect.appendChild(defaultOption);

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

departmentSelect.addEventListener('change', function() {
    updateJobPositions();
});

updateJobPositions(<?= json_encode($job_position) ?>);

</script>

</body>
</html>