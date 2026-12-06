
<?php
session_start();

require("db.php");

// Escape HTML output safely
function e($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$errors = [];

// Create CSRF token for form protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get Route ID from URL
$routeId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$routeId) {
    http_response_code(400);
    exit("Invalid Route ID.");
}

// Retrieve existing route
$stmt = $conn->prepare(
    "SELECT * FROM ROUTE WHERE Route_ID = :id"
);

$stmt->execute([
    ':id' => $routeId
]);

$route = $stmt->fetch();

if (!$route) {
    http_response_code(404);
    exit("Route record not found.");
}

// Fill form with existing values
$originStation = $route['Origin_Station'];
$destinationStation = $route['Destination_Station'];
$intermediateStations = $route['Intermediate_Stations'] ?? '';
$estimatedDuration = $route['Estimated_Duration'];

// Process submitted form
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
    $originStation = $_POST['origin_station'] ?? '';
    $destinationStation = $_POST['destination_station'] ?? '';
    $intermediateStations = $_POST['intermediate_stations'] ?? '';
    $estimatedDuration = $_POST['estimated_duration'] ?? '';

    // Ensure submitted values are strings
    $originStation = is_string($originStation)
        ? trim($originStation)
        : '';

    $destinationStation = is_string($destinationStation)
        ? trim($destinationStation)
        : '';

    $intermediateStations = is_string($intermediateStations)
        ? trim($intermediateStations)
        : '';

    $estimatedDuration = is_string($estimatedDuration)
        ? trim($estimatedDuration)
        : '';

    // Validate origin station
    if ($originStation === '') {
        $errors[] = "Origin station is required.";
    } elseif (mb_strlen($originStation) > 100) {
        $errors[] = "Origin station must not exceed 100 characters.";
    }

    // Validate destination station
    if ($destinationStation === '') {
        $errors[] = "Destination station is required.";
    } elseif (mb_strlen($destinationStation) > 100) {
        $errors[] = "Destination station must not exceed 100 characters.";
    }

    // Origin and destination cannot be identical
    if (
        $originStation !== '' &&
        $destinationStation !== '' &&
        strcasecmp(
            $originStation,
            $destinationStation
        ) === 0
    ) {
        $errors[] =
            "Origin and destination must be different.";
    }

    // Validate estimated duration
    if (
        filter_var(
            $estimatedDuration,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        ) === false
    ) {
        $errors[] =
            "Duration must be a positive whole number.";
    }

    // Update only when validation passes
    if (empty($errors)) {

        try {
            $sql = "UPDATE ROUTE SET
                        Origin_Station = :origin,
                        Destination_Station = :destination,
                        Intermediate_Stations = :intermediate,
                        Estimated_Duration = :duration
                    WHERE Route_ID = :id";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':origin' => $originStation,
                ':destination' => $destinationStation,
                ':intermediate' => $intermediateStations,
                ':duration' => (int)$estimatedDuration,
                ':id' => $routeId
            ]);

            // Redirect after successful update
            header(
                "Location: train_management.php?route_updated=1"
            );
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $errors[] =
                "Unable to update route. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Route | RailCrew</title>

    <!-- Shared RailCrew stylesheet -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="main-container">

    <!-- Sidebar -->
    <?php
    $currentPage = 'trains';
    require("sidebar.php");
    ?>

    <!-- Main Content -->
    <main class="main-content">

        <!-- Top Navbar -->
        <div class="navbar">

            <h2>Train & Route Management</h2>

            <div class="admin-profile">
                <span>Admin</span>
            </div>

        </div>

        <!-- Page Header -->
        <div class="page-header">

            <h1>Edit Route</h1>

            <p>
                Update the selected railway route
                in the RailCrew Management System.
            </p>

        </div>

        <!-- Form Container -->
        <div class="form-container">

            <div class="form-card">

                <h2>Route Information</h2>

                <p class="form-description">
                    Edit the route details below.
                    Required fields are marked with *.
                </p>

                <!-- Display Validation Errors -->
                <?php if (!empty($errors)): ?>

                    <div class="error-message" role="alert">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                <?php endif; ?>

                <!-- Edit Route Form -->
                <form
                    method="POST"
                    action="edit_route.php?id=<?= e($routeId) ?>"
                >

                    <!-- CSRF Protection -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>"
                    >

                    <!-- Row 1 -->
                    <div class="form-row">

                        <!-- Origin Station -->
                        <div class="form-group">

                            <label for="origin_station">
                                Origin Station
                                <span class="required">*</span>
                            </label>

                            <input
                                type="text"
                                id="origin_station"
                                name="origin_station"
                                placeholder="Enter origin station"
                                value="<?= e($originStation) ?>"
                                maxlength="100"
                                required
                            >

                        </div>

                        <!-- Destination Station -->
                        <div class="form-group">

                            <label for="destination_station">
                                Destination Station
                                <span class="required">*</span>
                            </label>

                            <input
                                type="text"
                                id="destination_station"
                                name="destination_station"
                                placeholder="Enter destination station"
                                value="<?= e($destinationStation) ?>"
                                maxlength="100"
                                required
                            >

                        </div>

                    </div>

                    <!-- Intermediate Stations -->
                    <div class="form-group">

                        <label for="intermediate_stations">
                            Intermediate Stations (Optional)
                        </label>

                        <textarea
                            id="intermediate_stations"
                            name="intermediate_stations"
                            rows="4"
                            placeholder="Example: Kajang, Seremban, Gemas"
                        ><?= e($intermediateStations) ?></textarea>

                    </div>

                    <!-- Estimated Duration -->
                    <div class="form-group">

                        <label for="estimated_duration">
                            Estimated Duration (Minutes)
                            <span class="required">*</span>
                        </label>

                        <input
                            type="number"
                            id="estimated_duration"
                            name="estimated_duration"
                            placeholder="Enter duration in minutes"
                            value="<?= e($estimatedDuration) ?>"
                            min="1"
                            step="1"
                            required
                        >

                    </div>

                    <!-- Form Buttons -->
                    <div class="form-actions">

                        <a
                            href="train_management.php"
                            class="btn btn-secondary"
                        >
                            Cancel
                        </a>

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Update Route
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </main>

</div>

</body>
</html>
