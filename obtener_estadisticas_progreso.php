<?php
// Archivo: obtener_estadisticas_progreso.php

 $servername = "localhost";
 $username = "root";
 $password = "";
 $dbname = "db_sanjose_encasa";

 $conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode([]);
    exit;
}
 $conn->set_charset("utf8");

// 1. Total de formularios principales (Todos)
 $sql_total_principal = "SELECT COUNT(*) as total FROM formulario_principal";
 $total_principal = $conn->query($sql_total_principal)->fetch_assoc()['total'];

// 2. Total de visitas sociales (Todos)
 $sql_total_visitas = "SELECT COUNT(*) as total FROM formulario_vivienda";
 $total_visitas = $conn->query($sql_total_visitas)->fetch_assoc()['total'];

// 3. Total completados (Intersección)
// Esto es equivalente a lo que el frontend está graficando ahora,
// pero es útil tenerlo como referencia o validación.
 $sql_completados = "SELECT COUNT(*) as total FROM formulario_principal p 
                     INNER JOIN formulario_vivienda v ON p.cedula = v.cedula";
 $total_completados = $conn->query($sql_completados)->fetch_assoc()['total'];

 $response = [
    'total_principal' => (int)$total_principal,
    'total_visitas' => (int)$total_visitas,
    'total_completados' => (int)$total_completados
];

header('Content-Type: application/json');
echo json_encode($response);

 $conn->close();
?>