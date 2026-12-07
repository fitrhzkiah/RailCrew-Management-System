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

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    $recordId = filter_var(
        $_POST['record_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $submittedToken = $_POST['csrf_token'] ?? '';

    // Check CSRF token
    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    // Validate record ID
    if ($recordId === false || $recordId === null) {
        http_response_code(400);
        exit('Invalid record ID.');
    }

    try {

        if ($action === 'deactivate_train') {

            // Deactivate the selected train
            $stmt = $conn->prepare(
                "UPDATE TRAIN
                 SET Train_Status = 'Inactive'
                 WHERE Train_ID = :id"
            );

            $stmt->execute([
                ':id' => $recordId
            ]);

            $_SESSION['flash_success'] =
                'Train deactivated successfully!';

        } elseif ($action === 'delete_route') {

            // Check whether route is used by any train run
            $stmt = $conn->prepare(
                "SELECT COUNT(*)
                 FROM TRAIN_RUN
                 WHERE Route_ID = :id"
            );

            $stmt->execute([
                ':id' => $recordId
            ]);

            $linkedRuns = (int)$stmt->fetchColumn();

            if ($linkedRuns > 0) {

                $_SESSION['flash_error'] =
                    'Cannot delete route. It is used by existing train runs.';

            } else {

                // Delete route when there are no dependencies
                $stmt = $conn->prepare(
                    "DELETE FROM ROUTE
                     WHERE Route_ID = :id"
                );

                $stmt->execute([
                    ':id' => $recordId
                ]);

                $_SESSION['flash_success'] =
                    'Route deleted successfully!';
            }

        } else {
            http_response_code(400);
            exit('Invalid action.');
        }

    } catch (PDOException $e) {

        error_log($e->getMessage());

        $_SESSION['flash_error'] =
            'Unable to process the request. The record may be in use.';
    }

    // Redirect to avoid duplicate submission
    header('Location: train_management.php');
    exit;
}


// Retrieve search and filter values from URL
$trainSearch = trim($_GET['train_search'] ?? '');
$trainStatus = $_GET['train_status'] ?? '';
$routeSearch = trim($_GET['route_search'] ?? '');

// Allowed train status values
$allowedStatuses = [
    'Active',
    'Inactive',
    'Maintenance'
];

// Ignore invalid status values
if (!in_array($trainStatus, $allowedStatuses, true)) {
    $trainStatus = '';
}


// Build Train Search query
$trainSql = "SELECT * FROM TRAIN WHERE 1=1";

$trainParams = [];

// Search by train name or train number
if ($trainSearch !== '') {

    $trainSql .= "
        AND (
            Train_Name LIKE :search_name
            OR Train_Number LIKE :search_number
        )
    ";

    $trainParams[':search_name'] = '%' . $trainSearch . '%';
    $trainParams[':search_number'] = '%' . $trainSearch . '%';
}

// Filter by status
if ($trainStatus !== '') {

    $trainSql .= " AND Train_Status = :status";

    $trainParams[':status'] = $trainStatus;
}

// Sort records
$trainSql .= " ORDER BY Train_ID ASC";

// Execute PDO prepared statement
$trainStmt = $conn->prepare($trainSql);

$trainStmt->execute($trainParams);

$trains = $trainStmt->fetchAll();


// Build Route Search query
$routeSql = "SELECT * FROM ROUTE WHERE 1=1";

$routeParams = [];

// Search by origin or destination
if ($routeSearch !== '') {

    $routeSql .= "
        AND (
            Origin_Station LIKE :search_origin
            OR Destination_Station LIKE :search_destination
        )
    ";

    $routeParams[':search_origin'] =
        '%' . $routeSearch . '%';

    $routeParams[':search_destination'] =
        '%' . $routeSearch . '%';
}

// Sort route records
$routeSql .= " ORDER BY Route_ID ASC";

// Execute PDO prepared statement
$routeStmt = $conn->prepare($routeSql);

$routeStmt->execute($routeParams);

$routes = $routeStmt->fetchAll();


// Retrieve and clear session messages
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;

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

    <title>Train Fleet | RailCrew</title>

    <!-- Google Fonts -->
    <link rel="preconnect"
          href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
    >
   <!-- Shared RailCrew styling -->
<link rel="stylesheet" href="../css/style.css">

<!-- Train Management-specific styling -->
<link rel="stylesheet" href="css/style.css">

</head>


<body>

<div class="main-container">

    <?php
    $currentPage = 'trains';
    require("sidebar.php");
    ?>

    <main class="main-content">

        <!-- Top Navbar -->
        <div class="navbar">
            <h2>Train & Route Management</h2>

            <div class="admin-profile">
                <i class="fa-solid fa-circle-user"></i>
                <span>
                    <?= htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>
        </div> <!-- End Navbar -->

        <!-- Page Header -->
        <div class="page-header">
            <h1>Train Fleet</h1>
            <p>
                Manage train records and registered railway routes.
            </p>
        </div>

        <!-- Content Container -->
        <div class="container">


<!-- Session Success Message -->
<?php if ($flashSuccess): ?>
    <div class="success-message" role="status">
        <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<!-- Session Error Message -->
<?php if ($flashError): ?>
    <div class="error-message" role="alert">
        <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

    <!-- Success Messages -->

    <?php if (($_GET['added'] ?? '') === '1'): ?>
        <div class="success-message" role="status">
            Train added successfully!
        </div>
    <?php endif; ?>

    <?php if (($_GET['route_added'] ?? '') === '1'): ?>
        <div class="success-message" role="status">
            Route added successfully!
        </div>
    <?php endif; ?>

    <?php if (($_GET['train_updated'] ?? '') === '1'): ?>
        <div class="success-message" role="status">
            Train updated successfully!
        </div>
    <?php endif; ?>

    <?php if (($_GET['route_updated'] ?? '') === '1'): ?>
        <div class="success-message" role="status">
            Route updated successfully!
        </div>
    <?php endif; ?>


                Search
        </button>

        <a href="train_management.php"
           class="btn btn-secondary">
            Reset All
        </a>
    </div>

</form>


<div class="table-container">
<table>
    <thead>
        <tr>
            <th>Route ID</th>
            <th>Origin Station</th>
            <th>Destination Station</th>
            <th>Intermediate Stations</th>
            <th>Estimated Duration</th>
            <th>Actions</th>
        </tr>
    </thead>

    <tbody>
        
<?php if (empty($routes)): ?>
    <tr>
        <td colspan="6">
            No matching route records found.
        </td>
    </tr>
<?php else: ?>

            <?php foreach ($routes as $route): ?>
                <tr>
                    <td><?= htmlspecialchars((string)$route['Route_ID']) ?></td>
                    <td><?= htmlspecialchars((string)$route['Origin_Station']) ?></td>
                    <td><?= htmlspecialchars((string)$route['Destination_Station']) ?></td>
                    <td><?= htmlspecialchars((string)($route['Intermediate_Stations'] ?? '')) ?></td>
                    <td>
<?php
    $totalMinutes = (int)$route['Estimated_Duration'];
    $hours = intdiv($totalMinutes, 60);
    $minutes = $totalMinutes % 60;

    if ($hours > 0 && $minutes > 0) {
        echo "$hours hr $minutes min";
    } elseif ($hours > 0) {
        echo "$hours hr";
    } else {
        echo "$minutes min";
    }
    ?>
</td>


<td>
    <div class="action-buttons">

        <!-- Edit Route -->
        <a
            href="edit_route.php?id=<?= urlencode((string)$route['Route_ID']) ?>"
            class="btn btn-edit"
        >
            Edit
        </a>

        <!-- Delete Route -->
        <form
            method="POST"
            action="train_management.php"
            class="inline-form"
            onsubmit="return confirm('Are you sure you want to delete this route?');"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <input
                type="hidden"
                name="action"
                value="delete_route"
            >

            <input
                type="hidden"
                name="record_id"
                value="<?= htmlspecialchars((string)$route['Route_ID'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <button
                type="submit"
                class="btn btn-delete"
            >
                Delete
            </button>

        </form>

    </div>
</td>

                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
</div> <!-- End route table container -->
</section> <!-- End Route Records -->

        </div> <!-- End content container -->
    </main>
</div>

</body>
</html>