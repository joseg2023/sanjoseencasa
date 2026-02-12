<?php
// Archivo: obtener_registros.php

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
    echo json_encode([]);
    exit();
}

 $conn->set_charset("utf8");

// =================================================================
// FUNCIONES AUXILIARES GLOBALES
// =================================================================

// Función auxiliar de normalización (Coincide con PDF)
function normalize($str) {
    return ($str === null) ? '' : mb_strtolower(trim($str), 'UTF-8');
}

// =================================================================
// LÓGICA DE CÁLCULO (Extraída e idéntica al PDF)
// =================================================================

function calcularZonaDesarrolloPDF($main, $vivienda, $familiares) {
    
    // =================================================================
    // LÓGICA: CÁLCULO DEL ÍNDICE DE BIENESTAR (IBI)
    // =================================================================

    // 1. Socioeconómica y laboral (15%)
    $tipo_contrato = normalize($main['tipo_contrato']);
    $pts_contrato = 0;
    if ($tipo_contrato == 'fijo') $pts_contrato = 8;
    elseif ($tipo_contrato == 'temporal') $pts_contrato = 5;
    elseif ($tipo_contrato == 'servicios') $pts_contrato = 2;
    else $pts_contrato = 2; 

    $salario_base = (float)$main['salario'];
    $periodicidad = normalize($main['periodicidad_pago']);
    $salario_ajustado = $salario_base;
    if ($periodicidad === 'semanal') $salario_ajustado *= 4;
    elseif ($periodicidad === 'quincenal') $salario_ajustado *= 2;

    $pts_salario = 0;
    if ($salario_ajustado < 150) $pts_salario = 3;
    elseif ($salario_ajustado <= 400) $pts_salario = 5; 
    else $pts_salario = 7; 

    $pts_condicion = 0;
    $cond_norm = normalize($main['condiciones_especiales']);
    if (!empty($main['condiciones_especiales']) && $cond_norm !== 'ninguna' && $cond_norm !== 'no sabe') {
        $pts_condicion = 8;
    } else {
        $pts_condicion = 2;
    }

    $idb_se_max = 23; 
    $idb_se_obt = $pts_contrato + $pts_salario + $pts_condicion;
    $idb_se_pct_raw = ($idb_se_max > 0) ? round(($idb_se_obt / $idb_se_max) * 100) : 0;
    $idb_se_aporta = round($idb_se_pct_raw * 0.15);  // Corregido de 0.30 a 0.15

    // 2. Composición e ingreso familiar (15%)
    $cant_personas = (int)$main['cantidad_personas'];
    $pts_personas = 0;
    if ($cant_personas <= 3) $pts_personas = 7;
    elseif ($cant_personas <= 6) $pts_personas = 5; 
    else $pts_personas = 3; 

    $cant_aportan = (int)$main['cantidad_aportan'];
    $pts_aportan = 0;
    if ($cant_aportan >= 2) $pts_aportan = 8;
    elseif ($cant_aportan === 1) $pts_aportan = 5;
    else $pts_aportan = 3; 

    $ingreso_fam = (float)$main['ingreso_mensual_familiar'];
    $pts_ingreso_fam = 0;
    if ($ingreso_fam >= 700) $pts_ingreso_fam = 7;
    elseif ($ingreso_fam >= 400) $pts_ingreso_fam = 5;
    elseif ($ingreso_fam >= 200) $pts_ingreso_fam = 2;
    elseif ($ingreso_fam >= 100) $pts_ingreso_fam = 1;
    else $pts_ingreso_fam = 0; 

    $idb_comp_max = 22; 
    $idb_comp_obt = $pts_personas + $pts_aportan + $pts_ingreso_fam;
    $idb_comp_pct_raw = ($idb_comp_max > 0) ? round(($idb_comp_obt / $idb_comp_max) * 100) : 0;
    $idb_comp_aporta = round($idb_comp_pct_raw * 0.15);  // Corregido de 0.25 a 0.15

    // 3. Salud y bienestar (10%)
    $estado_salud = normalize($main['estado_salud']);
    $pts_estado = 0;
    if (strpos($estado_salud, 'bueno') !== false || strpos($estado_salud, 'bien') !== false || strpos($estado_salud, 'excelente') !== false) $pts_estado = 7;
    elseif ($estado_salud == 'regular') $pts_estado = 5;
    else $pts_estado = 3; 

    $tiene_cronica = normalize($main['enfermedad_cronica']) === 'si';
    $pts_cronica = 0;
    if ($tiene_cronica) {
        $enfermedades = !empty($main['descripcion_enfermedad']) ? explode(',', $main['descripcion_enfermedad']) : [];
        $count_enf = count($enfermedades);
        if ($count_enf > 1) {
            $pts_cronica = 2; 
        } else {
            $pts_cronica = 5;
        }
    } else {
        $pts_cronica = 8; 
    }

    $acceso_salud = normalize($main['acceso_salud']);
    $pts_acceso = ($acceso_salud == 'si') ? 6 : 4;

    $discapacidad = normalize($main['discapacidad']);
    $pts_discap = 0; 
    if ($discapacidad == 'si') {
        $discap_det = !empty($main['descripcion_discapacidad']) ? explode(',', $main['descripcion_discapacidad']) : [];
        if (count($discap_det) > 1) {
            $pts_discap = 3;
        } else {
            $pts_discap = 5;
        }
    } else {
        $pts_discap = 7;
    }

    $idb_salud_max = 28; 
    $idb_salud_obt = $pts_estado + $pts_cronica + $pts_acceso + $pts_discap;
    $idb_salud_pct_raw = ($idb_salud_max > 0) ? round(($idb_salud_obt / $idb_salud_max) * 100) : 0;
    $idb_salud_aporta = round($idb_salud_pct_raw * 0.10);  // Corregido de 0.20 a 0.10

    // 4. Vida socioafectiva (10%)
    // Helper local idéntico al PDF
    $getPtsRelacionIbi = function($txt) {
        $txt = normalize($txt);
        if (strpos($txt, 'armoniosa') !== false || strpos($txt, 'calmada') !== false) return 7;
        if (strpos($txt, 'neutral') !== false) return 5;
        if (strpos($txt, 'conflictiva') !== false || strpos($txt, 'tensa') !== false || 
            strpos($txt, 'no aplica') !== false || strpos($txt, 'no') !== false) return 3;
        return 5; 
    };

    $pts_rel_pareja = $getPtsRelacionIbi($main['relacion_pareja'] ?? '');
    $pts_rel_hijos = $getPtsRelacionIbi($main['relacion_hijos'] ?? '');
    $pts_rel_fam = $getPtsRelacionIbi($main['relacion_familia']);

    $resuelve = normalize($main['resolver_problemas']);
    $pts_resuelve = 0;
    if ($resuelve == 'busca-soluciones') $pts_resuelve = 7;
    elseif ($resuelve == 'busca-ayuda') $pts_resuelve = 5;
    else $pts_resuelve = 3; 

    $idb_socio_max = 28; 
    $idb_socio_obt = $pts_rel_pareja + $pts_rel_hijos + $pts_rel_fam + $pts_resuelve;
    $idb_socio_pct_raw = ($idb_socio_max > 0) ? round(($idb_socio_obt / $idb_socio_max) * 100) : 0;
    $idb_socio_aporta = round($idb_socio_pct_raw * 0.10);  // Corregido de 0.15 a 0.10

    // 5. Entorno y participación comunitaria (5%)
    $infra_count = 0;
    if (normalize($main['centro_salud']) === 'si') $infra_count++;
    if (normalize($main['escuela']) === 'si') $infra_count++;
    if (normalize($main['cooperativa']) === 'si') $infra_count++;
    if (normalize($main['consejo_comunal']) === 'si') $infra_count++;
    if (normalize($main['ong']) === 'si') $infra_count++;

    $pts_infra = 0;
    if ($infra_count >= 3) $pts_infra = 8;
    else $pts_infra = 2; 

    $nivel_integracion = normalize($main['nivel_integracion']);
    $pts_integ = 0;
    if ($nivel_integracion == 'alta') $pts_integ = 7;
    elseif ($nivel_integracion == 'media') $pts_integ = 5;
    else $pts_integ = 3; 

    $idb_ent_max = 15; 
    $idb_ent_obt = $pts_infra + $pts_integ;
    $idb_ent_pct_raw = ($idb_ent_max > 0) ? round(($idb_ent_obt / $idb_ent_max) * 100) : 0;
    $idb_ent_aporta = round($idb_ent_pct_raw * 0.05);  // Corregido de 0.10 a 0.05

    // 6. Habitabilidad y vivienda (15%)
    if ($vivienda) {
        $tipo_viv = normalize($vivienda['tipo_vivienda']);
        $pts_tipo_viv = 0;
        if ($tipo_viv == 'quinta') $pts_tipo_viv = 5;
        elseif (in_array($tipo_viv, ['casa', 'apartamento'])) $pts_tipo_viv = 4;
        elseif ($tipo_viv == 'rancho') $pts_tipo_viv = 1;
        else $pts_tipo_viv = 4; 

        $tenencia = normalize($vivienda['tenencia_vivienda']);
        $pts_tenencia = 0;
        if ($tenencia == 'propia') $pts_tenencia = 7;
        elseif (in_array($tenencia, ['familiar', 'prestada'])) $pts_tenencia = 5;
        elseif (in_array($tenencia, ['alquilada', 'en proceso de compra', 'proceso de compra'])) $pts_tenencia = 3;
        else $pts_tenencia = 3; 

        // Paredes - Actualizado a lógica PDF (10/4/1)
        $paredes = normalize($vivienda['material_paredes']);
        $pts_paredes = 0;
        if ($paredes == 'bloque') {
            $pts_paredes = 10;
        } elseif ($paredes == 'adobe' || $paredes == 'otro') {
            $pts_paredes = 4;
        } elseif ($paredes == 'bahareque') {
            $pts_paredes = 1;
        } else {
            $pts_paredes = 4;
        }

        // Pisos - Actualizado a lógica PDF (10/4/1)
        $pisos = normalize($vivienda['material_pisos']);
        $pts_pisos = 0;
        if ($pisos == 'baldosa') {
            $pts_pisos = 10;
        } elseif (in_array($pisos, ['madera', 'cemento', 'otro'])) {
            $pts_pisos = 4;
        } elseif ($pisos == 'tierra') {
            $pts_pisos = 1;
        } else {
            $pts_pisos = 4;
        }

        // Techo - Actualizado a lógica PDF (10/4/1)
        $techo = normalize($vivienda['material_techo']);
        $pts_techo = 0;
        if (in_array($techo, ['placa', 'platabanda', 'machimbrado'])) {
            $pts_techo = 10;
        } elseif (in_array($techo, ['zinc', 'acerolic', 'otro'])) {
            $pts_techo = 4;
        } elseif ($techo == 'asbesto') {
            $pts_techo = 1;
        } else {
            $pts_techo = 4;
        }

        $habitaciones = (int)$vivienda['num_habitaciones'];
        $pts_hab = 0;
        if ($habitaciones >= 3) $pts_hab = 7;
        elseif ($habitaciones == 2) $pts_hab = 5;
        else $pts_hab = 3; 

        $idb_viv_max = 49; 
        
        $idb_viv_obt = $pts_tipo_viv + $pts_tenencia + $pts_paredes + $pts_pisos + $pts_techo + $pts_hab;
        $idb_viv_pct_raw = ($idb_viv_max > 0) ? round(($idb_viv_obt / $idb_viv_max) * 100) : 0;
        $idb_viv_aporta = round($idb_viv_pct_raw * 0.15);  // Corregido de 0.30 a 0.15
    } else {
        $idb_viv_max = 49; $idb_viv_obt = 0; $idb_viv_pct_raw = 0; $idb_viv_aporta = 0;
    }

    // 7. Servicios básicos (5%)
    $servicios_arr = isset($vivienda['servicios']) ? array_map('trim', explode(',', $vivienda['servicios'])) : [];

    $pts_agua = in_array('Agua', $servicios_arr) ? 8 : 2;

    $pts_elec = in_array('Electricidad', $servicios_arr) ? 5 : 0;

    $pts_internet = in_array('Internet', $servicios_arr) ? 5 : 0;

    $pts_gas = in_array('Gas', $servicios_arr) ? 5 : 0;

    $pts_transp = 0;
    if (in_array('Transporte propio', $servicios_arr)) { $pts_transp = 10; }
    elseif (in_array('Transporte público', $servicios_arr)) { $pts_transp = 5; }
    else { $pts_transp = 0; }

    $pts_cloacas = (in_array('Cloacas', $servicios_arr) || in_array('Pozo séptico', $servicios_arr)) ? 9 : 1; 

    $idb_serv_max = 42; 
    $idb_serv_obt = $pts_agua + $pts_elec + $pts_internet + $pts_gas + $pts_transp + $pts_cloacas;
    $idb_serv_pct_raw = ($idb_serv_max > 0) ? round(($idb_serv_obt / $idb_serv_max) * 100) : 0;
    $idb_serv_aporta = round($idb_serv_pct_raw * 0.05);  // Corregido de 0.25 a 0.05

    // 8. Equipamiento y enseres (10%)
    $enseres = ['cocina', 'nevera', 'freezer', 'lavadora', 'licuadora', 'microondas',
     'radio', 'tv', 'computadora', 'ventilador', 'aire', 'utensilios',
     'cama_colchones', 'cama_colchonetas', 'comedor', 'sala', 'gavetero', 'mesa_noche', 'porche'];

    $propios_buenos = 0; 
    $prestados_buenos = 0;
    $propios_malos = 0;
    $prestados_malos = 0;
    $tiene_count = 0;

    foreach ($enseres as $item) {
       $raw_val = $vivienda[$item] ?? $vivienda[$item . '_tiene'] ?? $vivienda['tiene_' . $item] ?? 'no';
       $tiene = (normalize($raw_val) === 'si');
       
       if ($tiene) {
           $tiene_count++;
           $raw_estado = $vivienda[$item . '_estado'] ?? $vivienda['estado_' . $item] ?? 'no'; 
           $estado = (normalize($raw_estado) === 'si'); 
           $raw_tenencia = $vivienda[$item . '_tenencia'] ?? $vivienda['tenencia_' . $item] ?? '';
           $tenencia = normalize($raw_tenencia);
           
           if ($estado && in_array($tenencia, ['propio'])) $propios_buenos++;
           elseif ($estado && !in_array($tenencia, ['propio'])) $prestados_buenos++;
           elseif (!$estado && in_array($tenencia, ['propio'])) $propios_malos++;
           else $prestados_malos++;
       }
    }

    $pts_eq = 3;
    $total_items = count($enseres);
    $mayoria = ($tiene_count > ($total_items / 2));

    $dominante_bueno = ($propios_buenos + $prestados_buenos) > ($propios_malos + $prestados_malos);
    $dominante_propio = ($propios_buenos + $propios_malos) > ($prestados_buenos + $prestados_malos);

    if ($mayoria) {
        if ($dominante_bueno && $dominante_propio) { $pts_eq = 7; }
        elseif ($dominante_bueno && !$dominante_propio) { $pts_eq = 5; }
        elseif (!$dominante_bueno && $dominante_propio) { $pts_eq = 5; }
        else { $pts_eq = 3; }
    } else {
        if ($dominante_bueno && $dominante_propio) { $pts_eq = 5; }
        elseif ($dominante_bueno && !$dominante_propio) { $pts_eq = 3; }
        else { $pts_eq = 3; }
    }

    $idb_eq_max = 7;
    $idb_eq_obt = $pts_eq;
    $idb_eq_pct_raw = ($idb_eq_max > 0) ? round(($idb_eq_obt / $idb_eq_max) * 100) : 0;
    $idb_eq_aporta = round($idb_eq_pct_raw * 0.10);  // Corregido de 0.25 a 0.10

    // 9. Condiciones estructurales y mejoras (15%)
    if ($vivienda) {
       // Corregido para coincidir con la lógica del PDF
       $pts_limp = ($vivienda['vivienda_limpieza'] ?? 'no') === 'si' ? 8 : 2;  // Corregido: 8 si es 'si', 2 si es 'no'

       $cond_est = normalize($vivienda['condiciones_estructurales'] ?? '');
       $pts_cond_est = 0;
       if ($cond_est == 'favorables') $pts_cond_est = 8;
       elseif ($cond_est == 'medianamente favorables') $pts_cond_est = 5;
       elseif ($cond_est == 'desfavorables') $pts_cond_est = 2;
       else $pts_cond_est = 5;

       // Corregido para coincidir con la lógica del PDF
       $pts_mejoras = ($vivienda['requiere_mejoras'] ?? 'no') === 'si' ? 2 : 8;  // Corregido: 2 si es 'si', 8 si es 'no'

       $idb_est_max = 24; 
       $idb_est_obt = $pts_limp + $pts_cond_est + $pts_mejoras;
       $idb_est_pct_raw = ($idb_est_max > 0) ? round(($idb_est_obt / $idb_est_max) * 100) : 0;
       $idb_est_aporta = round($idb_est_pct_raw * 0.15);  // Corregido de 0.20 a 0.15
    } else {
       $idb_est_max = 24; $idb_est_obt = 0; $idb_est_pct_raw = 0; $idb_est_aporta = 0;
    }

    // CÁLCULO TOTAL IBI
    $ibi_total_pesos = 100;  // Corregido de 200 a 100
    $idb_total_weighted_sum = $idb_se_aporta + $idb_comp_aporta + $idb_salud_aporta + $idb_socio_aporta + 
                        $idb_ent_aporta + $idb_viv_aporta + $idb_serv_aporta + $idb_eq_aporta + $idb_est_aporta;

    $idb_total = round(($idb_total_weighted_sum / $ibi_total_pesos) * 100);

    // Clasificación IBI
    if ($idb_total <= 34) $clase_idb = "Bienestar Emergente";
    elseif ($idb_total <= 49) $clase_idb = "Bienestar Básico";
    elseif ($idb_total <= 64) $clase_idb = "Bienestar en Desarrollo";
    elseif ($idb_total <= 74) $clase_idb = "Bienestar Consolidado";
    elseif ($idb_total <= 84) $clase_idb = "Bienestar Sostenible";
    elseif ($idb_total <= 94) $clase_idb = "Bienestar en Expansión";
    else $clase_idb = "Bienestar Integral Pleno";

    // =================================================================
    // LÓGICA: CÁLCULO DEL ÍNDICE DE POTENCIAL DE DESARROLLO (IPD)
    // =================================================================

    // 1. Capital Educativo-Laboral (25%)
    $nivel = normalize($main['nivel_educativo'] ?? '');
    $pts_nivel = 0;

    if (empty($nivel) || is_null($main['nivel_educativo'])) {
        $pts_nivel = 0;
    } elseif (strpos($nivel, 'postgrado') !== false || strpos($nivel, 'universitario completo') !== false) {
        $pts_nivel = 6;
    } elseif (strpos($nivel, 'tecnico superior') !== false) {
        $pts_nivel = 4; 
    } elseif (strpos($nivel, 'secundaria') !== false || strpos($nivel, 'técnico medio') !== false) {
        $pts_nivel = 3;
    } elseif (strpos($nivel, 'primaria') !== false || strpos($nivel, 'no ha estudiado') !== false) {
        $pts_nivel = 2;
    } else {
        $pts_nivel = 2; 
    }

    $cap = normalize($main['capacitacion_contiua'] ?? '');
    $pts_cap = 0;
    if (!empty($cap) && $cap !== 'ninguna' && $cap !== '') {
        $pts_cap = 8;
    } else {
        $pts_cap = 2; 
    }

    $ipd_edu_max = 14; 
    $ipd_edu_obt = $pts_nivel + $pts_cap;
    $ipd_edu_pct_raw = ($ipd_edu_max > 0) ? round(($ipd_edu_obt / $ipd_edu_max) * 100) : 0;
    $ipd_edu_aporta = round($ipd_edu_pct_raw * 0.25); 

    // 2. Capital Social (15%)
    $c1_redes = ($main['cantidad_personas'] > 2); 
    $hijos_calm = (strpos(normalize($main['relacion_hijos'] ?? ''), 'armoniosa') !== false || strpos(normalize($main['relacion_hijos'] ?? ''), 'calmada') !== false);
    $fam_calm = (strpos(normalize($main['relacion_familia']), 'armoniosa') !== false || strpos(normalize($main['relacion_familia']), 'calmada') !== false);
    $c2_redes = ($hijos_calm && $fam_calm); 
    $rel_vec = normalize($main['relacion_companeros'] ?? ''); 
    $c3_redes = (strpos($rel_vec, 'muy buena') !== false || strpos($rel_vec, 'buena') !== false);

    $count_redes_true = ($c1_redes ? 1 : 0) + ($c2_redes ? 1 : 0) + ($c3_redes ? 1 : 0); 

    $pts_redes = 0;
    if ($count_redes_true == 3) { $pts_redes = 8; }
    elseif ($count_redes_true >= 2) { $pts_redes = 5; }
    else { $pts_redes = 2; }

    $c1_part = (normalize($main['miembro_pertenece']) === 'si');
    $c2_part = (in_array(normalize($main['nivel_integracion']), ['alta', 'media']));

    $part_count = ($c1_part ? 1 : 0) + ($c2_part ? 1 : 0);
    $pts_part = 0;
    if ($part_count == 2) { $pts_part = 8; }
    elseif ($part_count == 1) { $pts_part = 5; }
    else { $pts_part = 2; }

    $ipd_soc_max = 16; 
    $ipd_soc_obt = $pts_redes + $pts_part;
    $ipd_soc_pct_raw = ($ipd_soc_max > 0) ? round(($ipd_soc_obt / $ipd_soc_max) * 100) : 0;
    $ipd_soc_aporta = round($ipd_soc_pct_raw * 0.15);

    // 3. Capital Ético-Espiritual (20%)
    $textos = ($main['gasta_ti'] ?? '') . ' ' . ($main['suenos'] ?? '') . ' ' . ($main['futuro'] ?? '');
    $kws = ['solidaridad', 'equidad', 'respeto', 'trabajo', 'familia', 'superación', 'estudio', 'motivación', 'pareja', 'hijo', 'vecino'];
    $matches = 0;
    foreach ($kws as $k) { if (strpos(strtolower($textos), $k) !== false) $matches++; }

    $pts_alineacion = 0;
    if ($matches >= 3) { $pts_alineacion = 10; } 
    elseif ($matches >= 1) { $pts_alineacion = 4; } 
    else { $pts_alineacion = 2; } 

    $acts_raw = $main['actividades'] ?? '';
    $mencion_otra = $main['mencionar_otra_actividad'] ?? '';
    $acts_arr = array_filter(array_map('trim', explode(',', $acts_raw)), function($a){ return !empty($a) && strtolower($a)!='ninguna'; });
    if(!empty($mencion_otra) && strtolower($mencion_otra)!='ninguna') $acts_arr[] = trim($mencion_otra);

    $acts_count = count($acts_arr);

    $pts_practicas = 0;
    if ($acts_count >= 3) $pts_practicas = 8;
    elseif ($acts_count >= 1) $pts_practicas = 5;
    else $pts_practicas = 2;

    $ipd_etico_max = 18; 
    $ipd_etico_obt = $pts_alineacion + $pts_practicas;
    $ipd_etico_pct_raw = ($ipd_etico_max > 0) ? round(($ipd_etico_obt / $ipd_etico_max) * 100) : 0;
    $ipd_etico_aporta = round($ipd_etico_pct_raw * 0.20);

    // 4. Capital Económico Emergente (15%)
    $c1_div = ($main['cantidad_aportan'] > 1);
    $ocups = array_column($familiares, 'ocupacion');
    $ocups_clean = array_map('normalize', $ocups);
    $no_domesticos = array_filter($ocups_clean, function($o) { 
        return !in_array($o, ['estudiante', 'ama de casa', 'oficios del hogar', '']);
    });
    $c2_div = (count($no_domesticos) > 0);
    $cacao_act = normalize($main['actividad_cacao'] ?? ''); 
    $c3_div = ($cacao_act !== '' && strpos($cacao_act, 'no realizamos') === false);

    $count_div = ($c1_div ? 1 : 0) + ($c2_div ? 1 : 0) + ($c3_div ? 1 : 0);
    $pts_div = 0;
    if ($count_div == 3) { $pts_div = 8; }
    elseif ($count_div >= 2) { $pts_div = 5; }
    else { $pts_div = 2; }

    $financiado = ($main['prestamo_activo'] ?? 'no') === 'si';
    $pts_fin = $financiado ? 10 : 5;

    $ipd_eco_max = 18; 
    $ipd_eco_obt = $pts_div + $pts_fin;
    $ipd_eco_pct_raw = ($ipd_eco_max > 0) ? round(($ipd_eco_obt / $ipd_eco_max) * 100) : 0;
    $ipd_eco_aporta = round($ipd_eco_pct_raw * 0.15);

    // 5. Capital Emocional (15%)
    $pts_resil = 0;
    $resuelve = normalize($main['resolver_problemas']);
    if ($resuelve == 'busca-soluciones') $pts_resil = 8;
    elseif ($resuelve == 'busca-ayuda') $pts_resil = 5;
    else $pts_resil = 2; 

    $kws_emo = ['salir adelante', 'superación', 'estudio', 'trabajo', 'emprendimiento', 'negocio', 'progresar', 'mejorar'];
    $pos_count = 0;
    $fields_emo = [$main['futuro'] ?? '', $main['suenos'] ?? '', $main['situaciones_feliz'] ?? ''];
    foreach($fields_emo as $field_txt) {
        $has_kw = false;
        foreach($kws_emo as $kw) {
            if(strpos(strtolower($field_txt), $kw) !== false) {
                $has_kw = true;
                break;
            }
        }
        if($has_kw) $pos_count++;
    }

    $pts_motiv = 0;
    if ($pos_count >= 3) $pts_motiv = 10; 
    elseif ($pos_count >= 1) $pts_motiv = 4; 
    else $pts_motiv = 1; 

    $ipd_emo_max = 18; 
    $ipd_emo_obt = $pts_resil + $pts_motiv;
    $ipd_emo_pct_raw = ($ipd_emo_max > 0) ? round(($ipd_emo_obt / $ipd_emo_max) * 100) : 0;
    $ipd_emo_aporta = round($ipd_emo_pct_raw * 0.15);

    // 6. Capital Ciudadano (10%)
    $p1 = (in_array(normalize($main['familia_participa']), ['si', 'a veces']));
    $p2 = (normalize($main['miembro_pertenece']) === 'si');
    $p3 = (in_array(normalize($main['nivel_integracion']), ['alta', 'media']));

    $total_pos = ($p1 ? 1 : 0) + ($p2 ? 1 : 0) + ($p3 ? 1 : 0);
    $pts_rol = 0;
    if ($total_pos == 3) { $pts_rol = 10; }
    elseif ($total_pos >= 1) { $pts_rol = 4; }
    else { $pts_rol = 1; }

    // Lógica específica del PDF para convivencia
    $rel_pareja_c = true; 
    if(isset($main['tiene_pareja']) && normalize($main['tiene_pareja']) == 'si') {
        $rel_pareja_c = (strpos(normalize($main['relacion_pareja']??''), 'armoniosa')!==false || strpos(normalize($main['relacion_pareja']??''), 'calmada')!==false);
    }
    $rel_hijos_c = true;
    if(isset($main['tiene_hijos']) && normalize($main['tiene_hijos']) == 'si') {
        $rel_hijos_c = (strpos(normalize($main['relacion_hijos']??''), 'armoniosa')!==false || strpos(normalize($main['relacion_hijos']??''), 'calmada')!==false);
    }
    $rel_fam_c = (strpos(normalize($main['relacion_familia']), 'armoniosa')!==false || strpos(normalize($main['relacion_familia']), 'calmada')!==false);
    $vecinos_ok = (strpos(normalize($main['relacion_companeros'] ?? ''), 'buena') !== false || strpos(normalize($main['relacion_companeros'] ?? ''), 'muy buena') !== false);

    $conv_positivas = 0;
    if(isset($main['tiene_pareja']) && normalize($main['tiene_pareja']) == 'si' && $rel_pareja_c) $conv_positivas++;
    if(isset($main['tiene_hijos']) && normalize($main['tiene_hijos']) == 'si' && $rel_hijos_c) $conv_positivas++;
    if($rel_fam_c) $conv_positivas++;
    if($vecinos_ok) $conv_positivas++;

    $pts_conv = 0;
    if ($conv_positivas >= 3) { $pts_conv = 10; }
    elseif ($conv_positivas >= 2) { $pts_conv = 4; }
    else { $pts_conv = 1; }

    $ipd_ciu_max = 20; 
    $ipd_ciu_obt = $pts_rol + $pts_conv;
    $ipd_ciu_pct_raw = ($ipd_ciu_max > 0) ? round(($ipd_ciu_obt / $ipd_ciu_max) * 100) : 0;
    $ipd_ciu_aporta = round($ipd_ciu_pct_raw * 0.10);

    // CÁLCULO TOTAL IPD
    $ipd_total = $ipd_edu_aporta + $ipd_soc_aporta + $ipd_etico_aporta + $ipd_eco_aporta + $ipd_emo_aporta + $ipd_ciu_aporta;

    // Clasificación IPD
    if ($ipd_total >= 70) {
        $clase_ipd = "Alto";
    } elseif ($ipd_total >= 35) { 
        $clase_ipd = "Medio"; 
    } else {
        $clase_ipd = "Bajo";
    }

    // =================================================================
    // LÓGICA ZONA DE DESARROLLO
    // =================================================================

    $ibi_bajo_cat = in_array($clase_idb, ['Bienestar Emergente', 'Bienestar Básico']);
    $ibi_medio_cat = in_array($clase_idb, ['Bienestar en Desarrollo', 'Bienestar Consolidado']);
    $ibi_alto_cat = in_array($clase_idb, ['Bienestar Sostenible', 'Bienestar en Expansión', 'Bienestar Integral Pleno']);

    $ipd_bajo_cat = ($clase_ipd == 'Bajo');
    $ipd_medio_cat = ($clase_ipd == 'Medio');
    $ipd_alto_cat = ($clase_ipd == 'Alto');

    if ($ibi_bajo_cat && $ipd_bajo_cat) {
        $zona = "Zona de atención prioritaria";
    }
    elseif ( (($ibi_bajo_cat || $ibi_medio_cat) && ($ipd_bajo_cat || $ipd_medio_cat)) && !($ibi_bajo_cat && $ipd_bajo_cat) ) {
        $zona = "Zona de fortalecimiento";
    }
    elseif (($ibi_bajo_cat || $ibi_medio_cat) && $ipd_alto_cat) {
        $zona = "Zona de impulso activo";
    }
    elseif ($ibi_alto_cat && ($ipd_bajo_cat || $ipd_medio_cat)) {
        $zona = "Zona de estabilidad y compromiso";
    }
    elseif ($ibi_alto_cat && $ipd_alto_cat) {
        $zona = "Zona de liderazgo que irradia y trasciende";
    } else {
        $zona = "Zona de desarrollo por definir";
    }

    return [
        'zona' => $zona,
        'idb' => $idb_total,
        'ipd' => $ipd_total
    ];
}

