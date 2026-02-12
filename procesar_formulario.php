<?php

// Archivo: procesar_formulario.php

// Configuración de la conexión a la base de datos
// ¡MODIFICA ESTOS VALORES CON LOS TUYOS!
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

    // --- SANITIZACIÓN Y PREPARACIÓN DE DATOS (MEJORADA) ---
    
    // Función auxiliar para validar y castear a número de forma segura
    function validarNumero($valor, $tipo = 'int', $defecto = 0) {
        if (!is_numeric($valor)) {
            return $defecto;
        }
        return $tipo === 'float' ? (float)$valor : (int)$valor;
    }

    // Datos Personales
    $nombre_completo = $conn->real_escape_string($_POST['nombre_completo'] ?? '');
    $cedula = $conn->real_escape_string($_POST['cedula'] ?? '');
    $genero = $conn->real_escape_string($_POST['genero'] ?? '');
    $edad = validarNumero($_POST['edad'] ?? 0, 'int');
    $estado_civil = $conn->real_escape_string($_POST['estado-civil'] ?? '');
    $telefono = $conn->real_escape_string($_POST['telefono'] ?? '');
    $municipio = $conn->real_escape_string($_POST['municipio'] ?? '');
    $comunidad = $conn->real_escape_string($_POST['comunidad'] ?? '');
    $sector = $conn->real_escape_string($_POST['sector'] ?? '');
    $redes_sociales = isset($_POST['redes-sociales']) ? implode(', ', array_map([$conn, 'real_escape_string'], $_POST['redes-sociales'])) : '';
    
    // Datos Laborales
    $cargo = $conn->real_escape_string($_POST['cargo'] ?? '');
    $fecha_ingreso = $conn->real_escape_string($_POST['fecha-ingreso'] ?? '');
    $tipo_contrato = $conn->real_escape_string($_POST['tipo-contrato'] ?? '');
    $unidad_organizativa = $conn->real_escape_string($_POST['unidad-organizativa'] ?? '');
    $jornada_laboral = $conn->real_escape_string($_POST['jornada-laboral'] ?? '');
    $salario = validarNumero($_POST['salario'] ?? 0, 'float');
    $periodicidad_pago = $conn->real_escape_string($_POST['periodicidad-pago'] ?? '');
    $condiciones_especiales = isset($_POST['condiciones-especiales']) ? implode(', ', array_map([$conn, 'real_escape_string'], $_POST['condiciones-especiales'])) : '';
    
    // Datos del Grupo Familiar
    $cantidad_personas = validarNumero($_POST['cantidad-personas'] ?? 0, 'int');
    $cantidad_aportan = validarNumero($_POST['cantidad-aportan'] ?? 0, 'int');
    $ocupacion_aportan = $conn->real_escape_string($_POST['ocupacion-aportan'] ?? '');
    $ingreso_mensual_familiar = validarNumero($_POST['ingreso-mensual-familiar'] ?? 0, 'float');
    $necesidad_mas_inmediata = $conn->real_escape_string($_POST['necesidad-mas-inmediata'] ?? '');

    // Datos de Salud
    $estado_salud = $conn->real_escape_string($_POST['estado-salud'] ?? '');
    $enfermedad_cronica = $conn->real_escape_string($_POST['enfermedad-cronica'] ?? '');
    $descripcion_enfermedad = $conn->real_escape_string($_POST['descripcion-enfermedad'] ?? 'No o Ninguna');
    $acceso_salud = $conn->real_escape_string($_POST['acceso-salud'] ?? '');
    $discapacidad = $conn->real_escape_string($_POST['discapacidad'] ?? '');
    $descripcion_discapacidad = $conn->real_escape_string($_POST['descripcion-discapacidad'] ?? 'No o Ninguna');
    $antecedentes_medicos = isset($_POST['antecedentes-medicos']) ? implode(', ', array_map([$conn, 'real_escape_string'], $_POST['antecedentes-medicos'])) : '';
    $especificar_antecedente = $conn->real_escape_string($_POST['especificar-antecedente'] ?? '');
    
    // Aspectos Socioemocionales
    $pasatiempos = $conn->real_escape_string($_POST['pasatiempos'] ?? '');
    $situaciones_feliz = $conn->real_escape_string($_POST['situaciones-feliz'] ?? '');
    $situaciones_triste = $conn->real_escape_string($_POST['situaciones-triste'] ?? '');
    $situaciones_enojo = $conn->real_escape_string($_POST['situaciones-enojo'] ?? '');
    $resolver_problemas = $conn->real_escape_string($_POST['resolver-problemas'] ?? '');
    $actividades_menos_interes = $conn->real_escape_string($_POST['actividades-menos-interes'] ?? '');
    $gusta_ti = $conn->real_escape_string($_POST['gusta-ti'] ?? '');
    $menos_gusta_ti = $conn->real_escape_string($_POST['menos-gusta-ti'] ?? '');
    $mejor_pasado = $conn->real_escape_string($_POST['mejor-pasado'] ?? '');
    $peor_pasado = $conn->real_escape_string($_POST['peor-pasado'] ?? '');
    $tiene_pareja = $conn->real_escape_string($_POST['tiene-pareja'] ?? '');
    $relacion_pareja = $conn->real_escape_string($_POST['relacion-pareja'] ?? 'No aplica');
    $tiene_hijos = $conn->real_escape_string($_POST['tiene-hijos'] ?? '');
    $cantidad_hijos = validarNumero($_POST['cantidad-hijos'] ?? 0, 'int');
    $relacion_hijos = $conn->real_escape_string($_POST['relacion-hijos'] ?? 'No aplica');
    $relacion_familia = $conn->real_escape_string($_POST['relacion-familia'] ?? '');
    $relacion_companeros = $conn->real_escape_string($_POST['relacion-companeros'] ?? '');
    $suenos = $conn->real_escape_string($_POST['suenos'] ?? '');
    $futuro = $conn->real_escape_string($_POST['futuro'] ?? '');
    $posee_talento = $conn->real_escape_string($_POST['posee-talento'] ?? '');
    $descripcion_talento = $conn->real_escape_string($_POST['descripcion-talento'] ?? 'No o Ninguno');
    $actividades = isset($_POST['actividades']) ? implode(', ', array_map([$conn, 'real_escape_string'], $_POST['actividades'])) : '';
    $mencionar_otra_actividad = $conn->real_escape_string($_POST['mencionar-otra-actividad'] ?? '');
    
    // Participación Comunitaria
    $centro_salud = $conn->real_escape_string($_POST['centro-salud'] ?? '');
    $escuela = $conn->real_escape_string($_POST['escuela'] ?? '');
    $cooperativa = $conn->real_escape_string($_POST['cooperativa'] ?? '');
    $consejo_comunal = $conn->real_escape_string($_POST['consejo-comunal'] ?? '');
    $ong = $conn->real_escape_string($_POST['ong'] ?? '');
    $familia_participa = $conn->real_escape_string($_POST['familia-participa'] ?? '');
    $miembro_pertenece = $conn->real_escape_string($_POST['miembro-pertenece'] ?? '');
    $cual_pertenece = $conn->real_escape_string($_POST['cual-pertenece'] ?? '');
    $mujeres_jovenes_decisiones = $conn->real_escape_string($_POST['mujeres-jovenes-decisiones'] ?? '');
    $hijos_interes_cacao = $conn->real_escape_string($_POST['hijos-interes-cacao'] ?? '');
    $nivel_integracion = $conn->real_escape_string($_POST['nivel-integracion'] ?? '');
    
    // Situación de Vivienda
    $prestamo_inversion = $conn->real_escape_string($_POST['prestamo-inversion'] ?? '');
    $posibilidades_terrenos = $conn->real_escape_string($_POST['posibilidades-terrenos'] ?? '');
    $necesidades_vivienda_select = $conn->real_escape_string($_POST['necesidades-vivienda-select'] ?? '');
    $compra_vivienda_posibilidades = $conn->real_escape_string($_POST['compra-vivienda-posibilidades'] ?? '');
    $reparacion_vivienda_prioritarias = $conn->real_escape_string($_POST['reparacion-vivienda-prioritarias'] ?? '');
    $ampliacion_vivienda_areas = $conn->real_escape_string($_POST['ampliacion-vivienda-areas'] ?? '');
    $prestamo_activo = $conn->real_escape_string($_POST['prestamo-activo'] ?? '');
    $modalidad_prestamo = $conn->real_escape_string($_POST['modalidad-prestamo'] ?? 'No aplica');
    $monto_prestamo = validarNumero($_POST['monto-prestamo'] ?? 0, 'float');
    
    // Observaciones
    $observaciones = $conn->real_escape_string($_POST['observaciones'] ?? '');

    // --- VALIDACIÓN DE CÉDULA DUPLICADA ---
    $stmt_check = $conn->prepare("SELECT id FROM formulario_principal WHERE cedula = ?");
    $stmt_check->bind_param("s", $cedula);
    $stmt_check->execute();
    $result = $stmt_check->get_result();

    if ($result->num_rows > 0) {
        $response['status'] = 'duplicate_cedula';
        $response['message'] = 'El número de cédula "' . htmlspecialchars($cedula) . '" ya está registrado en el sistema.';
        $stmt_check->close();

    } else {
        $stmt_check->close();
        
        // --- INSERCIÓN EN LA TABLA PRINCIPAL (CORREGIDA) ---
        $sql_principal = "INSERT INTO formulario_principal (";
        $sql_principal .= "nombre_completo, cedula, genero, edad, estado_civil, telefono, municipio, comunidad, sector, redes_sociales, ";
        $sql_principal .= "cargo, fecha_ingreso, tipo_contrato, unidad_organizativa, jornada_laboral, salario, periodicidad_pago, condiciones_especiales, ";
        $sql_principal .= "cantidad_personas, cantidad_aportan, ocupacion_aportan, ingreso_mensual_familiar, necesidad_mas_inmediata, ";
        $sql_principal .= "estado_salud, enfermedad_cronica, descripcion_enfermedad, acceso_salud, discapacidad, descripcion_discapacidad, ";
        $sql_principal .= "antecedentes_medicos, especificar_antecedente, ";
        $sql_principal .= "pasatiempos, situaciones_feliz, situaciones_triste, situaciones_enojo, resolver_problemas, actividades_menos_interes, ";
        $sql_principal .= "gusta_ti, menos_gusta_ti, mejor_pasado, peor_pasado, tiene_pareja, relacion_pareja, tiene_hijos, cantidad_hijos, relacion_hijos, ";
        $sql_principal .= "relacion_familia, relacion_companeros, suenos, futuro, posee_talento, descripcion_talento, actividades, mencionar_otra_actividad, ";
        $sql_principal .= "centro_salud, escuela, cooperativa, consejo_comunal, ong, familia_participa, miembro_pertenece, cual_pertenece, ";
        $sql_principal .= "mujeres_jovenes_decisiones, hijos_interes_cacao, nivel_integracion, ";
        $sql_principal .= "prestamo_inversion, posibilidades_terrenos, necesidades_vivienda_select, compra_vivienda_posibilidades, ";
        $sql_principal .= "reparacion_vivienda_prioritarias, ampliacion_vivienda_areas, prestamo_activo, modalidad_prestamo, monto_prestamo, ";
        $sql_principal .= "observaciones";
        $sql_principal .= ") VALUES (";
        $sql_principal .= "'$nombre_completo', '$cedula', '$genero', $edad, '$estado_civil', '$telefono', '$municipio', '$comunidad', '$sector', '$redes_sociales', ";
        $sql_principal .= "'$cargo', '$fecha_ingreso', '$tipo_contrato', '$unidad_organizativa', '$jornada_laboral', $salario, '$periodicidad_pago', '$condiciones_especiales', ";
        $sql_principal .= "$cantidad_personas, $cantidad_aportan, '$ocupacion_aportan', $ingreso_mensual_familiar, '$necesidad_mas_inmediata', "; // <-- LÍNEA CORREGIDA
        $sql_principal .= "'$estado_salud', '$enfermedad_cronica', '$descripcion_enfermedad', '$acceso_salud', '$discapacidad', '$descripcion_discapacidad', ";
        $sql_principal .= "'$antecedentes_medicos', '$especificar_antecedente', ";
        $sql_principal .= "'$pasatiempos', '$situaciones_feliz', '$situaciones_triste', '$situaciones_enojo', '$resolver_problemas', '$actividades_menos_interes', ";
        $sql_principal .= "'$gusta_ti', '$menos_gusta_ti', '$mejor_pasado', '$peor_pasado', '$tiene_pareja', '$relacion_pareja', '$tiene_hijos', $cantidad_hijos, '$relacion_hijos', ";
        $sql_principal .= "'$relacion_familia', '$relacion_companeros', '$suenos', '$futuro', '$posee_talento', '$descripcion_talento', '$actividades', '$mencionar_otra_actividad', ";
        $sql_principal .= "'$centro_salud', '$escuela', '$cooperativa', '$consejo_comunal', '$ong', '$familia_participa', '$miembro_pertenece', '$cual_pertenece', ";
        $sql_principal .= "'$mujeres_jovenes_decisiones', '$hijos_interes_cacao', '$nivel_integracion', ";
        $sql_principal .= "'$prestamo_inversion', '$posibilidades_terrenos', '$necesidades_vivienda_select', '$compra_vivienda_posibilidades', ";
        $sql_principal .= "'$reparacion_vivienda_prioritarias', '$ampliacion_vivienda_areas', '$prestamo_activo', '$modalidad_prestamo', $monto_prestamo, ";
        $sql_principal .= "'$observaciones'";
        $sql_principal .= ")";

        if ($conn->query($sql_principal) === TRUE) {
            $id_formulario_insertado = $conn->insert_id;
            $response['status'] = 'success';
            $response['message'] = 'Datos principales guardados correctamente.';
            $response['id_formulario'] = $id_formulario_insertado;

            // --- INSERCIÓN EN LA TABLA DE FAMILIARES ---
            $familiares_guardados = 0;
            for ($i = 1; $i <= $cantidad_personas; $i++) {
                $nombre_f_post = 'nombre_familiar_' . $i;
                if (isset($_POST[$nombre_f_post]) && !empty($_POST[$nombre_f_post])) {
                    $nombre_f = $conn->real_escape_string($_POST[$nombre_f_post]);
                    $parentesco_f = $conn->real_escape_string($_POST['parentesco_familiar_' . $i] ?? '');
                    $edad_f = validarNumero($_POST['edad_familiar_' . $i] ?? 0, 'int');
                    $escolaridad_f = $conn->real_escape_string($_POST['escolaridad_familiar_' . $i] ?? '');
                    $ocupacion_f = $conn->real_escape_string($_POST['ocupacion_familiar_' . $i] ?? '');
                    $depende_f = $conn->real_escape_string($_POST['depende_familiar_' . $i] ?? 'no');
                    $tipo_dep_f = ($depende_f === 'si') ? $conn->real_escape_string($_POST['tipo_dependencia_' . $i] ?? '') : '';

                    $sql_familiar = "INSERT INTO familiares (id_formulario, nombre, parentesco, edad, escolaridad, ocupacion, depende, tipo_dependencia) VALUES ($id_formulario_insertado, '$nombre_f', '$parentesco_f', $edad_f, '$escolaridad_f', '$ocupacion_f', '$depende_f', '$tipo_dep_f')";
                    
                    if ($conn->query($sql_familiar) === TRUE) {
                        $familiares_guardados++;
                    } else {
                        $response['status'] = 'partial_success';
                        $response['message'] .= " Error al guardar el familiar $i: " . $conn->error;
                    }
                }
            }
            $response['message'] .= " Se guardaron $familiares_guardados familiares.";

        } else {
            $response['status'] = 'error';
            $response['message'] = 'Error al guardar los datos principales: ' . $conn->error;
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