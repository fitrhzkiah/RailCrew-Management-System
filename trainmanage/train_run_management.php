<?php
require_once __DIR__ . '/../includes/account-auth.php';

// Get logged-in user using RailCrew authentication
$user = currentUser($conn);

if (!$user || $user['Account_Role'] !== 'Admin') {
    header('Location: ../login.html');
    exit();
}

$admin_name = $user['Full_Name'] ?? 'Admin';

require("db.php");

// Create CSRF token for form protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Process Cancel Train Run form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $submittedToken = $_POST['csrf_token'] ?? '';

    // Validate security token
    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        http_response_code(403);
        exit("Invalid security token.");
    }

    // Allow only the cancel action
    if ($action !== 'cancel_train_run') {
        http_response_code(400);
        exit("Invalid action.");
    }

    // Validate Train Run ID
    $runId = filter_var(
        $_POST['run_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($runId === false || $runId === null) {
        http_response_code(400);
        exit("Invalid Train Run ID.");
    }

    try {

        // Update the selected Train Run status
        $sql = "UPDATE TRAIN_RUN
                SET Run_Status = 'Cancelled'
                WHERE Train_Run_ID = :run_id
                AND Run_Status = 'Scheduled'";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':run_id' => $runId
        ]);

        // Check if the record was updated
        if ($stmt->rowCount() > 0) {

            $_SESSION['flash_success'] =
                "Train run cancelled successfully!";

        } else {

            $_SESSION['flash_error'] =
                "Unable to cancel train run. " .
                "The journey may already be completed or cancelled.";
        }

    } catch (PDOException $e) {

        error_log($e->getMessage());

        $_SESSION['flash_error'] =
            "Unable to cancel train run. Please try again.";
    }

    // Redirect to management page
    header("Location: train_run_management.php");
    exit;
}



// Retrieve Search and Filter values
$trainSearch = $_GET['train_search'] ?? '';
$runStatus = $_GET['run_status'] ?? '';
$departureDate = $_GET['departure_date'] ?? '';

// Make sure the values are strings
if (!is_string($trainSearch)) {
    $trainSearch = '';
}

if (!is_string($runStatus)) {
    $runStatus = '';
}

if (!is_string($departureDate)) {
    $departureDate = '';
}

$trainSearch = trim($trainSearch);

// Validate Run Status
$allowedStatuses = [
    'Scheduled',
    'Completed',
    'Cancelled'
];

if (!in_array($runStatus, $allowedStatuses, true)) {
    $runStatus = '';
}

// Validate Departure Date
if ($departureDate !== '') {

    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $departureDate
    );

    if (
        !$date ||
        $date->format('Y-m-d') !== $departureDate
    ) {
        $departureDate = '';
    }
}

// Build SQL query
$sql = "SELECT
            tr.Train_Run_ID,
            t.Train_Name,
            t.Train_Number,
            r.Origin_Station,
            r.Destination_Station,
            tr.Departure_DateTime,
            tr.Arrival_DateTime,
            tr.Run_Status
        FROM TRAIN_RUN tr
        INNER JOIN TRAIN t
            ON tr.Train_ID = t.Train_ID
        INNER JOIN ROUTE r
            ON tr.Route_ID = r.Route_ID
        WHERE 1=1";

// Store SQL parameters
$params = [];

// Search Train Name or Train Number
if ($trainSearch !== '') {

    $sql .= " AND (
                t.Train_Name LIKE :train_name
                OR t.Train_Number LIKE :train_number
              )";

    $params[':train_name'] = '%' . $trainSearch . '%';
    $params[':train_number'] = '%' . $trainSearch . '%';
}

// Filter by Run Status
if ($runStatus !== '') {

    $sql .= " AND tr.Run_Status = :run_status";

    $params[':run_status'] = $runStatus;
}

// Filter by Departure Date
if ($departureDate !== '') {

    $sql .= " AND tr.Departure_DateTime >= :date_start
              AND tr.Departure_DateTime < :date_end";

    $params[':date_start'] = $date->format('Y-m-d');
    $params[':date_end'] = $date->modify('+1 day')
                                ->format('Y-m-d');
}

// Sort results by departure time
$sql .= " ORDER BY tr.Departure_DateTime ASC";

// Execute PDO prepared statement
$stmt = $conn->prepare($sql);

$stmt->execute($params);

// Fetch matching train runs
$trainRuns = $stmt->fetchAll();


