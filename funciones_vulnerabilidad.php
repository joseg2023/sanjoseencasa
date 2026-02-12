<?php
/**
 * Calcula el índice de vulnerabilidad basado en los datos personales y de vivienda.
 * Esta es la ÚNICA fuente de verdad para el cálculo.
 *
 * @param array $datos_personales Datos de la tabla formulario_principal.
 * @param array|null $datos_vivienda Datos de la tabla formulario_vivienda.
 * @return array Array con el porcentaje, nivel y puntuaciones detalladas.
 */
function calcularIndiceVulnerabilidad($datos_personales, $datos_vivienda) {
    // Inicialización de puntuaciones
    $puntuaciones = [
        'datos_laborales' => 0,
        'composicion_familiar' => 0,
        'salud' => 0,
        'vida_socioafectiva' => 0,
        'datos_vivienda' => 0,
        'servicios_disponibles' => 0,
        'enseres' => 0,
        'mejoras_vivienda' => 0
    ];

    // Configuración de dimensiones
    $dimensiones_config = [
        'datos_laborales' => ['max' => 24, 'peso' => 20],
        'composicion_familiar' => ['max' => 23, 'peso' => 10],
        'salud' => ['max' => 41, 'peso' => 15],
        'vida_socioafectiva' => ['max' => 20, 'peso' => 10],
        'datos_vivienda' => ['max' => 46, 'peso' => 15],
        'servicios_disponibles' => ['max' => 32, 'peso' => 10],
        'enseres' => ['max' => 10, 'peso' => 10],
        'mejoras_vivienda' => ['max' => 28, 'peso' => 10]
    ];
    
    // --- LÓGICA DE CÁLCULO IDÉNTICA A LA DEL PDF ---

    // Sección: Datos Laborales
    $puntos_tipo_contrato = 0;
    if (strtolower($datos_personales['tipo_contrato']) === 'fijo') {
        $puntos_tipo_contrato = 2;
    } elseif (strtolower($datos_personales['tipo_contrato']) === 'temporal') {
        $puntos_tipo_contrato = 5;
    } elseif (strtolower($datos_personales['tipo_contrato']) === 'por servicio') {
        $puntos_tipo_contrato = 8;
    }
    
    $puntos_salario = 0;
    $salario_num = is_numeric($datos_personales['salario']) ? (int)$datos_personales['salario'] : 0;
    if ($salario_num >= 30 && $salario_num <= 99) {
        $puntos_salario = 8;
    } elseif ($salario_num >= 100 && $salario_num <= 199) {
        $puntos_salario = 5;
    } elseif ($salario_num >= 200) {
        $puntos_salario = 2;
    }
    
    $puntos_condiciones_especiales = (strtolower($datos_personales['condiciones_especiales']) === 'ninguno') ? 8 : 2;
    $puntuaciones['datos_laborales'] = $puntos_tipo_contrato + $puntos_salario + $puntos_condiciones_especiales;

    // Sección: Composición Familiar
    $cantidad_personas_num = is_numeric($datos_personales['cantidad_personas']) ? (int)$datos_personales['cantidad_personas'] : 0;
    $puntos_cantidad_personas = ($cantidad_personas_num <= 3) ? 3 : (($cantidad_personas_num <= 6) ? 5 : 7);
    
    $cantidad_aportan_num = is_numeric($datos_personales['cantidad_aportan']) ? (int)$datos_personales['cantidad_aportan'] : 0;
    $puntos_cantidad_aportan = ($cantidad_aportan_num >= 2) ? 2 : (($cantidad_aportan_num > 0) ? 5 : 8);
    
    $ingreso_mensual_num = is_numeric($datos_personales['ingreso_mensual_familiar']) ? (int)$datos_personales['ingreso_mensual_familiar'] : 0;
    $puntos_ingreso_mensual = ($ingreso_mensual_num > 200) ? 2 : (($ingreso_mensual_num >= 100) ? 5 : 8);
    $puntuaciones['composicion_familiar'] = $puntos_cantidad_personas + $puntos_cantidad_aportan + $puntos_ingreso_mensual;

    // Sección: Salud
    $estado_salud_lower = strtolower($datos_personales['estado_salud']);
    $puntos_estado_salud = (strpos($estado_salud_lower, 'bueno') !== false || strpos($estado_salud_lower, 'buena') !== false) ? 3 : ((strpos($estado_salud_lower, 'regular') !== false) ? 5 : 7);
    $puntos_enfermedad_cronica = (strtolower($datos_personales['enfermedad_cronica']) === 'si') ? 8 : 2;
    $puntos_acceso_salud = (strtolower($datos_personales['acceso_salud']) === 'si') ? 4 : 6;
    $puntos_discapacidad = (strtolower($datos_personales['discapacidad']) === 'si') ? 10 : 0;
    
    $antecedentes_lower = strtolower($datos_personales['antecedentes_medicos']);
    $puntos_antecedentes_medicos = (strpos($antecedentes_lower, 'ninguno') !== false) ? 0 : ((strpos($antecedentes_lower, '1') !== false || strpos($antecedentes_lower, 'uno') !== false) ? 5 : 10);
    $puntuaciones['salud'] = $puntos_estado_salud + $puntos_enfermedad_cronica + $puntos_acceso_salud + $puntos_discapacidad + $puntos_antecedentes_medicos;

    // Sección: Vida Socioafectiva
    $puntos_relacion_pareja = 0;
    if (isset($datos_personales['relacion_pareja'])) {
        $relacion_pareja_lower = strtolower($datos_personales['relacion_pareja']);
        if (strpos($relacion_pareja_lower, 'armoniosa') !== false) $puntos_relacion_pareja = 7;
        elseif (strpos($relacion_pareja_lower, 'neutra') !== false) $puntos_relacion_pareja = 5;
        elseif (strpos($relacion_pareja_lower, 'conflictiva') !== false || strpos($relacion_pareja_lower, 'tensa') !== false) $puntos_relacion_pareja = 3;
    }
    
    $puntos_relacion_hijos = 0;
    if (isset($datos_personales['relacion_hijos'])) {
        $relacion_hijos_lower = strtolower($datos_personales['relacion_hijos']);
        if (strpos($relacion_hijos_lower, 'armoniosa') !== false) $puntos_relacion_hijos = 7;
        elseif (strpos($relacion_hijos_lower, 'neutra') !== false) $puntos_relacion_hijos = 5;
        elseif (strpos($relacion_hijos_lower, 'conflictiva') !== false || strpos($relacion_hijos_lower, 'tensa') !== false) $puntos_relacion_hijos = 3;
    }
    
    $relacion_familia_lower = strtolower($datos_personales['relacion_familia']);
    $puntos_relacion_familia = (strpos($relacion_familia_lower, 'armoniosa') !== false) ? 7 : ((strpos($relacion_familia_lower, 'neutra') !== false) ? 5 : ((strpos($relacion_familia_lower, 'conflictiva') !== false || strpos($relacion_familia_lower, 'tensa') !== false) ? 3 : 0));
    
    $resolver_problemas_lower = strtolower($datos_personales['resolver_problemas']);
    $puntos_resolver_problemas = (strpos($resolver_problemas_lower, 'busca ayuda') !== false || strpos($resolver_problemas_lower, 'busca-ayuda') !== false) ? 4 : ((strpos($resolver_problemas_lower, 'se aísla') !== false) ? 6 : 0);
    
    $puntos_actividades = (strtolower($datos_personales['actividades']) === 'ninguno') ? 3 : 7;
    $puntuaciones['vida_socioafectiva'] = $puntos_relacion_pareja + $puntos_relacion_hijos + $puntos_relacion_familia + $puntos_resolver_problemas + $puntos_actividades;

    // --- Secciones de Vivienda (solo si existen datos) ---
    if ($datos_vivienda) {
        // Datos de Vivienda
        $tipo_vivienda_lower = strtolower($datos_vivienda['tipo_vivienda']);
        $puntos_tipo_vivienda = ($tipo_vivienda_lower === 'casa' || $tipo_vivienda_lower === 'quinta' || $tipo_vivienda_lower === 'apartamento') ? 3 : (($tipo_vivienda_lower === 'rancho') ? 7 : 0);
        
        $tenencia_vivienda_lower = strtolower($datos_vivienda['tenencia_vivienda']);
        $puntos_tenencia_vivienda = ($tenencia_vivienda_lower === 'propia') ? 3 : (($tenencia_vivienda_lower === 'familiar') ? 5 : 7);
        
        $material_paredes_lower = strtolower($datos_vivienda['material_paredes']);
        $puntos_material_paredes = ($material_paredes_lower === 'bloque') ? 3 : (($material_paredes_lower === 'madera' || $material_paredes_lower === 'adobe') ? 5 : 7);
        
        $material_pisos_lower = strtolower($datos_vivienda['material_pisos']);
        $puntos_material_pisos = ($material_pisos_lower === 'baldosa') ? 3 : (($material_pisos_lower === 'cemento' || $material_pisos_lower === 'madera') ? 5 : 7);
        
        $material_techo_lower = strtolower($datos_vivienda['material_techo']);
        $puntos_material_techo = ($material_techo_lower === 'placa' || $material_techo_lower === 'machimbrada') ? 3 : (($material_techo_lower === 'zinc' || $material_techo_lower === 'plata banda') ? 5 : 7);
        
        $num_habitaciones_num = is_numeric($datos_vivienda['num_habitaciones']) ? (int)$datos_vivienda['num_habitaciones'] : 0;
        $puntos_num_habitaciones = ($num_habitaciones_num >= 3) ? 0 : (($num_habitaciones_num === 2) ? 5 : 10);
        
        $puntuaciones['datos_vivienda'] = $puntos_tipo_vivienda + $puntos_tenencia_vivienda + $puntos_material_paredes + $puntos_material_pisos + $puntos_material_techo + $puntos_num_habitaciones;

        // Servicios Disponibles
        $puntos_servicios = 0;
        $servicios_array = array_map('trim', explode(',', $datos_vivienda['servicios']));
        if (in_array('agua', $servicios_array)) $puntos_servicios += 4; else $puntos_servicios += 6;
        if (in_array('electricidad', $servicios_array)) $puntos_servicios += 4; else $puntos_servicios += 6;
        if (in_array('gas', $servicios_array)) $puntos_servicios += 1; else $puntos_servicios += 4;
        if (in_array('internet', $servicios_array)) $puntos_servicios += 1; else $puntos_servicios += 4;
        if (in_array('transporte publico', $servicios_array)) $puntos_servicios += 8;
        if (in_array('transporte propio', $servicios_array)) $puntos_servicios += 2;
        if (in_array('cloacas', $servicios_array) || in_array('pozo séptico', $servicios_array)) $puntos_servicios += 4; else $puntos_servicios += 6;
        $puntuaciones['servicios_disponibles'] = $puntos_servicios;

        // Enseres
        $enseres = ['cocina', 'nevera', 'freezer', 'lavadora', 'licuadora', 'microondas', 'radio', 'tv', 'computadora', 'ventilador', 'aire', 'utensilios', 'cama_colchones', 'cama_colchonetas', 'comedor', 'sala', 'gavetero', 'mesa_noche', 'porche'];
        $enseres_no_tiene = 0;
        foreach ($enseres as $key) {
            if (($datos_vivienda[$key . '_tiene'] ?? 'No') !== 'Si') {
                $enseres_no_tiene++;
            }
        }
        if ($enseres_no_tiene >= 10) $puntuaciones['enseres'] = 10;
        elseif ($enseres_no_tiene >= 7) $puntuaciones['enseres'] = 8;
        elseif ($enseres_no_tiene >= 4) $puntuaciones['enseres'] = 5;
        else $puntuaciones['enseres'] = 2;

        // Mejoras de Vivienda
        $puntos_vivienda_limpieza = (strtolower($datos_vivienda['vivienda_limpieza']) === 'si') ? 10 : 0;
        $condiciones_estructurales_lower = strtolower($datos_vivienda['condiciones_estructurales']);
        $puntos_condiciones_estructurales = ($condiciones_estructurales_lower === 'favorable') ? 2 : (($condiciones_estructurales_lower === 'medianamente favorables') ? 5 : 8);
        $puntos_requiere_mejoras = (strtolower($datos_vivienda['requiere_mejoras']) === 'no') ? 0 : 10;
        $puntuaciones['mejoras_vivienda'] = $puntos_vivienda_limpieza + $puntos_condiciones_estructurales + $puntos_requiere_mejoras;

    } else {
        // Si no hay datos de vivienda, las puntuaciones para estas secciones son 0.
        $puntuaciones['datos_vivienda'] = 0;
        $puntuaciones['servicios_disponibles'] = 0;
        $puntuaciones['enseres'] = 0;
        $puntuaciones['mejoras_vivienda'] = 0;
    }
    
    // Calcular el porcentaje total de vulnerabilidad
    $porcentaje_total_vulnerabilidad = 0;
    foreach ($dimensiones_config as $key => $dim) {
        if ($dim['max'] > 0) {
            $porcentaje_categoria = ($puntuaciones[$key] / $dim['max']) * 100;
            $porcentaje_total_vulnerabilidad += ($porcentaje_categoria / 100) * $dim['peso'];
        }
    }
    
    // Determinar nivel de vulnerabilidad
    $nivel_vulnerabilidad = '';
    if ($porcentaje_total_vulnerabilidad <= 20) $nivel_vulnerabilidad = 'Baja Vulnerabilidad';
    elseif ($porcentaje_total_vulnerabilidad <= 50) $nivel_vulnerabilidad = 'Vulnerabilidad Media';
    elseif ($porcentaje_total_vulnerabilidad <= 80) $nivel_vulnerabilidad = 'Alta Vulnerabilidad';
    else $nivel_vulnerabilidad = 'Vulnerabilidad Crítica';

    return [
        'porcentaje' => $porcentaje_total_vulnerabilidad,
        'nivel' => $nivel_vulnerabilidad,
        'puntuaciones' => $puntuaciones
    ];
}