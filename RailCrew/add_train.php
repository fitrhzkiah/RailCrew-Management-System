
<?php

require("db.php");

$errors = [];

$trainName = '';
$trainNumber = '';
$trainType = '';
$trainCapacity = '';
$trainStatus = 'Active';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Retrieve submitted form values
    $trainName = trim($_POST['train_name'] ?? '');
    $trainNumber = trim($_POST['train_number'] ?? '');
    $trainType = trim($_POST['train_type'] ?? '');
    $trainCapacity = trim($_POST['train_capacity'] ?? '');
    $trainStatus = trim($_POST['train_status'] ?? '');

    // Validate required fields
    if ($trainName === '') {
        $errors[] = "Train name is required.";
    } elseif (mb_strlen($trainName) > 100) {
        $errors[] = "Train name must not exceed 100 characters.";
    }

    if ($trainNumber === '') {
        $errors[] = "Train number is required.";
    } elseif (mb_strlen($trainNumber) > 20) {
        $errors[] = "Train number must not exceed 20 characters.";
    }

    if ($trainType === '') {
        $errors[] = "Train type is required.";
    } elseif (mb_strlen($trainType) > 50) {
        $errors[] = "Train type must not exceed 50 characters.";
    }

    if (
        filter_var(
            $trainCapacity,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        ) === false
    ) {
        $errors[] = "Train capacity must be a positive whole number.";
    }

    $allowedStatuses = [
        'Active',
        'Inactive',
        'Maintenance'
    ];

    if (!in_array($trainStatus, $allowedStatuses, true)) {
        $errors[] = "Invalid train status.";
    }

    // Insert only when validation passes
    if (empty($errors)) {

        try {
            $sql = "INSERT INTO TRAIN
                    (Train_Name, Train_Number, Train_Type,
                     Train_Capacity, Train_Status)
                    VALUES
                    (:train_name, :train_number, :train_type,
                     :train_capacity, :train_status)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':train_name' => $trainName,
                ':train_number' => $trainNumber,
                ':train_type' => $trainType,
                ':train_capacity' => (int)$trainCapacity,
                ':train_status' => $trainStatus
            ]);

            // Redirect to avoid duplicate form submission
            header("Location: train_management.php?added=1");
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23000') {
                $errors[] = "Train number already exists, or a database constraint was violated.";
            } else {
                error_log($e->getMessage());
                $errors[] = "Unable to save train. Please try again.";
            }
        }
    }
}

// Escape output safely
function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Add Train | RailCrew</title>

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
            <h2>Train Management</h2>

            <div class="admin-profile">
                <span>Admin</span>
            </div>
        </div>

        <!-- Page Header -->
        <div class="page-header">
            <h1>Add New Train</h1>
            <p>
                Register a new train in the RailCrew
                Management System.
            </p>
        </div>

        <!-- Form Container -->
        <div class="form-container">

            <div class="form-card">

                <h2>Train Information</h2>

                <p class="form-description">
                    Fill in the required information
                    to register a new train.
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

                <!-- Add Train Form -->
                <form
                    method="POST"
                    action="add_train.php"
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
                                placeholder="Enter train name"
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
                                placeholder="Enter train number"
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
                                placeholder="Enter train type"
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
                                placeholder="Enter passenger capacity"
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
                            Save Train
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </main>

</div>

</body>
</html>
