<?php
require_once 'dompdf/vendor/autoload.php'; 

use Dompdf\Dompdf;
use Dompdf\Options;

// Configuración de DomPDF
 $options = new Options();
 $options->set('defaultFont', 'Arial');
 $options->set('isRemoteEnabled', false); 
 $options->set('isHtml5ParserEnabled', true);
 $options->set('tempDir', sys_get_temp_dir()); // Agregar directorio temporal
 $dompdf = new Dompdf($options);

// Conexión a la base de datos
 $servername = "localhost";
 $username = "root";
 $password = "";
 $dbname = "db_sanjose_encasa";

 $conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
 $conn->set_charset("utf8");

// Obtener ID del entrevistado
 $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if (!$id) {
    echo "Error: ID de entrevistado no proporcionado.";
    exit;
}

// Consultar formulario principal
 $sql_main = "SELECT * FROM formulario_principal WHERE id = ?";
 $stmt = $conn->prepare($sql_main);
 $stmt->bind_param("i", $id);
 $stmt->execute();
 $result_main = $stmt->get_result();
if ($result_main->num_rows === 0) {
    echo "Entrevistado no encontrado.";
    exit;
}
 $main = $result_main->fetch_assoc();

// Consultar familiares
 $sql_fam = "SELECT * FROM familiares WHERE id_formulario = ? ORDER BY parentesco";
 $stmt = $conn->prepare($sql_fam);
 $stmt->bind_param("i", $id);
 $stmt->execute();
 $familiares = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Consultar vivienda
 $sql_viv = "SELECT * FROM formulario_vivienda WHERE cedula = ?";
 $stmt = $conn->prepare($sql_viv);
 $stmt->bind_param("s", $main['cedula']);
 $stmt->execute();
 $vivienda = $stmt->get_result()->fetch_assoc();

// Función auxiliar para normalizar texto
function normalize($str) {
    if ($str === null) return '';
    return mb_strtolower(trim($str), 'UTF-8');
}

// =================================================================
// LÓGICA: CÁLCULO DEL ÍNDICE DE BIENESTAR (IBI)
// =================================================================

// 1. Socioeconómica y laboral (15%)
 $idb_se_items = [];
 $tipo_contrato = normalize($main['tipo_contrato']);
 $pts_contrato = 0;
if ($tipo_contrato == 'fijo') $pts_contrato = 8;
elseif ($tipo_contrato == 'temporal') $pts_contrato = 5;
elseif ($tipo_contrato == 'servicios') $pts_contrato = 2;
else $pts_contrato = 2; 
 $idb_se_items[] = ['item' => 'Tipo de Contrato', 'resp' => ucfirst($main['tipo_contrato'] ?? 'N/A'), 'pts' => $pts_contrato];

 $salario_base = (float)($main['salario'] ?? 0);
 $periodicidad = normalize($main['periodicidad_pago']);
 $salario_ajustado = $salario_base;
if ($periodicidad === 'semanal') $salario_ajustado *= 4;
elseif ($periodicidad === 'quincenal') $salario_ajustado *= 2;

 $pts_salario = 0;
if ($salario_ajustado < 150) $pts_salario = 3;
elseif ($salario_ajustado <= 400) $pts_salario = 5; 
else $pts_salario = 7; 
 $idb_se_items[] = ['item' => 'Ingreso Mensual Ajustado', 'resp' => "$" . number_format($salario_ajustado, 2), 'pts' => $pts_salario];

 $pts_condicion = 0;
 $condicion_txt = ucfirst($main['condiciones_especiales'] ?? 'Ninguna');
 $cond_norm = normalize($main['condiciones_especiales']);
if (!empty($main['condiciones_especiales']) && $cond_norm !== 'ninguna' && $cond_norm !== 'no sabe') {
    $pts_condicion = 8;
} else {
    $pts_condicion = 2;
}
 $idb_se_items[] = ['item' => 'Condición Especial', 'resp' => $condicion_txt, 'pts' => $pts_condicion];

 $idb_se_max = 23; 
 $idb_se_obt = $pts_contrato + $pts_salario + $pts_condicion;
 $idb_se_pct_raw = ($idb_se_max > 0) ? round(($idb_se_obt / $idb_se_max) * 100) : 0;
 $idb_se_aporta = round($idb_se_pct_raw * 0.15);

// 2. Composición e ingreso familiar (15%)
 $idb_comp_items = [];
 $cant_personas = (int)($main['cantidad_personas'] ?? 0);
 $pts_personas = 0;
if ($cant_personas <= 3) $pts_personas = 7;
elseif ($cant_personas <= 6) $pts_personas = 5; 
else $pts_personas = 3; 
 $idb_comp_items[] = ['item' => 'Personas en hogar', 'resp' => $cant_personas . " persona(s)", 'pts' => $pts_personas];

 $cant_aportan = (int)($main['cantidad_aportan'] ?? 0);
 $pts_aportan = 0;
if ($cant_aportan >= 2) $pts_aportan = 8;
elseif ($cant_aportan === 1) $pts_aportan = 5;
else $pts_aportan = 3; 
 $idb_comp_items[] = ['item' => 'Aportantes económicos', 'resp' => $cant_aportan . " persona(s)", 'pts' => $pts_aportan];

 $ingreso_fam = (float)($main['ingreso_mensual_familiar'] ?? 0);
 $pts_ingreso_fam = 0;
if ($ingreso_fam >= 700) $pts_ingreso_fam = 7;
elseif ($ingreso_fam >= 400) $pts_ingreso_fam = 5;
elseif ($ingreso_fam >= 200) $pts_ingreso_fam = 2;
elseif ($ingreso_fam >= 100) $pts_ingreso_fam = 1;
else $pts_ingreso_fam = 0; 
 $idb_comp_items[] = ['item' => 'Ingreso Familiar', 'resp' => "$" . number_format($ingreso_fam, 2), 'pts' => $pts_ingreso_fam];

 $idb_comp_max = 22; 
 $idb_comp_obt = $pts_personas + $pts_aportan + $pts_ingreso_fam;
 $idb_comp_pct_raw = ($idb_comp_max > 0) ? round(($idb_comp_obt / $idb_comp_max) * 100) : 0;
 $idb_comp_aporta = round($idb_comp_pct_raw * 0.15);

// 3. Salud y bienestar (10%)
 $idb_salud_items = [];
 $estado_salud = normalize($main['estado_salud'] ?? '');
 $pts_estado = 0;
if (strpos($estado_salud, 'bueno') !== false || strpos($estado_salud, 'bien') !== false || strpos($estado_salud, 'excelente') !== false) $pts_estado = 7;
elseif ($estado_salud == 'regular') $pts_estado = 5;
else $pts_estado = 3; 
 $idb_salud_items[] = ['item' => 'Estado Salud', 'resp' => ucfirst($main['estado_salud'] ?? 'N/A'), 'pts' => $pts_estado];

 $tiene_cronica = normalize($main['enfermedad_cronica'] ?? '') === 'si';
 $pts_cronica = 0;
 $desc_cronica = "No";
if ($tiene_cronica) {
    $enfermedades = !empty($main['descripcion_enfermedad']) ? explode(',', $main['descripcion_enfermedad']) : [];
    $count_enf = count($enfermedades);
    if ($count_enf > 1) {
        $pts_cronica = 2; 
        $desc_cronica = "Sí (Múltiples diagnósticos)";
    } else {
        $pts_cronica = 5;
        $desc_cronica = "Sí (1 diagnóstico)";
    }
} else {
    $pts_cronica = 8; 
}
 $idb_salud_items[] = ['item' => 'Enfermedad Crónica', 'resp' => $desc_cronica, 'pts' => $pts_cronica];

 $acceso_salud = normalize($main['acceso_salud'] ?? '');
 $pts_acceso = ($acceso_salud == 'si') ? 6 : 4;
 $idb_salud_items[] = ['item' => 'Acceso a Salud', 'resp' => ucfirst($main['acceso_salud'] ?? 'N/A'), 'pts' => $pts_acceso];

 $discapacidad = normalize($main['discapacidad'] ?? '');
 $pts_discap = 0; 
 $desc_discap = "No";
if ($discapacidad == 'si') {
    $discap_det = !empty($main['descripcion_discapacidad']) ? explode(',', $main['descripcion_discapacidad']) : [];
    if (count($discap_det) > 1) {
        $pts_discap = 3;
        $desc_discap = "Sí (Múltiples)";
    } else {
        $pts_discap = 5;
        $desc_discap = "Sí (Una)";
    }
} else {
    $pts_discap = 7;
}
 $idb_salud_items[] = ['item' => 'Discapacidad', 'resp' => $desc_discap, 'pts' => $pts_discap];

 $idb_salud_max = 28; 
 $idb_salud_obt = $pts_estado + $pts_cronica + $pts_acceso + $pts_discap;
 $idb_salud_pct_raw = ($idb_salud_max > 0) ? round(($idb_salud_obt / $idb_salud_max) * 100) : 0;
 $idb_salud_aporta = round($idb_salud_pct_raw * 0.10);

