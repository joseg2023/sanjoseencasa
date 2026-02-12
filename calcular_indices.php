<?php
/**
 * Calcula los índices IVI y IPD.
 * Devuelve un array con la estructura detallada para generar tablas por dimensión.
 */
function calcularIndicesCompletos($datos_personales, $datos_vivienda, $familiares = []) {
    
    // =================================================================
    // 1. ÍNDICE DE VULNERABILIDAD (IVI)
    // =================================================================
    
    $ivi_dimensiones = [
        'socio_laboral' => ['nombre' => 'Socioeconómica y Laboral', 'peso' => 15, 'puntos' => 0, 'max_puntos' => 0, 'items' => []],
        'composicion_familiar' => ['nombre' => 'Composición e Ingreso Familiar', 'peso' => 15, 'puntos' => 0, 'max_puntos' => 0, 'items' => []],
        'salud_bienestar' => ['nombre' => 'Salud y Bienestar', 'peso' => 10, 'puntos' => 0, 'max_puntos' => 0, 'items' => []],
        'vida_socioafectiva' => ['nombre' => 'Vida Socioafectiva', 'peso' => 10, 'puntos' => 0, 'max_puntos' => 0, 'items' => []],
        'habitabilidad' => ['nombre' => 'Habitabilidad y Vivienda', 'peso' => 15, 'puntos' => 0, 'max_puntos' => 0, 'items' => []],
        'servicios_basicos' => ['nombre' => 'Servicios Básicos', 'peso' => 5, 'puntos' => 0, 'max_puntos' => 0, 'items' => []],
        'equipamiento' => ['nombre' => 'Equipamiento y Enseres', 'peso' => 10, 'puntos' => 0, 'max_puntos' => 0, 'items' => []],
        'condiciones_estructural' => ['nombre' => 'Condiciones Estructurales y Mejoras', 'peso' => 20, 'puntos' => 0, 'max_puntos' => 0, 'items' => []],
    ];

    function agregarItemIVI(&$dim, $pregunta, $respuesta, $puntos, $max) {
        $dim['items'][] = ['pregunta' => $pregunta, 'respuesta' => $respuesta, 'puntos' => $puntos];
        $dim['puntos'] += $puntos;
        $dim['max_puntos'] += $max;
        return $dim;
    }

    // --- 1.1 Socio Laboral ---
    $dim = &$ivi_dimensiones['socio_laboral'];
    $contrato = strtolower($datos_personales['tipo_contrato'] ?? '');
    $pt_contrato = ($contrato === 'fijo') ? 8 : (($contrato === 'temporal') ? 5 : (($contrato === 'por servicio') ? 2 : 0));
    $dim = agregarItemIVI($dim, 'Tipo de Contrato', ucfirst($contrato), $pt_contrato, 8);
    $salario = (float)($datos_personales['salario'] ?? 0);
    $periodicidad = strtolower($datos_personales['periodicidad_pago'] ?? 'mensual');
    $salario_mensual = ($periodicidad === 'semanal') ? $salario * 4 : (($periodicidad === 'quincenal') ? $salario * 2 : $salario);
    $pt_salario = ($salario_mensual < 150) ? 2 : (($salario_mensual <= 399) ? 5 : 8);
    $dim = agregarItemIVI($dim, 'Ingreso Mensual Ajustado', "$" . number_format($salario_mensual, 2), $pt_salario, 8);
    $condicion = strtolower($datos_personales['condiciones_especiales'] ?? '');
    $pt_cond = ($condicion !== 'ninguna' && !empty($condicion)) ? 8 : 2;
    $dim = agregarItemIVI($dim, 'Condición Especial', ucfirst($condicion), $pt_cond, 8);

    // --- 1.2 Composición Familiar ---
    $dim = &$ivi_dimensiones['composicion_familiar'];
    $cant_pers = (int)($datos_personales['cantidad_personas'] ?? 0);
    $pt_pers = ($cant_pers < 3) ? 3 : (($cant_pers <= 6) ? 5 : 6);
    $dim = agregarItemIVI($dim, 'Personas en el hogar', $cant_pers, $pt_pers, 6);
    $cant_aportan = (int)($datos_personales['cantidad_aportan'] ?? 0);
    $pt_aportan = ($cant_aportan >= 2) ? 8 : (($cant_aportan == 1) ? 5 : 2);
    $dim = agregarItemIVI($dim, 'Aportantes económicos', $cant_aportan, $pt_aportan, 8);
    $ingreso_fam = (float)($datos_personales['ingreso_mensual_familiar'] ?? 0);
    $pt_ing_fam = ($ingreso_fam >= 30 && $ingreso_fam <= 99) ? 1 : (($ingreso_fam <= 199) ? 2 : (($ingreso_fam <= 399) ? 3 : (($ingreso_fam <= 699) ? 4 : (($ingreso_fam >= 700) ? 5 : 0))));
    $dim = agregarItemIVI($dim, 'Ingreso Familiar Mensual', "$" . $ingreso_fam, $pt_ing_fam, 5);

    // --- 1.3 Salud Bienestar ---
    $dim = &$ivi_dimensiones['salud_bienestar'];
    $estado_salud = strtolower($datos_personales['estado_salud'] ?? '');
    $pt_salud = (strpos($estado_salud, 'bueno') !== false) ? 3 : ((strpos($estado_salud, 'regular') !== false) ? 5 : ((strpos($estado_salud, 'malo') !== false) ? 7 : 0));
    $dim = agregarItemIVI($dim, 'Estado General de Salud', ucfirst($estado_salud), $pt_salud, 7);
    $enfermedad_cron = strtolower($datos_personales['enfermedad_cronica'] ?? '');
    $pt_cron = 0; $resp_cron = $enfermedad_cron;
    if ($enfermedad_cron === 'si') {
        $desc = strtolower($datos_personales['descripcion_enfermedad'] ?? '');
        $num = substr_count($desc, ',') + 1;
        $pt_cron = ($num >= 2) ? 8 : 5;
        $resp_cron .= ($num >= 2) ? " (Múltiples)" : " (Una)";
    }
    $dim = agregarItemIVI($dim, 'Enfermedad Crónica', $resp_cron, $pt_cron, 8);
    $acceso_salud = strtolower($datos_personales['acceso_salud'] ?? '');
    $pt_acceso = ($acceso_salud === 'si') ? 4 : 6;
    $dim = agregarItemIVI($dim, 'Acceso a Servicios de Salud', ucfirst($acceso_salud), $pt_acceso, 6);
    $discapacidad = strtolower($datos_personales['discapacidad'] ?? '');
    $pt_discap = ($discapacidad === 'si') ? 15 : 0;
    $dim = agregarItemIVI($dim, 'Discapacidad', ucfirst($discapacidad), $pt_discap, 15);

    // --- 1.4 Vida Socioafectiva ---
    $dim = &$ivi_dimensiones['vida_socioafectiva'];
    function getPuntosRelacion($texto) {
        $t = strtolower($texto);
        if (strpos($t, 'armoniosa') !== false || strpos($t, 'calmada') !== false) return 7;
        if (strpos($t, 'neutral') !== false) return 5;
        if (strpos($t, 'conflictiva') !== false || strpos($t, 'tensa') !== false) return 3;
        return 0;
    }
    $pt_rel_pareja = getPuntosRelacion($datos_personales['relacion_pareja'] ?? '');
    $dim = agregarItemIVI($dim, 'Relación con Pareja', ucfirst($datos_personales['relacion_pareja']), $pt_rel_pareja, 7);
    $pt_rel_hijos = getPuntosRelacion($datos_personales['relacion_hijos'] ?? '');
    $dim = agregarItemIVI($dim, 'Relación con Hijos', ucfirst($datos_personales['relacion_hijos']), $pt_rel_hijos, 7);
    $pt_rel_fam = getPuntosRelacion($datos_personales['relacion_familia'] ?? '');
    $dim = agregarItemIVI($dim, 'Relación con Familia', ucfirst($datos_personales['relacion_familia']), $pt_rel_fam, 7);
    $resuelve = strtolower($datos_personales['resolver_problemas'] ?? '');
    $pt_resuelve = (strpos($resuelve, 'busca soluciones') !== false) ? 8 : ((strpos($resuelve, 'busca ayuda') !== false) ? 5 : 2);
    $dim = agregarItemIVI($dim, 'Resolución de Problemas', ucfirst($resuelve), $pt_resuelve, 8);

    // --- 1.5 Habitabilidad ---
    $dim = &$ivi_dimensiones['habitabilidad'];
    if ($datos_vivienda) {
        $tipo_viv = strtolower($datos_vivienda['tipo_vivienda'] ?? '');
        $pt_viv = (in_array($tipo_viv, ['casa', 'quinta', 'apartamento'])) ? 3 : (($tipo_viv === 'rancho') ? 7 : 5);
        $dim = agregarItemIVI($dim, 'Tipo de Vivienda', ucfirst($tipo_viv), $pt_viv, 7);
        $tenencia = strtolower($datos_vivienda['tenencia_vivienda'] ?? '');
        $pt_ten = ($tenencia === 'propia') ? 3 : ((in_array($tenencia, ['familiar', 'prestada'])) ? 5 : 7);
        $dim = agregarItemIVI($dim, 'Tenencia', ucfirst($tenencia), $pt_ten, 7);
        $mats = ['material_paredes' => ['bloque'=>3, 'adobe'=>5, 'bahareque'=>7, 'otro'=>7], 'material_pisos' => ['baldosa'=>3, 'cemento'=>5, 'madera'=>5, 'tierra'=>7], 'material_techo' => ['placa'=>3, 'zinc'=>3, 'platabanda'=>5, 'machimbrado'=>5, 'asbesto'=>7]];
        $otro_check = false;
        foreach ($mats as $campo => $mapa) {
            $val = strtolower($datos_vivienda[$campo] ?? '');
            $pts = $mapa[$val] ?? 5;
            if ($val === 'otro') { $pts = 5; $otro_check = true; }
            $dim = agregarItemIVI($dim, ucfirst(str_replace('_', ' ', $campo)), ucfirst($val), $pts, 7);
        }
        if ($otro_check) $dim = agregarItemIVI($dim, 'Opción "Otro" en materiales', 'Sí', 5, 5);
        $num_hab = (int)($datos_vivienda['num_habitaciones'] ?? 0);
        $pt_hab = ($num_hab >= 3) ? 3 : (($num_hab == 2) ? 5 : 7);
        $dim = agregarItemIVI($dim, 'Número de Habitaciones', $num_hab, $pt_hab, 7);
    }

    // --- 1.6 Servicios Básicos ---
    $dim = &$ivi_dimensiones['servicios_basicos'];
    if ($datos_vivienda) {
        $servicios_str = strtolower($datos_vivienda['servicios'] ?? '');
        $servs = array_map('trim', explode(',', $servicios_str));
        $checks = [['agua', 4, 6], ['electricidad', 4, 6], ['internet', 1, 4], ['gas', 1, 4], ['cloacas', 4, 6], ['pozo séptico', 4, 6]];
        foreach ($checks as $ch) {
            $found = false; foreach ($servs as $s) { if (strpos($s, $ch[0]) !== false) $found = true; }
            $pts = $found ? $ch[1] : $ch[2];
            $dim = agregarItemIVI($dim, 'Servicio: ' . ucfirst($ch[0]), $found ? 'Sí' : 'No', $pts, 6);
        }
        $trans_pt = 2; $trans_resp = 'No';
        if (in_array('transporte propio', $servs)) { $trans_pt = 5; $trans_resp = 'Propio'; } elseif (in_array('transporte publico', $servs)) { $trans_pt = 10; $trans_resp = 'Público'; }
        $dim = agregarItemIVI($dim, 'Transporte', $trans_resp, $trans_pt, 10);
    }

    // --- 1.7 Equipamiento y Enseres (RESUMIDO) ---
    $dim = &$ivi_dimensiones['equipamiento'];
    if ($datos_vivienda) {
        $enseres = ['cocina', 'nevera', 'freezer', 'lavadora', 'licuadora', 'microondas', 'radio', 'tv', 'computadora', 'ventilador', 'aire', 'utensilios', 'cama_colchones', 'cama_colchonetas', 'comedor', 'sala', 'gavetero', 'mesa_noche', 'porche'];
        $count_tiene = 0; $count_buenos = 0; $count_propios = 0;
        foreach ($enseres as $enser) {
            if (strtolower($datos_vivienda[$enser . '_tiene'] ?? 'no') === 'si') {
                $count_tiene++;
                if (strtolower($datos_vivienda[$enser . '_estado'] ?? 'no') === 'si') $count_buenos++;
                if (strtolower($datos_vivienda[$enser . '_tenencia'] ?? '') === 'propio') $count_propios++;
            }
        }
        $calidad = ($count_tiene > (count($enseres)/2) && $count_propios > ($count_tiene/2) && $count_buenos > ($count_tiene/2)) ? 5 : 3;
        $desc_calidad = ($calidad == 5) ? "Mayoría propios y buen estado" : "Mayoría prestados, mal estado o ausentes";
        $puntos_ivi = 5 - $calidad; 
        $dim = agregarItemIVI($dim, 'Estado Equipamiento', $desc_calidad, $puntos_ivi, 5);
    }

    // --- 1.8 Condiciones Estructurales y Mejoras (CORREGIDO) ---
    $dim = &$ivi_dimensiones['condiciones_estructural'];
    if ($datos_vivienda) {
        // Limpieza y orden: Sí = 8, No = 2
        $limpieza = strtolower($datos_vivienda['vivienda_limpieza'] ?? '');
        $pt_limp = ($limpieza === 'si') ? 8 : 2;
        $dim = agregarItemIVI($dim, 'Limpieza y orden', ucfirst($limpieza), $pt_limp, 8);

        // Condiciones estructurales: Favorables = 2, Medianamente = 5, Desfavorables = 8
        $cond_est = strtolower($datos_vivienda['condiciones_estructurales'] ?? '');
        if ($cond_est === 'favorables') $pt_est = 2;
        elseif ($cond_est === 'medianamente favorables') $pt_est = 5;
        else $pt_est = 8; // Incluye 'desfavorable' y vacíos
        $dim = agregarItemIVI($dim, 'Condiciones estructurales', ucfirst($cond_est), $pt_est, 8);

        // Necesidad de mejoras: No = 2, Sí = 8
        $req_mejoras = strtolower($datos_vivienda['requiere_mejoras'] ?? '');
        $pt_mejoras = ($req_mejoras === 'si') ? 8 : 2;
        $dim = agregarItemIVI($dim, 'Necesidad de mejoras', ucfirst($req_mejoras), $pt_mejoras, 8);
    }

    // Cálculo Final IVI
    $ivi_ponderado_total = 0;
    foreach ($ivi_dimensiones as $key => $dim) {
        $porcentaje_dim = ($dim['max_puntos'] > 0) ? ($dim['puntos'] / $dim['max_puntos']) * 100 : 0;
        $contribucion = $porcentaje_dim * ($dim['peso'] / 100);
        $ivi_dimensiones[$key]['porcentaje'] = round($porcentaje_dim);
        $ivi_dimensiones[$key]['contribucion'] = round($contribucion, 2);
        $ivi_ponderado_total += $contribucion;
    }
    $ivi_final = round($ivi_ponderado_total);
    if ($ivi_final >= 85) $ivi_nivel = 'Vulnerabilidad Extrema'; elseif ($ivi_final >= 70) $ivi_nivel = 'Vulnerabilidad Crítica'; elseif ($ivi_final >= 55) $ivi_nivel = 'Vulnerabilidad Alta'; elseif ($ivi_final >= 40) $ivi_nivel = 'Vulnerabilidad Media'; elseif ($ivi_final >= 25) $ivi_nivel = 'Vulnerabilidad Baja'; elseif ($ivi_final >= 10) $ivi_nivel = 'Vulnerabilidad Potencial'; else $ivi_nivel = 'Vulnerabilidad Resiliente';


    // =================================================================
    // 2. ÍNDICE DE POTENCIAL DE DESARROLLO (IPD)
    // =================================================================
    $ipd_dimensiones = [
      'capital_educativo' => ['nombre' => 'Capital Educativo-Laboral', 'peso' => 25, 'puntos' => 0, 'max_puntos' => 0, 'items' => []],
      'capital_social' => ['nombre' => 'Capital Social', 'peso' => 15, 'puntos' => 0, 'max_puntos' => 0, 'items' => []],
      'capital_etico' => ['nombre' => 'Capital Ético-Espiritual', 'peso' => 20, 'puntos' => 0, 'max_puntos' => 0, 'items' => []],
      'capital_economico' => ['nombre' => 'Capital Económico Emergente', 'peso' => 15, 'puntos' => 0, 'max_puntos' => 0, 'items' => []],
      'capital_emocional' => ['nombre' => 'Capital Emocional', 'peso' => 15, 'puntos' => 0, 'max_puntos' => 0, 'items' => []],
      'capital_ciudadano' => ['nombre' => 'Capital Ciudadano', 'peso' => 10, 'puntos' => 0, 'max_puntos' => 0, 'items' => []],
    ];

    function agregarItemIPD(&$dim, $pregunta, $respuesta, $puntos, $max) {
        $dim['items'][] = ['pregunta' => $pregunta, 'respuesta' => $respuesta, 'puntos' => $puntos];
        $dim['puntos'] += $puntos;
        $dim['max_puntos'] += $max;
        return $dim;
    }

    // --- Educativo ---
    $dim = &$ipd_dimensiones['capital_educativo'];
    $nivel_edu = strtolower($datos_personales['nivel_educativo'] ?? '');
    $pt_edu = 0;
    if (strpos($nivel_edu, 'postgrado') !== false || strpos($nivel_edu, 'universitario completo') !== false) $pt_edu = 6;
    elseif (strpos($nivel_edu, 'tecnico superior') !== false) $pt_edu = 4;
    elseif (strpos($nivel_edu, 'secundaria completa') !== false || strpos($nivel_edu, 'técnico medio') !== false) $pt_edu = 3;
    elseif (!empty($nivel_edu)) $pt_edu = 2;
    $dim = agregarItemIPD($dim, 'Nivel Educativo', ucfirst($nivel_edu), $pt_edu, 6);
    $capacitacion = strtolower($datos_personales['capacitacion_contiua'] ?? '');
    $pt_cap = (!empty($capacitacion) && $capacitacion !== 'ninguna') ? 8 : 2;
    $dim = agregarItemIPD($dim, 'Capacitación Continua', ucfirst($capacitacion), $pt_cap, 8);

    // --- Social ---
    $dim = &$ipd_dimensiones['capital_social'];
    $redes_ok = 0; if ($datos_personales['cantidad_personas'] > 2) $redes_ok++; if (strpos(strtolower($datos_personales['relacion_familia']), 'armoniosa') !== false) $redes_ok++; if (strpos(strtolower($datos_personales['relacion_companeros']), 'buena') !== false) $redes_ok++;
    $pt_redes = ($redes_ok >= 3) ? 8 : (($redes_ok >= 2) ? 5 : 2);
    $dim = agregarItemIPD($dim, 'Redes de Apoyo', "$redes_ok/3 Cumplidas", $pt_redes, 8);
    $miembro = strtolower($datos_personales['miembro_pertenece'] ?? ''); $integracion = strtolower($datos_personales['nivel_integracion'] ?? '');
    $pt_part = ($miembro === 'si' && in_array($integracion, ['alta', 'media'])) ? 8 : (($miembro === 'si' || in_array($integracion, ['alta', 'media'])) ? 5 : 2);
    $dim = agregarItemIPD($dim, 'Participación Comunitaria', "Miembro: $miembro, Integración: $integracion", $pt_part, 8);

    // --- Etico ---
    $dim = &$ipd_dimensiones['capital_etico'];
    $textos = strtolower($datos_personales['actividades_menos_interes'] . ' ' . $datos_personales['gusta_ti'] . ' ' . $datos_personales['mejor_pasado']);
    $palabras_pos = ['trabajo', 'familia', 'solidaridad', 'dios', 'espiritualidad', 'respeto', 'superación']; $hits = 0; foreach($palabras_pos as $p) { if(strpos($textos, $p) !== false) $hits++; }
    $pt_valores = ($hits > 3) ? 10 : (($hits >= 1) ? 4 : 2);
    $dim = agregarItemIPD($dim, 'Alineación de Valores', "$hits palabras clave detectadas", $pt_valores, 10);
    $acts = explode(',', strtolower($datos_personales['actividades'] ?? '')); $acts = array_filter(array_map('trim', $acts)); $num_acts = count($acts);
    $pt_cult = ($num_acts >= 3) ? 8 : (($num_acts >= 1) ? 5 : 2);
    $dim = agregarItemIPD($dim, 'Prácticas Culturales/Deportivas', "$num_acts actividades", $pt_cult, 8);

    // --- Economico ---
    $dim = &$ipd_dimensiones['capital_economico'];
    $check_div = 0; if ($datos_personales['cantidad_aportan'] > 1) $check_div++;
    foreach($familiares as $f) { $oc = strtolower($f['ocupacion'] ?? ''); if ($oc !== 'estudiante' && $oc !== 'ama de casa' && $oc !== 'oficios del hogar' && !empty($oc)) { $check_div++; break; } }
    $cacao_ok = true; if (strpos(strtolower($datos_personales['mujeres_jovenes_decisiones']), 'no realizamos') !== false) $cacao_ok = false; if (strpos(strtolower($datos_personales['hijos_interes_cacao']), 'no realizamos') !== false) $cacao_ok = false; if ($cacao_ok) $check_div++;
    $pt_div = ($check_div == 3) ? 8 : (($check_div >= 1) ? 5 : 2);
    $dim = agregarItemIPD($dim, 'Diversificación de Ingresos', "$check_div/3 Criterios", $pt_div, 8);
    $finan = strtolower($datos_personales['prestamo_activo'] ?? ''); $pt_finan = ($finan === 'si') ? 10 : 5;
    $dim = agregarItemIPD($dim, 'Acceso a Financiamiento', ucfirst($finan), $pt_finan, 10);

    // --- Emocional ---
    $dim = &$ipd_dimensiones['capital_emocional'];
    $res_prob = strtolower($datos_personales['resolver_problemas']); $pt_resil = (strpos($res_prob, 'soluciones') !== false) ? 8 : ((strpos($res_prob, 'ayuda') !== false) ? 5 : 2);
    $dim = agregarItemIPD($dim, 'Resiliencia', ucfirst($res_prob), $pt_resil, 8);
    $textos_mot = strtolower($datos_personales['futuro'] . ' ' . $datos_personales['suenos']); $keys_mot = ['futuro', 'crecer', 'mejorar', 'estudiar', 'trabajar', 'éxito', 'meta']; $hits_mot = 0; foreach($keys_mot as $km) { if(strpos($textos_mot, $km) !== false) $hits_mot++; }
    $pt_mot = ($hits_mot > 2) ? 10 : (($hits_mot >= 1) ? 4 : 1);
    $dim = agregarItemIPD($dim, 'Motivación Personal', "$hits_mot palabras clave", $pt_mot, 10);

    // --- Capital Ciudadano (CORREGIDO SEGÚN REQUERIMIENTO) ---
    $dim = &$ipd_dimensiones['capital_ciudadano'];
    
    // 1. Rol en la comunidad
    // Positivos: familia_participa (si, a veces), miembro_pertenece (si), nivel_integracion (alta, media)
    $pos_rol = 0;
    $fam_part = strtolower($datos_personales['familia_participa'] ?? '');
    if (in_array($fam_part, ['si', 'a veces'])) $pos_rol++;
    
    $m_pertenece = strtolower($datos_personales['miembro_pertenece'] ?? '');
    if ($m_pertenece === 'si') $pos_rol++;
    
    $n_integracion = strtolower($datos_personales['nivel_integracion'] ?? '');
    if (in_array($n_integracion, ['alta', 'media'])) $pos_rol++;

    $pt_rol = 0;
    if ($pos_rol == 3) $pt_rol = 10;
    elseif ($pos_rol >= 1) $pt_rol = 4;
    else $pt_rol = 1;

    $dim = agregarItemIPD($dim, 'Rol en la comunidad', "$pos_rol/3 Criterios positivos", $pt_rol, 10);

    // 2. Capacidad de convivencia pacífica
    // Positivos: 
    // - Pareja, Hijos, Familia: palabras 'armoniosa' o 'calmada'
    // - Companeros: palabras 'muy buena' o 'buena'
    $pos_paz = 0;
    $palabras_pos_paz = ['armoniosa', 'calmada'];
    
    foreach (['relacion_pareja', 'relacion_hijos', 'relacion_familia'] as $campo) {
        $val = strtolower($datos_personales[$campo] ?? '');
        foreach($palabras_pos_paz as $pal) { 
            if(strpos($val, $pal) !== false) { $pos_paz++; break; } 
        }
    }

    $vecinos = strtolower($datos_personales['relacion_companeros'] ?? '');
    if (strpos($vecinos, 'muy buena') !== false || strpos($vecinos, 'buena') !== false) {
        $pos_paz++;
    }

    $pt_paz = 0;
    if ($pos_paz >= 3) $pt_paz = 10;
    elseif ($pos_paz == 2) $pt_paz = 4;
    else $pt_paz = 1;

    $dim = agregarItemIPD($dim, 'Capacidad de convivencia pacífica', "$pos_paz/4 Relaciones positivas", $pt_paz, 10);


    // CÁLCULO FINAL IPD
    $ipd_ponderado_total = 0;
    foreach ($ipd_dimensiones as $key => $dim) {
        $porcentaje_dim = ($dim['max_puntos'] > 0) ? ($dim['puntos'] / $dim['max_puntos']) * 100 : 0;
        $contribucion = $porcentaje_dim * ($dim['peso'] / 100);
        $ipd_dimensiones[$key]['porcentaje'] = round($porcentaje_dim);
        $ipd_dimensiones[$key]['contribucion'] = round($contribucion, 2);
        $ipd_ponderado_total += $contribucion;
    }
    $ipd_final = round($ipd_ponderado_total);
    if ($ipd_final >= 70) $ipd_nivel = 'Potencial de desarrollo Alto'; elseif ($ipd_final >= 35) $ipd_nivel = 'Potencial de desarrollo Medio'; else $ipd_nivel = 'Potencial de desarrollo Bajo';

    $zona = '';
    if ($ivi_final >= 50 && $ipd_final >= 70) $zona = 'Capacidad de superación (Alta vulnerabilidad + Alta potencialidad)';
    elseif ($ivi_final >= 50 && $ipd_final < 70) $zona = 'Atención prioritaria (Alta vulnerabilidad + baja potencialidad)';
    elseif ($ivi_final < 50 && $ipd_final >= 70) $zona = 'Aliados estratégicos (Baja vulnerabilidad + Alta potencialidad)';
    else $zona = 'Riesgo de estacionamiento (Baja vulnerabilidad + baja potencialidad)';

    return [
        'ivi' => ['dimensiones' => $ivi_dimensiones, 'porcentaje' => $ivi_final, 'nivel' => $ivi_nivel],
        'ipd' => ['dimensiones' => $ipd_dimensiones, 'porcentaje' => $ipd_final, 'nivel' => $ipd_nivel],
        'zona' => $zona
    ];
}
?>