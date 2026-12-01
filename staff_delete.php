<?php

require_once __DIR__ . '/includes/account-auth.php';

$user = currentUser($conn);

if (!$user || $user['Account_Role'] !== 'Admin') {
    header("Location: login.html");
    exit();
}

// Only allow deletion through POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: staff_management.php");
    exit();
}

$staff_id = trim($_POST['staff_id'] ?? '');

if (empty($staff_id)) {
    header("Location: staff_management.php?delete=invalid");
    exit();
}

// Prevent admin from deleting their own staff record
if ($staff_id === ($user['Staff_ID'] ?? '')) {
    header("Location: staff_management.php?delete=self");
    exit();
}

// Check whether the staff has a linked user account
$check = $conn->prepare("
    SELECT Account_ID
    FROM user_account
    WHERE Staff_ID = ?
    LIMIT 1
");

$check->bind_param("s", $staff_id);
$check->execute();

$account_result = $check->get_result();
$has_account = $account_result->num_rows > 0;

$check->close();

if ($has_account) {
    header("Location: staff_management.php?delete=linked");
    exit();
}

// Delete staff record
$delete = $conn->prepare("
    DELETE FROM staff
    WHERE Staff_ID = ?
");

$delete->bind_param("s", $staff_id);

if ($delete->execute()) {

    if ($delete->affected_rows > 0) {
        header("Location: staff_management.php?delete=success");
    } else {
        header("Location: staff_management.php?delete=notfound");
    }

} else {
    header("Location: staff_management.php?delete=error");
}

$delete->close();
exit();

?>