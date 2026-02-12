<?php
session_start();
header('Content-Type: application/json');
include('db.php');

// Habilitar reporte de errores para depuración
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_POST['cedula']) || empty($_POST['cedula'])) {
    echo json_encode(['success' => false, 'message' => 'Cédula no proporcionada']);
    exit;
}

 $cedula = $conn->real_escape_string($_POST['cedula']);

 $sql = "SELECT * FROM formulario_vivienda WHERE cedula = '$cedula'";
 $result = $conn->query($sql);

if ($result->num_rows > 0) {
    $data = $result->fetch_assoc();
    echo json_encode(['success' => true, 'data' => $data]);
} else {
    // Devolver éxito pero con datos vacíos si no existe
    echo json_encode(['success' => false, 'message' => 'No se encontró registro de vivienda']);
}
?>