<?php
session_start();
header('Content-Type: application/json');

// ACTIVADO REPORTERÍA DE ERRORES PARA AYUDAR A DEPURAR
error_reporting(E_ALL);
ini_set('display_errors', 0); // Poner en 1 para ver errores en pantalla (solo en desarrollo)

include('db.php'); 

if (!isset($_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit;
}

 $id = intval($_POST['id']);

// CORRECCIÓN AQUÍ: Se ha eliminado la 's' extra en 'ingreso_mensual_familiar'
 $sql = "SELECT id, nombre_completo, cedula, genero, edad, estado_civil, telefono, municipio, comunidad, sector, 
        nivel_educativo, capacitacion_continua, redes_sociales, cargo, fecha_ingreso, tipo_contrato, 
        unidad_organizativa, jornada_laboral, salario, periodicidad_pago, condiciones_especiales, 
        cantidad_personas, cantidad_aportan, ocupacion_aportan, ingreso_mensual_familiar, 
        necesidad_mas_inmediata, estado_salud, enfermedad_cronica, descripcion_enfermedad, 
        acceso_salud, discapacidad, descripcion_discapacidad, antecedentes_medicos, 
        especificar_antecedente, pasatiempos, situaciones_feliz, situaciones_triste, 
        situaciones_enojo, resolver_problemas, actividades_menos_interes, gusta_ti, 
        menos_gusta_ti, mejor_pasado, peor_pasado, tiene_pareja, relacion_pareja, 
        tiene_hijos, cantidad_hijos, relacion_hijos, relacion_familia, relacion_companeros, 
        suenos, futuro, posee_talento, descripcion_talento, actividades, mencionar_otra_actividad, 
        centro_salud, escuela, cooperativa, consejo_comunal, ong, familia_participa, 
        miembro_pertenece, cual_pertenece, mujeres_jovenes_decisiones, hijos_interes_cacao, 
        nivel_integracion, prestamo_inversion, posibilidades_terrenos, necesidades_vivienda_select, 
        compra_vivienda_posibilidades, reparacion_vivienda_prioritarias, ampliacion_vivienda_areas, 
        prestamo_activo, modalidad_prestamo, monto_prestamo, observaciones 
        FROM formulario_principal WHERE id = $id";

 $result = $conn->query($sql);

if ($result) {
    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();

        // Obtener familiares
        $sql_fam = "SELECT * FROM familiares WHERE id_formulario = $id";
        $res_fam = $conn->query($sql_fam);
        $familiares = [];
        while ($row = $res_fam->fetch_assoc()) {
            $familiares[] = $row;
        }
        $data['familiares'] = $familiares;

        echo json_encode(['success' => true, 'data' => $data]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Registro no encontrado (ID no existe en BD)']);
    }
} else {
    // Si hay error en la consulta SQL, lo devolvemos en el JSON para verlo en el alert del JS
    echo json_encode(['success' => false, 'message' => 'Error en SQL: ' . $conn->error]);
}
?>