// 4. Vida socioafectiva (10%)
 $idb_socio_items = [];

function getPtsRelacionIbi($txt) {
    $txt = normalize($txt);
    if (strpos($txt, 'armoniosa') !== false || strpos($txt, 'calmada') !== false) return 7;
    if (strpos($txt, 'neutral') !== false) return 5;
    if (strpos($txt, 'conflictiva') !== false || strpos($txt, 'tensa') !== false || 
        strpos($txt, 'no aplica') !== false || strpos($txt, 'no') !== false) return 3;
    return 5; 
}

 $pts_rel_pareja = getPtsRelacionIbi($main['relacion_pareja'] ?? '');
 $idb_socio_items[] = ['item' => 'Relación Pareja', 'resp' => ucfirst($main['relacion_pareja'] ?? 'N/A'), 'pts' => $pts_rel_pareja];

 $pts_rel_hijos = getPtsRelacionIbi($main['relacion_hijos'] ?? '');
 $idb_socio_items[] = ['item' => 'Relación Hijos', 'resp' => ucfirst($main['relacion_hijos'] ?? 'N/A'), 'pts' => $pts_rel_hijos];

 $pts_rel_fam = getPtsRelacionIbi($main['relacion_familia'] ?? '');
 $idb_socio_items[] = ['item' => 'Relación Familia', 'resp' => ucfirst($main['relacion_familia'] ?? 'N/A'), 'pts' => $pts_rel_fam];

 $resuelve = normalize($main['resolver_problemas'] ?? '');
 $pts_resuelve = 0;
if ($resuelve == 'busca-soluciones') $pts_resuelve = 7;
elseif ($resuelve == 'busca-ayuda') $pts_resuelve = 5;
else $pts_resuelve = 3; 
 $idb_socio_items[] = ['item' => 'Resolución Problemas', 'resp' => ucfirst($main['resolver_problemas'] ?? 'N/A'), 'pts' => $pts_resuelve];

 $idb_socio_max = 28; 
 $idb_socio_obt = $pts_rel_pareja + $pts_rel_hijos + $pts_rel_fam + $pts_resuelve;
 $idb_socio_pct_raw = ($idb_socio_max > 0) ? round(($idb_socio_obt / $idb_socio_max) * 100) : 0;
 $idb_socio_aporta = round($idb_socio_pct_raw * 0.10);

// 5. Entorno y participación comunitaria (5%)
 $idb_ent_items = [];
 $infra_count = 0;
if (normalize($main['centro_salud'] ?? '') === 'si') $infra_count++;
if (normalize($main['escuela'] ?? '') === 'si') $infra_count++;
if (normalize($main['cooperativa'] ?? '') === 'si') $infra_count++;
if (normalize($main['consejo_comunal'] ?? '') === 'si') $infra_count++;
if (normalize($main['ong'] ?? '') === 'si') $infra_count++;

 $pts_infra = 0;
 $desc_infra = "$infra_count/5 Sí";
if ($infra_count >= 3) $pts_infra = 8;
elseif ($infra_count >= 1) $pts_infra = 2; 
else $pts_infra = 2; 

 $idb_ent_items[] = ['item' => 'Infraestructura Cercana', 'resp' => $desc_infra, 'pts' => $pts_infra];

 $nivel_integracion = normalize($main['nivel_integracion'] ?? '');
 $pts_integ = 0;
if ($nivel_integracion == 'alta') $pts_integ = 7;
elseif ($nivel_integracion == 'media') $pts_integ = 5;
else $pts_integ = 3; 
 $idb_ent_items[] = ['item' => 'Integración Comunitaria', 'resp' => ucfirst($main['nivel_integracion'] ?? 'N/A'), 'pts' => $pts_integ];

 $idb_ent_max = 15; 
 $idb_ent_obt = $pts_infra + $pts_integ;
 $idb_ent_pct_raw = ($idb_ent_max > 0) ? round(($idb_ent_obt / $idb_ent_max) * 100) : 0;
 $idb_ent_aporta = round($idb_ent_pct_raw * 0.05);

// 6. Habitabilidad y vivienda (15%)
 $idb_viv_items = [];
if ($vivienda) {
    $tipo_viv = normalize($vivienda['tipo_vivienda'] ?? '');
    $pts_tipo_viv = 0;
    if ($tipo_viv == 'quinta') $pts_tipo_viv = 5;
    elseif (in_array($tipo_viv, ['casa', 'apartamento'])) $pts_tipo_viv = 4;
    elseif ($tipo_viv == 'rancho') $pts_tipo_viv = 1;
    else $pts_tipo_viv = 4; 
    $idb_viv_items[] = ['item' => 'Tipo Vivienda', 'resp' => ucfirst($vivienda['tipo_vivienda'] ?? 'N/A'), 'pts' => $pts_tipo_viv];

    $tenencia = normalize($vivienda['tenencia_vivienda'] ?? '');
    $pts_tenencia = 0;
    if ($tenencia == 'propia') $pts_tenencia = 7;
    elseif (in_array($tenencia, ['familiar', 'prestada'])) $pts_tenencia = 5;
    elseif (in_array($tenencia, ['alquilada', 'en proceso de compra', 'proceso de compra'])) $pts_tenencia = 3;
    else $pts_tenencia = 3; 
    $idb_viv_items[] = ['item' => 'Tenencia', 'resp' => ucfirst($vivienda['tenencia_vivienda'] ?? 'N/A'), 'pts' => $pts_tenencia];

    // Paredes
    $paredes = normalize($vivienda['material_paredes'] ?? '');
    $pts_paredes = 0;
    $resp_paredes = ucfirst($vivienda['material_paredes'] ?? 'N/A');
    
    if ($paredes == 'bloque') {
        $pts_paredes = 10;
    } elseif ($paredes == 'adobe' || $paredes == 'otro') {
        $pts_paredes = 4;
    } elseif ($paredes == 'bahareque') {
        $pts_paredes = 1;
    } else {
        $pts_paredes = 4;
    }
    $idb_viv_items[] = ['item' => 'Paredes', 'resp' => $resp_paredes, 'pts' => $pts_paredes];

    // Pisos
    $pisos = normalize($vivienda['material_pisos'] ?? '');
    $pts_pisos = 0;
    $resp_pisos = ucfirst($vivienda['material_pisos'] ?? 'N/A');

    if ($pisos == 'baldosa') {
        $pts_pisos = 10;
    } elseif (in_array($pisos, ['madera', 'cemento', 'otro'])) {
        $pts_pisos = 4;
    } elseif ($pisos == 'tierra') {
        $pts_pisos = 1;
    } else {
        $pts_pisos = 4;
    }
    $idb_viv_items[] = ['item' => 'Pisos', 'resp' => $resp_pisos, 'pts' => $pts_pisos];

    // Techo
    $techo = normalize($vivienda['material_techo'] ?? '');
    $pts_techo = 0;
    $resp_techo = ucfirst($vivienda['material_techo'] ?? 'N/A');

    if (in_array($techo, ['placa', 'platabanda', 'machimbrado'])) {
        $pts_techo = 10;
    } elseif (in_array($techo, ['zinc', 'acerolic', 'otro'])) {
        $pts_techo = 4;
    } elseif ($techo == 'asbesto') {
        $pts_techo = 1;
    } else {
        $pts_techo = 4;
    }
    $idb_viv_items[] = ['item' => 'Techo', 'resp' => $resp_techo, 'pts' => $pts_techo];

    $habitaciones = (int)($vivienda['num_habitaciones'] ?? 0);
    $pts_hab = 0;
    if ($habitaciones >= 3) $pts_hab = 7;
    elseif ($habitaciones == 2) $pts_hab = 5;
    else $pts_hab = 3; 
    $idb_viv_items[] = ['item' => 'Habitaciones', 'resp' => $habitaciones, 'pts' => $pts_hab];

    $idb_viv_max = 49; 
    $idb_viv_obt = $pts_tipo_viv + $pts_tenencia + $pts_paredes + $pts_pisos + $pts_techo + $pts_hab;
    $idb_viv_pct_raw = ($idb_viv_max > 0) ? round(($idb_viv_obt / $idb_viv_max) * 100) : 0;
    $idb_viv_aporta = round($idb_viv_pct_raw * 0.15);
} else {
    $idb_viv_max = 49; $idb_viv_obt = 0; $idb_viv_pct_raw = 0; $idb_viv_aporta = 0;
}

// 7. Servicios básicos (5%)
 $idb_serv_items = [];
 $servicios_arr = [];
