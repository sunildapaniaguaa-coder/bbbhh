<?php
if (isset($_GET['user'])) {
    file_put_contents("access_" . $_GET['user'] . ".txt", "approved");
    echo "Aprobado";
}