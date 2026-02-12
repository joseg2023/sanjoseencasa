<?php
// Archivo: obtener_tendencias.php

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

 $result = [];

// Función auxiliar para ejecutar query y devolver labels y values
function getData($conn, $sql) {
    $res = $conn->query($sql);
    $labels = [];
    $values = [];
    while ($row = $res->fetch_assoc()) {
        $labels[] = $row['etiqueta'];
        $values[] = (int)$row['cantidad'];
    }
    return ['labels' => $labels, 'values' => $values];
}

// IMPORTANTE: Usamos INNER JOIN para asegurar que SOLO traiga datos
// de personas que están en AMBAS tablas (Principal y Vivienda)

// 1. Tipo de Vivienda
 $sql = "SELECT v.tipo_vivienda as etiqueta, COUNT(*) as cantidad 
        FROM formulario_principal p 
        INNER JOIN formulario_vivienda v ON p.cedula = v.cedula 
        GROUP BY v.tipo_vivienda";
 $result['tipo_vivienda'] = getData($conn, $sql);

// 2. Tenencia de Vivienda
 $sql = "SELECT v.tenencia_vivienda as etiqueta, COUNT(*) as cantidad 
        FROM formulario_principal p 
        INNER JOIN formulario_vivienda v ON p.cedula = v.cedula 
        GROUP BY v.tenencia_vivienda";
 $result['tenencia_vivienda'] = getData($conn, $sql);

// 3. Terreno para construir
 $sql = "SELECT v.dispones_terreno as etiqueta, COUNT(*) as cantidad 
        FROM formulario_principal p 
        INNER JOIN formulario_vivienda v ON p.cedula = v.cedula 
        GROUP BY v.dispones_terreno";
 $result['terreno_construir'] = getData($conn, $sql);

// 4. Planificación de compra
 $sql = "SELECT v.planificado_compra as etiqueta, COUNT(*) as cantidad 
        FROM formulario_principal p 
        INNER JOIN formulario_vivienda v ON p.cedula = v.cedula 
        GROUP BY v.planificado_compra";
 $result['planificacion_compra'] = getData($conn, $sql);

// 5. Planificación de reparaciones
 $sql = "SELECT v.planificado_reparaciones as etiqueta, COUNT(*) as cantidad 
        FROM formulario_principal p 
        INNER JOIN formulario_vivienda v ON p.cedula = v.cedula 
        GROUP BY v.planificado_reparaciones";
 $result['planificacion_reparaciones'] = getData($conn, $sql);

// 6. Condiciones estructurales
 $sql = "SELECT v.condiciones_estructurales as etiqueta, COUNT(*) as cantidad 
        FROM formulario_principal p 
        INNER JOIN formulario_vivienda v ON p.cedula = v.cedula 
        GROUP BY v.condiciones_estructurales";
 $result['condiciones_estructurales'] = getData($conn, $sql);

// 7. Mejoras necesarias (Si/No)
 $sql = "SELECT v.requiere_mejoras as etiqueta, COUNT(*) as cantidad 
        FROM formulario_principal p 
        INNER JOIN formulario_vivienda v ON p.cedula = v.cedula 
        GROUP BY v.requiere_mejoras";
 $result['mejoras_necesarias'] = getData($conn, $sql);

// 8. Ingreso Familiar (Rangos, campo en principal)
 $sql = "SELECT 
            CASE 
                WHEN ingreso_mensual_familiar < 100 THEN 'Menos de $100'
                WHEN ingreso_mensual_familiar BETWEEN 100 AND 200 THEN 'Entre $100 y $200'
                WHEN ingreso_mensual_familiar > 200 THEN 'Más de $200'
                ELSE 'No especificado'
            END as etiqueta, COUNT(*) as cantidad
        FROM formulario_principal p 
        INNER JOIN formulario_vivienda v ON p.cedula = v.cedula 
        GROUP BY etiqueta";
 $result['ingreso_familiar'] = getData($conn, $sql);

// 9. Destino del apoyo (Asumimos campo 'prestamo_inversion' en principal)
 $sql = "SELECT p.prestamo_inversion as etiqueta, COUNT(*) as cantidad 
        FROM formulario_principal p 
        INNER JOIN formulario_vivienda v ON p.cedula = v.cedula 
        GROUP BY p.prestamo_inversion";
 $result['destino_apoyo'] = getData($conn, $sql);

header('Content-Type: application/json');
echo json_encode($result);
 $conn->close();
?>