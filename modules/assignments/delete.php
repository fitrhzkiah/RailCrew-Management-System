<?php
require_once __DIR__ . '/../../includes/member4-auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

verifyCsrfToken();

$id = trim($_POST['id'] ?? '');

if ($id === '') {
    redirect('index.php?error=' . urlencode('Invalid assignment ID.'));
}

try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM crew_assignment
        WHERE Assignment_ID = ?
    ");
    $stmt->execute([$id]);

    if ((int)$stmt->fetchColumn() === 0) {
        redirect('index.php?error=' . urlencode('Assignment not found.'));
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM attendance
        WHERE Assignment_ID = ?
    ");
    $stmt->execute([$id]);

    if ((int)$stmt->fetchColumn() > 0) {
        redirect('index.php?error=' . urlencode(
            'Cannot delete this assignment because attendance records exist. Change its status to Cancelled instead.'
        ));
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM crew_replacement
        WHERE Assignment_ID = ?
    ");
    $stmt->execute([$id]);

    if ((int)$stmt->fetchColumn() > 0) {
        redirect('index.php?error=' . urlencode(
            'Cannot delete this assignment because replacement records exist. Change its status to Cancelled instead.'
        ));
    }

    $stmt = $pdo->prepare("
        DELETE FROM crew_assignment
        WHERE Assignment_ID = ?
    ");
    $stmt->execute([$id]);

    redirect('index.php?success=' . urlencode('Assignment deleted successfully.'));

} catch (PDOException $e) {
    error_log($e->getMessage());

    redirect('index.php?error=' . urlencode(
        'Unable to delete the assignment.'
    ));
}