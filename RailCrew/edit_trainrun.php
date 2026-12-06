<?php
session_start();

require("db.php");

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Validate Train Run ID from URL
$runId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($runId === false || $runId === null) {
    http_response_code(400);
    exit("Invalid Train Run ID.");
}

// Retrieve the selected Train Run
$sql = "SELECT *
        FROM TRAIN_RUN
        WHERE Train_Run_ID = :run_id";

$stmt = $conn->prepare($sql);

$stmt->execute([
    ':run_id' => $runId
]);

$run = $stmt->fetch();

// Check if the record exists
if (!$run) {
    http_response_code(404);
    exit("Train Run not found.");
}

// Retrieve trains for dropdown
$trainStmt = $conn->query(
    "SELECT Train_ID, Train_Name, Train_Number, Train_Status
     FROM TRAIN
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

// Existing values
$trainId = (string)$run['Train_ID'];
$routeId = (string)$run['Route_ID'];

$departure = str_replace(
    ' ',
    'T',
    substr($run['Departure_DateTime'], 0, 16)
);

$arrival = str_replace(
    ' ',
    'T',
    substr($run['Arrival_DateTime'], 0, 16)
);

$runStatus = $run['Run_Status'];

$errors = [];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check CSRF token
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
    $departure = $_POST['departure'] ?? '';
    $arrival = $_POST['arrival'] ?? '';
    $runStatus = $_POST['run_status'] ?? '';

    // Check that submitted fields are strings
    foreach (
        [
            $trainId,
            $routeId,
            $departure,
            $arrival,
            $runStatus
        ] as $value
    ) {
        if (!is_string($value)) {
            http_response_code(400);
            exit("Invalid form data.");
        }
    }

    $departure = trim($departure);
    $arrival = trim($arrival);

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

    // Validate departure date and time
    $departureDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d\TH:i',
        $departure
    );

    if (
        !$departureDate ||
        $departureDate->format('Y-m-d\TH:i') !== $departure
    ) {
        $errors[] = "Please enter a valid departure date and time.";
    }

    // Validate arrival date and time
    $arrivalDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d\TH:i',
        $arrival
    );

    if (
        !$arrivalDate ||
        $arrivalDate->format('Y-m-d\TH:i') !== $arrival
    ) {
        $errors[] = "Please enter a valid arrival date and time.";
    }

    // Arrival must be later than departure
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

    if (!in_array($runStatus, $allowedStatuses, true)) {
        $errors[] = "Invalid Train Run status.";
    }

    // Verify selected train and route
    if (empty($errors)) {

        $stmt = $conn->prepare(
            "SELECT Train_Status
             FROM TRAIN
             WHERE Train_ID = :train_id"
        );

        $stmt->execute([
            ':train_id' => $validTrainId
        ]);

        $selectedTrain = $stmt->fetch();

        if (!$selectedTrain) {
            $errors[] = "Selected train does not exist.";

        } elseif (
            $runStatus === 'Scheduled' &&
            $selectedTrain['Train_Status'] !== 'Active'
        ) {
            $errors[] = "A scheduled run must use an active train.";
        }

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

    // Prevent overlapping scheduled journeys
    if (empty($errors) && $runStatus === 'Scheduled') {

        $sql = "SELECT COUNT(*)
                FROM TRAIN_RUN
                WHERE Train_ID = :train_id
                  AND Train_Run_ID <> :run_id
                  AND Run_Status = 'Scheduled'
                  AND Departure_DateTime < :new_arrival
                  AND Arrival_DateTime > :new_departure";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':train_id' => $validTrainId,
            ':run_id' => $runId,
            ':new_arrival' => $arrivalDate->format('Y-m-d H:i:s'),
            ':new_departure' => $departureDate->format('Y-m-d H:i:s')
        ]);

        if ((int)$stmt->fetchColumn() > 0) {
            $errors[] =
                "The selected train already has another scheduled journey during this period.";
        }
    }

    // Update Train Run
    if (empty($errors)) {

        try {
            $sql = "UPDATE TRAIN_RUN
                    SET
                        Train_ID = :train_id,
                        Route_ID = :route_id,
                        Departure_DateTime = :departure,
                        Arrival_DateTime = :arrival,
                        Run_Status = :status
                    WHERE Train_Run_ID = :run_id";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':train_id' => $validTrainId,
                ':route_id' => $validRouteId,
                ':departure' => $departureDate->format('Y-m-d H:i:s'),
                ':arrival' => $arrivalDate->format('Y-m-d H:i:s'),
                ':status' => $runStatus,
                ':run_id' => $runId
            ]);

            $_SESSION['flash_success'] =
                "Train run updated successfully!";

            header("Location: train_run_management.php");
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $errors[] =
                "Unable to update train run. Please try again.";
        }
    }
}

// Escape text before displaying in HTML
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
    <title>Edit Train Run | RailCrew</title>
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
            <h1>Edit Train Run</h1>
            <p>Update the selected railway journey in the RailCrew Management System.</p>
        </div>

        <div class="form-container">
            <div class="form-card">
                <h2>Train Run Information</h2>
                <p class="form-description">
                    Editing Train Run ID: <strong><?= e($runId) ?></strong>.
                    Required fields are marked with *.
                </p>

                <?php if (!empty($errors)): ?>
                    <div class="error-message" role="alert">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Empty action submits to this same page with its existing ?id=... -->
                <form method="POST" action="">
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
                                        <?= e($train['Train_Name']) ?>
                                        (<?= e($train['Train_Number']) ?>)
                                        - <?= e($train['Train_Status']) ?>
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
                        <button type="submit" class="btn btn-primary">Update Train Run</button>
                    </div>
                </form>
            </div>
        </div>
