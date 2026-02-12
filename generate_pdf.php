<?php
// Incluir el autoloader de Composer
require_once 'dompdf/vendor/autoload.php';

// Referenciar el namespace de Dompdf
use Dompdf\Dompdf;
use Dompdf\Options;

// Opciones para DomPDF (opcional, pero recomendado para mejor calidad)
 $options = new Options();
 $options->set('defaultFont', 'Arial');
 $options->set('isRemoteEnabled', true); // Permite cargar imágenes desde URLs si fuera necesario
 $dompdf = new Dompdf($options);

// --- ESTILOS CSS PARA EL PDF ---
// Extraídos de tu formulario HTML para mantener la coherencia visual
 $styles = '
    <style>
        /* Colores en tonalidades de verde */
        :root {
            --verde-oscuro: #1e5e3e;
            --verde-medio: #2d8659;
            --verde-claro: #4caf50;
            --verde-muy-claro: #e8f5e9;
            --verde-fondo: #f1f8e9;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            font-size: 12px;
            color: #333;
            background-color: #fff;
            margin: 0;
            padding: 0;
        }

        .container {
            width: 100%;
            max-width: 100%;
            margin: 0;
            padding: 20px;
        }

        .header {
            background: #2d8659;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: bold;
        }

        .header p {
            margin: 5px 0 0 0;
            font-size: 16px;
        }

        .section-title {
            background-color: var(--verde-medio);
            color: white;
            padding: 10px 15px;
            font-size: 18px;
            font-weight: bold;
            margin-top: 25px;
            margin-bottom: 15px;
            border-radius: 5px;
            border-left: 5px solid var(--verde-oscuro);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .data-table th {
            background-color: var(--verde-fondo);
            color: var(--verde-oscuro);
            font-weight: bold;
            text-align: left;
            padding: 12px;
            border-bottom: 2px solid var(--verde-medio);
        }

        .data-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #ddd;
            vertical-align: top;
        }

        .data-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .data-table tr:last-child td {
            border-bottom: none;
        }
        
        .label {
            font-weight: bold;
            color: var(--verde-oscuro);
            width: 30%;
        }

        .familiar-block {
            margin-bottom: 15px;
            padding: 15px;
            border: 1px solid var(--verde-claro);
            border-radius: 5px;
            background-color: var(--verde-muy-claro);
        }

        .familiar-title {
            font-weight: bold;
            color: var(--verde-oscuro);
            margin-bottom: 10px;
            font-size: 14px;
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 10px;
            color: #777;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
    </style>
';

// --- CONTENIDO HTML DEL PDF ---
// Obtenemos los datos del formulario mediante $_POST
// Usamos htmlspecialchars para prevenir inyección de código HTML
 $nombreCompleto = htmlspecialchars($_POST['nombre_completo'] ?? '');
 $cedula = htmlspecialchars($_POST['cedula'] ?? '');
 $fechaGeneracion = date('d/m/Y H:i:s');

// Iniciamos la construcción del HTML
 $html = $styles;
 $html .= '
<body>
    <div class="container">
        <div class="header">
            <h1>PROYECTO SAN JOSÉ EN CASA</h1>
            <p>Información del encuestado</p>
        </div>
';

// Sección 1: Datos Personales
 $html .= '
    <div class="section-title">
        <i class="fas fa-user"></i> Datos Personales
    </div>
    <table class="data-table">
        <tr>
            <td class="label">Nombre Completo:</td>
            <td>' . $nombreCompleto . '</td>
        </tr>
        <tr>
            <td class="label">Cédula de Identidad:</td>
            <td>' . htmlspecialchars($_POST['cedula'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Género:</td>
            <td>' . htmlspecialchars($_POST['genero'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Edad:</td>
            <td>' . htmlspecialchars($_POST['edad'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Estado Civil:</td>
            <td>' . htmlspecialchars($_POST['estado-civil'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Teléfono:</td>
            <td>' . htmlspecialchars($_POST['telefono'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Dirección:</td>
            <td>' . htmlspecialchars($_POST['municipio'] ?? '') . ', ' . htmlspecialchars($_POST['comunidad'] ?? '') . ', ' . htmlspecialchars($_POST['sector'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Redes Sociales:</td>
            <td>' . (isset($_POST['redes-sociales']) ? htmlspecialchars(implode(', ', $_POST['redes-sociales'])) : 'Ninguna') . '</td>
        </tr>
    </table>
';

// Sección 2: Datos Laborales
 $html .= '
    <div class="section-title">
        <i class="fas fa-briefcase"></i> Datos Laborales
    </div>
    <table class="data-table">
        <tr>
            <td class="label">Cargo:</td>
            <td>' . htmlspecialchars($_POST['cargo'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Fecha de Ingreso:</td>
            <td>' . htmlspecialchars($_POST['fecha-ingreso'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Tipo de Contrato:</td>
            <td>' . htmlspecialchars($_POST['tipo-contrato'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Unidad Organizativa:</td>
            <td>' . htmlspecialchars($_POST['unidad-organizativa'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Jornada Laboral:</td>
            <td>' . htmlspecialchars($_POST['jornada-laboral'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Salario:</td>
            <td>' . htmlspecialchars($_POST['salario'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Periodicidad de Pago:</td>
            <td>' . htmlspecialchars($_POST['periodicidad-pago'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Condiciones Especiales:</td>
            <td>' . (isset($_POST['condiciones-especiales']) ? htmlspecialchars(implode(', ', $_POST['condiciones-especiales'])) : 'Ninguna') . '</td>
        </tr>
    </table>
';

// Sección 3: Composición Familiar (con dinámica para los familiares)
 $html .= '
    <div class="section-title">
        <i class="fas fa-home"></i> Composición Familiar
    </div>
    <table class="data-table">
        <tr>
            <td class="label">Cantidad de Personas en el Hogar:</td>
            <td>' . htmlspecialchars($_POST['cantidad-personas'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Personas que Aportan Económicamente:</td>
            <td>' . htmlspecialchars($_POST['cantidad-aportan'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Ocupación de Quienes Aportan:</td>
            <td>' . htmlspecialchars($_POST['ocupacion-aportan'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Ingreso Mensual Familiar:</td>
            <td>' . htmlspecialchars($_POST['ingreso-mensual-familiar'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Necesidad más Inmediata:</td>
            <td>' . htmlspecialchars($_POST['necesidad-mas-inmediata'] ?? '') . '</td>
        </tr>
    </table>
';

// Bloque dinámico para los familiares
 $cantidadPersonas = isset($_POST['cantidad-personas']) ? (int)$_POST['cantidad-personas'] : 0;
if ($cantidadPersonas > 0) {
    $html .= '<div style="margin-top: 20px; page-break-inside: avoid;">'; // Evita que se corte un familiar entre páginas
    $html .= '<h4 style="color: var(--verde-oscuro); border-bottom: 1px solid var(--verde-medio); padding-bottom: 5px;">Detalle de Familiares</h4>';
    
    for ($i = 1; $i <= $cantidadPersonas; $i++) {
        $html .= '
            <div class="familiar-block">
                <div class="familiar-title">Familiar ' . $i . '</div>
                <table class="data-table" style="margin-bottom: 0;">
                    <tr>
                        <td class="label">Nombre:</td>
                        <td>' . htmlspecialchars($_POST["nombre_familiar_$i"] ?? '') . '</td>
                    </tr>
                    <tr>
                        <td class="label">Parentesco:</td>
                        <td>' . htmlspecialchars($_POST["parentesco_familiar_$i"] ?? '') . '</td>
                    </tr>
                    <tr>
                        <td class="label">Edad:</td>
                        <td>' . htmlspecialchars($_POST["edad_familiar_$i"] ?? '') . '</td>
                    </tr>
                    <tr>
                        <td class="label">Escolaridad:</td>
                        <td>' . htmlspecialchars($_POST["escolaridad_familiar_$i"] ?? '') . '</td>
                    </tr>
                    <tr>
                        <td class="label">Ocupación:</td>
                        <td>' . htmlspecialchars($_POST["ocupacion_familiar_$i"] ?? '') . '</td>
                    </tr>
                    <tr>
                        <td class="label">Depende de Usted:</td>
                        <td>' . htmlspecialchars($_POST["depende_familiar_$i"] ?? '') . '</td>
                    </tr>';
                    if (isset($_POST["depende_familiar_$i"]) && $_POST["depende_familiar_$i"] === 'si') {
                        $html .= '
                        <tr>
                            <td class="label">Tipo de Dependencia:</td>
                            <td>' . htmlspecialchars($_POST["tipo_dependencia_$i"] ?? '') . '</td>
                        </tr>';
                    }
        $html .= '
                </table>
            </div>';
    }
    $html .= '</div>';
}

// Sección 4: Salud
 $html .= '
    <div class="section-title">
        <i class="fas fa-heartbeat"></i> Salud
    </div>
    <table class="data-table">
        <tr>
            <td class="label">Estado General de Salud:</td>
            <td>' . htmlspecialchars($_POST['estado-salud'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Padece Enfermedad Crónica:</td>
            <td>' . htmlspecialchars($_POST['enfermedad-cronica'] ?? '') . '</td>
        </tr>';
        if (isset($_POST['enfermedad-cronica']) && $_POST['enfermedad-cronica'] === 'si') {
            $html .= '
            <tr>
                <td class="label">Descripción de la Enfermedad:</td>
                <td>' . htmlspecialchars($_POST['descripcion-enfermedad'] ?? '') . '</td>
            </tr>';
        }
        $html .= '
        <tr>
            <td class="label">Acceso a Servicios de Salud:</td>
            <td>' . htmlspecialchars($_POST['acceso-salud'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Posee alguna Discapacidad:</td>
            <td>' . htmlspecialchars($_POST['discapacidad'] ?? '') . '</td>
        </tr>';
        if (isset($_POST['discapacidad']) && $_POST['discapacidad'] === 'si') {
            $html .= '
            <tr>
                <td class="label">Descripción de la Discapacidad:</td>
                <td>' . htmlspecialchars($_POST['descripcion-discapacidad'] ?? '') . '</td>
            </tr>';
        }
        $html .= '
        <tr>
            <td class="label">Antecedentes Médicos Familiares:</td>
            <td>' . (isset($_POST['antecedentes-medicos']) ? htmlspecialchars(implode(', ', $_POST['antecedentes-medicos'])) : 'Ninguno') . '</td>
        </tr>
        <tr>
            <td class="label">Otro Antecedente:</td>
            <td>' . htmlspecialchars($_POST['especificar-antecedente'] ?? 'N/A') . '</td>
        </tr>
    </table>
';

// Sección 5: Vida Socioafectiva
 $html .= '
    <div class="section-title">
        <i class="fas fa-smile"></i> Vida Socioafectiva
    </div>
    <table class="data-table">
        <tr>
            <td class="label">Pasatiempos e Intereses:</td>
            <td>' . htmlspecialchars($_POST['pasatiempos'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Situaciones que le Hacen Feliz:</td>
            <td>' . htmlspecialchars($_POST['situaciones-feliz'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Situaciones que le Hacen Sentir Triste:</td>
            <td>' . htmlspecialchars($_POST['situaciones-triste'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Cómo Resuelve Problemas:</td>
            <td>' . htmlspecialchars($_POST['resolver-problemas'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Tiene Pareja:</td>
            <td>' . htmlspecialchars($_POST['tiene-pareja'] ?? '') . '</td>
        </tr>';
        if (isset($_POST['tiene-pareja']) && $_POST['tiene-pareja'] === 'si') {
            $html .= '
            <tr>
                <td class="label">Relación con Pareja:</td>
                <td>' . htmlspecialchars($_POST['relacion-pareja'] ?? '') . '</td>
            </tr>';
        }
        $html .= '
        <tr>
            <td class="label">Tiene Hijos:</td>
            <td>' . htmlspecialchars($_POST['tiene-hijos'] ?? '') . '</td>
        </tr>';
        if (isset($_POST['tiene-hijos']) && $_POST['tiene-hijos'] === 'si') {
            $html .= '
            <tr>
                <td class="label">Cantidad de Hijos:</td>
                <td>' . htmlspecialchars($_POST['cantidad-hijos'] ?? '') . '</td>
            </tr>
            <tr>
                <td class="label">Relación con Hijos:</td>
                <td>' . htmlspecialchars($_POST['relacion-hijos'] ?? '') . '</td>
            </tr>';
        }
        $html .= '
        <tr>
            <td class="label">Relación con el Resto de la Familia:</td>
            <td>' . htmlspecialchars($_POST['relacion-familia'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Relación con Compañeros y Vecinos:</td>
            <td>' . htmlspecialchars($_POST['relacion-companeros'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Sueños:</td>
            <td>' . htmlspecialchars($_POST['suenos'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Visión de Futuro:</td>
            <td>' . htmlspecialchars($_POST['futuro'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Actividades en las que Participa:</td>
            <td>' . (isset($_POST['actividades']) ? htmlspecialchars(implode(', ', $_POST['actividades'])) : 'Ninguna') . '</td>
        </tr>
    </table>
';

// Sección 6: Entorno Comunitario
 $html .= '
    <div class="section-title">
        <i class="fas fa-users"></i> Entorno Comunitario
    </div>
    <table class="data-table">
        <tr>
            <td class="label">Centro de Salud Cercano:</td>
            <td>' . htmlspecialchars($_POST['centro-salud'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Escuela Cercana:</td>
            <td>' . htmlspecialchars($_POST['escuela'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Cooperativa Agrícola Cercana:</td>
            <td>' . htmlspecialchars($_POST['cooperativa'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Consejo Comunal u Organización Vecinal:</td>
            <td>' . htmlspecialchars($_POST['consejo-comunal'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">ONG o Fundaciones Cercanas:</td>
            <td>' . htmlspecialchars($_POST['ong'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Familia Participa en Actividades Comunitarias:</td>
            <td>' . htmlspecialchars($_POST['familia-participa'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Algún Miembro Pertenece a Organizaciones Locales:</td>
            <td>' . htmlspecialchars($_POST['miembro-pertenece'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">¿A cuál pertenece?</td>
            <td>' . htmlspecialchars($_POST['cual-pertenece'] ?? 'N/A') . '</td>
        </tr>
        <tr>
            <td class="label">Nivel de Integración Comunitaria:</td>
            <td>' . htmlspecialchars($_POST['nivel-integracion'] ?? '') . '</td>
        </tr>
    </table>
';

// Sección 7: Proyecto San José en Casa
 $html .= '
    <div class="section-title">
        <i class="fas fa-hand-holding-usd"></i> Proyecto San José en Casa
    </div>
    <table class="data-table">
        <tr>
            <td class="label">Inversión de Apoyo (si lo recibiera):</td>
            <td>' . htmlspecialchars($_POST['prestamo-inversion'] ?? '') . '</td>
        </tr>';
        if (isset($_POST['prestamo-inversion']) && $_POST['prestamo-inversion'] === 'Adquisicion-terreno') {
            $html .= '
            <tr>
                <td class="label">Posibilidades de Terrenos:</td>
                <td>' . htmlspecialchars($_POST['posibilidades-terrenos'] ?? 'N/A') . '</td>
            </tr>';
        }
        if (isset($_POST['prestamo-inversion']) && $_POST['prestamo-inversion'] === 'Vivienda') {
            $html .= '
            <tr>
                <td class="label">Necesidad de Vivienda:</td>
                <td>' . htmlspecialchars($_POST['necesidades-vivienda-select'] ?? 'N/A') . '</td>
            </tr>';
            if (isset($_POST['necesidades-vivienda-select'])) {
                if ($_POST['necesidades-vivienda-select'] === 'compra-vivienda') {
                    $html .= '<tr><td class="label">Posibilidades de Compra:</td><td>' . htmlspecialchars($_POST['compra-vivienda-posibilidades'] ?? 'N/A') . '</td></tr>';
                } elseif ($_POST['necesidades-vivienda-select'] === 'reparacion-vivienda') {
                    $html .= '<tr><td class="label">Reparaciones Prioritarias:</td><td>' . htmlspecialchars($_POST['reparacion-vivienda-prioritarias'] ?? 'N/A') . '</td></tr>';
                } elseif ($_POST['necesidades-vivienda-select'] === 'ampliacion-vivienda') {
                    $html .= '<tr><td class="label">Áreas para Ampliación:</td><td>' . htmlspecialchars($_POST['ampliacion-vivienda-areas'] ?? 'N/A') . '</td></tr>';
                }
            }
        }
        $html .= '
        <tr>
            <td class="label">¿Posee algún Préstamo Activo?</td>
            <td>' . htmlspecialchars($_POST['prestamo-activo'] ?? '') . '</td>
        </tr>';
        if (isset($_POST['prestamo-activo']) && $_POST['prestamo-activo'] === 'si') {
            $html .= '
            <tr>
                <td class="label">Modalidad de Préstamo:</td>
                <td>' . htmlspecialchars($_POST['modalidad-prestamo'] ?? '') . '</td>
            </tr>
            <tr>
                <td class="label">Monto del Préstamo:</td>
                <td>' . htmlspecialchars($_POST['monto-prestamo'] ?? '') . '</td>
            </tr>';
        }
        $html .= '
    </table>
';

// Sección 8: Observaciones Finales
 $html .= '
    <div class="section-title">
        <i class="fas fa-comment"></i> Observaciones Finales
    </div>
    <table class="data-table">
        <tr>
            <td class="label">Observaciones:</td>
            <td>' . nl2br(htmlspecialchars($_POST['observaciones'] ?? 'Ninguna')) . '</td>
        </tr>
    </table>
';

// Footer del PDF
 $html .= '
    <div class="footer">
        <p>Este documento fue generado automáticamente el ' . $fechaGeneracion . ' para el Proyecto San José en Casa.</p>
        <p>&copy; ' . date('Y') . ' Fundación San José. Todos los derechos reservados. JG - Desing</p>
    </div>
</div>
</body>
';

// Cargar el contenido HTML en Dompdf
 $dompdf->loadHtml($html);

// (Opcional) Configurar el tamaño y la orientación del papel
 $dompdf->setPaper('A4', 'portrait');

// Renderizar el HTML como PDF
 $dompdf->render();

// Enviar el PDF al navegador para su descarga
 $dompdf->stream("perfil_colaborador_san_jose_en_casa.pdf", ["Attachment" => true]);

?>