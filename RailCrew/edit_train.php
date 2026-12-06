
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

// Get Train ID from URL
$trainId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$trainId) {
    http_response_code(400);
    exit("Invalid Train ID.");
}

// Retrieve existing train record
$stmt = $conn->prepare(
    "SELECT * FROM TRAIN WHERE Train_ID = :id"
);

$stmt->execute([
    ':id' => $trainId
]);

$train = $stmt->fetch();

if (!$train) {
    http_response_code(404);
    exit("Train record not found.");
}

// Set existing values
$trainName = $train['Train_Name'];
$trainNumber = $train['Train_Number'];
$trainType = $train['Train_Type'];
$trainCapacity = $train['Train_Capacity'];
$trainStatus = $train['Train_Status'];

// Process submitted changes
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

    // Retrieve submitted values safely
    $trainName = $_POST['train_name'] ?? '';
    $trainNumber = $_POST['train_number'] ?? '';
    $trainType = $_POST['train_type'] ?? '';
    $trainCapacity = $_POST['train_capacity'] ?? '';
    $trainStatus = $_POST['train_status'] ?? '';

    $trainName = is_string($trainName)
        ? trim($trainName) : '';

    $trainNumber = is_string($trainNumber)
        ? trim($trainNumber) : '';

    $trainType = is_string($trainType)
        ? trim($trainType) : '';

    $trainCapacity = is_string($trainCapacity)
        ? trim($trainCapacity) : '';

    $trainStatus = is_string($trainStatus)
        ? trim($trainStatus) : '';

    // Validate train name
    if ($trainName === '') {
        $errors[] = "Train name is required.";
    } elseif (mb_strlen($trainName) > 100) {
        $errors[] = "Train name must not exceed 100 characters.";
    }

    // Validate train number
    if ($trainNumber === '') {
        $errors[] = "Train number is required.";
    } elseif (mb_strlen($trainNumber) > 20) {
        $errors[] = "Train number must not exceed 20 characters.";
    }

    // Validate train type
    if ($trainType === '') {
        $errors[] = "Train type is required.";
    } elseif (mb_strlen($trainType) > 50) {
        $errors[] = "Train type must not exceed 50 characters.";
    }

    // Validate train capacity
    if (
        filter_var(
            $trainCapacity,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        ) === false
    ) {
        $errors[] =
            "Train capacity must be a positive whole number.";
    }

    // Validate train status
    $allowedStatuses = [
        'Active',
        'Inactive',
        'Maintenance'
    ];

    if (!in_array($trainStatus, $allowedStatuses, true)) {
        $errors[] = "Invalid train status.";
    }

    // Update only when validation passes
    if (empty($errors)) {

        try {

            $sql = "UPDATE TRAIN SET
                        Train_Name = :name,
                        Train_Number = :number,
                        Train_Type = :type,
                        Train_Capacity = :capacity,
                        Train_Status = :status
                    WHERE Train_ID = :id";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':name' => $trainName,
                ':number' => $trainNumber,
                ':type' => $trainType,
                ':capacity' => (int)$trainCapacity,
                ':status' => $trainStatus,
                ':id' => $trainId
            ]);

            // Redirect after successful update
            header(
                "Location: train_management.php?train_updated=1"
            );
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23000') {
                $errors[] =
                    "Train number already exists or violates a database constraint.";
            } else {
                error_log($e->getMessage());

                $errors[] =
                    "Unable to update train. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Edit Train | RailCrew</title>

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

            <h1>Edit Train</h1>

            <p>
                Update the selected train information
                in the RailCrew Management System.
            </p>

        </div>

        <!-- Form Container -->
        <div class="form-container">

            <div class="form-card">

                <h2>Train Information</h2>

                <p class="form-description">
                    Edit the train details below.
                    Required fields are marked with *.
                </p>

                <!-- Validation Errors -->
                <?php if (!empty($errors)): ?>

                    <div class="error-message" role="alert">

                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>

                    </div>

                <?php endif; ?>

                <!-- Edit Train Form -->
                <form
                    method="POST"
                    action="edit_train.php?id=<?= e($trainId) ?>"
                >

                    <!-- CSRF Token -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>"
                    >

                    <!-- Row 1 -->
                    <div class="form-row">

                        <!-- Train Name -->
                        <div class="form-group">

                            <label for="train_name">
                                Train Name
                                <span class="required">*</span>
                            </label>

                            <input
                                type="text"
                                id="train_name"
                                name="train_name"
                                value="<?= e($trainName) ?>"
                                maxlength="100"
                                required
                            >

                        </div>

                        <!-- Train Number -->
                        <div class="form-group">

                            <label for="train_number">
                                Train Number
                                <span class="required">*</span>
                            </label>

                            <input
                                type="text"
                                id="train_number"
                                name="train_number"
                                value="<?= e($trainNumber) ?>"
                                maxlength="20"
                                required
                            >

                        </div>

                    </div>

                    <!-- Row 2 -->
                    <div class="form-row">

                        <!-- Train Type -->
                        <div class="form-group">

                            <label for="train_type">
                                Train Type
                                <span class="required">*</span>
                            </label>

                            <input
                                type="text"
                                id="train_type"
                                name="train_type"
                                value="<?= e($trainType) ?>"
                                maxlength="50"
                                required
                            >

                        </div>

                        <!-- Train Capacity -->
                        <div class="form-group">

                            <label for="train_capacity">
                                Train Capacity
                                <span class="required">*</span>
                            </label>

                            <input
                                type="number"
                                id="train_capacity"
                                name="train_capacity"
                                value="<?= e($trainCapacity) ?>"
                                min="1"
                                step="1"
                                required
                            >

                        </div>

                    </div>

                    <!-- Train Status -->
                    <div class="form-group">

                        <label for="train_status">
                            Train Status
                            <span class="required">*</span>
                        </label>

                        <select
                            id="train_status"
                            name="train_status"
                            required
                        >

                            <?php
                            $statuses = [
                                'Active',
                                'Inactive',
                                'Maintenance'
                            ];
                            ?>

                            <?php foreach ($statuses as $status): ?>

                                <option
                                    value="<?= e($status) ?>"
                                    <?= $trainStatus === $status
                                        ? 'selected' : '' ?>
                                >
                                    <?= e($status) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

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
                            Update Train
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </main>

</div>

</body>
</html>
