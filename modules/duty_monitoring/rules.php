<?php
require_once __DIR__ . '/../../includes/member4-auth.php';

requireAdmin();

$errors = [];
$success = '';

$stmt = $pdo->query("
    SELECT *
    FROM duty_rule
    WHERE Rule_Status = 'Active'
    ORDER BY Created_At DESC
    LIMIT 1
");
$rule = $stmt->fetch();

if (!$rule) {
    exit('No active duty rule was found. Please insert a duty_rule record first.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $maxHours = trim($_POST['max_duty_hours'] ?? '');
    $restHours = trim($_POST['min_rest_hours'] ?? '');

    if (!is_numeric($maxHours) || (float)$maxHours <= 0 || (float)$maxHours > 24) {
        $errors[] = 'Maximum daily duty hours must be greater than 0 and no more than 24.';
    }

    if (!is_numeric($restHours) || (float)$restHours <= 0 || (float)$restHours > 72) {
        $errors[] = 'Minimum rest hours must be greater than 0 and no more than 72.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            UPDATE duty_rule
            SET
                Max_Duty_Hours = ?,
                Min_Rest_Hours = ?
            WHERE Rule_ID = ?
        ");

        $stmt->execute([
            $maxHours,
            $restHours,
            $rule['Rule_ID']
        ]);

        redirect('rules.php?success=' . urlencode('Duty rules updated successfully.'));
    }
}

if (isset($_GET['success'])) {
    $success = $_GET['success'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Duty Rules | RailCrew</title>
<link rel="stylesheet" href="../../css/member4.css">
<style>
.container{max-width:750px;margin:30px auto;background:white;padding:25px;border-radius:12px}
.group{margin-bottom:20px}
.group label{display:block;font-weight:600;margin-bottom:8px}
.group input{width:100%;padding:12px;border:1px solid #ccc;border-radius:6px}
.btn{padding:11px 18px;border:0;border-radius:6px;cursor:pointer;text-decoration:none;display:inline-block}
.primary{background:#1d4ed8;color:white}
.secondary{background:#e5e7eb;color:#111827}
.alert{padding:12px;border-radius:6px;margin-bottom:15px}
.error{background:#fee2e2;color:#991b1b}
.success{background:#dcfce7;color:#166534}
.note{background:#eff6ff;color:#1e40af;padding:12px;border-radius:6px}
</style>
</head>
<body>

<div class="container">
    <h1>Duty Hours & Rest Rules</h1>
    <p>Configure the scheduling limits used by RailCrew.</p>

    <?php if ($success): ?>
        <div class="alert success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="alert error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="note">
        <strong>Current project settings</strong><br>
        Maximum duty hours are calculated per calendar day.
        Weekly hours are displayed as information only.
        Rest is checked between consecutive train duties.
    </div>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <div class="group">
            <label>Maximum Duty Hours Per Day</label>
            <input type="number"
                   name="max_duty_hours"
                   min="0.25"
                   max="24"
                   step="0.25"
                   value="<?= e($_POST['max_duty_hours'] ?? $rule['Max_Duty_Hours']) ?>"
                   required>
        </div>

        <div class="group">
            <label>Minimum Rest Period (Hours)</label>
            <input type="number"
                   name="min_rest_hours"
                   min="0.25"
                   max="72"
                   step="0.25"
                   value="<?= e($_POST['min_rest_hours'] ?? $rule['Min_Rest_Hours']) ?>"
                   required>
        </div>

        <button type="submit" class="btn primary">Save Duty Rules</button>
        <a href="index.php" class="btn secondary">Back to Monitoring</a>
    </form>
</div>

</body>
</html>