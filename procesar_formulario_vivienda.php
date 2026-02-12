<?php

// Archivo: procesar_formulario_vivienda.php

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
    echo json_encode(['status' => 'error', 'message' => 'Conexión fallida: ' . $conn->connect_error]);
    exit();
}

 $conn->set_charset("utf8");

// Preparar la respuesta
 $response = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- SANITIZACIÓN Y PREPARACIÓN DE DATOS ---

    // Función auxiliar para validar y castear a número de forma segura
    function validarNumero($valor, $tipo = 'int', $defecto = 0) {
        if (!is_numeric($valor)) {
            return $defecto;
        }
        return $tipo === 'float' ? (float)$valor : (int)$valor;
    }

    // Datos Personales y de Vivienda
    $nombre_completo = $conn->real_escape_string($_POST['nombre_completo'] ?? '');
    $cedula = $conn->real_escape_string($_POST['cedula'] ?? '');
    $tipo_vivienda = $conn->real_escape_string($_POST['tipo_vivienda'] ?? '');
    $tenencia_vivienda = $conn->real_escape_string($_POST['tenencia_vivienda'] ?? '');
    $dispones_terreno = $conn->real_escape_string($_POST['dispones_terreno'] ?? null);
    $num_habitaciones = validarNumero($_POST['num_habitaciones'] ?? 0, 'int');
    
    $material_paredes = $conn->real_escape_string($_POST['material_paredes'] ?? '');
    $otro_material_paredes = $conn->real_escape_string($_POST['otro_material_paredes'] ?? null);
    $material_pisos = $conn->real_escape_string($_POST['material_pisos'] ?? '');
    $otro_material_pisos = $conn->real_escape_string($_POST['otro_material_pisos'] ?? null);
    $material_techo = $conn->real_escape_string($_POST['material_techo'] ?? '');
    $otro_material_techo = $conn->real_escape_string($_POST['otro_material_techo'] ?? null);
    
    $planificado_compra = $conn->real_escape_string($_POST['planificado_compra'] ?? '');
    $planificado_reparaciones = $conn->real_escape_string($_POST['planificado_reparaciones'] ?? '');

    // Datos de Servicios
    $servicios = '';
    if (isset($_POST['servicios']) && is_array($_POST['servicios'])) {
        // Sanitizamos cada elemento del array antes de unirlo
        $servicios_sanitizados = array_map([$conn, 'real_escape_string'], $_POST['servicios']);
        $servicios = implode(', ', $servicios_sanitizados);
    }
    $otro_servicio = $conn->real_escape_string($_POST['otro_servicio'] ?? null);
    $vivienda_limpieza = $conn->real_escape_string($_POST['vivienda_limpieza'] ?? '');

    // --- Función para procesar enseres y evitar repetición de código ---
    function procesarEnser($conn, $nombre_enser) {
        $tiene = $conn->real_escape_string($_POST[$nombre_enser . '_tiene'] ?? '');
        $estado = $conn->real_escape_string($_POST[$nombre_enser . '_estado'] ?? '');
        $tenencia = $conn->real_escape_string($_POST[$nombre_enser . '_tenencia'] ?? null);
        return [
            'tiene' => $tiene,
            'estado' => $estado,
            'tenencia' => $tenencia
        ];
    }

    // Procesar todos los enseres
    $cocina = procesarEnser($conn, 'cocina');
    $nevera = procesarEnser($conn, 'nevera');
    $freezer = procesarEnser($conn, 'freezer');
    $lavadora = procesarEnser($conn, 'lavadora');
    $licuadora = procesarEnser($conn, 'licuadora');
    $microondas = procesarEnser($conn, 'microondas');
    $radio = procesarEnser($conn, 'radio');
    $tv = procesarEnser($conn, 'tv');
    $computadora = procesarEnser($conn, 'computadora');
    $ventilador = procesarEnser($conn, 'ventilador');
    $aire = procesarEnser($conn, 'aire');
    $utensilios = procesarEnser($conn, 'utensilios');
    $cama_colchones = procesarEnser($conn, 'cama_colchones');
    $cama_colchonetas = procesarEnser($conn, 'cama_colchonetas');
    $comedor = procesarEnser($conn, 'comedor');
    $sala = procesarEnser($conn, 'sala');
    $gavetero = procesarEnser($conn, 'gavetero');
    $mesa_noche = procesarEnser($conn, 'mesa_noche');
    $porche = procesarEnser($conn, 'porche');

    // Datos de Mejoras
    $condiciones_estructurales = $conn->real_escape_string($_POST['condiciones_estructurales'] ?? '');
    $requiere_mejoras = $conn->real_escape_string($_POST['requiere_mejoras'] ?? '');
    $mejoras_necesarias = $conn->real_escape_string($_POST['mejoras_necesarias'] ?? null);


    // --- VALIDACIÓN DE CÉDULA DUPLICADA ---
    $stmt_check = $conn->prepare("SELECT id FROM formulario_vivienda WHERE cedula = ?");
    $stmt_check->bind_param("s", $cedula);
    $stmt_check->execute();
    $result = $stmt_check->get_result();

    if ($result->num_rows > 0) {
        $response['status'] = 'duplicate_cedula';
        $response['message'] = 'El número de cédula "' . htmlspecialchars($cedula) . '" ya está registrado en el sistema.';
        $stmt_check->close();

    } else {
        $stmt_check->close();
        
        // --- INSERCIÓN EN LA TABLA `formulario_vivienda` ---
        // Es CRUCIAL que el número de columnas coincida exactamente con el número de valores.
        // Los valores numéricos (como $num_habitaciones) no llevan comillas simples.
        $sql = "INSERT INTO formulario_vivienda (";
        $sql .= "cedula, nombre_completo, tipo_vivienda, tenencia_vivienda, dispones_terreno, num_habitaciones, ";
        $sql .= "material_paredes, otro_material_paredes, material_pisos, otro_material_pisos, material_techo, otro_material_techo, ";
        $sql .= "planificado_compra, planificado_reparaciones, servicios, otro_servicio, vivienda_limpieza, ";
        $sql .= "cocina_tiene, cocina_estado, cocina_tenencia, nevera_tiene, nevera_estado, nevera_tenencia, freezer_tiene, freezer_estado, freezer_tenencia, ";
        $sql .= "lavadora_tiene, lavadora_estado, lavadora_tenencia, licuadora_tiene, licuadora_estado, licuadora_tenencia, microondas_tiene, microondas_estado, microondas_tenencia, ";
        $sql .= "radio_tiene, radio_estado, radio_tenencia, tv_tiene, tv_estado, tv_tenencia, computadora_tiene, computadora_estado, computadora_tenencia, ";
        $sql .= "ventilador_tiene, ventilador_estado, ventilador_tenencia, aire_tiene, aire_estado, aire_tenencia, utensilios_tiene, utensilios_estado, utensilios_tenencia, ";
        $sql .= "cama_colchones_tiene, cama_colchones_estado, cama_colchones_tenencia, cama_colchonetas_tiene, cama_colchonetas_estado, cama_colchonetas_tenencia, ";
        $sql .= "comedor_tiene, comedor_estado, comedor_tenencia, sala_tiene, sala_estado, sala_tenencia, gavetero_tiene, gavetero_estado, gavetero_tenencia, ";
        $sql .= "mesa_noche_tiene, mesa_noche_estado, mesa_noche_tenencia, porche_tiene, porche_estado, porche_tenencia, ";
        $sql .= "condiciones_estructurales, requiere_mejoras, mejoras_necesarias";
        $sql .= ") VALUES (";
        $sql .= "'$cedula', '$nombre_completo', '$tipo_vivienda', '$tenencia_vivienda', '$dispones_terreno', $num_habitaciones, ";
        $sql .= "'$material_paredes', '$otro_material_paredes', '$material_pisos', '$otro_material_pisos', '$material_techo', '$otro_material_techo', ";
        $sql .= "'$planificado_compra', '$planificado_reparaciones', '$servicios', '$otro_servicio', '$vivienda_limpieza', ";
        $sql .= "'{$cocina['tiene']}', '{$cocina['estado']}', '{$cocina['tenencia']}', '{$nevera['tiene']}', '{$nevera['estado']}', '{$nevera['tenencia']}', '{$freezer['tiene']}', '{$freezer['estado']}', '{$freezer['tenencia']}', ";
        $sql .= "'{$lavadora['tiene']}', '{$lavadora['estado']}', '{$lavadora['tenencia']}', '{$licuadora['tiene']}', '{$licuadora['estado']}', '{$licuadora['tenencia']}', '{$microondas['tiene']}', '{$microondas['estado']}', '{$microondas['tenencia']}', ";
        $sql .= "'{$radio['tiene']}', '{$radio['estado']}', '{$radio['tenencia']}', '{$tv['tiene']}', '{$tv['estado']}', '{$tv['tenencia']}', '{$computadora['tiene']}', '{$computadora['estado']}', '{$computadora['tenencia']}', ";
        $sql .= "'{$ventilador['tiene']}', '{$ventilador['estado']}', '{$ventilador['tenencia']}', '{$aire['tiene']}', '{$aire['estado']}', '{$aire['tenencia']}', '{$utensilios['tiene']}', '{$utensilios['estado']}', '{$utensilios['tenencia']}', ";
        $sql .= "'{$cama_colchones['tiene']}', '{$cama_colchones['estado']}', '{$cama_colchones['tenencia']}', '{$cama_colchonetas['tiene']}', '{$cama_colchonetas['estado']}', '{$cama_colchonetas['tenencia']}', ";
        $sql .= "'{$comedor['tiene']}', '{$comedor['estado']}', '{$comedor['tenencia']}', '{$sala['tiene']}', '{$sala['estado']}', '{$sala['tenencia']}', '{$gavetero['tiene']}', '{$gavetero['estado']}', '{$gavetero['tenencia']}', ";
        $sql .= "'{$mesa_noche['tiene']}', '{$mesa_noche['estado']}', '{$mesa_noche['tenencia']}', '{$porche['tiene']}', '{$porche['estado']}', '{$porche['tenencia']}', ";
        $sql .= "'$condiciones_estructurales', '$requiere_mejoras', '$mejoras_necesarias'";
        $sql .= ")";

        if ($conn->query($sql) === TRUE) {
            $response['status'] = 'success';
            $response['message'] = 'Formulario guardado correctamente.';
        } else {
            $response['status'] = 'error';
            $response['message'] = 'Error al guardar el formulario: ' . $conn->error;
        }
    }

} else {
    $response['status'] = 'error';
    $response['message'] = 'Método de solicitud no válido.';
}

 $conn->close();

header('Content-Type: application/json');
echo json_encode($response);
?>