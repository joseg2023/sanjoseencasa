<?php
session_start();
header('Content-Type: application/json');
include('db.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cedula = $conn->real_escape_string($_POST['cedula']);

    // Procesar servicios checkbox
    $_POST['servicios'] = isset($_POST['servicios']) ? implode(',', $_POST['servicios']) : '';

    // Verificar si existe para hacer UPDATE o INSERT
    $check = $conn->query("SELECT id FROM formulario_vivienda WHERE cedula = '$cedula'");
    
    if ($check->num_rows > 0) {
        // UPDATE
        $row = $check->fetch_assoc();
        $id = $row['id'];
        
        $fields = [];
        $params = [];
        $types = '';
        $exclude = ['cedula']; // No actualizar cédula clave primaria, aunque no es PK en esta tabla si es única
        
        foreach ($_POST as $key => $value) {
            if (in_array($key, $exclude)) continue;
            $fields[] = "$key = ?";
            $params[] = $value;
            $types .= 's';
        }
        
        $params[] = $id;
        $types .= 'i';
        
        $sql = "UPDATE formulario_vivienda SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $conn->prepare($sql);
        
        $bind_params[] = $types;
        foreach ($params as $p) $bind_params[] = $p;
        call_user_func_array([$stmt, 'bind_param'], refValues($bind_params));
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => $stmt->error]);
        }

    } else {
        // INSERT (si se desea permitir crear la visita social desde el botón editar si no existe)
        $fields = [];
        $values = [];
        $params = [];
        $types = '';
        
        foreach ($_POST as $key => $value) {
            $fields[] = $key;
            $values[] = '?';
            $params[] = $value;
            $types .= 's';
        }
        
        $sql = "INSERT INTO formulario_vivienda (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")";
        $stmt = $conn->prepare($sql);
        
        $bind_params[] = $types;
        foreach ($params as $p) $bind_params[] = $p;
        call_user_func_array([$stmt, 'bind_param'], refValues($bind_params));
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => $stmt->error]);
        }
    }
}

function refValues($arr){
    $refs = array();
    foreach($arr as $key => $value)
        $refs[$key] = &$arr[$key];
    return $refs;
}
?>