// --- LÓGICA PRINCIPAL ---

 $sql = "SELECT * FROM formulario_principal ORDER BY id DESC";
 $result = $conn->query($sql);
 $registros = array();

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // Obtener los datos de vivienda usando la cédula
        $cedula = $row['cedula'];
        $sql_vivienda = "SELECT * FROM formulario_vivienda WHERE cedula = ?";
        $stmt_vivienda = $conn->prepare($sql_vivienda);
        $stmt_vivienda->bind_param("s", $cedula);
        $stmt_vivienda->execute();
        $result_vivienda = $stmt_vivienda->get_result();

        // OBTENER FAMILIARES
        $sql_familiares = "SELECT * FROM familiares WHERE id_formulario = ?";
        $stmt_familiares = $conn->prepare($sql_familiares);
        $stmt_familiares->bind_param("i", $row['id']);
        $stmt_familiares->execute();
        $result_familiares = $stmt_familiares->get_result();
        $familiares_data = $result_familiares->fetch_all(MYSQLI_ASSOC);
        $stmt_familiares->close();

        $vivienda_data = null;
        $tiene_vivienda = false;

        if ($result_vivienda->num_rows > 0) {
            $vivienda_data = $result_vivienda->fetch_assoc();
            $tiene_vivienda = true;
        }

        if ($tiene_vivienda) {
            // Llamada a la función con la lógica actualizada según PDF
            $calculos = calcularZonaDesarrolloPDF($row, $vivienda_data, $familiares_data);
            
            $row['zona_desarrollo'] = $calculos['zona'];
            
            // Mapeo para que el Dashboard use los nuevos cálculos
            $row['indice_vulnerabilidad'] = $calculos['idb']; 
            
            $row['indice_potencial'] = $calculos['ipd'];
        } else {
            $row['zona_desarrollo'] = null;
            $row['indice_vulnerabilidad'] = 0;
            $row['indice_potencial'] = 0;
        }

        $row['tiene_vivienda'] = $tiene_vivienda;

        $registros[] = $row;
        $stmt_vivienda->close();
    }
}

header('Content-Type: application/json');
echo json_encode($registros);

 $conn->close();
?>