<?php
session_start();
$user = $_SESSION['user'];

$status = file_get_contents("access_$user.txt");

if ($status === "approved") {
    $_SESSION['logged'] = true;
    header("Location: panel/index.php");
    exit;
}
?>

<meta http-equiv="refresh" content="3">
Esperando aprobación...