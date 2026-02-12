buscar_usuario.php<?php
require 'conexion.php';

// Verificar si se recibió la cédula
if (isset($_GET['cedula'])) {
    $cedula = trim($_GET['cedula']);
    
    // Preparar consulta para evitar inyecciones SQL
    $stmt = $conexion->prepare("SELECT nombre_completo FROM formulario_principal WHERE cedula = ?");
    $stmt->bind_param("s", $cedula);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($fila = $resultado->fetch_assoc()) {
        // Si existe, devolvemos success y el nombre
        echo json_encode(["status" => "success", "nombre" => $fila['nombre_completo']]);
    } else {
        // Si no existe
        echo json_encode(["status" => "error", "message" => "Cédula no encontrada en la base de datos."]);
    }
    
    $stmt->close();
}
 $conexion->close();
?>