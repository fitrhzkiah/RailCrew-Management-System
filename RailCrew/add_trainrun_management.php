<?php
session_start();

require("db.php");

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];

$trainId = '';
$routeId = '';
$departure = '';
$arrival = '';
$runStatus = 'Scheduled';

// Retrieve active trains for dropdown
$trainStmt = $conn->query(
    "SELECT Train_ID, Train_Name, Train_Number
     FROM TRAIN
     WHERE Train_Status = 'Active'
     ORDER BY Train_Name ASC"
);

$trains = $trainStmt->fetchAll();

// Retrieve routes for dropdown
$routeStmt = $conn->query(
    "SELECT Route_ID, Origin_Station, Destination_Station
     FROM ROUTE
     ORDER BY Origin_Station ASC"
);

$routes = $routeStmt->fetchAll();

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate CSRF token
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        http_response_code(403);
        exit("Invalid security token.");
    }

    // Retrieve submitted values
    $trainId = $_POST['train_id'] ?? '';
    $routeId = $_POST['route_id'] ?? '';
    $departure = trim($_POST['departure'] ?? '');
    $arrival = trim($_POST['arrival'] ?? '');
    $runStatus = $_POST['run_status'] ?? '';

    // Validate Train ID
    $validTrainId = filter_var(
        $trainId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($validTrainId === false || $validTrainId === null) {
        $errors[] = "Please select a valid train.";
    }

    // Validate Route ID
    $validRouteId = filter_var(
        $routeId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($validRouteId === false || $validRouteId === null) {
        $errors[] = "Please select a valid route.";
    }

    // Validate departure and arrival
    $departureDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d\TH:i',
        $departure
    );

    $arrivalDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d\TH:i',
        $arrival
    );

    if (
        !$departureDate ||
        $departureDate->format('Y-m-d\TH:i') !== $departure
    ) {
        $errors[] = "Please enter a valid departure date and time.";
    }

    if (
        !$arrivalDate ||
        $arrivalDate->format('Y-m-d\TH:i') !== $arrival
    ) {
        $errors[] = "Please enter a valid arrival date and time.";
    }

    if (
        $departureDate &&
        $arrivalDate &&
        $arrivalDate <= $departureDate
    ) {
        $errors[] = "Arrival must be later than departure.";
    }

    // Validate status
    $allowedStatuses = [
        'Scheduled',
        'Completed',
        'Cancelled'
    ];

    if (!is_string($runStatus) ||
        !in_array($runStatus, $allowedStatuses, true)) {
        $errors[] = "Invalid train run status.";
    }

    // Check selected train and route exist
    if (empty($errors)) {

        // Verify the train is active
        $stmt = $conn->prepare(
            "SELECT COUNT(*)
             FROM TRAIN
             WHERE Train_ID = :train_id
             AND Train_Status = 'Active'"
        );

        $stmt->execute([
            ':train_id' => $validTrainId
        ]);

        if ((int)$stmt->fetchColumn() === 0) {
            $errors[] = "Selected train is not available.";
        }

        // Verify the route exists
        $stmt = $conn->prepare(
            "SELECT COUNT(*)
             FROM ROUTE
             WHERE Route_ID = :route_id"
        );

        $stmt->execute([
            ':route_id' => $validRouteId
        ]);

        if ((int)$stmt->fetchColumn() === 0) {
            $errors[] = "Selected route does not exist.";
        }
    }

    // Check overlapping train runs
    if (empty($errors) && $runStatus === 'Scheduled') {

        $overlapSql = "
            SELECT COUNT(*)
            FROM TRAIN_RUN
            WHERE Train_ID = :train_id
              AND Run_Status = 'Scheduled'
              AND Departure_DateTime < :new_arrival
              AND Arrival_DateTime > :new_departure
        ";

        $stmt = $conn->prepare($overlapSql);

        $stmt->execute([
            ':train_id' => $validTrainId,
            ':new_arrival' => $arrivalDate->format('Y-m-d H:i:s'),
            ':new_departure' => $departureDate->format('Y-m-d H:i:s')
        ]);

        if ((int)$stmt->fetchColumn() > 0) {
            $errors[] =
                "The selected train already has a scheduled journey during this period.";
        }
    }

    // Save train run
    if (empty($errors)) {

        try {
            $sql = "INSERT INTO TRAIN_RUN
                    (
                        Train_ID,
                        Route_ID,
                        Departure_DateTime,
                        Arrival_DateTime,
                        Run_Status
                    )
                    VALUES
                    (
                        :train_id,
                        :route_id,
                        :departure,
                        :arrival,
                        :status
                    )";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':train_id' => $validTrainId,
                ':route_id' => $validRouteId,
                ':departure' => $departureDate->format('Y-m-d H:i:s'),
                ':arrival' => $arrivalDate->format('Y-m-d H:i:s'),
                ':status' => $runStatus
            ]);

            $_SESSION['flash_success'] =
                "Train run created successfully!";

            header("Location: train_run_management.php");
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $errors[] =
                "Unable to create train run. Please try again.";
        }
    }
}

// Escape HTML output
function e($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Train Run | RailCrew</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="main-container">
    <?php
    $currentPage = 'runs';
    require("sidebar.php");
    ?>

    <main class="main-content">
        <div class="navbar">
            <h2>Train Operations</h2>
            <div class="admin-profile"><span>Admin</span></div>
        </div>

        <div class="page-header">
            <h1>Create New Train Run</h1>
            <p>Select an active train, route, and scheduled journey times.</p>
        </div>

        <div class="form-container">
            <div class="form-card">
                <h2>Train Run Information</h2>
                <p class="form-description">Complete the required information to schedule a train journey.</p>

                <?php if (!empty($errors)): ?>
                    <div class="error-message" role="alert">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="add_trainrun_management.php">
                    <input type="hidden" name="csrf_token"
                           value="<?= e($_SESSION['csrf_token']) ?>">

                    <div class="form-row">
                        <div class="form-group">
                            <label for="train_id">Select Train <span class="required">*</span></label>
                            <select id="train_id" name="train_id" required>
                                <option value="">-- Select Train --</option>
                                <?php foreach ($trains as $train): ?>
                                    <option value="<?= e($train['Train_ID']) ?>"
                                        <?= (string)$trainId === (string)$train['Train_ID'] ? 'selected' : '' ?>>
                                        <?= e($train['Train_Name']) ?> (<?= e($train['Train_Number']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="route_id">Select Route <span class="required">*</span></label>
                            <select id="route_id" name="route_id" required>
                                <option value="">-- Select Route --</option>
                                <?php foreach ($routes as $route): ?>
                                    <option value="<?= e($route['Route_ID']) ?>"
                                        <?= (string)$routeId === (string)$route['Route_ID'] ? 'selected' : '' ?>>
                                        <?= e($route['Origin_Station']) ?> - <?= e($route['Destination_Station']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="departure">Departure Date &amp; Time <span class="required">*</span></label>
                            <input type="datetime-local" id="departure" name="departure"
                                   value="<?= e($departure) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="arrival">Arrival Date &amp; Time <span class="required">*</span></label>
                            <input type="datetime-local" id="arrival" name="arrival"
                                   value="<?= e($arrival) ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="run_status">Run Status <span class="required">*</span></label>
                        <select id="run_status" name="run_status" required>
                            <?php foreach (['Scheduled', 'Completed', 'Cancelled'] as $status): ?>
                                <option value="<?= e($status) ?>"
                                    <?= $runStatus === $status ? 'selected' : '' ?>>
                                    <?= e($status) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-actions">
                        <a href="train_run_management.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save Train Run</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>