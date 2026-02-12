<?php
    session_start();
    session_unset();
    session_destroy();
    setcookie(session_name(), '', time() - 3600, '/'); // Elimina la cookie de sesión
    header("Location:login.php");
    exit;
?>