if (isset($vivienda['servicios']) && !empty($vivienda['servicios'])) {
    $servicios_arr = array_map('trim', explode(',', $vivienda['servicios']));
}

 $pts_agua = in_array('Agua', $servicios_arr) ? 8 : 2;
 $idb_serv_items[] = ['item' => 'Agua', 'resp' => in_array('Agua', $servicios_arr) ? 'Sí' : 'No', 'pts' => $pts_agua];

 $pts_elec = in_array('Electricidad', $servicios_arr) ? 5 : 0;
 $idb_serv_items[] = ['item' => 'Electricidad', 'resp' => in_array('Electricidad', $servicios_arr) ? 'Sí' : 'No', 'pts' => $pts_elec];

 $pts_internet = in_array('Internet', $servicios_arr) ? 5 : 0;
 $idb_serv_items[] = ['item' => 'Internet', 'resp' => in_array('Internet', $servicios_arr) ? 'Sí' : 'No', 'pts' => $pts_internet];

 $pts_gas = in_array('Gas', $servicios_arr) ? 5 : 0;
 $idb_serv_items[] = ['item' => 'Gas', 'resp' => in_array('Gas', $servicios_arr) ? 'Sí' : 'No', 'pts' => $pts_gas];

 $pts_transp = 0;
 $resp_transp = "Ninguno";
if (in_array('Transporte propio', $servicios_arr)) { $pts_transp = 10; $resp_transp = "Propio"; }
elseif (in_array('Transporte público', $servicios_arr)) { $pts_transp = 5; $resp_transp = "Público"; }
else { $pts_transp = 0; }
 $idb_serv_items[] = ['item' => 'Transporte', 'resp' => $resp_transp, 'pts' => $pts_transp];

 $pts_cloacas = (in_array('Cloacas', $servicios_arr) || in_array('Pozo séptico', $servicios_arr)) ? 9 : 1; 
 $idb_serv_items[] = ['item' => 'Cloacas/Pozo', 'resp' => (in_array('Cloacas', $servicios_arr) || in_array('Pozo séptico', $servicios_arr)) ? 'Sí' : 'No', 'pts' => $pts_cloacas];

 $idb_serv_max = 42; 
 $idb_serv_obt = $pts_agua + $pts_elec + $pts_internet + $pts_gas + $pts_transp + $pts_cloacas;
 $idb_serv_pct_raw = ($idb_serv_max > 0) ? round(($idb_serv_obt / $idb_serv_max) * 100) : 0;
 $idb_serv_aporta = round($idb_serv_pct_raw * 0.05);

// 8. Equipamiento y enseres (10%)
 $idb_eq_items = [];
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
 $desc_eq = "No aplica";
 $total_items = count($enseres);
 $mayoria = ($tiene_count > ($total_items / 2));

 $dominante_bueno = ($propios_buenos + $prestados_buenos) > ($propios_malos + $prestados_malos);
 $dominante_propio = ($propios_buenos + $propios_malos) > ($prestados_buenos + $prestados_malos);

if ($mayoria) {
    if ($dominante_bueno && $dominante_propio) { $pts_eq = 7; $desc_eq = "La mayoría es propia y está en buen estado"; }
    elseif ($dominante_bueno && !$dominante_propio) { $pts_eq = 5; $desc_eq = "La mayoría es prestada y está en buen estado"; }
    elseif (!$dominante_bueno && $dominante_propio) { $pts_eq = 5; $desc_eq = "La mayoría es propia y está en mal estado"; }
    else { $pts_eq = 3; $desc_eq = "Mayoría Prestada/Mala"; }
} else {
    if ($dominante_bueno && $dominante_propio) { $pts_eq = 5; $desc_eq = "Pocos enseres propios y está en buen estado"; }
    elseif ($dominante_bueno && !$dominante_propio) { $pts_eq = 3; $desc_eq = "Pocos enseres propios y está en buen estado"; }
    else { $pts_eq = 3; $desc_eq = "Otra combinación"; }
}
 $idb_eq_items[] = ['item' => 'Equipamiento', 'resp' => $desc_eq, 'pts' => $pts_eq];

 $idb_eq_max = 7;
 $idb_eq_obt = $pts_eq;
 $idb_eq_pct_raw = ($idb_eq_max > 0) ? round(($idb_eq_obt / $idb_eq_max) * 100) : 0;
 $idb_eq_aporta = round($idb_eq_pct_raw * 0.10);

// 9. Condiciones estructurales y mejoras (15%)
 $idb_est_items = [];
if ($vivienda) {
   $pts_limp = ($vivienda['vivienda_limpieza'] ?? 'no') === 'si' ? 8 : 2;
   $idb_est_items[] = ['item' => 'Limpieza', 'resp' => ucfirst($vivienda['vivienda_limpieza'] ?? 'no'), 'pts' => $pts_limp];

   $cond_est = normalize($vivienda['condiciones_estructurales'] ?? '');
   $pts_cond_est = 0;
   if ($cond_est == 'favorables') $pts_cond_est = 8;
   elseif ($cond_est == 'medianamente favorables') $pts_cond_est = 5;
   elseif ($cond_est == 'desfavorables') $pts_cond_est = 2;
   else $pts_cond_est = 5;
   $idb_est_items[] = ['item' => 'Cond. Estructurales', 'resp' => ucfirst($vivienda['condiciones_estructurales'] ?? 'N/A'), 'pts' => $pts_cond_est];

   $pts_mejoras = ($vivienda['requiere_mejoras'] ?? 'no') === 'si' ? 2 : 8;
   $idb_est_items[] = ['item' => 'Requiere Mejoras', 'resp' => ucfirst($vivienda['requiere_mejoras'] ?? 'no'), 'pts' => $pts_mejoras];

   $idb_est_max = 24; 
   $idb_est_obt = $pts_limp + $pts_cond_est + $pts_mejoras;
   $idb_est_pct_raw = ($idb_est_max > 0) ? round(($idb_est_obt / $idb_est_max) * 100) : 0;
   $idb_est_aporta = round($idb_est_pct_raw * 0.15);
} else {
   $idb_est_max = 24; $idb_est_obt = 0; $idb_est_pct_raw = 0; $idb_est_aporta = 0;
}

// CÁLCULO TOTAL IBI
// Peso total = 100
 $ibi_total_pesos = 100; 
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

 $cls_idb_bg = 'bajo'; 
if ($idb_total <= 34) $cls_idb_bg = 'bajo'; 
elseif ($idb_total <= 49) $cls_idb_bg = 'bajo-medio';
elseif ($idb_total <= 64) $cls_idb_bg = 'medio';
elseif ($idb_total <= 74) $cls_idb_bg = 'medio-alto';
elseif ($idb_total <= 84) $cls_idb_bg = 'alto';
elseif ($idb_total <= 94) $cls_idb_bg = 'muy-alto';
else $cls_idb_bg = 'pleno';

// =================================================================
// LÓGICA: CÁLCULO DEL ÍNDICE DE POTENCIAL DE DESARROLLO (IPD)
// =================================================================

// 1. Capital Educativo-Laboral (25%)
 $ipd_edu_items = [];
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
 $ipd_edu_items[] = ['item' => 'Nivel Educativo', 'resp' => ucfirst($main['nivel_educativo'] ?? 'N/A'), 'pts' => $pts_nivel];

 $cap = normalize($main['capacitacion_contiua'] ?? '');
 $pts_cap = 0;
if (!empty($cap) && $cap !== 'ninguna' && $cap !== '') {
    $pts_cap = 8;
} else {
    $pts_cap = 2; 
}
 $ipd_edu_items[] = ['item' => 'Capacitación Continua', 'resp' => ucfirst($main['capacitacion_contiua'] ?? 'N/A'), 'pts' => $pts_cap];

 $ipd_edu_max = 14; 
 $ipd_edu_obt = $pts_nivel + $pts_cap;
 $ipd_edu_pct_raw = ($ipd_edu_max > 0) ? round(($ipd_edu_obt / $ipd_edu_max) * 100) : 0;
 $ipd_edu_aporta = round($ipd_edu_pct_raw * 0.25); 

// 2. Capital Social (15%)
 $ipd_soc_items = [];
 $c1_redes = ($main['cantidad_personas'] ?? 0) > 2; 
 $hijos_calm = (strpos(normalize($main['relacion_hijos'] ?? ''), 'armoniosa') !== false || strpos(normalize($main['relacion_hijos'] ?? ''), 'calmada') !== false);
 $fam_calm = (strpos(normalize($main['relacion_familia'] ?? ''), 'armoniosa') !== false || strpos(normalize($main['relacion_familia'] ?? ''), 'calmada') !== false);
 $rel_vec = normalize($main['relacion_companeros'] ?? ''); 
 $c3_redes = (strpos($rel_vec, 'muy buena') !== false || strpos($rel_vec, 'buena') !== false);

 $c2_redes = ($hijos_calm && $fam_calm); // Corregido: definir $c2_redes correctamente

 $count_redes_true = ($c1_redes ? 1 : 0) + ($c2_redes ? 1 : 0) + ($c3_redes ? 1 : 0); 

 $pts_redes = 0;
 $desc_redes = "";
if ($count_redes_true == 3) { $pts_redes = 8; $desc_redes = "Amplias y activas"; }
elseif ($count_redes_true >= 2) { $pts_redes = 5; $desc_redes = "Limitadas"; }
else { $pts_redes = 2; $desc_redes = "Inexistentes"; }
 $ipd_soc_items[] = ['item' => 'Redes de apoyo', 'resp' => $desc_redes, 'pts' => $pts_redes];

 $c1_part = (normalize($main['miembro_pertenece'] ?? '') === 'si');
 $c2_part = (in_array(normalize($main['nivel_integracion'] ?? ''), ['alta', 'media']));

 $part_count = ($c1_part ? 1 : 0) + ($c2_part ? 1 : 0);
 $pts_part = 0;
 $desc_part = "";
