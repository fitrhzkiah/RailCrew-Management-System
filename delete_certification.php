
<?php
require_once "includes/db_connect.php";

if (isset($_GET['id'])) {

    $id = $_GET['id'];

    $sql = "DELETE FROM certification WHERE Certification_ID = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "s", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: certification.php");
        exit();
    } else {
        echo "Unable to delete certification.";
    }

} else {
    echo "Certification ID not found.";
}
?>
