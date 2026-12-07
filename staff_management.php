<?php

require_once __DIR__ . '/includes/account-auth.php';

// Check admin access
$user = currentUser($conn);

if (!$user || $user['Account_Role'] !== 'Admin') {
    header("Location: login.html");
    exit();
}

$admin_name = $user['Full_Name'] ?? 'Admin';

// Retrieve staff records
$sql = "
    SELECT
        Staff_ID,
        Full_Name,
        Email,
        Phone_Number,
        Department,
        Job_Position,
        Employment_Status
    FROM staff
    ORDER BY Staff_ID ASC
";

$result = $conn->query($sql);

$staff_records = [];

if ($result) {
    $staff_records = $result->fetch_all(MYSQLI_ASSOC);
}

// Summary statistics
$total_staff = count($staff_records);
$active_staff = 0;
$inactive_staff = 0;
$departments = [];

foreach ($staff_records as $staff) {

    if (strtolower($staff['Employment_Status'] ?? '') === 'active') {
        $active_staff++;
    } else {
        $inactive_staff++;
    }

    if (!empty($staff['Department'])) {
        $departments[] = $staff['Department'];
    }
}

$departments = array_unique($departments);
sort($departments);

// Delete status messages
$delete_message = "";
$delete_type = "";

if (isset($_GET['delete'])) {

    switch ($_GET['delete']) {

        case 'success':
            $delete_message = "Staff record has been deleted successfully.";
            $delete_type = "success";
            break;

        case 'linked':
            $delete_message = "This staff member has a linked user account. Please manage the account before deleting this staff record.";
            $delete_type = "error";
            break;

        case 'self':
            $delete_message = "You cannot delete your own staff record.";
            $delete_type = "error";
            break;

        case 'invalid':
            $delete_message = "Invalid staff record.";
            $delete_type = "error";
            break;

        case 'notfound':
            $delete_message = "Staff record was not found.";
            $delete_type = "error";
            break;

        case 'error':
            $delete_message = "Unable to delete staff record. Please try again.";
            $delete_type = "error";
            break;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>RailCrew | Staff Management</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/staff_management.css">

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

        <!-- NAVBAR -->
        <div class="navbar">

            <h2>Staff Management</h2>

            <div class="admin-profile">
                <i class="fa-solid fa-circle-user"></i>
                <span><?= htmlspecialchars($admin_name) ?></span>
            </div>

        </div>


        <!-- PAGE HEADER -->
        <section class="page-header">

            <p>
                Manage and maintain employee information within the railway organisation.
            </p>

        </section>


        <!-- DELETE NOTIFICATION -->
        <?php if (!empty($delete_message)): ?>

            <div class="delete-alert <?= htmlspecialchars($delete_type) ?>">

                <?php if ($delete_type === 'success'): ?>
                    <i class="fa-solid fa-circle-check"></i>
                <?php else: ?>
                    <i class="fa-solid fa-circle-exclamation"></i>
                <?php endif; ?>

                <?= htmlspecialchars($delete_message) ?>

            </div>

        <?php endif; ?>


        <!-- STAFF SUMMARY -->
        <section class="staff-summary">

            <div class="staff-card">

                <div class="staff-card-top">
                    <p>Total Registered Staff</p>

                    <div class="staff-icon">
                        <i class="fa-solid fa-users"></i>
                    </div>
                </div>

                <h2><?= (int)$total_staff ?></h2>

            </div>


            <div class="staff-card">

                <div class="staff-card-top">
                    <p>Active Staff</p>

                    <div class="staff-icon staff-icon-green">
                        <i class="fa-solid fa-user-check"></i>
                    </div>
                </div>

                <h2><?= (int)$active_staff ?></h2>

            </div>


            <div class="staff-card">

                <div class="staff-card-top">
                    <p>Inactive Staff</p>

                    <div class="staff-icon staff-icon-red">
                        <i class="fa-solid fa-user-slash"></i>
                    </div>
                </div>

                <h2><?= (int)$inactive_staff ?></h2>

            </div>

        </section>


        <!-- STAFF DIRECTORY -->
        <section class="staff-directory">

            <div class="directory-header">

                <div>
                    <h2>Staff Directory</h2>

                    <p>
                        View and manage all registered staff information.
                    </p>
                </div>

                <a href="staff_add.php" class="add-staff-btn">
                    <i class="fa-solid fa-plus"></i>
                    Add New Staff
                </a>

            </div>


            <!-- SEARCH AND FILTER -->
            <div class="staff-filters">

                <div class="search-box">

                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input
                        type="text"
                        id="staffSearch"
                        placeholder="Search by staff ID or name..."
                    >

                </div>


                <select id="departmentFilter">

                    <option value="">All Departments</option>

                    <?php foreach ($departments as $department): ?>

                        <option value="<?= htmlspecialchars($department) ?>">
                            <?= htmlspecialchars($department) ?>
                        </option>

                    <?php endforeach; ?>

                </select>


                <select id="statusFilter">

                    <option value="">All Employment Status</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>

                </select>

            </div>


            <!-- STAFF TABLE -->
            <div class="table-container">

                <table id="staffTable">

                    <thead>
                        <tr>
                            <th>Staff ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone Number</th>
                            <th>Department</th>
                            <th>Job Position</th>
                            <th>Employment Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!empty($staff_records)): ?>

                            <?php foreach ($staff_records as $staff): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($staff['Staff_ID'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($staff['Full_Name'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($staff['Email'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($staff['Phone_Number'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($staff['Department'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($staff['Job_Position'] ?? '') ?>
                                    </td>

                                    <td>

                                        <span class="status-badge <?= (strtolower($staff['Employment_Status'] ?? '') === 'active') ? 'status-active' : 'status-inactive' ?>">

                                            <?= htmlspecialchars($staff['Employment_Status'] ?? 'Unknown') ?>

                                        </span>

                                    </td>

                                    <td>

                                        <div class="action-buttons">

                                            <!-- VIEW -->
                                            <a href="staff_view.php?id=<?= urlencode($staff['Staff_ID']) ?>"
                                               class="action-btn view-btn"
                                               title="View Staff">

                                                <i class="fa-solid fa-eye"></i>

                                            </a>


                                            <!-- EDIT -->
                                            <a href="staff_edit.php?id=<?= urlencode($staff['Staff_ID']) ?>"
                                               class="action-btn edit-btn"
                                               title="Edit Staff">

                                                <i class="fa-solid fa-pen"></i>

                                            </a>


                                            <!-- DELETE -->
                                            <form action="staff_delete.php"
                                                  method="POST"
                                                  class="delete-form"
                                                  onsubmit="return confirm('Are you sure you want to delete this staff member? This action cannot be undone.');">

                                                <input
                                                    type="hidden"
                                                    name="staff_id"
                                                    value="<?= htmlspecialchars($staff['Staff_ID']) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="action-btn delete-btn"
                                                    title="Delete Staff">

                                                    <i class="fa-solid fa-trash"></i>

                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8" class="empty-message">
                                    No staff records found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

                <p id="noResults" class="empty-message">
                    No matching staff records found.
                </p>

            </div>

        </section>

    </main>

</div>


<!-- SEARCH AND FILTER SCRIPT -->
<script>

const searchInput = document.getElementById('staffSearch');
const departmentFilter = document.getElementById('departmentFilter');
const statusFilter = document.getElementById('statusFilter');

const staffTable = document.getElementById('staffTable');
const tableRows = staffTable.querySelectorAll('tbody tr');

const noResults = document.getElementById('noResults');

function filterStaff() {

    const searchValue = searchInput.value.trim().toLowerCase();
    const departmentValue = departmentFilter.value.trim().toLowerCase();
    const statusValue = statusFilter.value.trim().toLowerCase();

    let visibleCount = 0;

    tableRows.forEach(row => {

        const cells = row.querySelectorAll('td');

        if (cells.length < 8) {
            return;
        }

        const staffID = cells[0].textContent.trim().toLowerCase();
        const staffName = cells[1].textContent.trim().toLowerCase();
        const department = cells[4].textContent.trim().toLowerCase();
        const status = cells[6].textContent.trim().toLowerCase();

        const matchesSearch =
            staffID.includes(searchValue) ||
            staffName.includes(searchValue);

        const matchesDepartment =
            departmentValue === '' ||
            department === departmentValue;

        const matchesStatus =
            statusValue === '' ||
            status === statusValue;

        if (
            matchesSearch &&
            matchesDepartment &&
            matchesStatus
        ) {

            row.style.display = '';
            visibleCount++;

        } else {

            row.style.display = 'none';

        }

    });

    noResults.style.display =
        visibleCount === 0 ? 'block' : 'none';

}

searchInput.addEventListener('input', filterStaff);
departmentFilter.addEventListener('change', filterStaff);
statusFilter.addEventListener('change', filterStaff);

</script>

</body>
</html>