if ($part_count == 2) { $pts_part = 8; $desc_part = "Alta"; }
elseif ($part_count == 1) { $pts_part = 5; $desc_part = "Media"; }
else { $pts_part = 2; $desc_part = "Baja/Ausente"; }
 $ipd_soc_items[] = ['item' => 'Participación Comunitaria', 'resp' => $desc_part, 'pts' => $pts_part];

 $ipd_soc_max = 16; 
 $ipd_soc_obt = $pts_redes + $pts_part;
 $ipd_soc_pct_raw = ($ipd_soc_max > 0) ? round(($ipd_soc_obt / $ipd_soc_max) * 100) : 0;
 $ipd_soc_aporta = round($ipd_soc_pct_raw * 0.15); 

// 3. Capital Ético-Espiritual (20%)
 $ipd_etico_items = [];
 $textos = ($main['gasta_ti'] ?? '') . ' ' . ($main['suenos'] ?? '') . ' ' . ($main['futuro'] ?? '');
 $kws = ['solidaridad', 'equidad', 'respeto', 'trabajo', 'familia', 'superación', 'estudio', 'motivación', 'pareja', 'hijo', 'vecino'];
 $matches = 0;
foreach ($kws as $k) { if (strpos(strtolower($textos), $k) !== false) $matches++; }

 $pts_alineacion = 0;
if ($matches >= 3) { $pts_alineacion = 10; } 
elseif ($matches >= 1) { $pts_alineacion = 4; } 
else { $pts_alineacion = 2; } 
 $ipd_etico_items[] = ['item' => 'Alineación Valores', 'resp' => "$matches palabras clave", 'pts' => $pts_alineacion];

 $acts_raw = $main['actividades'] ?? '';
 $mencion_otra = $main['mencionar_otra_actividad'] ?? '';
 $acts_arr = [];
if (!empty($acts_raw)) {
    $acts_arr = array_filter(array_map('trim', explode(',', $acts_raw)), function($a){ return !empty($a) && strtolower($a)!='ninguna'; });
}
if(!empty($mencion_otra) && strtolower($mencion_otra)!='ninguna') $acts_arr[] = trim($mencion_otra);

 $acts_count = count($acts_arr);

 $pts_practicas = 0;
if ($acts_count >= 3) $pts_practicas = 8;
elseif ($acts_count >= 1) $pts_practicas = 5;
else $pts_practicas = 2;
 $ipd_etico_items[] = ['item' => 'Prácticas Culturales', 'resp' => "$acts_count actividades", 'pts' => $pts_practicas];

 $ipd_etico_max = 18; 
 $ipd_etico_obt = $pts_alineacion + $pts_practicas;
 $ipd_etico_pct_raw = ($ipd_etico_max > 0) ? round(($ipd_etico_obt / $ipd_etico_max) * 100) : 0;
 $ipd_etico_aporta = round($ipd_etico_pct_raw * 0.20); 

// 4. Capital Económico Emergente (15%)
 $ipd_eco_items = [];
 $c1_div = ($main['cantidad_aportan'] ?? 0) > 1;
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
 $desc_div = "";
if ($count_div == 3) { $pts_div = 8; $desc_div = "Sí, estable"; }
elseif ($count_div >= 2) { $pts_div = 5; $desc_div = "Sí, incipiente"; }
else { $pts_div = 2; $desc_div = "No"; }
 $ipd_eco_items[] = ['item' => 'Diversificación', 'resp' => $desc_div, 'pts' => $pts_div];

 $financiado = ($main['prestamo_activo'] ?? 'no') === 'si';
 $pts_fin = $financiado ? 10 : 5;
 $ipd_eco_items[] = ['item' => 'Acceso Financiamiento', 'resp' => ucfirst($main['prestamo_activo'] ?? 'N/A'), 'pts' => $pts_fin];

 $ipd_eco_max = 18; 
 $ipd_eco_obt = $pts_div + $pts_fin;
 $ipd_eco_pct_raw = ($ipd_eco_max > 0) ? round(($ipd_eco_obt / $ipd_eco_max) * 100) : 0;
 $ipd_eco_aporta = round($ipd_eco_pct_raw * 0.15); 

// 5. Capital Emocional (15%)
 $ipd_emo_items = [];
 $pts_resil = 0;
 $resuelve = normalize($main['resolver_problemas'] ?? '');
if ($resuelve == 'busca-soluciones') $pts_resil = 8;
elseif ($resuelve == 'busca-ayuda') $pts_resil = 5;
else $pts_resil = 2; 
 $ipd_emo_items[] = ['item' => 'Resiliencia', 'resp' => ucfirst($main['resolver_problemas'] ?? 'N/A'), 'pts' => $pts_resil];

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
 $ipd_emo_items[] = ['item' => 'Motivación Personal', 'resp' => "$pos_count positivas", 'pts' => $pts_motiv];

 $ipd_emo_max = 18; 
 $ipd_emo_obt = $pts_resil + $pts_motiv;
 $ipd_emo_pct_raw = ($ipd_emo_max > 0) ? round(($ipd_emo_obt / $ipd_emo_max) * 100) : 0;
 $ipd_emo_aporta = round($ipd_emo_pct_raw * 0.15); 

// 6. Capital Ciudadano (10%)
 $ipd_ciu_items = [];
 $p1 = (in_array(normalize($main['familia_participa'] ?? ''), ['si', 'a veces']));
 $p2 = (normalize($main['miembro_pertenece'] ?? '') === 'si');
 $p3 = (in_array(normalize($main['nivel_integracion'] ?? ''), ['alta', 'media']));

 $total_pos = ($p1 ? 1 : 0) + ($p2 ? 1 : 0) + ($p3 ? 1 : 0);
 $pts_rol = 0;
 $desc_rol = "";
if ($total_pos == 3) { $pts_rol = 10; $desc_rol = "Líder / Referente"; }
elseif ($total_pos >= 1) { $pts_rol = 4; $desc_rol = "Participante Activo"; }
else { $pts_rol = 1; $desc_rol = "Ausente"; }
 $ipd_ciu_items[] = ['item' => 'Rol en comunidad', 'resp' => $desc_rol, 'pts' => $pts_rol];

 $rel_pareja_c = false; 
if(isset($main['tiene_pareja']) && normalize($main['tiene_pareja']) == 'si') {
    $rel_pareja_c = (strpos(normalize($main['relacion_pareja']??''), 'armoniosa')!==false || strpos(normalize($main['relacion_pareja']??''), 'calmada')!==false);
}
 $rel_hijos_c = false;
if(isset($main['tiene_hijos']) && normalize($main['tiene_hijos']) == 'si') {
    $rel_hijos_c = (strpos(normalize($main['relacion_hijos']??''), 'armoniosa')!==false || strpos(normalize($main['relacion_hijos']??''), 'calmada')!==false);
}
 $rel_fam_c = (strpos(normalize($main['relacion_familia'] ?? ''), 'armoniosa')!==false || strpos(normalize($main['relacion_familia'] ?? ''), 'calmada')!==false);
 $vecinos_ok = (strpos(normalize($main['relacion_companeros'] ?? ''), 'buena') !== false || strpos(normalize($main['relacion_companeros'] ?? ''), 'muy buena') !== false);

 $conv_positivas = 0;
if(isset($main['tiene_pareja']) && normalize($main['tiene_pareja']) == 'si' && $rel_pareja_c) $conv_positivas++;
if(isset($main['tiene_hijos']) && normalize($main['tiene_hijos']) == 'si' && $rel_hijos_c) $conv_positivas++;
if($rel_fam_c) $conv_positivas++;
if($vecinos_ok) $conv_positivas++;

 $pts_conv = 0;
 $desc_conv = "";
if ($conv_positivas >= 3) { $pts_conv = 10; $desc_conv = "Alta"; }
elseif ($conv_positivas >= 2) { $pts_conv = 4; $desc_conv = "Media"; }
else { $pts_conv = 1; $desc_conv = "Baja"; }
 $ipd_ciu_items[] = ['item' => 'Convivencia Pacífica', 'resp' => "$desc_conv ($conv_positivas positivas)", 'pts' => $pts_conv];

 $ipd_ciu_max = 20; 
 $ipd_ciu_obt = $pts_rol + $pts_conv;
 $ipd_ciu_pct_raw = ($ipd_ciu_max > 0) ? round(($ipd_ciu_obt / $ipd_ciu_max) * 100) : 0;
 $ipd_ciu_aporta = round($ipd_ciu_pct_raw * 0.10); 

// CÁLCULO TOTAL IPD
// Peso total = 100
 $ipd_total = $ipd_edu_aporta + $ipd_soc_aporta + $ipd_etico_aporta + $ipd_eco_aporta + $ipd_emo_aporta + $ipd_ciu_aporta;