// Function to safely display data
function e($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


// Retrieve session messages
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;

// Clear messages after reading them
unset(
    $_SESSION['flash_success'],
    $_SESSION['flash_error']
);


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Train Operations | RailCrew</title>

    <!-- Fonts used by RailCrew -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
          rel="stylesheet">

    <!-- Sidebar and navbar icons -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <!-- Main RailCrew design -->
    <link rel="stylesheet" href="../css/style.css">

    <link rel="stylesheet" href="css/style.css">
</head>


<body>
<div class="main-container">

    <?php
    $currentPage = 'runs';
    require("sidebar.php");
    ?>

    <main class="main-content">

        <!-- Top Navigation -->
        <div class="navbar">
            <h2>Train Operations</h2>

            <div class="admin-profile">
                <i class="fa-solid fa-circle-user"></i>
                <span>
                    <?= htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>

        </div>

        <!-- Page Header -->
        <div class="page-header">
            <h1>Train Run Management</h1>
            <p>
                Manage scheduled railway journeys,
                departure times, arrival times and
                train run statuses.
            </p>
        </div>

        <div class="container">


<?php if ($flashSuccess): ?>
    <div class="success-message" role="status">
        <?= htmlspecialchars(
            $flashSuccess,
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </div>
<?php endif; ?>


<!-- Display Error Message -->
<?php if ($flashError): ?>

    <div class="error-message" role="alert">
        <?= e($flashError) ?>
    </div>

<?php endif; ?>
    <p>
        Manage scheduled railway journeys,
        departure times, arrival times and
        train run statuses.
    </p>

    <a href="train_management.php"
       class="btn btn-secondary">
        Back to Train & Route Management
    </a>

    <section class="card train-run-section">

        <h2>Scheduled Train Runs</h2>

    <a href="add_trainrun_management.php" class="btn btn-primary">
    + Create Train Run
    </a>


<!-- Search and Filter Train Runs -->
<form
    method="GET"
    action="train_run_management.php"
    class="search-form">

    <!-- Search Train -->
    <div class="search-field">

        <label for="train_search">
            Search Train
        </label>

        <input
            type="text"
            id="train_search"
            name="train_search"
            placeholder="Enter train name or number"
            value="<?= e($trainSearch) ?>">

    </div>

    <!-- Filter Run Status -->
    <div class="search-field">

        <label for="run_status">
            Run Status
        </label>

        <select id="run_status" name="run_status">

            <option value="">All Statuses</option>

            <option value="Scheduled"
                <?= $runStatus === 'Scheduled' ? 'selected' : '' ?>>
                Scheduled
            </option>

            <option value="Completed"
                <?= $runStatus === 'Completed' ? 'selected' : '' ?>>
                Completed
            </option>

            <option value="Cancelled"
                <?= $runStatus === 'Cancelled' ? 'selected' : '' ?>>
                Cancelled
            </option>

        </select>

    </div>

    <!-- Filter Departure Date -->
    <div class="search-field">

        <label for="departure_date">
            Departure Date
        </label>

        <input
            type="date"
            id="departure_date"
            name="departure_date"
            value="<?= e($departureDate) ?>">

    </div>

    <!-- Search and Reset Buttons -->
    <div class="search-actions">

        <button
            type="submit"
            class="btn btn-primary"
        >
            Search
        </button>

        <a
            href="train_run_management.php"
            class="btn btn-secondary"
        >
            Reset All
        </a>

    </div>

</form>

        <div class="table-container">

            <table>
                <thead>
                    <tr>
                        <th>Run ID</th>
                        <th>Train Name</th>
                        <th>Train Number</th>
                        <th>Origin</th>
                        <th>Destination</th>
                        <th>Departure</th>
                        <th>Arrival</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($trainRuns)): ?>

                        <tr>
                            <td colspan="9">
                                No matching train runs found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($trainRuns as $run): ?>

                            <tr>
                                <td><?= e($run['Train_Run_ID']) ?></td>

                                <td><?= e($run['Train_Name']) ?></td>

                                <td><?= e($run['Train_Number']) ?></td>

                                <td><?= e($run['Origin_Station']) ?></td>

                                <td><?= e($run['Destination_Station']) ?></td>

                                <td><?= e($run['Departure_DateTime']) ?></td>

                                <td><?= e($run['Arrival_DateTime']) ?></td>

                                <td><?= e($run['Run_Status']) ?></td>

                                
<td>
    <div class="action-buttons">

        <!-- Edit Train Run -->
        <a
            href="edit_trainrun.php?id=<?= urlencode((string)$run['Train_Run_ID']) ?>"
            class="btn btn-edit"
        >
            Edit
        </a>

        <!-- Cancel Train Run -->
        <?php if ($run['Run_Status'] === 'Scheduled'): ?>

            <form
                method="POST"
                action="train_run_management.php"
                class="inline-form"
                onsubmit="return confirm('Are you sure you want to cancel this train run?');"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="cancel_train_run"
                >

                <input
                    type="hidden"
                    name="run_id"
                    value="<?= e($run['Train_Run_ID']) ?>"
                >

                <button
                    type="submit"
                    class="btn btn-deactivate"
                >
                    Cancel Run
                </button>

            </form>

        <?php endif; ?>

    </div>
</td>


                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </section>

</div>
</main>
</div>

</body>
</html>
