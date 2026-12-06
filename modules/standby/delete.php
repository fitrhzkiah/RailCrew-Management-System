
<?php
require_once __DIR__ . '/../../includes/member4-auth.php';

requireAdmin();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// Verify CSRF token
verifyCsrfToken();

$id = trim($_POST['id'] ?? '');

if ($id === '') {
    redirect('index.php?error=' . urlencode('Invalid standby ID.'));
}

try {

    // Check whether standby record exists
    $check = $pdo->prepare(
        "SELECT Standby_ID
         FROM standby_crew
         WHERE Standby_ID = ?"
    );

    $check->execute([$id]);

    if (!$check->fetch()) {
        redirect(
            'index.php?error=' .
            urlencode('Standby record not found.')
        );
    }

    // Delete standby record
    $delete = $pdo->prepare(
        "DELETE FROM standby_crew
         WHERE Standby_ID = ?"
    );

    $delete->execute([$id]);

    redirect(
        'index.php?success=' .
        urlencode('Standby crew deleted successfully.')
    );

} catch (Throwable $e) {

    error_log($e->getMessage());

    redirect(
        'index.php?error=' .
        urlencode('Unable to delete standby crew. Please try again.')
    );
}
