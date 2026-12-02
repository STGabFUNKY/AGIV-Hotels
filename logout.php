<?php
session_start();
// Aqui se eliminan los datos de sesion del usuario, igual que en el proyecto original.
session_unset();
session_destroy();
header("Location: index.php");
exit();
?>
