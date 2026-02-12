<?php
// Archivo: obtener_detalles_registro.php

// Configuración de la conexión a la base de datos
 $servername = "localhost";
 $username = "root";
 $password = "";
 $dbname = "db_sanjose_encasa";

// Crear la conexión
 $conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    // Enviar una respuesta JSON de error
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Conexión fallida: ' . $conn->connect_error]);
    exit;
}

 $conn->set_charset("utf8");

// Obtener el ID del registro de forma segura
 $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID de registro no válido.']);
    exit;
}

// Consulta SQL para obtener los datos del registro principal
 $sql = "SELECT * FROM formulario_principal WHERE id = ?";
 $stmt = $conn->prepare($sql);
 $stmt->bind_param("i", $id);
 $stmt->execute();
 $result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Obtener los datos del formulario principal
    $datos = $result->fetch_assoc();
    
    // Obtener los familiares asociados
    $sql_familiares = "SELECT * FROM familiares WHERE id_formulario = ?";
    $stmt_familiares = $conn->prepare($sql_familiares);
    $stmt_familiares->bind_param("i", $id);
    $stmt_familiares->execute();
    $result_familiares = $stmt_familiares->get_result();
    
    // Preparar los datos de los familiares y añadirlos al array principal
    $datos['familiares'] = [];
    if ($result_familiares->num_rows > 0) {
        $datos['familiares'] = $result_familiares->fetch_all(MYSQLI_ASSOC);
    }
    
    // NUEVO: Obtener los datos de vivienda usando la cédula
    $cedula = $datos['cedula'];
    $sql_vivienda = "SELECT * FROM formulario_vivienda WHERE cedula = ?";
    $stmt_vivienda = $conn->prepare($sql_vivienda);
    $stmt_vivienda->bind_param("s", $cedula);
    $stmt_vivienda->execute();
    $result_vivienda = $stmt_vivienda->get_result();
    
    // Preparar los datos de vivienda y añadirlos al array principal
    $datos['vivienda'] = null;
    if ($result_vivienda->num_rows > 0) {
        $datos['vivienda'] = $result_vivienda->fetch_assoc();
    }
    
    // Enviar los datos en formato JSON
    header('Content-Type: application/json');
    echo json_encode($datos);

} else {
    // Si no se encuentra el registro
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No se encontró el registro.']);
}

// Cerrar la conexión y los statements
 $stmt->close();
 $stmt_familiares->close();
if (isset($stmt_vivienda)) {
    $stmt_vivienda->close();
}
 $conn->close();
?>