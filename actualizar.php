<?php
require 'conexion.php';

// Verificar si es una petición POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Recibir y limpiar datos
    $cedula = trim($_POST['cedula']);
    $nivel_educativo = trim($_POST['nivel_educativo']);
    $capacitacion_contiua = trim($_POST['capacitacion_contiua']); // Nota: el nombre de columna en tu BD tiene 'contiua'

    // Validar que no estén vacíos
    if (!empty($cedula) && !empty($nivel_educativo)) {
        
        // Preparar la sentencia de actualización
        $sql = "UPDATE formulario_principal 
                SET nivel_educativo = ?, capacitacion_contiua = ? 
                WHERE cedula = ?";
        
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("sss", $nivel_educativo, $capacitacion_contiua, $cedula);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(["status" => "success", "message" => "Información actualizada correctamente."]);
            } else {
                echo json_encode(["status" => "warning", "message" => "No se realizaron cambios. Los datos eran iguales o la cédula no coincide."]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Error al actualizar: " . $stmt->error]);
        }
        
        $stmt->close();
    } else {
        echo json_encode(["status" => "error", "message" => "Faltan datos obligatorios."]);
    }
}
 $conexion->close();
?>