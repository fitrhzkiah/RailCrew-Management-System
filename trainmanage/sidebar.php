
<?php
$currentPage = $currentPage ?? '';
?>

<aside class="sidebar">

    <!-- RailCrew Logo -->
    <div class="sidebar-logo">
        <a href="../admin_dashboard.php">
            <img
                src="../image/logo.png"
                alt="RailCrew Railway Solutions"
            >
        </a>
    </div>

    <!-- Navigation Menu -->
    <nav aria-label="Main navigation">
        <ul class="sidebar-menu">

            <!-- Dashboard -->
            <li>
                <a href="../admin_dashboard.php">
                    <i class="fa-solid fa-gauge-high"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <!-- Staff Directory -->
            <li>
                <a href="../staff_management.php">
                    <i class="fa-solid fa-id-card"></i>
                    <span>Staff Directory</span>
                </a>
            </li>

            <!-- Train Fleet -->
            <li>
                <a
                    href="train_management.php"
                    class="<?= $currentPage === 'trains' ? 'active' : '' ?>"
                >
                    <i class="fa-solid fa-train"></i>
                    <span>Train Fleet</span>
                </a>
            </li>

            <!-- Train Operations -->
            <li>
                <a
                    href="train_run_management.php"
                    class="<?= $currentPage === 'runs' ? 'active' : '' ?>"
                >
                    <i class="fa-solid fa-route"></i>
                    <span>Train Operations</span>
                </a>
            </li>

            <!-- Crew Scheduling -->
            <li>
                <a href="../crew-roster.php">
                    <i class="fa-solid fa-clipboard-list"></i>
                    <span>Crew Scheduling</span>
                </a>
            </li>

            <!-- Attendance -->
            <li>
                <a href="../attendance.php">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>Attendance Records</span>
                </a>
            </li>

            <!-- Certification -->
            <li>
                <a href="../certification.php">
                    <i class="fa-solid fa-certificate"></i>
                    <span>Certification</span>
                </a>
            </li>

            <!-- Duty Hours -->
            <li>
                <a href="../duty-hours.php">
                    <i class="fa-solid fa-clock"></i>
                    <span>Duty Hours &amp; Rest</span>
                </a>
            </li>

            <!-- Standby Crew -->
            <li>
                <a href="../standby.php">
                    <i class="fa-solid fa-user-clock"></i>
                    <span>Standby Crew</span>
                </a>
            </li>

            <!-- Leave Requests -->
            <li>
                <a href="../leave_requests.php">
                    <i class="fa-solid fa-calendar-minus"></i>
                    <span>Leave Requests</span>
                </a>
            </li>

            <!-- Crew Replacement -->
            <li>
                <a href="../crew-replacement.php">
                    <i class="fa-solid fa-users-gear"></i>
                    <span>Crew Replacement</span>
                </a>
            </li>

            <!-- Settings -->
            <li>
                <a href="../settings.php">
                    <i class="fa-solid fa-gear"></i>
                    <span>Settings</span>
                </a>
            </li>

            <!-- Sign Out -->
            <li>
                <a href="../logout.php">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Sign Out</span>
                </a>
            </li>

        </ul>
    </nav>

</aside>
