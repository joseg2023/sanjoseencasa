<?php
/*
 * Archivo de conexión a la base de datos
 * Base de datos: db_sanjose_encasa
 */

 $host = "localhost"; // O 127.0.0.1
 $user = "root";      // Tu usuario de MySQL (usualmente 'root' en XAMPP/MAMP)
 $pass = "";          // Tu contraseña de MySQL (dejar vacío si no tiene contraseña en XAMPP)
 $db   = "db_sanjose_encasa"; // El nombre de tu base de datos

// Crear conexión
 $conn = new mysqli($host, $user, $pass, $db);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión a la base de datos: " . $conn->connect_error);
}

// Establecer el conjunto de caracteres a utf8mb4 para soportar acentos y caracteres especiales
 $conn->set_charset("utf8mb4");

// No cerrar la conexión aquí ($conn->close()), 
// se mantendrá abierta para que los otros archivos la usen.
?>