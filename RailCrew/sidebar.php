
<aside class="sidebar">

    <!-- RailCrew Logo -->
    <div class="sidebar-logo">
        <img
            src="css/logo.png"
            alt="RailCrew Railway Solutions"
        >
    </div>

    <!-- Navigation Menu -->
    <nav>
        <ul class="sidebar-menu">

            <li>
                <span>Dashboard</span>
            </li>

            <li>
                <span>Staff Directory</span>
            </li>

            <li>
                <a
                    href="train_management.php"
                    class="<?= $currentPage === 'trains' ? 'active' : '' ?>"
                >
                    Train Fleet
                </a>
            </li>

            <li>
                <a
                    href="train_run_management.php"
                    class="<?= $currentPage === 'runs' ? 'active' : '' ?>"
                >
                    Train Operations
                </a>
            </li>

            <li><span>Crew Scheduling</span></li>
            <li><span>Attendance Records</span></li>
            <li><span>Certification</span></li>
            <li><span>Duty Hours & Rest</span></li>
            <li><span>Standby Crew</span></li>
            <li><span>Leave Requests</span></li>
            <li><span>Crew Replacement</span></li>
            <li><span>Settings</span></li>
            <li><span>Sign Out</span></li>

        </ul>
    </nav>

</aside>
