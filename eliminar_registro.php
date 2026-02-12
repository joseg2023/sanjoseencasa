<?php
// Archivo: eliminar_registro.php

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
    echo json_encode(['success' => false, 'message' => 'Conexión fallida: ' . $conn->connect_error]);
    exit();
}

 $conn->set_charset("utf8");

// Obtener el ID del registro a eliminar
 $id = $_POST['id'];

// Iniciar transacción
 $conn->begin_transaction();

try {
    // Eliminar los familiares asociados al formulario
    $sql_familiares = "DELETE FROM familiares WHERE id_formulario = $id";
    $conn->query($sql_familiares);
    
    // Eliminar el formulario principal
    $sql_principal = "DELETE FROM formulario_principal WHERE id = $id";
    $conn->query($sql_principal);
    
    // Confirmar la transacción
    $conn->commit();
    
    // Devolver respuesta exitosa
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Registro eliminado correctamente']);
    
} catch (Exception $e) {
    // Revertir la transacción en caso de error
    $conn->rollback();
    
    // Devolver respuesta de error
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error al eliminar el registro: ' . $e->getMessage()]);
}

 $conn->close();
?>