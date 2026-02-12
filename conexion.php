<?php
 $host = "localhost";
 $user = "root"; 
 $pass = "";     
 $db   = "db_sanjose_encasa";

// Intentar conectar con reporte de errores desactivado para manejarlo nosotros mismos
mysqli_report(MYSQLI_REPORT_OFF | MYSQLI_REPORT_STRICT); 
 $conexion = new mysqli($host, $user, $pass, $db);

// Verificar conexión
if ($conexion->connect_error) {
    // Devolvemos un JSON de error para que el JS lo lea y muestre una alerta bonita
    echo json_encode(["status" => "error_db", "message" => "Error de conexión a la BD: " . $conexion->connect_error]);
    exit(); // Detenemos el script aquí
}
?>