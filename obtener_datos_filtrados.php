<?php
// Archivo: obtener_datos_filtrados.php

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

// Obtener filtros desde la petición
 $filtro1 = $_POST['filtro1'] ?? '';
 $filtro2 = $_POST['filtro2'] ?? '';

if (empty($filtro1)) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Filtro principal requerido']);
    exit();
}

// Mapeo de filtros a columnas de la base de datos
// NOTA: Ajusta estos nombres según la estructura real de tu tabla
 $mapaFiltros = [
    'unidad_organizativa' => 'unidad_organizativa',
    'municipio' => 'municipio',
    'tipo_contrato' => 'tipo_contrato',
    'jornada_laboral' => 'jornada_laboral'
];

// Verificar que los filtros sean válidos
if (!isset($mapaFiltros[$filtro1])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Filtro principal inválido']);
    exit();
}

 $columna1 = $mapaFiltros[$filtro1];

// Construir consulta SQL
if (!empty($filtro2) && isset($mapaFiltros[$filtro2])) {
    // Consulta con dos filtros
    $columna2 = $mapaFiltros[$filtro2];
    
    $sql = "SELECT $columna1 AS valor1, $columna2 AS valor2, COUNT(*) AS cantidad
            FROM formulario_principal
            WHERE $columna1 IS NOT NULL AND $columna2 IS NOT NULL
            GROUP BY $columna1, $columna2
            ORDER BY cantidad DESC";
} else {
    // Consulta con un solo filtro
    $sql = "SELECT $columna1 AS valor, COUNT(*) AS cantidad
            FROM formulario_principal
            WHERE $columna1 IS NOT NULL
            GROUP BY $columna1
            ORDER BY cantidad DESC";
}

 $result = $conn->query($sql);

if (!$result) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Error en la consulta: ' . $conn->error]);
    exit();
}

 $datos = [];
while ($row = $result->fetch_assoc()) {
    $datos[] = $row;
}

 $conn->close();

// Devolver los datos en formato JSON
header('Content-Type: application/json');
echo json_encode($datos);
?>