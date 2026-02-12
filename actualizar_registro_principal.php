<?php
session_start();
header('Content-Type: application/json');
include('db.php');

// Habilitar reporte de errores para depuración
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar que se haya proporcionado el ID
    if (!isset($_POST['id']) || empty($_POST['id'])) {
        echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
        exit;
    }
    
    $id = intval($_POST['id']);
    
    // Procesar arrays de checkboxes a strings CSV
    $checkboxes = ['redes_sociales', 'condiciones_especiales', 'antecedentes_medicos', 'actividades'];
    foreach ($checkboxes as $field) {
        $_POST[$field] = isset($_POST[$field]) ? implode(',', $_POST[$field]) : '';
    }

    // Construcción dinámica de la query UPDATE
    $fields = [];
    $types = '';
    $params = [];
    
    // Lista de campos que se deben actualizar (asegúrate de incluir nivel_educativo y capacitacion_continua)
    $campos_permitidos = [
        'nombre_completo', 'cedula', 'genero', 'edad', 'estado_civil', 'telefono', 'municipio', 
        'comunidad', 'sector', 'nivel_educativo', 'capacitacion_continua', 'redes_sociales', 
        'cargo', 'fecha_ingreso', 'tipo_contrato', 'unidad_organizativa', 'jornada_laboral', 
        'salario', 'periodicidad_pago', 'condiciones_especiales', 'cantidad_personas', 
        'cantidad_aportan', 'ocupacion_aportan', 'ingreso_mensual_familiar', 'necesidad_mas_inmediata', 
        'estado_salud', 'enfermedad_cronica', 'descripcion_enfermedad', 'acceso_salud', 
        'discapacidad', 'descripcion_discapacidad', 'antecedentes_medicos', 'especificar_antecedente', 
        'pasatiempos', 'situaciones_feliz', 'situaciones_triste', 'situaciones_enojo', 
        'resolver_problemas', 'actividades_menos_interes', 'gusta_ti', 'menos_gusta_ti', 
        'mejor_pasado', 'peor_pasado', 'tiene_pareja', 'relacion_pareja', 'tiene_hijos', 
        'cantidad_hijos', 'relacion_hijos', 'relacion_familia', 'relacion_companeros', 
        'suenos', 'futuro', 'posee_talento', 'descripcion_talento', 'actividades', 
        'mencionar_otra_actividad', 'centro_salud', 'escuela', 'cooperativa', 'consejo_comunal', 
        'ong', 'familia_participa', 'miembro_pertenece', 'cual_pertenece', 
        'mujeres_jovenes_decisiones', 'hijos_interes_cacao', 'nivel_integracion', 
        'prestamo_inversion', 'posibilidades_terrenos', 'necesidades_vivienda_select', 
        'compra_vivienda_posibilidades', 'reparacion_vivienda_prioritarias', 
        'ampliacion_vivienda_areas', 'prestamo_activo', 'modalidad_prestamo', 
        'monto_prestamo', 'observaciones'
    ];
    
    // Procesar solo los campos permitidos que están en $_POST
    foreach ($campos_permitidos as $campo) {
        if (isset($_POST[$campo])) {
            $fields[] = "$campo = ?";
            $params[] = $_POST[$campo];
            $types .= 's'; // Asumiendo strings para simplificar
        }
    }

    if (!empty($fields)) {
        $params[] = $id;
        $types .= 'i'; // ID es entero
        
        $sql = "UPDATE formulario_principal SET " . implode(', ', $fields) . " WHERE id = ?";
        
        try {
            $stmt = $conn->prepare($sql);
            
            // Añadir referencias
            $bind_params[] = $types;
            foreach ($params as $p) $bind_params[] = $p;
            
            call_user_func_array([$stmt, 'bind_param'], refValues($bind_params));
            
            if (!$stmt->execute()) {
                throw new Exception($stmt->error);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar: ' . $e->getMessage()]);
            exit;
        }
    }

    // Manejo de Familiares (Eliminar y reinsertar)
    try {
        $conn->query("DELETE FROM familiares WHERE id_formulario = $id");
        
        if (isset($_POST['familiar_nombre']) && is_array($_POST['familiar_nombre'])) {
            $stmt_fam = $conn->prepare("INSERT INTO familiares (id_formulario, nombre, parentesco, edad, escolaridad, ocupacion, depende, tipo_dependencia) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            for ($i = 0; $i < count($_POST['familiar_nombre']); $i++) {
                if (!empty($_POST['familiar_nombre'][$i])) {
                    $dep = $_POST['familiar_depende'][$i];
                    $tipo_dep = ($dep === 'si') ? $_POST['familiar_tipo_dependencia'][$i] : null;
                    
                    $stmt_fam->bind_param("ississss", 
                        $id, 
                        $_POST['familiar_nombre'][$i], 
                        $_POST['familiar_parentesco'][$i], 
                        $_POST['familiar_edad'][$i], 
                        $_POST['familiar_escolaridad'][$i], 
                        $_POST['familiar_ocupacion'][$i], 
                        $dep, 
                        $tipo_dep
                    );
                    
                    if (!$stmt_fam->execute()) {
                        throw new Exception("Error al guardar familiar: " . $stmt_fam->error);
                    }
                }
            }
        }
        
        echo json_encode(['success' => true, 'message' => 'Registro actualizado correctamente']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al procesar familiares: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}

// Función auxiliar para bind_param con referencias
function refValues($arr){
    $refs = array();
    foreach($arr as $key => $value)
        $refs[$key] = &$arr[$key];
    return $refs;
}
?>