// Clasificación IPD
if ($ipd_total >= 70) {
    $clase_ipd = "Alto";
} elseif ($ipd_total >= 35) { 
    $clase_ipd = "Medio"; 
} else {
    $clase_ipd = "Bajo";
}

 $cls_ipd_bg = 'ipd-bajo';
if($ipd_total >= 70) $cls_ipd_bg = 'ipd-alto';
elseif($ipd_total >= 35) $cls_ipd_bg = 'ipd-medio';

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
    $zona = "Zona de atención prioritaria (IBI Bajo + IPD Bajo)";
}
elseif ( (($ibi_bajo_cat || $ibi_medio_cat) && ($ipd_bajo_cat || $ipd_medio_cat)) && !($ibi_bajo_cat && $ipd_bajo_cat) ) {
    $zona = "Zona de fortalecimiento (IBI Bajo o Medio + IPD Bajo o Medio)";
}
elseif (($ibi_bajo_cat || $ibi_medio_cat) && $ipd_alto_cat) {
    $zona = "Zona de impulso activo (IBI Bajo o Medio + IPD Alto)";
}
elseif ($ibi_alto_cat && ($ipd_bajo_cat || $ipd_medio_cat)) {
    $zona = "Zona de estabilidad y compromiso (IBI Alto + IPD Bajo o medio)";
}
elseif ($ibi_alto_cat && $ipd_alto_cat) {
    $zona = "Zona de liderazgo que irradia y trasciende (IBI Alto + IPD Alto)";
} else {
    $zona = "Zona de desarrollo por definir";
}

// Datos para tablas de resumen IBI
 $ibi_dimensions = [
    ['nombre' => 'Socioeconómica y laboral', 'obtenido' => $idb_se_obt, 'maximo' => $idb_se_max, 'porcentaje' => $idb_se_pct_raw, 'ponderacion' => $idb_se_aporta],
    ['nombre' => 'Composición e ingreso familiar', 'obtenido' => $idb_comp_obt, 'maximo' => $idb_comp_max, 'porcentaje' => $idb_comp_pct_raw, 'ponderacion' => $idb_comp_aporta],
    ['nombre' => 'Salud y bienestar', 'obtenido' => $idb_salud_obt, 'maximo' => $idb_salud_max, 'porcentaje' => $idb_salud_pct_raw, 'ponderacion' => $idb_salud_aporta],
    ['nombre' => 'Vida socioafectiva', 'obtenido' => $idb_socio_obt, 'maximo' => $idb_socio_max, 'porcentaje' => $idb_socio_pct_raw, 'ponderacion' => $idb_socio_aporta],
    ['nombre' => 'Entorno y participación comunitaria', 'obtenido' => $idb_ent_obt, 'maximo' => $idb_ent_max, 'porcentaje' => $idb_ent_pct_raw, 'ponderacion' => $idb_ent_aporta],
    ['nombre' => 'Habitabilidad y vivienda', 'obtenido' => $idb_viv_obt, 'maximo' => $idb_viv_max, 'porcentaje' => $idb_viv_pct_raw, 'ponderacion' => $idb_viv_aporta],
    ['nombre' => 'Servicios básicos', 'obtenido' => $idb_serv_obt, 'maximo' => $idb_serv_max, 'porcentaje' => $idb_serv_pct_raw, 'ponderacion' => $idb_serv_aporta],
    ['nombre' => 'Equipamiento y enseres', 'obtenido' => $idb_eq_obt, 'maximo' => $idb_eq_max, 'porcentaje' => $idb_eq_pct_raw, 'ponderacion' => $idb_eq_aporta],
    ['nombre' => 'Condiciones estructurales y mejoras', 'obtenido' => $idb_est_obt, 'maximo' => $idb_est_max, 'porcentaje' => $idb_est_pct_raw, 'ponderacion' => $idb_est_aporta]
];

// Datos para tablas de resumen IPD
 $ipd_dimensions = [
    ['nombre' => 'Capital Educativo-Laboral', 'obtenido' => $ipd_edu_obt, 'maximo' => $ipd_edu_max, 'porcentaje' => $ipd_edu_pct_raw, 'ponderacion' => $ipd_edu_aporta],
    ['nombre' => 'Capital Social', 'obtenido' => $ipd_soc_obt, 'maximo' => $ipd_soc_max, 'porcentaje' => $ipd_soc_pct_raw, 'ponderacion' => $ipd_soc_aporta],
    ['nombre' => 'Capital Ético-Espiritual', 'obtenido' => $ipd_etico_obt, 'maximo' => $ipd_etico_max, 'porcentaje' => $ipd_etico_pct_raw, 'ponderacion' => $ipd_etico_aporta],
    ['nombre' => 'Capital Económico Emergente', 'obtenido' => $ipd_eco_obt, 'maximo' => $ipd_eco_max, 'porcentaje' => $ipd_eco_pct_raw, 'ponderacion' => $ipd_eco_aporta],
    ['nombre' => 'Capital Emocional', 'obtenido' => $ipd_emo_obt, 'maximo' => $ipd_emo_max, 'porcentaje' => $ipd_emo_pct_raw, 'ponderacion' => $ipd_emo_aporta],
    ['nombre' => 'Capital Ciudadano', 'obtenido' => $ipd_ciu_obt, 'maximo' => $ipd_ciu_max, 'porcentaje' => $ipd_ciu_pct_raw, 'ponderacion' => $ipd_ciu_aporta]
];

// Helpers HTML
function renderDetailTable($items) {
    $html = '<table class="dimension-table">
                <thead>
                    <tr style="background-color:#e9e9e9;">
                        <th style="width:40%">Ítem / Pregunta</th>
                        <th style="width:40%">Respuesta</th>
                        <th style="width:20%">Pts</th>
                    </tr>
                </thead>
                <tbody>';
    foreach($items as $i) {
        $html .= '<tr>
                    <td class="text-left">'.$i['item'].'</td>
                    <td class="text-left">'.$i['resp'].'</td>
                    <td>'.$i['pts'].'</td>
                  </tr>';
    }
    $total_pts = array_sum(array_column($items, 'pts'));
    $html .= '<tr style="background-color:#f0f0f0; font-weight:bold;">
                <td class="text-left">TOTAL DIMENSIÓN</td>
                <td class="text-left"></td>
                <td>'.$total_pts.' pts</td>
              </tr>
              </tbody></table>';
    return $html;
}

function renderDataSection($title, $data) {
    $html = '<div class="data-section">';
    $html .= '<div class="section-title-small">' . htmlspecialchars($title) . '</div>';
    $html .= '<table class="data-table-clean"><tbody>';
    foreach ($data as $label => $value) {
        if (is_array($value)) {
            $value = implode(', ', $value); 
        }
        $cleanVal = trim(strip_tags($value));
        $displayVal = ($cleanVal === '') ? '<em style="color:#999">No aplica </em>' : nl2br(htmlspecialchars($value));
        
        $html .= '<tr>
                    <td class="label-col">' . htmlspecialchars($label) . '</td>
                    <td class="value-col">' . $displayVal . '</td>
                  </tr>';
    }
    $html .= '</tbody></table></div>';
    return $html;
}

function renderIbiTable($dimensions) {
    $html = '<table class="summary-index-table">
                <thead>
                    <tr>
                        <th>Dimensión</th>
                        <th>Puntos Obtenidos</th>
                        <th>Puntos Máximos</th>
                        <th>Porcentaje</th>
                        <th>Ponderación</th>
                    </tr>
                </thead>
                <tbody>';
    
    foreach($dimensions as $dim) {
        $html .= '<tr>
                    <td>' . htmlspecialchars($dim['nombre']) . '</td>
                    <td>' . $dim['obtenido'] . '</td>
                    <td>' . $dim['maximo'] . '</td>
                    <td>' . $dim['porcentaje'] . '%</td>
                    <td>' . $dim['ponderacion'] . '%</td>
                  </tr>';
    }
    
    $html .= '<tr style="background-color:#f0f0f0; font-weight:bold;">
                <td>TOTAL</td>
                <td>-</td>
                <td>-</td>
                <td>-</td>
                <td>' . array_sum(array_column($dimensions, 'ponderacion')) . '%</td>
              </tr>
              </tbody></table>';
    return $html;
}

function renderIpdTable($dimensions) {
    $html = '<table class="summary-index-table">
                <thead>
                    <tr>
                        <th>Dimensión</th>
                        <th>Puntos Obtenidos</th>
                        <th>Puntos Máximos</th>
                        <th>Porcentaje</th>
                        <th>Ponderación</th>
                    </tr>
                </thead>
                <tbody>';
    
    foreach($dimensions as $dim) {
        $html .= '<tr>
                    <td>' . htmlspecialchars($dim['nombre']) . '</td>
                    <td>' . $dim['obtenido'] . '</td>
                    <td>' . $dim['maximo'] . '</td>
                    <td>' . $dim['porcentaje'] . '%</td>
                    <td>' . $dim['ponderacion'] . '%</td>
                  </tr>';
    }
    
    $html .= '<tr style="background-color:#f0f0f0; font-weight:bold;">
                <td>TOTAL</td>
                <td>-</td>
                <td>-</td>
                <td>-</td>
                <td>' . array_sum(array_column($dimensions, 'ponderacion')) . '%</td>
              </tr>
              </tbody></table>';
    return $html;
}

