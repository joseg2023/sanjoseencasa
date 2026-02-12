<?php
// Archivo: obtener_estadisticas.php

// Configuración de la conexión a la base de datos
 $servername = "localhost";
 $username = "root";
 $password = "";
 $dbname = "db_sanjose_encasa";

// Crear la conexión
 $conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Conexión fallida: ' . $conn->connect_error]);
    exit();
}

 $conn->set_charset("utf8");

// Consulta SQL para obtener el total de registros
 $sql_total = "SELECT COUNT(*) as total FROM formulario_principal";
 $result_total = $conn->query($sql_total);
 $total = $result_total->fetch_assoc()['total'];

// Consulta SQL para obtener los registros del mes actual
 $sql_mes = "SELECT COUNT(*) as mes FROM formulario_principal WHERE MONTH(fecha_registro) = MONTH(CURRENT_DATE()) AND YEAR(fecha_registro) = YEAR(CURRENT_DATE())";
 $result_mes = $conn->query($sql_mes);
 $mes = $result_mes->fetch_assoc()['mes'];

// Consulta SQL para obtener los registros activos (últimos 6 meses)
 $sql_activos = "SELECT COUNT(*) as activos FROM formulario_principal WHERE fecha_registro >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)";
 $result_activos = $conn->query($sql_activos);
 $activos = $result_activos->fetch_assoc()['activos'];

// NUEVO: Consulta SQL para obtener el total de visitas (registros de formulario_vivienda)
 $sql_visitas = "SELECT COUNT(*) as total_visitas FROM formulario_vivienda";
 $result_visitas = $conn->query($sql_visitas);
 $total_visitas = $result_visitas->fetch_assoc()['total_visitas'];

 $conn->close();

// Devolver los datos en formato JSON
header('Content-Type: application/json');
echo json_encode([
    'total' => $total,
    'mes' => $mes,
    'activos' => $activos,
    'total_visitas' => $total_visitas  // NUEVO: Añadido el total de visitas
]);
?>