// GENERACIÓN HTML
ob_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe Integral del Encuestado</title>
    <style>
        *, *:before, *:after { box-sizing: border-box; }
        :root {
            --verde-oscuro: #1e5e3e; --verde-medio: #2d8659; --verde-claro: #4caf50;
            --verde-muy-claro: #e8f5e9; --verde-fondo: #f1f8e9;
        }
        body { 
            font-family: "Segoe UI", Arial, sans-serif; 
            font-size: 10px; 
            color: #333; 
            margin: 0; 
            padding: 0; 
            background-color: white;
        }
        .container { width: 100%; margin: 0 auto; padding: 20px; }
        .pagebreak { page-break-before: always; margin-top: 20px; }
        
        .header {
            background: var(--verde-medio); color: white; padding: 20px; text-align: center;
            border-radius: 0 0 8px 8px; margin-bottom: 25px; border-bottom: 4px solid var(--verde-oscuro);
        }
        .header h1 { margin: 0; font-size: 24px; font-weight: bold; text-transform: uppercase; }
        .header p { margin: 5px 0 0; font-size: 14px; opacity: 0.9; }

        .section-title {
            background-color: var(--verde-oscuro); color: white; padding: 8px 12px;
            font-size: 14px; font-weight: bold; margin-top: 25px; margin-bottom: 15px;
            border-radius: 4px; border-left: 6px solid var(--verde-claro);
        }
        
        .section-title-small {
            background-color: var(--verde-medio); color: white; padding: 5px 10px;
            font-size: 11px; font-weight: bold; margin-top: 20px; margin-bottom: 10px;
            border-radius: 4px;
        }

        .data-table-clean {
            width: 100%; border-collapse: collapse; margin-bottom: 15px;
            border:1px solid #ccc;
        }
        .data-table-clean td {
            border: 1px solid #eee; padding: 4px 8px; vertical-align: top;
        }
        .data-table-clean tr:nth-child(even) { background-color: #f9f9f9; }
        .label-col {
            width: 35%; font-weight: bold; color: var(--verde-oscuro); background-color: #f0f0f0;
        }
        .value-col { width: 65%; }

        .dimension-block {
            margin-bottom: 25px; border:1px solid #ccc; border-radius: 6px; overflow: hidden;
            background-color: #fff; page-break-inside: avoid;
        }
        .dimension-header-table {
            width: 100%; border-collapse: collapse; background-color: #f2f2f2;
            color: var(--verde-oscuro); font-weight: bold; font-size: 12px;
            border-bottom:1px solid #ccc;
        }
        .dimension-title { text-align: left; padding: 8px 10px; width: 70%; }
        .dimension-peso { text-align: right; padding: 8px 10px; }

        .dimension-table {
            width: 100%; border-collapse: collapse; font-size: 10px;
        }
        .dimension-table th, .dimension-table td {
            border:1px solid #ddd; padding: 5px; text-align: center; vertical-align: middle;
        }
        .dimension-table td.text-left { text-align: left; }
        tr { page-break-inside: avoid; }

        .indice-resumen-box {
            border: 2px solid var(--verde-medio); border-radius: 8px; padding: 20px;
            text-align: center; margin: 20px 0; background-color: var(--verde-muy-claro);
            page-break-inside: avoid;
        }
        .score-grande { font-size: 32px; font-weight: bold; margin: 5px 0; color: var(--verde-oscuro); }
        
        .bajo { background-color: #ff7675; color: white; } 
        .bajo-medio { background-color: #fab1a0; color: black; }
        .medio { background-color: #ffeaa7; color: black; } 
        .medio-alto { background-color: #55efc4; color: black; } 
        .alto { background-color: #00b894; color: white; } 
        .muy-alto { background-color: #00cec9; color: white; }
        .pleno { background-color: #0984e3; color: white; } 
        
        .ipd-alto { background-color: #00b894; color: white; }
        .ipd-medio { background-color: #0984e3; color: white; }
        .ipd-bajo { background-color: #b2bec3; color: black; }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        
        .summary-index-table {
            width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 11px;
            background-color: #fff;
        }
        .summary-index-table th {
            background-color: var(--verde-oscuro); color: white; border: 1px solid var(--verde-medio); padding: 8px; text-align: left;
        }
        .summary-index-table td {
            border: 1px solid #ccc; padding: 6px;
        }
        
        .familiar-block {
            border: 1px solid #ddd; margin-bottom: 10px; border-radius: 4px; page-break-inside: avoid;
        }
        .familiar-header {
            background-color: var(--verde-fondo); padding: 5px; font-weight: bold; color: var(--verde-oscuro);
        }
        
        .enseres-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        .enseres-table th {
            background-color: #eee;
            border: 1px solid #ccc;
            padding: 4px;
            text-align: left;
        }
        .enseres-table td {
            border: 1px solid #ddd;
            padding: 4px;
        }
        .status-yes { font-weight: bold; color: green; }
        .status-no { color: #999; }
    </style>
</head>
<body>
<div class="container">

    <div class="header">
        <h1>Proyecto San José en Casa</h1>
        <p>Informe Integral del Encuestado</p>
    </div>

    <!-- ================================================================= -->
    <!-- SECCIÓN 1: DATOS COMPLETOS DEL ENCUESTADO -->
    <!-- ================================================================= -->
    <div class="section-title">1. INFORMACIÓN GENERAL DEL ENCUESTADO</div>

    <?php 
        // Datos Personales (Extendidos)
        $personal = [
            'Nombre Completo' => $main['nombre_completo'] ?? 'N/A',
            'Cédula' => $main['cedula'] ?? 'N/A',
            'Edad' => ($main['edad'] ?? 'N/A') . ' años',
            'Género' => $main['genero'] ?? 'N/A',
            'Estado Civil' => $main['estado_civil'] ?? 'N/A',
            'Teléfono' => $main['telefono'] ?? 'N/A',
            'Correo Electrónico' => $main['correo'] ?? $main['email'] ?? 'No registrado',
            'Fecha Nacimiento' => $main['fecha_nacimiento'] ?? 'No registrada',
            'Dirección' => ($main['municipio'] ?? 'N/A') . ', Parroquia ' . ($main['parroquia'] ?? 'N/A') . ', ' . ($main['comunidad'] ?? 'N/A') . ', ' . ($main['sector'] ?? 'N/A'),
            'Redes Sociales' => str_replace(',', ', ', $main['redes_sociales'] ?? '')
        ];
        echo renderDataSection("Datos Personales", $personal);

        $educacion = [
            'Nivel Educativo' => $main['nivel_educativo'] ?? 'N/A',
            'Capacitación Continua' => $main['capacitacion_contiua'] ?? 'Ninguna'
        ];
        echo renderDataSection("Formación y Educación", $educacion);

        $laboral = [
            'Cargo / Puesto' => $main['cargo'] ?? 'N/A',
            'Fecha de Ingreso' => $main['fecha_ingreso'] ?? 'N/A',
            'Tipo de Contrato' => $main['tipo_contrato'] ?? 'N/A',
            'Unidad Organizativa' => $main['unidad_organizativa'] ?? 'N/A',
            'Jornada Laboral' => $main['jornada_laboral'] ?? 'N/A',
            'Salario' => '$' . number_format($main['salario'] ?? 0, 2),
            'Periodicidad de Pago' => $main['periodicidad_pago'] ?? 'N/A',
            'Condiciones Especiales' => str_replace(',', ', ', $main['condiciones_especiales'] ?? 'Ninguna')
        ];
        echo renderDataSection("Datos Laborales", $laboral);

        $fam_gral = [
            'Cantidad de personas en el hogar' => $main['cantidad_personas'] ?? 'N/A',
            'Personas que aportan económicamente' => $main['cantidad_aportan'] ?? 'N/A',
            'Ocupación de aportantes' => $main['ocupacion_aportan'] ?? 'N/A',
            'Ingreso mensual familiar' => '$' . number_format($main['ingreso_mensual_familiar'] ?? 0, 2),
            'Necesidad más inmediata' => $main['necesidad_mas_inmediata'] ?? 'N/A'
        ];
        echo renderDataSection("Composición Familiar", $fam_gral);
    ?>

    <div class="section-title-small">Detalle de Familiares</div>
    <?php if(!empty($familiares)): ?>
        <?php foreach($familiares as $fam): ?>
        <div class="familiar-block">
            <div class="familiar-header"><?= htmlspecialchars($fam['nombre'] ?? 'N/A') ?> (<?= htmlspecialchars($fam['parentesco'] ?? 'N/A') ?>)</div>
            <table class="data-table-clean" style="margin:0; width:100%;">
                <tr><td style="width:30%; background:#fff;">Edad:</td><td><?= $fam['edad'] ?? 'N/A' ?></td></tr>
                <tr><td style="width:30%; background:#fff;">Escolaridad:</td><td><?= $fam['escolaridad'] ?? 'N/A' ?></td></tr>
                <tr><td style="width:30%; background:#fff;">Ocupación:</td><td><?= $fam['ocupacion'] ?? 'N/A' ?></td></tr>
                <tr><td style="width:30%; background:#fff;">Depende de usted:</td><td><?= ucfirst($fam['depende'] ?? 'no') ?></td></tr>
                <?php if($fam['depende'] == 'si'): ?>
                <tr><td style="width:30%; background:#fff;">Tipo de dependencia:</td><td><?= $fam['tipo_dependencia'] ?? 'N/A' ?></td></tr>
                <?php endif; ?>
            </table>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="margin-bottom:15px; color:#777;">No se registraron familiares adicionales.</p>
    <?php endif; ?>

    <?php 
        $salud = [
            'Estado general de salud' => $main['estado_salud'] ?? 'N/A',
            'Enfermedad crónica' => ucfirst($main['enfermedad_cronica'] ?? 'no'),
            'Descripción enfermedad' => $main['descripcion_enfermedad'] ?? 'N/A',
            'Acceso a servicios de salud' => ucfirst($main['acceso_salud'] ?? 'no'),
            'Discapacidad' => ucfirst($main['discapacidad'] ?? 'no'),
            'Descripción discapacidad' => $main['descripcion_discapacidad'] ?? 'N/A',
            'Antecedentes médicos familiares' => str_replace(',', ', ', $main['antecedentes_medicos'] ?? 'Ninguno'),
            'Especificar otro antecedente' => $main['especificar_antecedente'] ?? 'N/A'
        ];
        echo renderDataSection("Salud y Bienestar", $salud);
        
        $socio = [
            'Pasatiempos e intereses' => $main['pasatiempos'] ?? 'N/A',
            'Situaciones que lo hacen feliz' => $main['situaciones_feliz'] ?? 'N/A',
            'Situaciones que lo hacen sentir triste' => $main['situaciones_triste'] ?? 'N/A',
            'Situaciones que lo hacen enojar' => $main['situaciones_enojo'] ?? 'N/A',
            'Resolución de problemas' => $main['resolver_problemas'] ?? 'N/A',
            'Actividades con menos interés' => $main['actividades_menos_interes'] ?? 'N/A',
            'Lo que más gusta de sí mismo' => $main['gasta_ti'] ?? 'N/A',
            'Lo que menos gusta de sí mismo' => $main['menos_gusta_ti'] ?? 'N/A',
            'Lo mejor que le ha pasado' => $main['mejor_pasado'] ?? 'N/A',
            'Lo peor que le ha pasado' => $main['peor_pasado'] ?? 'N/A',
            'Tiene pareja' => ucfirst($main['tiene_pareja'] ?? 'no'),
            'Relación con la pareja' => $main['relacion_pareja'] ?? 'N/A',
            'Tiene hijos' => ucfirst($main['tiene_hijos'] ?? 'no'),
            'Cantidad de hijos' => $main['cantidad_hijos'] ?? 'N/A',
            'Relación con los hijos' => $main['relacion_hijos'] ?? 'N/A',
            'Relación con el resto de familia' => $main['relacion_familia'] ?? 'N/A',
            'Relación con compañeros/vecinos' => $main['relacion_companeros'] ?? 'N/A',
            'Sueños' => $main['suenos'] ?? 'N/A',
            'Visión de futuro' => $main['futuro'] ?? 'N/A',
            'Posee talento' => ucfirst($main['posee_talento'] ?? 'no'),
            'Descripción del talento' => $main['descripcion_talento'] ?? 'N/A',
            'Actividades en las que participa' => str_replace(',', ', ', $main['actividades'] ?? 'Ninguna'),
            'Mencionar otra actividad' => $main['mencionar_otra_actividad'] ?? 'N/A'
        ];
        echo renderDataSection("Vida Socioafectiva", $socio);
        
        $comunidad = [
            'Centro de salud cercano' => ucfirst($main['centro_salud'] ?? 'no'),
            'Escuela cercana' => ucfirst($main['escuela'] ?? 'no'),
            'Cooperativa agrícola cercana' => ucfirst($main['cooperativa'] ?? 'no'),
            'Consejo comunal u organización' => ucfirst($main['consejo_comunal'] ?? 'no'),
            'ONG o fundaciones cercanas' => ucfirst($main['ong'] ?? 'no'),
            'Familia participa en actividades' => ucfirst($main['familia_participa'] ?? 'no'),
            'Miembro pertenece a organizaciones' => ucfirst($main['miembro_pertenece'] ?? 'no'),
            '¿A cuál pertenece?' => $main['cual_pertenece'] ?? 'N/A',
            'Nivel de integración comunitaria' => $main['nivel_integracion'] ?? 'N/A'
        ];
        echo renderDataSection("Entorno Comunitario", $comunidad);

        $cacao_data = [
            'Actividad Cacao' => $main['actividad_cacao'] ?? 'No especificada',
            'Interés hijos en cacao' => $main['hijos_interes_cacao'] ?? 'N/A',
            'Participación mujeres/jóvenes' => $main['mujeres_jovenes_decisiones'] ?? 'N/A'
        ];
        echo renderDataSection("Producción Cacaotera", $cacao_data);
        
        $proyecto = [
            'Destino del préstamo (Inversión)' => $main['prestamo_inversion'] ?? 'N/A',
            'Posibilidades de terrenos' => $main['posibilidades_terrenos'] ?? 'N/A',
            'Necesidad de vivienda (Tipo)' => $main['necesidades_vivienda_select'] ?? 'N/A',
            'Posibilidades compra vivienda' => $main['compra_vivienda_posibilidades'] ?? 'N/A',
            'Reparaciones prioritarias' => $main['reparacion_vivienda_prioritarias'] ?? 'N/A',
            'Áreas de ampliación' => $main['ampliacion_vivienda_areas'] ?? 'N/A',
            'Préstamo activo' => ucfirst($main['prestamo_activo'] ?? 'no'),
            'Modalidad de préstamo' => $main['modalidad_prestamo'] ?? 'N/A',
            'Monto del préstamo' => ($main['monto_prestamo'] ?? 0) ? '$'.$main['monto_prestamo'] : 'No aplica'
        ];
        echo renderDataSection("Proyecto San José en Casa", $proyecto);
        
        if(!empty($main['observaciones'])) {
            echo renderDataSection("Observaciones", ['Observaciones' => $main['observaciones']]);
        }
        
        if($vivienda) {
            $txt_paredes = ucfirst($vivienda['material_paredes'] ?? 'N/A');
            if(strtolower($vivienda['material_paredes'] ?? '') === 'otro' && !empty($vivienda['otro_material_paredes'])) {
                $txt_paredes .= ' (' . $vivienda['otro_material_paredes'] . ')';
            }
            
            $txt_pisos = ucfirst($vivienda['material_pisos'] ?? 'N/A');
            if(strtolower($vivienda['material_pisos'] ?? '') === 'otro' && !empty($vivienda['otro_material_pisos'])) {
                $txt_pisos .= ' (' . $vivienda['otro_material_pisos'] . ')';
            }

            $txt_techo = ucfirst($vivienda['material_techo'] ?? 'N/A');
            if(strtolower($vivienda['material_techo'] ?? '') === 'otro' && !empty($vivienda['otro_material_techo'])) {
                $txt_techo .= ' (' . $vivienda['otro_material_techo'] . ')';
            }

            $viv_data = [
                'Tipo de Vivienda' => $vivienda['tipo_vivienda'] ?? 'N/A',
                'Tenencia' => $vivienda['tenencia_vivienda'] ?? 'N/A',
                'Material Paredes' => $txt_paredes,
                'Material Pisos' => $txt_pisos,
                'Material Techo' => $txt_techo,
                'Número Habitaciones' => $vivienda['num_habitaciones'] ?? 'N/A',
                'Servicios' => str_replace(',', ', ', $vivienda['servicios'] ?? 'N/A'),
                'Condiciones Estructurales' => $vivienda['condiciones_estructurales'] ?? 'N/A',
                'Limpieza general' => ucfirst($vivienda['vivienda_limpieza'] ?? 'no'),
                'Requiere mejoras' => ucfirst($vivienda['requiere_mejoras'] ?? 'no')
            ];
            echo renderDataSection("Información de la visita social", $viv_data);
        ?>
        
            <!-- DETALLE DE ENSERES -->
            <div class="section-title-small">Detalle de Enseres y Equipamiento</div>
            <table class="enseres-table">
                <thead>
                    <tr>
                        <th style="width:60%">Enser / Equipamiento</th>
                        <th style="width:20%">Tiene</th>
                        <th style="width:20%">Estado / Tenencia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        $enseres_list = [
                            'cocina' => 'Cocina',
                            'nevera' => 'Nevera',
                            'freezer' => 'Freezer',
                            'lavadora' => 'Lavadora',
                            'licuadora' => 'Licuadora',
                            'microondas' => 'Microondas',
                            'radio' => 'Radio',
                            'tv' => 'Televisor',
                            'computadora' => 'Computadora',
                            'ventilador' => 'Ventilador',
                            'aire' => 'Aire Acondicionado',
                            'utensilios' => 'Utensilios de Cocina',
                            'cama_colchones' => 'Camas / Colchones',
                            'cama_colchonetas' => 'Colchonetas',
                            'comedor' => 'Comedor',
                            'sala' => 'Sala',
                            'gavetero' => 'Gavetero / Ropero',
                            'mesa_noche' => 'Mesas de Noche',
                            'porche' => 'Porche'
                        ];

                        foreach($enseres_list as $key => $label) {
                            $raw_val = $vivienda[$key] ?? $vivienda[$key.'_tiene'] ?? $vivienda['tiene_'.$key] ?? 'no';
                            $tiene = (normalize($raw_val) === 'si');
                            
                            $class_status = $tiene ? 'status-yes' : 'status-no';
                            $txt_tiene = $tiene ? 'Sí' : 'No';
                            
                            $detalle_extra = '';
                            if($tiene) {
                                $raw_estado = $vivienda[$key.'_estado'] ?? $vivienda['estado_'.$key] ?? '';
                                $raw_tenencia = $vivienda[$key.'_tenencia'] ?? $vivienda['tenencia_'.$key] ?? '';
                                
                                $txt_estado = (!empty($raw_estado) && normalize($raw_estado) === 'si') ? 'Buen estado' : 'Mal estado';
                                if(empty($raw_estado)) $txt_estado = '-';
                                
                                $txt_tenencia = !empty($raw_tenencia) ? ucfirst($raw_tenencia) : '-';
                                
                                $detalle_extra = "$txt_estado - $txt_tenencia";
                            } else {
                                $detalle_extra = '-';
                            }
                    ?>
                    <tr>
                        <td><?= $label ?></td>
                        <td class="<?= $class_status ?>"><?= $txt_tiene ?></td>
                        <td><?= $detalle_extra ?></td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>

        <?php } else { ?>
            <div class="section-title-small">Ficha de Vivienda</div>
            <p style="padding:10px; color:#777; border:1px solid #eee; background:#f9f9f9;">No se encontraron datos de vivienda para este encuestado en la tabla <b>formulario_vivienda</b>.</p>
        <?php } ?>

        <div class="pagebreak"></div>

    <!-- ================================================================= -->
    <!-- SECCIÓN 2: IBI DETALLADO -->
    <!-- ================================================================= -->
    <div class="section-title"><center>2. ÍNDICE DE BIENESTAR (IBI)</center></div>
    
    <div class="indice-resumen-box <?= $cls_idb_bg ?>">
        <div class="score-grande"><?= $idb_total ?>%</div>
        <p style="font-size:14px; font-weight:bold; margin:0;"><?= $clase_idb ?></p>
    </div>
    
    <!-- TABLA RESUMEN IBI -->
    <h4 style="margin-top:20px; border-bottom: 1px solid #ccc;">Resumen de Ponderaciones del IBI</h4>
    <?php echo renderIbiTable($ibi_dimensions); ?>
    
    <h4 style="margin-top:20px; border-bottom: 1px solid #ccc;">Desglose detallado de las ponderaciones por dimensiones</h4>

    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">1. Socioeconómica y Laboral (15%)</td>
                <td class="dimension-peso">Obtuvo: <?= $idb_se_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($idb_se_items) ?>
    </div>

    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">2. Composición e Ingreso Familiar (15%)</td>
                <td class="dimension-peso">Obtuvo: <?= $idb_comp_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($idb_comp_items) ?>
    </div>

    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">3. Salud y Bienestar (10%)</td>
                <td class="dimension-peso">Obtuvo: <?= $idb_salud_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($idb_salud_items) ?>
    </div>

    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">4. Vida Socioafectiva (10%)</td>
                <td class="dimension-peso">Obtuvo: <?= $idb_socio_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($idb_socio_items) ?>
    </div>

    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">5. Entorno y Participación Comunitaria (5%)</td>
                <td class="dimension-peso">Obtuvo: <?= $idb_ent_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($idb_ent_items) ?>
    </div>

    <?php if ($vivienda): ?>
    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">6. Habitabilidad y Vivienda (15%)</td>
                <td class="dimension-peso">Obtuvo: <?= $idb_viv_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($idb_viv_items) ?>
    </div>
    <?php endif; ?>

    <?php if ($vivienda): ?>
    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">7. Servicios Básicos (5%)</td>
                <td class="dimension-peso">Obtuvo: <?= $idb_serv_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($idb_serv_items) ?>
    </div>
    <?php endif; ?>

    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">8. Equipamiento y Enseres (10%)</td>
                <td class="dimension-peso">Obtuvo: <?= $idb_eq_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($idb_eq_items) ?>
    </div>

    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">9. Condiciones Estructurales y Mejoras (15%)</td>
                <td class="dimension-peso">Obtuvo: <?= $idb_est_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($idb_est_items) ?>
    </div>

    <div class="pagebreak"></div>

    <!-- ================================================================= -->
    <!-- SECCIÓN 3: IPD DETALLADO -->
    <!-- ================================================================= -->
    <div class="section-title"><center>3. ÍNDICE DE POTENCIAL DE DESARROLLO (IPD)</center></div>

    <div class="indice-resumen-box <?= $cls_ipd_bg ?>">
        <div class="score-grande" style="color: <?= ($ipd_total>=35?'white':'black') ?>;"><?= $ipd_total ?>%</div>
        <p style="font-size:14px; font-weight:bold; margin:0;"><?= $clase_ipd ?></p>
    </div>
    
    <!-- TABLA RESUMEN IPD -->
    <h4 style="margin-top:20px; border-bottom: 1px solid #ccc;">Resumen de Ponderaciones del IPD</h4>
    <?php echo renderIpdTable($ipd_dimensions); ?>

    <h4 style="margin-top:20px; border-bottom: 1px solid #ccc;">Desglose detallado de las ponderaciones por dimensiones</h4>

    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">1. Capital Educativo-Laboral (25%)</td>
                <td class="dimension-peso">Obtuvo: <?= $ipd_edu_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($ipd_edu_items) ?>
    </div>

    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">2. Capital Social (15%)</td>
                <td class="dimension-peso">Obtuvo: <?= $ipd_soc_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($ipd_soc_items) ?>
    </div>

    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">3. Capital Ético-Espiritual (20%)</td>
                <td class="dimension-peso">Obtuvo: <?= $ipd_etico_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($ipd_etico_items) ?>
    </div>

    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">4. Capital Económico Emergente (15%)</td>
                <td class="dimension-peso">Obtuvo: <?= $ipd_eco_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($ipd_eco_items) ?>
    </div>

    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">5. Capital Emocional (15%)</td>
                <td class="dimension-peso">Obtuvo: <?= $ipd_emo_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($ipd_emo_items) ?>
    </div>

    <div class="dimension-block">
        <table class="dimension-header-table">
            <tr>
                <td class="dimension-title">6. Capital Ciudadano (10%)</td>
                <td class="dimension-peso">Obtuvo: <?= $ipd_ciu_aporta ?>%</td>
            </tr>
        </table>
        <?= renderDetailTable($ipd_ciu_items) ?>
    </div>

    <div class="pagebreak"></div>

    <!-- ================================================================= -->
    <!-- RESULTADO FINAL INTEGRAL -->
    <!-- ================================================================= -->
    <div class="section-title"><center>4. RESULTADO FINAL</center></div>
    
    <div style="page-break-inside: avoid;">
        <table class="data-table-clean" style="font-size: 12px; text-align:center; border: 2px solid var(--verde-medio); table-layout: fixed;">
            <thead>
                <tr style="background-color: var(--verde-fondo); font-weight: bold; font-size: 13px;">
                    <th style="width: 25%;">Hogar de</th>
                    <th style="width: 25%;">IBI Obtenido</th>
                    <th style="width: 25%;">IPD Obtenido</th>
                    <th style="width: 25%;">Zona de desarrollo</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="text-align: left; vertical-align: middle;"><?= htmlspecialchars($main['nombre_completo'] ?? 'N/A') ?></td>
                    <td style="vertical-align: middle;">
                        <?= $idb_total ?>%<br>
                        <small><?= $clase_idb ?></small>
                    </td>
                    <td style="vertical-align: middle;">
                        <?= $ipd_total ?>%<br>
                        <small><?= $clase_ipd ?></small>
                    </td>
                    <td style="vertical-align: middle; font-weight: bold; background-color: var(--verde-muy-claro);"><?= $zona ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <br><div style="text-align: center; font-size: 9px; color: #777; margin-top:50px; border-top:1px solid #ccc; padding-top:10px;">Generado automáticamente por el sistema de gestión del Proyecto San José en Casa</div>
</div>
</body>
</html>
<?php
 $html = ob_get_clean();

 $dompdf->loadHtml($html);
 $dompdf->setPaper('A4', 'portrait');
 $dompdf->render();
 $dompdf->stream("Reporte_Integral_Detallado_{$id}.pdf", ["Attachment" => true]);

 $conn->close();
?>