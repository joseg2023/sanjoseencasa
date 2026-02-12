<?php
  session_start();
  header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
  header("Pragma: no-cache");
  header("Expires: 0");

  if (empty($_SESSION['active'])) {
      header('location: login.php');
      exit;
  }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - Proyecto San José en Casa</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* Colores en tonalidades de verde (heredados del formulario) */
        :root {
            --verde-oscuro: #1e5e3e;
            --verde-medio: #2d8659;
            --verde-claro: #4caf50;
            --verde-muy-claro: #e8f5e9;
            --verde-fondo: #f1f8e9;
        }
        
        body {
            background-color: var(--verde-fondo);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        /* Estilos para las estadísticas de progreso */
        #estadisticas-progreso {
            display: flex;
            flex-direction: column;
            height: 100%; /* Hace que el contenedor ocupe toda la altura de la tarjeta */
            margin: 0;   /* Elimina márgenes para aprovechar el espacio */
        }

        .estadistica-item {
            display: flex;
            align-items: center;
            padding: 15px; /* Padding generoso para una mejor apariencia */
            border-bottom: 1px solid #dee2e6; /* Línea divisoria más visible y clara */
            flex-grow: 1; /* Distribuye el espacio verticalmente de manera uniforme */
        }

        .estadistica-item:last-child {
            border-bottom: none; /* Quita la línea del último elemento */
        }

        .estadistica-label {
            font-weight: 500;
            color: #495057; /* Un color de texto suave */
            font-size: 0.95rem;
        }

        .estadistica-valor {
            font-weight: bold;
            font-size: 0.9rem;
            padding: 6px 12px; /* Ajuste del padding del badge */
            border-radius: 20px;
        }
        
        /* Estilos para el sidebar */
        .sidebar {
            height: 100vh;
            width: 250px;
            position: fixed;
            top: 0;
            left: 0;
            background-color: var(--verde-oscuro);
            padding-top: 20px;
            z-index: 1000;
            transition: all 0.3s;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
        }
        
        .sidebar-header {
            text-align: center;
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-header h3 {
            color: white;
            margin: 0;
            font-size: 1.2rem;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            padding: 0;
        }
        
        .sidebar-menu a {
            display: block;
            padding: 15px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .sidebar-menu i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        /* Botón para toggle del sidebar en móviles - ahora en esquina inferior derecha */
        .sidebar-toggle {
            display: none;
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1001;
            background-color: var(--verde-oscuro);
            color: white;
            border: none;
            border-radius: 50%;
            width: 56px;
            height: 56px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            transition: all 0.3s ease;
            font-size: 1.2rem;
        }
        
        .sidebar-toggle:hover {
            background-color: var(--verde-medio);
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(0,0,0,0.4);
        }
        
        .sidebar-toggle.active {
            background-color: var(--verde-medio);
            transform: rotate(90deg);
        }
        
        /* Overlay para cerrar sidebar en móviles */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 999;
        }
        
        /* Contenido principal */
        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s;
            min-height: 100vh;
        }
        
        .header-container {
            background: linear-gradient(135deg, var(--verde-oscuro), var(--verde-medio));
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        .card {
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            border: none;
            border-radius: 8px;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--verde-medio), var(--verde-claro));
            color: white;
            font-weight: bold;
            border-radius: 8px 8px 0 0 !important;
            padding: 15px;
        }
        
        /* Estilos para la tabla */
        .table-container {
            background-color: white;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        .table thead th {
            background-color: var(--verde-muy-claro);
            color: var(--verde-oscuro);
            border-bottom: 2px solid var(--verde-medio);
            font-size: 0.85rem;
            white-space: nowrap;
        }
        
        .table td {
            font-size: 0.9rem;
            vertical-align: middle;
        }

        /* Añade esto junto a los otros estilos de botones */
        .btn-view {
            background-color: #0d6efd; /* Un color azul */
            border-color: #0d6efd;
            color: white;
            margin-right: 5px;
        }

        .btn-view:hover {
            background-color: #0b5ed7;
            border-color: #0a58ca;
            color: white;
        }
        
        .btn-pdf {
            background-color: var(--verde-claro);
            border-color: var(--verde-claro);
            color: white;
            margin-right: 5px;
        }
        
        .btn-pdf:hover {
            background-color: var(--verde-medio);
            border-color: var(--verde-medio);
            color: white;
        }
        
        .btn-delete {
            background-color: #dc3545;
            border-color: #dc3545;
            color: white;
        }
        
        .btn-delete:hover {
            background-color: #c82333;
            border-color: #c82333;
            color: white;
        }

        
        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .sidebar-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .sidebar-overlay.active {
                display: block;
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px 15px 80px 15px; /* Padding inferior extra para el botón flotante */
            }
            
            .sidebar.active ~ .main-content {
                margin-left: 0;
            }
            
            .header-container h1 {
                font-size: 1.5rem;
            }
            
            .table-container {
                padding: 10px;
            }
            
            .btn-pdf, .btn-delete {
                padding: 8px 10px;
                font-size: 0.8rem;
            }
            
            .card-body {
                padding: 15px;
            }
            
            .display-4 {
                font-size: 2rem;
            }
        }

        /* --- ESTILOS PARA SECCIONES DE EDICIÓN --- */
        .edit-page {
            display: none; /* Oculto por defecto */
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .edit-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--verde-claro);
        }

        .nav-tabs .nav-link {
            color: var(--verde-oscuro);
            font-weight: 500;
        }

        .nav-tabs .nav-link.active {
            color: white;
            background-color: var(--verde-medio);
            border-color: var(--verde-medio) var(--verde-medio) white;
        }

        .nav-tabs .nav-link:hover:not(.active) {
            color: var(--verde-medio);
            border-color: var(--verde-medio);
        }

        /* Ajuste para los checkboxes en modo edición */
        .edit-checkbox-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 15px;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }

        /* Tarjetas para familiares en edición */
        .familiar-edit-card {
            background-color: white;
            border: 1px solid var(--verde-medio);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            position: relative;
        }

        .remove-familiar-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            color: #dc3545;
            cursor: pointer;
            font-size: 1.2rem;
        }

        /* Estilos para enseres en modo edición */
        .enseres-edit-row {
            border-bottom: 1px solid #eee;
            padding: 10px 0;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .enseres-edit-row:last-child {
            border-bottom: none;
        }

        .enseres-label {
            font-weight: bold;
            width: 150px;
            color: var(--verde-oscuro);
        }
        
        @media (max-width: 576px) {
            .header-container {
                padding: 15px;
            }
            
            .header-container h1 {
                font-size: 1.3rem;
            }
            
            .header-container p {
                font-size: 0.9rem;
            }
            
            .card-header {
                padding: 10px 15px;
                font-size: 0.95rem;
            }
            
            .table thead th {
                font-size: 0.75rem;
            }
            
            .table td {
                font-size: 0.8rem;
            }
            
            .btn-pdf, .btn-delete {
                padding: 6px 8px;
                font-size: 0.75rem;
            }
            
            .display-4 {
                font-size: 1.5rem;
            }
            
            .card-body {
                padding: 10px;
            }
            
            .sidebar-toggle {
                bottom: 15px;
                right: 15px;
                width: 50px;
                height: 50px;
                font-size: 1.1rem;
            }
        }
        
        /* Animación de pulso para el botón flotante */
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(46, 134, 89, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(46, 134, 89, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(46, 134, 89, 0);
            }
        }
        
        .sidebar-toggle:not(.active) {
            animation: pulse 2s infinite;
        }

        /* Estilos para las tablas dentro de la modal */
        #modal-body-content .table {
            margin-bottom: 2rem;
        }

        #modal-body-content .table th {
            background-color: var(--verde-medio);
            color: white;
            font-size: 1rem;
            border: none;
        }

        #modal-body-content .table td:first-child {
            font-weight: bold;
            width: 35%; /* Asigna un ancho fijo a la columna de etiquetas */
            background-color: var(--verde-muy-claro);
        }

        #modal-body-content .card {
            margin-bottom: 1rem;
        }

        #modal-body-content .card-header {
            background-color: var(--verde-oscuro);
            color: white;
            font-weight: bold;
        }

        /* Estilos para tarjetas de gráficos con altura uniforme */
        /* --- ESTILOS PARA EL MÓDULO DE TENDENCIAS --- */

        /* Hace que las columnas dentro de una fila tengan la misma altura */
        .trends-section .row {
            display: flex;
            flex-wrap: wrap;
        }

        /* Hace que las tarjetas dentro de cada columna ocupen todo el alto disponible */
        .trends-section .col-md-4,
        .trends-section .col-md-6,
        .trends-section .col-md-12 {
            display: flex; /* Convierte la columna en un contenedor flex */
            margin-bottom: 1.5rem; /* Espacio entre filas de tarjetas */
        }

        /* Estilos para la tarjeta en sí */
        .trends-card {
            width: 100%; /* ¡Clave! Ocupa todo el ancho de la columna */
            display: flex;
            flex-direction: column; /* Apila el header, body y footer verticalmente */
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transition: transform 0.2s ease-in-out;
        }

        .trends-card:hover {
            transform: translateY(-5px);
        }

        /* Hace que el cuerpo de la tarjeta crezca para llenar el espacio disponible */
        .trends-card .card-body {
            flex-grow: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 1.25rem;
        }

        /* Asegura que el canvas se adapte al tamaño de su contenedor */
        .trends-card canvas {
            max-width: 100%;
            max-height: 900px; /* Altura máxima para el gráfico */
        }

        /* Ajustes para dispositivos móviles */
        @media (max-width: 768px) {
            .trends-section .col-md-4,
            .trends-section .col-md-6,
            .trends-section .col-md-12 {
                flex-basis: 100%; /* Ocupa el 100% del ancho en una columna */
                max-width: 100%;
            }
            
            .trends-card canvas {
                max-height: 200px; /* Reduce la altura del gráfico en móviles */
            }
        }

        @media (max-width: 576px) {
            .trends-card .card-header {
                padding: 0.5rem 0.75rem;
                font-size: 0.9rem;
            }
            
            .trends-card .card-body {
                padding: 1rem;
            }
            
            .trends-card canvas {
                max-height: 180px;
            }
        }
        /* Agrega esto dentro de tu etiqueta <style> */

        /* Estilos específicos para la Zona de Desarrollo */
        .badge-superacion {
            background-color: #198754; /* Verde Éxito */
            color: white;
        }

        .badge-atencion {
            background-color: #dc3545; /* Rojo Peligro */
            color: white;
        }

        .badge-aliados {
            background-color: #0d6efd; /* Azul Primario */
            color: white;
        }

        .badge-estancamiento {
            background-color: #ffc107; /* Amarillo Alerta */
            color: #000;
        }
        .badge-estabilidad {
            background-color: #6f42c1; /* Color Púrpura */
            color: white;
        }
        /* Centrar todo el contenido de la tabla */
        .table td, .table th {
            text-align: center !important;
            vertical-align: middle !important;
        }

        /* Opcional: Si quieres que la dirección se vea mejor alineada a la izquierda 
           a pesar de ser columna corta, quita el !important de arriba para td o usa esto: */
        .table td:nth-child(4) { 
            text-align: left !important; 
            padding-left: 10px;
        }

        /* Ajustes para el badge de Falta Visita */
        .text-falta-visita {
            font-size: 0.85rem;
            color: #6c757d;
            background-color: #e9ecef;
            padding: 5px 10px;
            border-radius: 4px;
            display: inline-block;
            border: 1px solid #dee2e6;
        }

        /* --- ESTILOS PARA LA TABLA DE ESTADÍSTICAS DE PROGRESO --- */

/* Contenedor para que la tabla ocupe todo el alto disponible y haga scroll si es necesario */
.stats-table-container {
    height: 100%; 
    width: 100%;
    overflow-y: auto; /* Scroll interno si la tabla es muy larga */
    background-color: #fff;
    border-radius: 4px; /* Bordes suaves internos */
}

/* La tabla en sí */
.stats-table {
    margin-bottom: 0 !important; /* Elimina espacio extra al final */
    font-size: 0.9rem;
}

/* Cabecera fija y con el estilo de verde del proyecto */
.stats-table thead {
    position: sticky; /* Mágico: la cabecera se queda arriba al hacer scroll */
    top: 0;
    z-index: 10;
    background: var(--verde-medio);
}

.stats-table thead th {
    color: white;
    border: none;
    padding: 12px;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.8rem;
    letter-spacing: 0.5px;
}

/* Filas de la tabla */
.stats-table tbody tr {
    border-bottom: 1px solid #f0f0f0;
    transition: background-color 0.2s;
}

.stats-table tbody tr:hover {
    background-color: var(--verde-muy-claro); /* Sutil cambio al pasar mouse */
}

.stats-table tbody td {
    padding: 10px;
    vertical-align: middle;
    border: none;
}

/* Ajuste para la primera columna (Texto) */
.stats-table tbody td:first-child {
    text-align: left;
    font-weight: 500;
    color: #444;
}

/* Estilos para los widgets de estadísticas */
.widget-statistic {
    border-radius: 15px;
    padding: 20px;
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    height: 100%;
    display: flex;
    flex-direction: column;
}

.widget-statistic:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.widget-statistic::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 100px;
    height: 100px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    transform: translate(30px, -30px);
}

.widget-icon {
    font-size: 2.5rem;
    opacity: 0.9;
    margin-bottom: 15px;
}

.widget-content {
    flex-grow: 1;
    z-index: 1;
}

.widget-title {
    font-size: 0.9rem;
    font-weight: 600;
    margin-bottom: 10px;
    opacity: 0.9;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.widget-number {
    font-size: 2.5rem;
    font-weight: 700;
    line-height: 1;
    margin-bottom: 5px;
}

.widget-description {
    font-size: 0.85rem;
    opacity: 0.8;
    margin-bottom: 15px;
}

.widget-progress {
    margin-top: auto;
}

.widget-progress .progress {
    height: 6px;
    background-color: rgba(255, 255, 255, 0.2);
    border-radius: 3px;
}

.widget-progress .progress-bar {
    transition: width 1s ease-in-out;
    border-radius: 3px;
}

/* Colores específicos para cada widget */
.widget-statistic.bg-primary {
    background: linear-gradient(135deg, #007bff, #0056b3) !important;
}

.widget-statistic.bg-info {
    background: linear-gradient(135deg, #17a2b8, #117a8b) !important;
}

.widget-statistic.bg-success {
    background: linear-gradient(135deg, #28a745, #1e7e34) !important;
}

.widget-statistic.bg-warning {
    background: linear-gradient(135deg, #ffc107, #d39e00) !important;
}

.widget-statistic.bg-danger {
    background: linear-gradient(135deg, #dc3545, #bd2130) !important;
}

.widget-statistic.bg-dark {
    background: linear-gradient(135deg, #343a40, #1d2124) !important;
}

/* Animación para los números */
@keyframes countUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.widget-number {
    animation: countUp 0.5s ease-out;
}

/* Responsive para widgets */
@media (max-width: 768px) {
    .widget-statistic {
        margin-bottom: 15px;
    }
    
    .widget-icon {
        font-size: 2rem;
    }
    
    .widget-number {
        font-size: 2rem;
    }
    
    .widget-title {
        font-size: 0.8rem;
    }
}

@media (max-width: 576px) {
    .widget-statistic {
        padding: 15px;
    }
    
    .widget-icon {
        font-size: 1.8rem;
        margin-bottom: 10px;
    }
    
    .widget-number {
        font-size: 1.8rem;
    }
    
    .widget-description {
        font-size: 0.8rem;
    }
}

/* Estilos para el mini resumen */
.alert-light {
    border-radius: 10px;
}

.alert-light strong {
    font-size: 1.1rem;
}

.alert-light small {
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3><i class="fas fa-leaf me-2"></i> San José en Casa</h3>
        </div>
        <ul class="sidebar-menu">
            <li>
                <a href="#" class="active" data-page="dashboard">
                    <i class="fas fa-tachometer-alt"></i> Inicio
                </a>
            </li>
            <li>
                <a href="#" data-page="register">
                    <i class="fas fa-user-plus"></i> Registrar
                </a>
            </li>
            <li>
                <a href="#" data-page="trends">
                    <i class="fas fa-chart-line"></i> Indicadores
                </a>
            </li>
            <li>
                <a href="#" data-page="reports">
                    <i class="fas fa-chart-bar"></i> Filtros
                </a>
            </li>
            <hr>
            <li>
                <a href="salir.php">
                    <i class="fas fa-sign-in-alt"></i> Cerrar Sesión
                </a>
            </li>
        </ul>
    </div>
    
    <!-- Overlay para cerrar sidebar en móviles -->
    <div class="sidebar-overlay" id="sidebar-overlay"></div>
    
    <!-- Botón para toggle del sidebar en móviles - ahora en esquina inferior derecha -->
    <button class="sidebar-toggle" id="sidebar-toggle">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Contenido Principal -->
    <div class="main-content">
        <!-- Header -->
        <div class="header-container">
            <h1><i class="fas fa-users me-2"></i> Panel de Administración</h1>
            <p class="lead">Gestión de Registros del Formulario San José en Casa</p>
        </div>
        
        <!-- Contenido de la página -->
        <div id="page-content">
            <!-- Dashboard -->
            <div id="dashboard-page" class="page">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-table me-2"></i> Registros del Formulario
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <table id="registros-table" class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>N°</th>
                                        <th>NOMBRE COMPLETO</th>
                                        <th>CÉDULA</th>
                                        <th>DIRECCIÓN</th>
                                        <th>TIPO DE CONTRATO</th> <!-- Nueva columna agregada -->
                                        <th>ZONA DE DESARROLLO</th>
                                        <th>OPCIONES</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Los datos se cargarán dinámicamente -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Página de Registro -->
            <div id="register-page" class="page" style="display: none;">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-user-plus me-2"></i> Nuevo Registro
                    </div>
                    <div class="card-body">
                        <p>Aquí puedes agregar un nuevo registro. Esta página podría redirigir al formulario existente.</p>
                        <button class="btn btn-success" id="btn-nuevo-registro">
                            <i class="fas fa-plus me-2"></i> Agregar Nuevo Registro
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Página de Reportes -->
            <div id="reports-page" class="page" style="display: none;">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-chart-bar me-2"></i> Reportes y Estadísticas
                    </div>
                    <div class="card-body">
                        <!-- Filtros -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h5 class="mb-3">Filtros de Reportes</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="filtro1" class="form-label">Filtro Principal</label>
                                        <select class="form-select" id="filtro1">
                                            <option value="">Seleccionar...</option>
                                            <option value="unidad_organizativa">Unidad Organizativa</option>
                                            <option value="municipio">Municipio</option>
                                            <option value="tipo_contrato">Tipo de Contrato</option>
                                            <option value="jornada_laboral">Jornada Laboral</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="filtro2" class="form-label">Filtro Secundario (Opcional)</label>
                                        <select class="form-select" id="filtro2">
                                            <option value="">Ninguno</option>
                                            <option value="unidad_organizativa">Unidad Organizativa</option>
                                            <option value="municipio">Municipio</option>
                                            <option value="tipo_contrato">Tipo de Contrato</option>
                                            <option value="jornada_laboral">Jornada Laboral</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <button class="btn btn-success" id="btn-aplicar-filtros">
                                            <i class="fas fa-filter me-2"></i> Aplicar Filtros
                                        </button>
                                        <button class="btn btn-secondary ms-2" id="btn-limpiar-filtros">
                                            <i class="fas fa-eraser me-2"></i> Limpiar
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h5 class="mb-3">Estadísticas Generales</h5>
                                <div class="row">
                                    <!-- MODIFICACIÓN: Añadido el contador de visitas -->
                                    <div class="col-md-6 mb-3">
                                        <div class="card text-center bg-light">
                                            <div class="card-body">
                                                <h5 class="card-title">Total de registros</h5>
                                                <p class="card-text display-4" id="total-registros">0</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="card text-center bg-light">
                                            <div class="card-body">
                                                <h5 class="card-title">Total de visitas</h5>
                                                <p class="card-text display-4" id="total-visitas">0</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Resultados de los filtros -->
                        <div class="row">
                            <div class="col-12">
                                <h5 class="mb-3">Resultados</h5>
                                <div id="resultados-filtros" class="table-container">
                                    <div class="text-center py-5">
                                        <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Seleccione filtros y haga clic en "Aplicar Filtros" para ver los resultados</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Gráficos -->
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <i class="fas fa-chart-pie me-2"></i> Distribución por Categoría
                                    </div>
                                    <div class="card-body">
                                        <canvas id="grafico-torta" width="400" height="300"></canvas>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <i class="fas fa-chart-bar me-2"></i> Comparación por Categoría
                                    </div>
                                    <div class="card-body">
                                        <canvas id="grafico-barras" width="400" height="300"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Página de Tendencias -->
            <div id="trends-page" class="page" style="display: none;">
                <!-- Reemplaza la sección actual de índices de vulnerabilidad por esta -->
                <div class="row mb-4">
                    <!-- Gráfico de Índices de Bienestar (IBI) -->
                    <div class="col-md-4">
                        <div class="card trends-card">
                            <div class="card-header">
                                <i class="fas fa-heart-pulse me-2"></i> Distribución de Índices de Bienestar (IBI)
                            </div>
                            <div class="card-body">
                                <canvas id="grafico-indices-vulnerabilidad"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Nuevo gráfico de Índices de Potencial (IPD) -->
                    <div class="col-md-4">
                        <div class="card trends-card">
                            <div class="card-header">
                                <i class="fas fa-rocket me-2"></i> Distribución de Potencial de Desarrollo (IPD)
                            </div>
                            <div class="card-body">
                                <canvas id="grafico-indices-potencial"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Gráfico de Zonas de Desarrollo -->
                    <div class="col-md-4">
                        <div class="card trends-card">
                            <div class="card-header">
                                <i class="fas fa-map-marked-alt me-2"></i> Distribución por Zonas de Desarrollo
                            </div>
                            <div class="card-body">
                                <canvas id="grafico-zonas-desarrollo"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Primera fila de gráficos (2 columnas) -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card trends-card">
                            <div class="card-header">
                                <i class="fas fa-home me-2"></i> Tipo de vivienda
                            </div>
                            <div class="card-body">
                                <canvas id="grafico-tipo-vivienda"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card trends-card">
                            <div class="card-header">
                                <i class="fas fa-key me-2"></i> Tenencia de vivienda
                            </div>
                            <div class="card-body">
                                <canvas id="grafico-tenencia-vivienda"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Resto de las secciones de gráficos... -->
                <!-- Segunda fila de gráficos (3 columnas) -->
                <div class="row">
                    <div class="col-md-4">
                        <div class="card trends-card">
                            <div class="card-header">
                                <i class="fas fa-shopping-cart me-2"></i> Planificación de compra
                            </div>
                            <div class="card-body">
                                <canvas id="grafico-planificacion-compra"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card trends-card">
                            <div class="card-header">
                                <i class="fas fa-tools me-2"></i> Planificación de reparaciones
                            </div>
                            <div class="card-body">
                                <canvas id="grafico-planificacion-reparaciones"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card trends-card">
                            <div class="card-header">
                                <i class="fas fa-map me-2"></i> Terreno para construir
                            </div>
                            <div class="card-body">
                                <canvas id="grafico-terreno-construir"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tercera fila (1 columna ancha) -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="card trends-card">
                            <div class="card-header">
                                <i class="fas fa-building me-2"></i> Condiciones estructurales
                            </div>
                            <div class="card-body">
                                <canvas id="grafico-condiciones-estructurales"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Cuarta fila de gráficos (2 columnas) -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card trends-card">
                            <div class="card-header">
                                <i class="fas fa-hammer me-2"></i> Mejoras necesarias
                            </div>
                            <div class="card-body">
                                <canvas id="grafico-mejoras-necesarias"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card trends-card">
                            <div class="card-header">
                                <i class="fas fa-dollar-sign me-2"></i> Ingreso mensual familiar
                            </div>
                            <div class="card-body">
                                <canvas id="grafico-ingreso-familiar"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quinta fila (1 columna ancha) -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="card trends-card">
                            <div class="card-header">
                                <i class="fas fa-hand-holding-usd me-2"></i> Destino del apoyo
                            </div>
                            <div class="card-body">
                                <canvas id="grafico-destino-apoyo"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Tarjeta de estadísticas -->
                <div class="col-md-12 mb-4">
                    <div class="card trends-card">
                        <div class="card-header">
                            <i class="fas fa-info-circle me-2"></i> Estadísticas de Progreso
                        </div>
                        <div class="card-body">
                            <div id="estadisticas-progreso">
                                <div class="text-center">
                                    <div class="spinner-border" role="status">
                                        <span class="visually-hidden">Cargando...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECCIÓN: EDITAR FORMULARIO PRINCIPAL -->
            <div id="edit-principal-page" class="page edit-page">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <div class="edit-header">
                            <h5 class="mb-0"><i class="fas fa-user-edit me-2"></i> Editar Formulario Principal</h5>
                            <button class="btn btn-light btn-sm" id="cancel-edit-principal">
                                <i class="fas fa-times me-1"></i> Cancelar
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Tabs de Navegación para Organizar el Formulario Largo -->
                        <ul class="nav nav-tabs mb-4" id="editPrincipalTab" role="tablist">
                            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-datos-personales">Datos Personales</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-datos-laborales">Datos Laborales</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-composicion-familiar">Composición Familiar</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-salud">Salud</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-vida-socioafectiva">Vida Socioafectiva</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-comunidad">Comunidad</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-proyecto">Proyecto</button></li>
                        </ul>

                        <form id="form-edit-principal">
                            <input type="hidden" name="id" id="edit-id">
                            
                            <div class="tab-content">
                                <!-- TAB 1: DATOS PERSONALES -->
                                <div class="tab-pane fade show active" id="tab-datos-personales">
                                    <div class="row g-3">
                                        <div class="col-md-4"><label>Nombre Completo</label><input type="text" class="form-control" name="nombre_completo" id="edit-nombre_completo" required></div>
                                        <div class="col-md-4"><label>Cédula</label><input type="text" class="form-control" name="cedula" id="edit-cedula" required readonly style="background-color: #e9ecef;"></div>
                                        <div class="col-md-4"><label>Género</label><select class="form-select" name="genero" id="edit-genero"><option>Femenino</option><option>Masculino</option><option>Otro</option></select></div>
                                        <div class="col-md-4"><label>Edad</label><input type="number" class="form-control" name="edad" id="edit-edad"></div>
                                        <div class="col-md-4"><label>Estado Civil</label><select class="form-select" name="estado_civil" id="edit-estado_civil"><option>Soltero/a</option><option>Casado/a</option><option>Union de hecho</option><option>Divorciado/a</option><option>Viudo/a</option></select></div>
                                        <div class="col-md-4"><label>Teléfono</label><input type="text" class="form-control" name="telefono" id="edit-telefono"></div>
                                        <div class="col-md-4"><label>Municipio</label><input type="text" class="form-control" name="municipio" id="edit-municipio"></div>
                                        <div class="col-md-4"><label>Comunidad</label><input type="text" class="form-control" name="comunidad" id="edit-comunidad"></div>
                                        <div class="col-md-4"><label>Sector</label><input type="text" class="form-control" name="sector" id="edit-sector"></div>
                                        <!-- CAMPOS AGREGADOS -->
                                        <div class="col-md-4">
                                            <label>Nivel Educativo</label>
                                            <select class="form-select" name="nivel_educativo" id="edit-nivel_educativo">
                                                <option value="" selected disabled>Seleccione una opción</option>
                                                <option value="Educación inicial / preescolar">Educación inicial / preescolar</option>
                                                <option value="Primaria completa">Primaria completa</option>
                                                <option value="Primaria incompleta">Primaria incompleta</option>
                                                <option value="Secundaria completa">Secundaria completa</option>
                                                <option value="Secundaria incompleta">Secundaria incompleta</option>
                                                <option value="Técnico superior universitario completo">Técnico superior universitario completo</option>
                                                <option value="Técnico superior universitario incompleto">Técnico superior universitario incompleto</option>
                                                <option value="Universitario completo">Universitario completo</option>
                                                <option value="Universitario incompleto">Universitario incompleto</option>
                                                <option value="Postgrado (especialización, maestría, doctorado)">Postgrado (especialización, maestría, doctorado)</option>
                                                <option value="No ha estudiado">No ha estudiado</option>
                                            </select>
                                        </div>
                                        <div class="col-md-8"><label>Capacitación Continua</label><input type="text" class="form-control" name="capacitacion_continua" id="edit-capacitacion_continua"></div>
                                        <!-- FIN CAMPOS AGREGADOS -->
                                        <div class="col-12">
                                            <label>Redes Sociales</label>
                                            <div class="edit-checkbox-grid" id="edit-redes-sociales-container">
                                                <!-- Checkboxes generados por JS -->
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- TAB 2: DATOS LABORALES -->
                                <div class="tab-pane fade" id="tab-datos-laborales">
                                    <div class="row g-3">
                                        <div class="col-md-6"><label>Cargo o puesto de trabajo</label><input type="text" class="form-control" name="cargo" id="edit-cargo"></div>
                                        <div class="col-md-6"><label>Fecha de Ingreso</label><input type="date" class="form-control" name="fecha_ingreso" id="edit-fecha_ingreso"></div>
                                        <div class="col-md-6"><label>Tipo de Contrato</label><select class="form-select" name="tipo_contrato" id="edit-tipo_contrato"><option>Fijo</option><option>Temporal</option><option>Por servicio</option></select></div>
                                        <div class="col-md-6"><label>Unidad Organizativa</label><select class="form-select" name="unidad_organizativa" id="edit-unidad_organizativa"><option>Cacao San José</option><option>Hacienda San José</option><option>Fundacion San José</option><option>Agropecuaria Santa Ana</option><option>Biofabrica</option></select></div>
                                        <div class="col-md-6"><label>Jornada Laboral</label><select class="form-select" name="jornada_laboral" id="edit-jornada_laboral"><option>Tiempo completo</option><option>Medio tiempo</option></select></div>
                                        <div class="col-md-6"><label>Salario</label><input type="number" step="0.01" class="form-control" name="salario" id="edit-salario"></div>
                                        <div class="col-md-6"><label>Periodicidad Pago</label><select class="form-select" name="periodicidad_pago" id="edit-periodicidad_pago"><option>Semanal</option><option>Quincenal</option><option>Mensual</option></select></div>
                                        <div class="col-12">
                                            <label>Condiciones Especiales</label>
                                            <div class="edit-checkbox-grid" id="edit-condiciones-especiales-container"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- TAB 3: COMPOSICIÓN FAMILIAR -->
                                <div class="tab-pane fade" id="tab-composicion-familiar">
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-4"><label>N° de personas que viven permatentemente en el hogar</label><input type="number" class="form-control" name="cantidad_personas" id="edit-cantidad_personas"></div>
                                        <div class="col-md-4"><label>N° de personas que aportan economicamente al hogar</label><input type="number" class="form-control" name="cantidad_aportan" id="edit-cantidad_aportan"></div>
                                        <div class="col-md-4"><label>Ocupación de las personas que aportan en el hogar</label><input type="text" class="form-control" name="ocupacion_aportan" id="edit-ocupacion_aportan"></div>
                                        <div class="col-md-6"><label>Ingreso mensual amiliar ($)</label><input type="number" step="0.01" class="form-control" name="ingreso_mensual_familiar" id="edit-ingreso_mensual_familiar"></div>
                                        <div class="col-md-6"><label>Necesidad Inmediata</label><input type="text" class="form-control" name="necesidad_mas_inmediata" id="edit-necesidad_mas_inmediata"></div>
                                    </div>
                                    <hr>
                                    <h6 class="text-success">Familiares</h6>
                                    <div id="edit-familiares-container">
                                        <!-- Familiares cargados dinámicamente -->
                                    </div>
                                    <button type="button" class="btn btn-outline-success btn-sm mt-2" id="add-familiar-row-btn"><i class="fas fa-plus"></i> Agregar Familiar</button>
                                </div>

                                <!-- TAB 4: SALUD -->
                                <div class="tab-pane fade" id="tab-salud">
                                    <div class="row g-3">
                                        <div class="col-md-12"><label>Estado general de salud</label><input type="text" class="form-control" name="estado_salud" id="edit-estado_salud"></div>
                                        <div class="col-md-4"><label>Enfermedad Crónica</label><select class="form-select" name="enfermedad_cronica" id="edit-enfermedad_cronica"><option>No</option><option>Si</option></select></div>
                                        <div class="col-md-8"><label>Descripción Enfermedad</label><input type="text" class="form-control" name="descripcion_enfermedad" id="edit-descripcion_enfermedad"></div>
                                        <div class="col-md-4"><label>Acceso Salud</label><select class="form-select" name="acceso_salud" id="edit-acceso_salud"><option>No</option><option>Si</option></select></div>
                                        <div class="col-md-4"><label>Discapacidad</label><select class="form-select" name="discapacidad" id="edit-discapacidad"><option>No</option><option>Si</option></select></div>
                                        <div class="col-md-4"><label>Descripción Discapacidad</label><input type="text" class="form-control" name="descripcion_discapacidad" id="edit-descripcion_discapacidad"></div>
                                        <div class="col-12">
                                            <label>Antecedentes Médicos</label>
                                            <div class="edit-checkbox-grid" id="edit-antecedentes-medicos-container"></div>
                                        </div>
                                        <div class="col-12"><label>Especificar Antecedente</label><input type="text" class="form-control" name="especificar_antecedente" id="edit-especificar_antecedente"></div>
                                    </div>
                                </div>

                                <!-- TAB 5: VIDA SOCIOAFECTIVA -->
                                <div class="tab-pane fade" id="tab-vida-socioafectiva">
                                    <div class="row g-3">
                                        <div class="col-md-6"><label>Pasatiempos</label><input type="text" class="form-control" name="pasatiempos" id="edit-pasatiempos"></div>
                                        <div class="col-md-6"><label>Situaciones que te hacen Feliz</label><input type="text" class="form-control" name="situaciones_feliz" id="edit-situaciones_feliz"></div>
                                        <div class="col-md-6"><label>Situaciones que te hacen Triste</label><input type="text" class="form-control" name="situaciones_triste" id="edit-situaciones_triste"></div>
                                        <div class="col-md-6"><label>Situaciones que te hacen Enojar</label><input type="text" class="form-control" name="situaciones_enojo" id="edit-situaciones_enojo"></div>
                                        <div class="col-md-6"><label>Cómo Resuelve los problemas</label><select class="form-select" name="resolver_problemas" id="edit-resolver_problemas"><option>Busca ayuda</option><option>Busca soluciones</option><option>Se aísla</option></select></div>
                                        <div class="col-md-6"><label>Actividades de menos interés</label><input type="text" class="form-control" name="actividades_menos_interes" id="edit-actividades_menos_interes"></div>
                                        <div class="col-md-6"><label>Que te gusta de ti</label><input type="text" class="form-control" name="gusta_ti" id="edit-gusta_ti"></div>
                                        <div class="col-md-6"><label>Que No te gusta de ti</label><input type="text" class="form-control" name="menos_gusta_ti" id="edit-menos_gusta_ti"></div>
                                        <div class="col-md-6"><label>Que es lo mejor que te ha pasado</label><input type="text" class="form-control" name="mejor_pasado" id="edit-mejor_pasado"></div>
                                        <div class="col-md-6"><label>Que es lo peor que te ha pasado</label><input type="text" class="form-control" name="peor_pasado" id="edit-peor_pasado"></div>
                                        <div class="col-md-4"><label>Tiene Pareja</label><select class="form-select" name="tiene_pareja" id="edit-tiene_pareja" onchange="toggleField('edit-relacion_pareja', this.value === 'Si')"><option>No</option><option>Si</option></select></div>
                                        <div class="col-md-8"><label>Como es la relación con la pareja</label><select class="form-select" name="relacion_pareja" id="edit-relacion_pareja" disabled><option>Tensa</option><option>Conflictiva</option><option>Neutra</option><option>Calmada</option><option>Armoniosa</option></select></div>
                                        <div class="col-md-4"><label>Tiene Hijos</label><select class="form-select" name="tiene_hijos" id="edit-tiene_hijos" onchange="toggleField('edit-cantidad_hijos', this.value === 'si'); toggleField('edit-relacion_hijos', this.value === 'si')"><option>no</option><option>si</option></select></div>
                                        <div class="col-md-4"><label>Cantidad Hijos</label><input type="number" class="form-control" name="cantidad_hijos" id="edit-cantidad_hijos" disabled></div>
                                        <div class="col-md-4"><label>Como es la relación con los hijos</label><select class="form-select" name="relacion_hijos" id="edit-relacion_hijos" disabled><option>Tensa</option><option>Conflictiva</option><option>Neutra</option><option>Calmada</option><option>Armoniosa</option></select></div>
                                        <div class="col-md-6"><label>Relación Familiar</label><select class="form-select" name="relacion_familia" id="edit-relacion_familia"><option>Tensa</option><option>Conflictiva</option><option>Neutra</option><option>Calmada</option><option>Armoniosa</option></select></div>
                                        <div class="col-md-6"><label>Relación Compañeros</label><select class="form-select" name="relacion_companeros" id="edit-relacion_companeros"><option>Muy buena</option><option>Buena</option><option>Regular</option><option>Mala</option></select></div>
                                        <div class="col-md-6"><label>Sueños</label><input type="text" class="form-control" name="suenos" id="edit-suenos"></div>
                                        <div class="col-md-6"><label>Futuro</label><input type="text" class="form-control" name="futuro" id="edit-futuro"></div>
                                        <div class="col-md-6"><label>Posee Talento</label><select class="form-select" name="posee_talento" id="edit-posee_talento" onchange="toggleField('edit-descripcion_talento', this.value === 'Si')"><option>No</option><option>Si</option></select></div>
                                        <div class="col-md-6"><label>Descripción Talento</label><input type="text" class="form-control" name="descripcion_talento" id="edit-descripcion_talento" disabled></div>
                                        <div class="col-12">
                                            <label>Actividades</label>
                                            <div class="edit-checkbox-grid" id="edit-actividades-container"></div>
                                        </div>
                                        <div class="col-12"><label>Mencionar Otra Actividad</label><input type="text" class="form-control" name="mencionar_otra_actividad" id="edit-mencionar_otra_actividad"></div>
                                    </div>
                                </div>

                                <!-- TAB 6: COMUNIDAD -->
                                <div class="tab-pane fade" id="tab-comunidad">
                                    <div class="row g-3">
                                        <div class="col-md-4"><label>Centro Salud Cercano</label><select class="form-select" name="centro_salud" id="edit-centro_salud"><option>No</option><option>Si</option></select></div>
                                        <div class="col-md-4"><label>Escuela Cercana</label><select class="form-select" name="escuela" id="edit-escuela"><option>No</option><option>Si</option></select></div>
                                        <div class="col-md-4"><label>Cooperativa Cercana</label><select class="form-select" name="cooperativa" id="edit-cooperativa"><option>No</option><option>Si</option></select></div>
                                        <div class="col-md-4"><label>Consejo Comunal</label><select class="form-select" name="consejo_comunal" id="edit-consejo_comunal"><option>No</option><option>Si</option></select></div>
                                        <div class="col-md-4"><label>ONG Cercana</label><select class="form-select" name="ong" id="edit-ong"><option>No</option><option>Si</option></select></div>
                                        <div class="col-md-4"><label>La Familia participa activamente en la comunidad</label><select class="form-select" name="familia_participa" id="edit-familia_participa"><option>No</option><option>Si</option><option>A veces</option></select></div>
                                        <div class="col-md-4"><label>Algún miembro pertenece a asociaciones comunitarias</label><select class="form-select" name="miembro_pertenece" id="edit-miembro_pertenece" onchange="toggleField('edit-cual_pertenece', this.value === 'Si')"><option>No</option><option>Si</option></select></div>
                                        <div class="col-md-8"><label>Cual Pertenece</label><input type="text" class="form-control" name="cual_pertenece" id="edit-cual_pertenece" disabled></div>
                                        <div class="col-md-6"><label>La mujeres tienen desiciones en las actividades cacaoteras</label><select class="form-select" name="mujeres_jovenes_decisiones" id="edit-mujeres_jovenes_decisiones"><option>No</option><option>Si</option><option>No realizamos actividades</option></select></div>
                                        <div class="col-md-6"><label>Hijos interes en las actividades cacao</label><select class="form-select" name="hijos_interes_cacao" id="edit-hijos_interes_cacao"><option>No</option><option>Si</option><option>No realizamos actividades</option></select></div>
                                        <div class="col-md-12"><label>Nivel Integración de la familia en la comunidad</label><select class="form-select" name="nivel_integracion" id="edit-nivel_integracion"><option>Alta</option><option>Media</option><option>Baja</option><option>Aislada</option></select></div>
                                    </div>
                                </div>

                                <!-- TAB 7: PROYECTO -->
                                <div class="tab-pane fade" id="tab-proyecto">
                                    <div class="row g-3">
                                        <div class="col-md-12"><label>Si recivieras alguna ayuda por medio del proyecto en que lo invertirias</label><select class="form-select" name="prestamo_inversion" id="edit-prestamo_inversion"><option>Educacion</option><option>Adquisicion de terreno</option><option>Vivienda</option><option>Enseres y/o electrodomésticos</option></select></div>
                                        <div class="col-md-12"><label>Has visualisado algunas posibilidades</label><input type="text" class="form-control" name="posibilidades_terrenos" id="edit-posibilidades_terrenos"></div>
                                        <div class="col-md-6"><label>Necesidades de la Vivienda</label><select class="form-select" name="necesidades_vivienda_select" id="edit-necesidades_vivienda_select"><option>Comprar vivienda</option><option>Reparar vivienda</option><option>Ampliar vivienda</option></select></div>
                                        <div class="col-md-6"><label>Para la Compra de vivienda tienes algunas opciones?</label><input type="text" class="form-control" name="compra_vivienda_posibilidades" id="edit-compra_vivienda_posibilidades"></div>
                                        <div class="col-md-6"><label>Para la reparación de vivienda, cuales serían las prioritarias</label><input type="text" class="form-control" name="reparacion_vivienda_prioritarias" id="edit-reparacion_vivienda_prioritarias"></div>
                                        <div class="col-md-6"><label>Para ampliación de vivienda que tienes pensado</label><input type="text" class="form-control" name="ampliacion_vivienda_areas" id="edit-ampliacion_vivienda_areas"></div>
                                        <div class="col-md-4"><label>Tienes algún préstamo activo</label><select class="form-select" name="prestamo_activo" id="edit-prestamo_activo" onchange="toggleField('edit-modalidad_prestamo', this.value === 'Si'); toggleField('edit-monto_prestamo', this.value === 'Si')"><option>No</option><option>Si</option></select></div>
                                        <div class="col-md-4"><label>Modalidad Préstamo</label><input type="text" class="form-control" name="modalidad_prestamo" id="edit-modalidad_prestamo" disabled></div>
                                        <div class="col-md-4"><label>Monto Préstamo</label><input type="number" step="0.01" class="form-control" name="monto_prestamo" id="edit-monto_prestamo" disabled></div>
                                        <div class="col-12"><label>Observaciones</label><textarea class="form-control" name="observaciones" id="edit-observaciones" rows="3"></textarea></div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 text-end">
                                <button type="button" class="btn btn-secondary me-2" id="cancel-edit-principal-btn">Cancelar</button>
                                <button type="submit" class="btn btn-success"><i class="fas fa-save me-2"></i> Guardar Cambios</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- SECCIÓN: EDITAR VISITA SOCIAL (VIVIENDA) -->
            <div id="edit-vivienda-page" class="page edit-page">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <div class="edit-header">
                            <h5 class="mb-0"><i class="fas fa-home me-2"></i> Editar Visita Social</h5>
                            <button class="btn btn-light btn-sm" id="cancel-edit-vivienda">
                                <i class="fas fa-times me-1"></i> Cancelar
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <ul class="nav nav-tabs mb-4" id="editViviendaTab" role="tablist">
                            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-viv-datos">Datos Personales</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-viv-habitabilidad">Habitabilidad</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-viv-servicios">Servicios</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-viv-enseres">Enseres</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-viv-mejoras">Mejoras</button></li>
                        </ul>

                        <form id="form-edit-vivienda">
                            <input type="hidden" name="cedula" id="edit-viv-cedula">
                            
                            <div class="tab-content">
                                <!-- TAB: DATOS PERSONALES -->
                                <div class="tab-pane fade show active" id="tab-viv-datos">
                                    <div class="row g-3">
                                        <div class="col-md-6"><label>Nombre Completo</label><input type="text" class="form-control" name="nombre_completo" id="edit-viv-nombre_completo" readonly style="background:#e9ecef;"></div>
                                        <div class="col-md-6"><label>Cédula</label><input type="text" class="form-control" name="cedula" id="edit-viv-cedula_readonly" readonly style="background:#e9ecef;"></div>
                                    </div>
                                </div>

                                <!-- TAB: HABITABILIDAD -->
                                <div class="tab-pane fade" id="tab-viv-habitabilidad">
                                    <div class="row g-3">
                                        <div class="col-md-3"><label>Tipo Vivienda</label><select class="form-select" name="tipo_vivienda" id="edit-viv-tipo_vivienda"><option>Rancho</option><option>Casa</option><option>Apartamento</option><option>Quinta</option></select></div>
                                        <div class="col-md-3"><label>Tenencia</label><select class="form-select" name="tenencia_vivienda" id="edit-viv-tenencia_vivienda" onchange="toggleField('edit-viv-dispones_terreno', this.value !== 'Propia')"><option>Propia</option><option>Familiar</option><option>Prestada</option><option>Alquilada</option><option>En proceso de compra</option></select></div>
                                        <div class="col-md-3"><label>Dispone Terreno</label><select class="form-select" name="dispones_terreno" id="edit-viv-dispones_terreno" disabled><option>No</option><option>Si</option></select></div>
                                        <div class="col-md-3"><label>N° Habitaciones</label><input type="number" class="form-control" name="num_habitaciones" id="edit-viv-num_habitaciones"></div>
                                        <div class="col-md-4"><label>Material Paredes</label><select class="form-select" name="material_paredes" id="edit-viv-material_paredes" onchange="toggleField('edit-viv-otro_material_paredes', this.value === 'Otro')"><option>Bloque</option><option>Madera</option><option>Adobe</option><option>Bahareque</option><option>Otro</option></select></div>
                                        <div class="col-md-8"><label>Otro Material Paredes</label><input type="text" class="form-control" name="otro_material_paredes" id="edit-viv-otro_material_paredes" disabled></div>
                                        <div class="col-md-4"><label>Material Pisos</label><select class="form-select" name="material_pisos" id="edit-viv-material_pisos" onchange="toggleField('edit-viv-otro_material_pisos', this.value === 'Otro')"><option>Cemento</option><option>Tierra</option><option>Baldosa</option><option>Madera</option><option>Otro</option></select></div>
                                        <div class="col-md-8"><label>Otro Material Pisos</label><input type="text" class="form-control" name="otro_material_pisos" id="edit-viv-otro_material_pisos" disabled></div>
                                        <div class="col-md-4"><label>Material Techo</label><select class="form-select" name="material_techo" id="edit-viv-material_techo" onchange="toggleField('edit-viv-otro_material_techo', this.value === 'Otro')"><option>Zinc</option><option>Abesto</option><option>Placa</option><option>Machimbrado</option><option>Plata banda</option><option>Otro</option></select></div>
                                        <div class="col-md-8"><label>Otro Material Techo</label><input type="text" class="form-control" name="otro_material_techo" id="edit-viv-otro_material_techo" disabled></div>
                                        <div class="col-md-6"><label>Planificado Compra</label><select class="form-select" name="planificado_compra" id="edit-viv-planificado_compra"><option>No</option><option>Si</option></select></div>
                                        <div class="col-md-6"><label>Planificado Reparaciones</label><select class="form-select" name="planificado_reparaciones" id="edit-viv-planificado_reparaciones"><option>No</option><option>Si</option></select></div>
                                    </div>
                                </div>

                                <!-- TAB: SERVICIOS -->
                                <div class="tab-pane fade" id="tab-viv-servicios">
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label>Servicios</label>
                                            <div class="edit-checkbox-grid" id="edit-viv-servicios-container"></div>
                                        </div>
                                        <div class="col-12"><label>Otro Servicio</label><input type="text" class="form-control" name="otro_servicio" id="edit-viv-otro_servicio"></div>
                                        <div class="col-12"><label>Vivienda Limpieza</label><select class="form-select" name="vivienda_limpieza" id="edit-viv-vivienda_limpieza"><option>No</option><option>Si</option></select></div>
                                    </div>
                                </div>

                                <!-- TAB: ENSERES -->
                                <div class="tab-pane fade" id="tab-viv-enseres">
                                    <div id="edit-viv-enseres-container">
                                        <!-- Generado dinámicamente por JS -->
                                    </div>
                                </div>

                                <!-- TAB: MEJORAS -->
                                <div class="tab-pane fade" id="tab-viv-mejoras">
                                    <div class="row g-3">
                                        <div class="col-md-6"><label>Condiciones Estructurales</label><select class="form-select" name="condiciones_estructurales" id="edit-viv-condiciones_estructurales"><option>Favorables</option><option>Medianamente favorables</option><option>Desfavorables</option></select></div>
                                        <div class="col-md-6"><label>Requiere Mejoras</label><select class="form-select" name="requiere_mejoras" id="edit-viv-requiere_mejoras" onchange="toggleField('edit-viv-mejoras_necesarias', this.value === 'Si')"><option>No</option><option>Si</option></select></div>
                                        <div class="col-12"><label>Mejoras Necesarias</label><textarea class="form-control" name="mejoras_necesarias" id="edit-viv-mejoras_necesarias" rows="4" disabled></textarea></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-4 text-end">
                                <button type="button" class="btn btn-secondary me-2" id="cancel-edit-vivienda-btn">Cancelar</button>
                                <button type="submit" class="btn btn-info text-white"><i class="fas fa-save me-2"></i> Guardar Cambios</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        $(document).ready(function() {
            // Toggle sidebar en móviles
            $('#sidebar-toggle').click(function() {
                $('#sidebar').toggleClass('active');
                $('#sidebar-overlay').toggleClass('active');
                $(this).toggleClass('active');
            });
            
            // Cerrar sidebar al hacer clic en el overlay
            $('#sidebar-overlay').click(function() {
                $('#sidebar').removeClass('active');
                $(this).removeClass('active');
                $('#sidebar-toggle').removeClass('active');
            });
            
            // Manejo del menú lateral
            // =================================================================
            // CAMBIO REALIZADO AQUÍ:
            // Se añadió [data-page] al selector para que solo afecte a los enlaces internos
            // y no al de "Cerrar Sesión".
            // =================================================================
            // Manejo del menú lateral
             $('.sidebar-menu a[data-page]').click(function(e) {
                e.preventDefault();
                
                // Remover clase active de todos los enlaces
                $('.sidebar-menu a').removeClass('active');
                
                // Agregar clase active al enlace actual
                $(this).addClass('active');
                
                // Ocultar todas las páginas
                $('.page').hide();
                
                // Mostrar la página correspondiente
                const pageId = $(this).data('page') + '-page';
                $('#' + pageId).show();
                
                // Cargar estadísticas si es la página de reportes
                if ($(this).data('page') === 'reports') {
                    cargarEstadisticas();
                }
                
                // Cargar tendencias si es la página de tendencias
                if ($(this).data('page') === 'trends') {
                    cargarTendencias();
                }
                
                // Cerrar el sidebar en móviles después de hacer clic
                if ($(window).width() <= 768) {
                    $('#sidebar').removeClass('active');
                    $('#sidebar-overlay').removeClass('active');
                    $('#sidebar-toggle').removeClass('active');
                }
            });
            
            // Inicializar DataTable
            // Modifica la configuración de DataTables para incluir la nueva columna
            const registrosTable = $('#registros-table').DataTable({
                responsive: true,
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.4/i18n/es-ES.json'
                },
                ajax: {
                    url: 'obtener_registros.php', // URL para obtener los datos del servidor
                    type: 'GET',
                    dataSrc: ''
                },
                columns: [
                    { 
                        data: null, 
                        width: '5%', // Número
                        render: function(data, type, row, meta) {
                            return meta.row + 1;
                        }
                    },
                    { data: 'nombre_completo' },
                    { data: 'cedula' },
                    { 
                        data: function(data) {
                            return `${data.municipio}, ${data.comunidad}, ${data.sector}`;
                        },
                        width: '18%' // Columna Dirección más corta
                    },
                    { 
                        data: 'tipo_contrato',
                        width: '12%',
                        render: function(data, type, row) {
                            return data || 'No especificado';
                        }
                    },
                    {
                        data: 'zona_desarrollo',
                        render: function(data, type, row) {
                            // LÓGICA PARA FALTA VISITA SOCIAL
                            if (!row.tiene_vivienda) {
                                return `<span class="text-falta-visita"><i class="fas fa-info-circle me-1"></i> Falta la visita social</span>`;
                            }

                            // Si tiene vivienda, pintamos el Badge
                            let badgeClass = '';
                            let icon = '';
                            
                            // =================================================================
                            // LÓGICA DE COLORES ACTUALIZADA CON LA NUEVA ZONA
                            // =================================================================
                            
                            if (data.includes('atención prioritaria')) {
                                badgeClass = 'badge-atencion'; // Rojo
                                icon = '<i class="fas fa-exclamation-triangle me-1"></i>';
                            } 
                            else if (data.includes('liderazgo')) {
                                badgeClass = 'badge-aliados'; // Azul
                                icon = '<i class="fas fa-handshake me-1"></i>';
                            } 
                            else if (data.includes('impulso')) {
                                badgeClass = 'badge-superacion'; // Verde
                                icon = '<i class="fas fa-rocket me-1"></i>';
                            } 
                            // ---> NUEVA CONDICIÓN AQUÍ <---
                            else if (data.includes('estabilidad')) {
                                badgeClass = 'badge-estabilidad'; // Púrpura (Nuevo)
                                icon = '<i class="fas fa-shield-alt me-1"></i>'; // Icono de escudo/estabilidad
                            }
                            else if (data.includes('fortalecimiento')) {
                                badgeClass = 'badge-estancamiento'; // Amarillo
                                icon = '<i class="fas fa-tools me-1"></i>';
                            } 
                            else {
                                // Fallback por si acaso (color gris)
                                badgeClass = 'badge-secondary';
                                icon = '<i class="fas fa-question me-1"></i>';
                            }

                            return `
                                <span class="badge ${badgeClass}">${icon}${data}</span>
                                <div style="font-size: 0.7rem; color: #666; margin-top: 4px;">
                                    IBI: ${row.indice_vulnerabilidad}% | IPD: ${row.indice_potencial}%
                                </div>
                            `;
                        }
                    },
                    // ... otras columnas ...
                    {
                        data: null, 
                        width: '15%', // Ancho ajustado para el dropdown
                        render: function(data, type, row) {
                            return `
                                <div class="d-flex gap-1 justify-content-center">
                                    <button class="btn btn-sm btn-view" data-id="${data.id}" title="Ver Detalles">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-warning dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Editar Registro">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <a class="dropdown-item edit-principal-btn" href="#" data-id="${data.id}">
                                                    <i class="fas fa-user me-2"></i> Form. Principal
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item edit-vivienda-btn" href="#" data-cedula="${data.cedula}" data-nombre="${data.nombre_completo}">
                                                    <i class="fas fa-home me-2"></i> Visita Social
                                                </a>
                                            </li>
                                        </ul>
                                    </div>

                                    <button class="btn btn-sm btn-pdf" data-id="${data.id}" title="Generar PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </button>
                                    <button class="btn btn-sm btn-delete" data-id="${data.id}" title="Eliminar">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            `;
                        }
                    }
                ]
            });
            
            // Manejar clic en botón PDF
            $('#registros-table tbody').on('click', '.btn-pdf', function() {
                const id = $(this).data('id');
                
                // Mostrar SweetAlert de carga
                Swal.fire({
                    title: 'Generando PDF...',
                    html: 'Por favor espere mientras se genera el documento.',
                    timerProgressBar: true,
                    didOpen: () => {
                        Swal.showLoading();
                    },
                    allowOutsideClick: false
                });
                
                // Llamada AJAX para generar el PDF
                $.ajax({
                    url: 'generar_pdf_registro.php',
                    type: 'POST',
                    data: { id: id },
                    xhrFields: {
                        responseType: 'blob'
                    },
                    success: function(data) {
                        Swal.close();
                        
                        // Descargar el PDF
                        const a = document.createElement('a');
                        const url = window.URL.createObjectURL(data);
                        a.href = url;
                        a.download = `Proyecto_San_Jose_En_Casa_Registro_N°_${id}.pdf`;
                        document.body.appendChild(a);
                        a.click();
                        window.URL.revokeObjectURL(url);
                        document.body.removeChild(a);
                        
                        // Mostrar notificación de éxito
                        Swal.fire({
                            icon: 'success',
                            title: 'PDF Generado',
                            text: 'El documento PDF se ha descargado correctamente.',
                            confirmButtonColor: '#2d8659'
                        });
                    },
                    error: function(xhr, status, error) {
                        Swal.close();
                        
                        // Mostrar notificación de error
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'No se pudo generar el PDF. Inténtelo de nuevo.',
                            confirmButtonColor: '#d33'
                        });
                    }
                });
            });
            
            // Manejar clic en botón Eliminar
            $('#registros-table tbody').on('click', '.btn-delete', function() {
                const id = $(this).data('id');
                
                // Mostrar SweetAlert de confirmación
                Swal.fire({
                    title: '¿Está seguro?',
                    text: 'Esta acción no se puede deshacer. ¿Desea eliminar este registro?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#2d8659',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Llamada AJAX para eliminar el registro
                        $.ajax({
                            url: 'eliminar_registro.php',
                            type: 'POST',
                            data: { id: id },
                            dataType: 'json',
                            success: function(response) {
                                if (response.success) {
                                    // Recargar la tabla
                                    registrosTable.ajax.reload();
                                    
                                    // Mostrar notificación de éxito
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Eliminado',
                                        text: 'El registro ha sido eliminado correctamente.',
                                        confirmButtonColor: '#2d8659'
                                    });
                                } else {
                                    // Mostrar notificación de error
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error',
                                        text: response.message || 'No se pudo eliminar el registro.',
                                        confirmButtonColor: '#d33'
                                    });
                                }
                            },
                            error: function(xhr, status, error) {
                                // Mostrar notificación de error
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: 'No se pudo eliminar el registro. Inténtelo de nuevo.',
                                    confirmButtonColor: '#d33'
                                });
                            }
                        });
                    }
                });
            });
            
            // Manejar clic en botón Nuevo Registro
            $('#btn-nuevo-registro').click(function() {
                // Redirigir al formulario
                window.location.href = 'index.html';
            });
            
            // Función para cargar estadísticas
            function cargarEstadisticas() {
                // Llamada AJAX para obtener estadísticas
                $.ajax({
                    url: 'obtener_estadisticas.php',
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        $('#total-registros').text(response.total);
                        // MODIFICACIÓN: Añadida la línea para mostrar el total de visitas
                        $('#total-visitas').text(response.total_visitas || 0);
                    },
                    error: function(xhr, status, error) {
                        console.error('Error al cargar estadísticas:', error);
                    }
                });
            }

            // ===================================================================
            // NUEVA FUNCIÓN PARA GENERAR COLORES DINÁMICOS (VERDE A ROJO)
            // ===================================================================
            function generarColoresGradiente(valores) {
                if (!valores || valores.length === 0) {
                    return [];
                }

                const max = Math.max(...valores);
                const min = Math.min(...valores);
                const rango = max - min;

                // Si todos los valores son iguales, asignar un color neutro (verde)
                if (rango === 0) {
                    return valores.map(() => 'rgba(46, 134, 89, 0.7)'); // --verde-oscuro con transparencia
                }

                // Colores base: verde (mayor cantidad) a rojo (menor cantidad)
                const colorMax = { r: 46, g: 134, b: 89 };  // --verde-oscuro
                const colorMin = { r: 220, g: 53, b: 69 };   // Color del botón eliminar

                return valores.map(valor => {
                    // Normalizar el valor (0 para el mínimo, 1 para el máximo)
                    const normalizado = (valor - min) / rango;

                    // Interpolar colores entre rojo y verde
                    const r = Math.round(colorMin.r + (colorMax.r - colorMin.r) * normalizado);
                    const g = Math.round(colorMin.g + (colorMax.g - colorMin.g) * normalizado);
                    const b = Math.round(colorMin.b + (colorMax.b - colorMin.b) * normalizado);

                    return `rgba(${r}, ${g}, ${b}, 0.7)`;
                });
            }

          function cargarTendencias() {
              // Mostrar SweetAlert de carga
              Swal.fire({
                  title: 'Cargando datos de tendencias...',
                  html: 'Por favor espere mientras se procesan los datos.',
                  timerProgressBar: true,
                  didOpen: () => {
                      Swal.showLoading();
                  },
                  allowOutsideClick: false
              });
              
              // OBTENER DATOS DE LA TABLA Y FILTRAR SOLO COMPLETADOS
              const datosTabla = registrosTable.data().toArray();
              const datosCompletos = datosTabla.filter(fila => fila.tiene_vivienda === true);
              
              // CONTEO DE BIENESTAR (IDB)
              let conteoIndices = {
                  emergente: 0,        // <= 34
                  basico: 0,          // 35 - 49
                  desarrollo: 0,      // 50 - 64
                  consolidado: 0,     // 65 - 74
                  sostenible: 0,      // 75 - 84
                  expansion: 0,       // 85 - 94
                  pleno: 0            // > 94
              };
              
              // CONTEO DE POTENCIAL (IPD)
              let conteoPotencial = {
                  bajo: 0,      // < 35
                  medio: 0,     // 35 - 69
                  alto: 0       // >= 70
              };

              // CONTEO DE ZONAS - CORREGIDO
              let conteoZonas = {
                  atencion: 0,         // "Zona de atención prioritaria..."
                  fortalecimiento: 0,  // "Zona de fortalecimiento..."
                  impulso: 0,          // "Zona de impulso activo..."
                  liderazgo: 0,        // "Zona de liderazgo..."
                  estabilidad: 0       // "Zona de estabilidad"
              };
              
              // Contamos usando los datos filtrados
              datosCompletos.forEach(fila => {
                  // 1. Contar Bienestar (IDB)
                  const idb = parseFloat(fila.indice_vulnerabilidad);
                  if (!isNaN(idb)) { 
                      if (idb <= 34) conteoIndices.emergente++;
                      else if (idb <= 49) conteoIndices.basico++;
                      else if (idb <= 64) conteoIndices.desarrollo++;
                      else if (idb <= 74) conteoIndices.consolidado++;
                      else if (idb <= 84) conteoIndices.sostenible++;
                      else if (idb <= 94) conteoIndices.expansion++;
                      else conteoIndices.pleno++;
                  }
                  
                  // 2. Contar Potencial (IPD)
                  const ipd = parseFloat(fila.indice_potencial);
                  if (!isNaN(ipd)) {
                      if (ipd < 35) {
                          conteoPotencial.bajo++;
                      } else if (ipd < 70) {
                          conteoPotencial.medio++;
                      } else {
                          conteoPotencial.alto++;
                      }
                  }
                  
                  // 3. Contar Zonas de Desarrollo - CORREGIDO
                  const zona = (fila.zona_desarrollo || '').toLowerCase();
                  if (zona.includes('atención prioritaria')) conteoZonas.atencion++;
                  else if (zona.includes('fortalecimiento')) conteoZonas.fortalecimiento++;
                  else if (zona.includes('impulso')) conteoZonas.impulso++;
                  else if (zona.includes('liderazgo')) conteoZonas.liderazgo++;
                  else if (zona.includes('estabilidad')) conteoZonas.estabilidad++; // CORREGIDO: se agregó ++
                  else {
                      // Para depuración, muestra en consola las zonas que no coinciden
                      console.log('Zona no clasificada:', fila.zona_desarrollo);
                  }
              });
              
              // Mostrar en consola los conteos para depuración
              console.log('Conteo de zonas:', conteoZonas);
              
              // Crear los gráficos con los nuevos datos
              crearGraficoIndicesVulnerabilidad(conteoIndices);
              crearGraficoIndicesPotencial(conteoPotencial);
              crearGraficoZonasDesarrollo(conteoZonas);

              // CARGAR ESTADÍSTICAS DE PROGRESO
              cargarEstadisticasProgreso(datosCompletos.length);
              
              // CARGAR EL RESTO DE GRÁFICOS
              $.ajax({
                  url: 'obtener_tendencias.php',
                  type: 'GET',
                  dataType: 'json',
                  success: function(response) {
                      // Crea los otros gráficos
                      crearGraficoTipoVivienda(response.tipo_vivienda);
                      crearGraficoTenenciaVivienda(response.tenencia_vivienda);
                      crearGraficoTerrenoConstruir(response.terreno_construir);
                      crearGraficoPlanificacionCompra(response.planificacion_compra);
                      crearGraficoPlanificacionReparaciones(response.planificacion_reparaciones);
                      crearGraficoCondicionesEstructurales(response.condiciones_estructurales);
                      crearGraficoMejorasNecesarias(response.mejoras_necesarias);
                      crearGraficoIngresoFamiliar(response.ingreso_familiar);
                      crearGraficoDestinoApoyo(response.destino_apoyo);
                      
                      Swal.close(); 
                  },
                  error: function(xhr, status, error) {
                      Swal.close();
                      Swal.fire({
                          icon: 'error',
                          title: 'Error',
                          text: 'No se pudieron cargar los datos de tendencias.',
                          confirmButtonColor: '#d33'
                      });
                  }
              });
          }
          function crearGraficoZonasDesarrollo(datosContados) {
              const datosFormateados = {
                  labels: [
                      'Atención Prioritaria',
                      'Zona de Fortalecimiento',
                      'Zona de Impulso Activo',
                      'Zona de Liderazgo',
                      'Zona de Estabilidad'
                  ],
                  values: [
                      datosContados.atencion,
                      datosContados.fortalecimiento,
                      datosContados.impulso,
                      datosContados.liderazgo,
                      datosContados.estabilidad
                  ]
              };
              
              // COLORES IGUALES A LOS BADGES DE LA TABLA
              const colores = [
                  'rgba(220, 53, 69, 0.7)',      // Rojo: Atención Prioritaria
                  'rgba(255, 193, 7, 0.7)',      // Amarillo: Fortalecimiento
                  'rgba(46, 134, 89, 0.7)',      // Verde: Impulso Activo
                  'rgba(13, 110, 253, 0.7)',      // Azul: Liderazgo
                  'rgba(111, 66, 193, 0.7)'      // Púrpura: Estabilidad
              ];
              
              // Verificar si hay datos para mostrar
              const totalDatos = datosFormateados.values.reduce((a, b) => a + b, 0);
              
              if (totalDatos === 0) {
                  // Si no hay datos, mostrar un mensaje
                  const ctx = document.getElementById('grafico-zonas-desarrollo').getContext('2d');
                  
                  // Destruir el gráfico existente si hay uno
                  if (window['grafico-zonas-desarrolloChart']) {
                      window['grafico-zonas-desarrolloChart'].destroy();
                  }
                  
                  // Mostrar un mensaje en lugar del gráfico
                  document.getElementById('grafico-zonas-desarrollo').parentElement.innerHTML = `
                      <div class="d-flex justify-content-center align-items-center h-100">
                          <div class="text-center">
                              <i class="fas fa-chart-pie fa-3x text-muted mb-3"></i>
                              <p class="text-muted">No hay datos disponibles para las zonas de desarrollo</p>
                          </div>
                      </div>
                  `;
                  return;
              }
              
              // Si hay datos, crear el gráfico
              crearGraficoConColoresEspecificos('grafico-zonas-desarrollo', datosFormateados, 'doughnut', colores);
          }

           // Función para cargar estadísticas de progreso
           function cargarEstadisticasProgreso(totalFormulariosCompletados) {
               $.ajax({
                   url: 'obtener_estadisticas_progreso.php',
                   type: 'GET',
                   dataType: 'json',
                   success: function(response) {
                       // Mostrar las estadísticas en la tarjeta
                       mostrarEstadisticasProgreso(totalFormulariosCompletados, response);
                   },
                   error: function(xhr, status, error) {
                       $('#estadisticas-progreso').html(`
                           <div class="alert alert-danger" role="alert">
                               <i class="fas fa-exclamation-triangle me-2"></i>
                               Error al cargar las estadísticas: ${error}
                           </div>
                       `);
                   }
               });
           }

           // Función para mostrar las estadísticas en la tarjeta (NUEVO DISEÑO CON TABLA)
           // Función para mostrar las estadísticas en la tarjeta (NUEVO DISEÑO MEJORADO)
           // Función para mostrar las estadísticas en widgets visuales
           function mostrarEstadisticasProgreso(totalFormulariosCompletados, datos) {
               const totalPrincipal = datos.total_principal || 0;
               const totalVisitas = datos.total_visitas || 0;
               
               // Cálculos
               const totalFaltaVS = totalPrincipal - totalFormulariosCompletados;
               const totalSoloVisita = totalVisitas - totalFormulariosCompletados;
               
               // Calcular porcentajes
               const porcentajeCompletados = totalPrincipal > 0 ? ((totalFormulariosCompletados / totalPrincipal) * 100).toFixed(1) : 0;
               const porcentajeFaltaVS = totalPrincipal > 0 ? ((totalFaltaVS / totalPrincipal) * 100).toFixed(1) : 0;
               const porcentajeSoloVisita = totalVisitas > 0 ? ((totalSoloVisita / totalVisitas) * 100).toFixed(1) : 0;
               
               // HTML con los nuevos widgets
               const html = `
                   <div class="row g-3">
                       <!-- Widget 1: Formularios Principales -->
                       <div class="col-md-6 col-lg-4">
                           <div class="widget-statistic bg-primary text-white">
                               <div class="widget-icon">
                                   <i class="fas fa-file-alt"></i>
                               </div>
                               <div class="widget-content">
                                   <h3 class="widget-title">Formularios Principales</h3>
                                   <div class="widget-number">${totalPrincipal}</div>
                                   <div class="widget-description">Total de registros iniciados</div>
                               </div>
                               <div class="widget-progress">
                                   <div class="progress">
                                       <div class="progress-bar bg-white" style="width: 100%"></div>
                                   </div>
                               </div>
                           </div>
                       </div>
                       
                       <!-- Widget 2: Visitas Sociales -->
                       <div class="col-md-6 col-lg-4">
                           <div class="widget-statistic bg-info text-white">
                               <div class="widget-icon">
                                   <i class="fas fa-home"></i>
                               </div>
                               <div class="widget-content">
                                   <h3 class="widget-title">Visitas Sociales</h3>
                                   <div class="widget-number">${totalVisitas}</div>
                                   <div class="widget-description">Total de visitas realizadas</div>
                               </div>
                               <div class="widget-progress">
                                   <div class="progress">
                                       <div class="progress-bar bg-white" style="width: 100%"></div>
                                   </div>
                               </div>
                           </div>
                       </div>
                       
                       <!-- Widget 3: Completados -->
                       <div class="col-md-6 col-lg-4">
                           <div class="widget-statistic bg-success text-white">
                               <div class="widget-icon">
                                   <i class="fas fa-check-circle"></i>
                               </div>
                               <div class="widget-content">
                                   <h3 class="widget-title">Completados</h3>
                                   <div class="widget-number">${totalFormulariosCompletados}</div>
                                   <div class="widget-description">${porcentajeCompletados}% del total</div>
                               </div>
                               <div class="widget-progress">
                                   <div class="progress">
                                       <div class="progress-bar bg-white" style="width: ${porcentajeCompletados}%"></div>
                                   </div>
                               </div>
                           </div>
                       </div>
                       
                       <!-- Widget 4: Falta Visita Social -->
                       <div class="col-md-6 col-lg-4">
                           <div class="widget-statistic bg-warning text-white">
                               <div class="widget-icon">
                                   <i class="fas fa-exclamation-triangle"></i>
                               </div>
                               <div class="widget-content">
                                   <h3 class="widget-title">Falta Visita Social</h3>
                                   <div class="widget-number">${totalFaltaVS}</div>
                                   <div class="widget-description">${porcentajeFaltaVS}% pendientes</div>
                               </div>
                               <div class="widget-progress">
                                   <div class="progress">
                                       <div class="progress-bar bg-white" style="width: ${porcentajeFaltaVS}%"></div>
                                   </div>
                               </div>
                           </div>
                       </div>
                       
                       <!-- Widget 5: Solo Visita Social -->
                       <div class="col-md-6 col-lg-4">
                           <div class="widget-statistic bg-danger text-white">
                               <div class="widget-icon">
                                   <i class="fas fa-user-slash"></i>
                               </div>
                               <div class="widget-content">
                                   <h3 class="widget-title">Solo Visita Social</h3>
                                   <div class="widget-number">${totalSoloVisita}</div>
                                   <div class="widget-description">${porcentajeSoloVisita}% sin formulario</div>
                               </div>
                               <div class="widget-progress">
                                   <div class="progress">
                                       <div class="progress-bar bg-white" style="width: ${porcentajeSoloVisita}%"></div>
                                   </div>
                               </div>
                           </div>
                       </div>
                       
                       <!-- Widget 6: Resumen General -->
                       <div class="col-md-6 col-lg-4">
                           <div class="widget-statistic bg-dark text-white">
                               <div class="widget-icon">
                                   <i class="fas fa-chart-pie"></i>
                               </div>
                               <div class="widget-content">
                                   <h3 class="widget-title">Tasa de Completitud</h3>
                                   <div class="widget-number">${porcentajeCompletados}%</div>
                                   <div class="widget-description">Formularios completados</div>
                               </div>
                               <div class="widget-progress">
                                   <div class="progress">
                                       <div class="progress-bar bg-white" style="width: ${porcentajeCompletados}%"></div>
                                   </div>
                               </div>
                           </div>
                       </div>
                   </div>
                   
                   <!-- Mini resumen inferior -->
                   <div class="row mt-4">
                       <div class="col-12">
                           <div class="alert alert-light border-0 shadow-sm">
                               <div class="d-flex justify-content-around text-center">
                                   <div>
                                       <small class="text-muted d-block">Eficiencia</small>
                                       <strong class="text-primary">${((totalFormulariosCompletados / totalVisitas) * 100).toFixed(1)}%</strong>
                                   </div>
                                   <div>
                                       <small class="text-muted d-block">Pendientes</small>
                                       <strong class="text-warning">${totalFaltaVS}</strong>
                                   </div>
                                   <div>
                                       <small class="text-muted d-block">Completados</small>
                                       <strong class="text-success">${totalFormulariosCompletados}</strong>
                                   </div>
                                   <div>
                                       <small class="text-muted d-block">Total</small>
                                       <strong class="text-info">${totalPrincipal}</strong>
                                   </div>
                               </div>
                           </div>
                       </div>
                   </div>
               `;
               
               $('#estadisticas-progreso').html(html);
           }
           // Función para el gráfico de Índices de Vulnerabilidad
           function crearGraficoIndicesVulnerabilidad(datosContados) {
               const datosFormateados = {
                   labels: [
                       'Bienestar Emergente', 
                       'Bienestar Básico', 
                       'Bienestar en Desarrollo', 
                       'Bienestar Consolidado', 
                       'Bienestar Sostenible', 
                       'Bienestar en Expansión',
                       'Bienestar Integral Pleno'
                   ],
                   values: [
                       datosContados.emergente,
                       datosContados.basico,
                       datosContados.desarrollo,
                       datosContados.consolidado,
                       datosContados.sostenible,
                       datosContados.expansion,
                       datosContados.pleno
                   ]
               };
               
               // Colores de gradiente: Rojo (Bajo) -> Verde -> Azul (Alto)
               const colores = [
                   'rgba(255, 99, 132, 0.7)',   // Rojo Emergente
                   'rgba(255, 159, 64, 0.7)',  // Naranja Básico
                   'rgba(255, 205, 86, 0.7)',  // Amarillo Desarrollo
                   'rgba(149, 237, 140, 0.7)',  // Verde azulado Consolidado
                   'rgba(54, 162, 235, 0.7)',  // Azul Sostenible
                   'rgba(153, 102, 255, 0.7)', // Morado Expansión
                   'rgba(46, 134, 89, 0.7)'    // Verde Oscuro Pleno (Marca del proyecto)
               ];
               
               crearGraficoConColoresEspecificos('grafico-indices-vulnerabilidad', datosFormateados, 'doughnut', colores);
           }

           // Función para el gráfico de Índices de Potencial (IPD)
           function crearGraficoIndicesPotencial(datosContados) {
               const datosFormateados = {
                   labels: [
                       'Potencial Bajo', 
                       'Potencial Medio', 
                       'Potencial Alto'
                   ],
                   values: [
                       datosContados.bajo,
                       datosContados.medio,
                       datosContados.alto
                   ]
               };
               
               // Colores: Rojo (Bajo) -> Amarillo (Medio) -> Verde (Alto)
               const colores = [
                   'rgba(255, 99, 132, 0.7)',   // Rojo
                   'rgba(255, 206, 86, 0.7)',   // Amarillo
                   'rgba(75, 192, 192, 0.7)'    // Verde
               ];
               
               crearGraficoConColoresEspecificos('grafico-indices-potencial', datosFormateados, 'doughnut', colores);
           }

           // Función para crear gráficos con colores específicos (ya la tenías, pero la pongo aquí por si acaso)
           function crearGraficoConColoresEspecificos(canvasId, datos, tipo = 'bar', colores = null) {
               const ctx = document.getElementById(canvasId).getContext('2d');

               // Destruir el gráfico existente si hay uno
               if (window[canvasId + 'Chart']) {
                   window[canvasId + 'Chart'].destroy();
               }
               
               // Crear y almacenar la nueva instancia del gráfico
               window[canvasId + 'Chart'] = new Chart(ctx, {
                   type: tipo,
                   data: {
                       labels: datos.labels,
                       datasets: [{
                           label: 'Cantidad',
                           data: datos.values,
                           backgroundColor: colores || generarColoresGradiente(datos.values),
                           borderColor: 'rgba(255, 255, 255, 0.8)',
                           borderWidth: 2
                       }]
                   },
                   options: {
                       responsive: true,
                       maintainAspectRatio: false,
                       plugins: {
                           legend: {
                               position: 'bottom',
                               labels: {
                                   padding: 20,
                                   font: {
                                       size: 12
                                   }
                               }
                           },
                           tooltip: {
                               backgroundColor: 'rgba(0, 0, 0, 0.8)',
                               titleFont: { size: 14 },
                               bodyFont: { size: 12 },
                               callbacks: {
                                   label: function(context) {
                                       const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                       const percentage = total > 0 ? ((context.raw / total) * 100).toFixed(2) : 0;
                                       return `${context.label}: ${context.raw} (${percentage}%)`;
                                   }
                               }
                           }
                       },
                       // Opciones específicas para gráficos de dona
                       cutout: '50%', // Crea el efecto de dona
                   }
               });
           }

            function crearGraficoResponsivo(canvasId, datos, tipo = 'bar') {
                const ctx = document.getElementById(canvasId).getContext('2d');

                // Destruir el gráfico existente si hay uno para evitar duplicados o errores
                if (window[canvasId + 'Chart']) {
                    window[canvasId + 'Chart'].destroy();
                }
                
                // Crear y almacenar la nueva instancia del gráfico en una variable global
                window[canvasId + 'Chart'] = new Chart(ctx, {
                    type: tipo,
                    data: {
                        labels: datos.labels,
                        datasets: [{
                            label: 'Cantidad',
                            data: datos.values,
                            backgroundColor: generarColoresGradiente(datos.values),
                            borderColor: 'rgba(255, 255, 255, 0.5)',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false, // ¡Clave para que el canvas ocupe la altura de su contenedor flexible!
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0 // Forzar a mostrar números enteros en el eje Y
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false // Ocultar leyenda, ya que los ejes son suficientemente claros
                            },
                            tooltip: {
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleFont: {
                                    size: 14
                                },
                                bodyFont: {
                                    size: 12
                                },
                                callbacks: {
                                    label: function(context) {
                                        return `Cantidad: ${context.raw}`;
                                    }
                                }
                            }
                        }
                    }
                });
            }


            // ===================================================================
            // FUNCIONES ESPECÍFICAS PARA CADA GRÁFICO
            // ===================================================================

            // Función para el gráfico de Tipo de Vivienda
            function crearGraficoTipoVivienda(datos) {
                crearGraficoResponsivo('grafico-tipo-vivienda', datos);
            }

            // Función para el gráfico de Tenencia de Vivienda
            function crearGraficoTenenciaVivienda(datos) {
                crearGraficoResponsivo('grafico-tenencia-vivienda', datos);
            }

            // Función para el gráfico de Terreno para Construir
            function crearGraficoTerrenoConstruir(datos) {
                // El PHP ya devuelve el objeto con { labels: [], values: [] }
                // Lo pasamos directamente a la función genérica.
                crearGraficoResponsivo('grafico-terreno-construir', datos);
            }

            // Función para el gráfico de Planificación de Compra
            function crearGraficoPlanificacionCompra(datos) {
                // Lo pasamos directo, el PHP ya nos dio el formato correcto
                crearGraficoResponsivo('grafico-planificacion-compra', datos);
            }

            // Función para el gráfico de Planificación de Reparaciones
            function crearGraficoPlanificacionReparaciones(datos) {
                // Lo pasamos directo, el PHP ya nos dio el formato correcto
                crearGraficoResponsivo('grafico-planificacion-reparaciones', datos);
            }

            // Función para el gráfico de Condiciones Estructurales
            function crearGraficoCondicionesEstructurales(datos) {
                crearGraficoResponsivo('grafico-condiciones-estructurales', datos);
            }

            // Función para el gráfico de Mejoras Necesarias
            function crearGraficoMejorasNecesarias(datos) {
                crearGraficoResponsivo('grafico-mejoras-necesarias', datos);
            }

            // Función para el gráfico de Ingreso Familiar
            function crearGraficoIngresoFamiliar(datos) {
                // Formatea los datos { menor_100: X, entre_100_200: Y, mayor_200: Z }
                const datosFormateados = {
                    labels: ['Menos de $100', 'Entre $100 y $200', 'Más de $200'],
                    values: [datos.menor_100, datos.entre_100_200, datos.mayor_200]
                };
                crearGraficoResponsivo('grafico-ingreso-familiar', datosFormateados);
            }

            // Función para el gráfico de Destino del Apoyo
            function crearGraficoDestinoApoyo(datos) {
                crearGraficoResponsivo('grafico-destino-apoyo', datos);
            }
            // Añadir este código dentro de $(document).ready(function() { ... });

            // Variables para los gráficos
            let graficoTorta = null;
            let graficoBarras = null;

            // Manejar clic en botón Aplicar Filtros
             $('#btn-aplicar-filtros').click(function() {
                const filtro1 = $('#filtro1').val();
                const filtro2 = $('#filtro2').val();
                
                if (!filtro1) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Filtro Requerido',
                        text: 'Por favor, seleccione al menos un filtro principal.',
                        confirmButtonColor: '#2d8659'
                    });
                    return;
                }
                
                // Mostrar SweetAlert de carga
                Swal.fire({
                    title: 'Cargando datos...',
                    html: 'Por favor espere mientras se procesan los filtros.',
                    timerProgressBar: true,
                    didOpen: () => {
                        Swal.showLoading();
                    },
                    allowOutsideClick: false
                });
                
                // Llamada AJAX para obtener datos filtrados
                $.ajax({
                    url: 'obtener_datos_filtrados.php',
                    type: 'POST',
                    data: { 
                        filtro1: filtro1,
                        filtro2: filtro2 !== "" ? filtro2 : null
                    },
                    dataType: 'json',
                    success: function(response) {
                        Swal.close();
                        
                        // Mostrar resultados en tabla
                        mostrarResultadosFiltrados(response, filtro1, filtro2);
                        
                        // Actualizar gráficos
                        actualizarGraficos(response, filtro1, filtro2);
                    },
                    error: function(xhr, status, error) {
                        Swal.close();
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'No se pudieron cargar los datos. Inténtelo de nuevo.',
                            confirmButtonColor: '#d33'
                        });
                    }
                });
            });

            // Manejar clic en botón Limpiar Filtros
             $('#btn-limpiar-filtros').click(function() {
                $('#filtro1').val('');
                $('#filtro2').val('');
                
                // Restaurar vista inicial
                $('#resultados-filtros').html(`
                    <div class="text-center py-5">
                        <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Seleccione filtros y haga clic en "Aplicar Filtros" para ver los resultados</p>
                    </div>
                `);
                
                // Limpiar gráficos
                if (graficoTorta) {
                    graficoTorta.destroy();
                    graficoTorta = null;
                }
                
                if (graficoBarras) {
                    graficoBarras.destroy();
                    graficoBarras = null;
                }
            });

             // ===================================================================
             // REEMPLAZA LAS FUNCIONES mostrarResultadosFiltrados y actualizarGraficos
             // EXISTENTES EN TU ARCHIVO POR ESTAS NUEVAS VERSIONES.
             // ===================================================================

             // Función para mostrar resultados filtrados
             function mostrarResultadosFiltrados(datos, filtro1, filtro2) {
                 let html = '<div class="table-responsive"><table class="table table-striped table-hover">';
                 html += '<thead><tr>';
                 
                 // Encabezados de la tabla
                 if (filtro2 && filtro2 !== "") {
                     html += `<th>${getNombreFiltro(filtro1)}</th>`;
                     html += `<th>${getNombreFiltro(filtro2)}</th>`;
                     html += '<th>Cantidad</th>';
                 } else {
                     html += `<th>${getNombreFiltro(filtro1)}</th>`;
                     html += '<th>Cantidad</th>';
                     html += '<th>Porcentaje</th>';
                 }
                 
                 html += '</tr></thead><tbody>';
                 
                 // Cuerpo de la tabla
                 if (datos.length > 0) {
                     // CORRECCIÓN PRINCIPAL: Calcular total asegurando que los valores sean números.
                     let total = 0;
                     datos.forEach(item => {
                         // Convertimos 'cantidad' a número. Si no es válido, usamos 0.
                         const cantidad = parseFloat(item.cantidad) || 0;
                         total += cantidad;
                     });
                     
                     datos.forEach(item => {
                         html += '<tr>';
                         
                         if (filtro2 && filtro2 !== "") {
                             html += `<td>${item.valor1}</td>`;
                             html += `<td>${item.valor2}</td>`;
                             html += `<td>${item.cantidad}</td>`;
                         } else {
                             html += `<td>${item.valor}</td>`;
                             html += `<td>${item.cantidad}</td>`;
                             // CORRECCIÓN: Usar el total calculado y asegurar que 'cantidad' sea un número para el porcentaje.
                             const cantidad = parseFloat(item.cantidad) || 0;
                             const porcentaje = total > 0 ? ((cantidad / total) * 100).toFixed(2) : 0;
                             html += `<td>${porcentaje}%</td>`;
                         }
                         
                         html += '</tr>';
                     });
                     
                     // Fila de totales
                     html += '<tr class="table-primary fw-bold">';
                     if (filtro2 && filtro2 !== "") {
                         html += '<td colspan="2">TOTAL</td>';
                     } else {
                         html += '<td>TOTAL</td>';
                     }
                     // CORRECCIÓN: Mostrar el total numérico calculado correctamente.
                     html += `<td>${total}</td>`;
                     if (!filtro2 || filtro2 === "") {
                         html += '<td>100%</td>';
                     }
                     html += '</tr>';
                 } else {
                     // Ajustar el colspan si no hay datos
                     const colspan = (filtro2 && filtro2 !== "") ? 3 : 3;
                     html += `<tr><td colspan="${colspan}" class="text-center">No se encontraron datos para los filtros seleccionados</td></tr>`;
                 }
                 
                 html += '</tbody></table></div>';
                 
                 $('#resultados-filtros').html(html);
             }

             // Función para actualizar gráficos
             function actualizarGraficos(datos, filtro1, filtro2) {
                 // Destruir gráficos existentes
                 if (graficoTorta) {
                     graficoTorta.destroy();
                 }
                 
                 if (graficoBarras) {
                     graficoBarras.destroy();
                 }
                 
                 // Preparar datos para los gráficos
                 let labels = [];
                 let data = [];
                 let backgroundColors = [];
                 
                 // Generar colores aleatorios pero consistentes
                 const colorPalette = [
                     '#2d8659', '#4caf50', '#8bc34a', '#cddc39', '#ffeb3b',
                     '#ffc107', '#ff9800', '#ff5722', '#f44336', '#e91e63',
                     '#9c27b0', '#673ab7', '#3f51b5', '#2196f3', '#03a9f4',
                     '#00bcd4', '#009688', '#4caf50', '#8bc34a', '#cddc39'
                 ];
                 
                 if (datos.length > 0) {
                     datos.forEach((item, index) => {
                         if (filtro2 && filtro2 !== "") {
                             // Para filtros combinados, creamos etiquetas compuestas
                             labels.push(`${item.valor1} - ${item.valor2}`);
                         } else {
                             labels.push(item.valor);
                         }
                         
                         // CORRECCIÓN: Asegurarse de que los datos para el gráfico sean números.
                         const cantidad = parseFloat(item.cantidad) || 0;
                         data.push(cantidad);
                         backgroundColors.push(colorPalette[index % colorPalette.length]);
                     });
                 }
                 
                 // Crear gráfico de torta
                 const ctxTorta = document.getElementById('grafico-torta').getContext('2d');
                 graficoTorta = new Chart(ctxTorta, {
                     type: 'pie',
                     data: {
                         labels: labels,
                         datasets: [{
                             data: data,
                             backgroundColor: backgroundColors,
                             borderWidth: 1
                         }]
                     },
                     options: {
                         responsive: true,
                         plugins: {
                             legend: {
                                 position: 'bottom',
                             },
                             title: {
                                 display: true,
                                 text: `Distribución por ${getNombreFiltro(filtro1)}${filtro2 && filtro2 !== "" ? ` y ${getNombreFiltro(filtro2)}` : ''}`
                             }
                         }
                     }
                 });
                 
                 // Crear gráfico de barras
                 const ctxBarras = document.getElementById('grafico-barras').getContext('2d');
                 graficoBarras = new Chart(ctxBarras, {
                     type: 'bar',
                     data: {
                         labels: labels,
                         datasets: [{
                             label: 'Cantidad',
                             data: data,
                             backgroundColor: backgroundColors,
                             borderWidth: 1
                         }]
                     },
                     options: {
                         responsive: true,
                         scales: {
                             y: {
                                 beginAtZero: true,
                                 ticks: {
                                     precision: 0 // Forzar a mostrar enteros en el eje Y
                                 }
                             }
                         },
                         plugins: {
                             legend: {
                                 display: false
                             },
                             title: {
                                 display: true,
                                 text: `Comparación por ${getNombreFiltro(filtro1)}${filtro2 && filtro2 !== "" ? ` y ${getNombreFiltro(filtro2)}` : ''}`
                             }
                         }
                     }
                 });
             }

            // Función para obtener el nombre legible del filtro
            function getNombreFiltro(filtro) {
                switch(filtro) {
                    case 'unidad_organizativa': return 'Unidad Organizativa';
                    case 'municipio': return 'Municipio';
                    case 'tipo_contrato': return 'Tipo de Contrato';
                    case 'jornada_laboral': return 'Jornada Laboral';
                    default: return filtro;
                }
            }


        /* =========================================
           LÓGICA PARA EDICIÓN DE REGISTROS
           ========================================= */

        // Función auxiliar para habilitar/deshabilitar campos
        window.toggleField = function(id, show) {
            const el = document.getElementById(id);
            if(el) el.disabled = !show;
        };

        // 1. EDITAR FORMULARIO PRINCIPAL
        $(document).on('click', '.edit-principal-btn', function(e) {
            e.preventDefault();
            const id = $(this).data('id');
            
            // Cambiar vista
            $('.page').hide();
            $('#edit-principal-page').show();
            
            // Mostrar loader
            Swal.fire({
                title: 'Cargando datos...',
                didOpen: () => Swal.showLoading(),
                allowOutsideClick: false
            });
            
            // Cargar datos
            $.ajax({
                url: 'obtener_registro_principal.php',
                type: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(response) {
                    Swal.close();
                    
                    if (!response.success) {
                        Swal.fire('Error', response.message || 'No se pudo cargar el registro', 'error');
                        $('#edit-principal-page').hide();
                        $('#dashboard-page').show();
                        return;
                    }
                    
                    const data = response.data;
                    
                    // Llenar el campo ID
                    $('#edit-id').val(data.id);
                    
                    // Llenar campos simples (input, select, textarea)
                    $('#form-edit-principal input:not([type="checkbox"]), #form-edit-principal select, #form-edit-principal textarea').each(function() {
                        const name = $(this).attr('name');
                        if (name && data[name] !== undefined) {
                            $(this).val(data[name]);
                        }
                    });

                    // Manejar Checkboxes (Redes Sociales, Actividades, etc.)
                    populateCheckboxes('edit-redes-sociales-container', 'redes_sociales', 
                        ['Whatsapp', 'Instagram', 'Facebook', 'Telegram', 'Tiktok', 'Ninguna'], 
                        data.redes_sociales || '');

                    populateCheckboxes('edit-condiciones-especiales-container', 'condiciones_especiales', 
                        ['Beneficios', 'Bonificaciones', 'Asignaciones', 'No se', 'Ninguno'], 
                        data.condiciones_especiales || '');

                    populateCheckboxes('edit-antecedentes-medicos-container', 'antecedentes_medicos', 
                        ['Consumo excesivo de alcohol', 'Consumo de drogas', 'Cáncer', 'Diabetes', 
                         'Problemas cardíacos', 'Hipertensión arterial', 'Depresión', 'Ansiedad', 
                         'Enfermedades respiratorias', 'Intento de suicidio', 'Otro', 'Ninguna'], 
                        data.antecedentes_medicos || '');

                    populateCheckboxes('edit-actividades-container', 'actividades', 
                        ['Deportiva', 'Cultural', 'Ambiental', 'Religiosa', 'Otra', 'Ninguna'], 
                        data.actividades || '');
                    
                    // Manejar Familiares
                    $('#edit-familiares-container').html('');
                    if (data.familiares && data.familiares.length > 0) {
                        data.familiares.forEach(fam => addFamiliarRow(fam));
                    } else {
                        addFamiliarRow(); // Agregar uno vacío si no hay
                    }

                    // Inicializar estados de campos dependientes
                    setTimeout(function() {
                        $('#edit-tiene_pareja').trigger('change');
                        $('#edit-tiene_hijos').trigger('change');
                        $('#edit-posee_talento').trigger('change');
                        $('#edit-prestamo_activo').trigger('change');
                        $('#edit-miembro_pertenece').trigger('change');
                    }, 100);
                },
                error: function(xhr, status, error) {
                    Swal.close();
                    console.error('Error al cargar registro:', error);
                    Swal.fire('Error', 'No se pudo cargar el registro: ' + error, 'error');
                    $('#edit-principal-page').hide();
                    $('#dashboard-page').show();
                }
            });
        });

        // Función para llenar checkboxes dinámicamente
        function populateCheckboxes(containerId, fieldName, options, valueString) {
            const container = $('#' + containerId);
            container.empty();
            
            // Convertir el string de la BD (ej: "Facebook,Instagram") en un array
            // Manejo de seguridad si valueString es null
            const values = valueString ? valueString.split(',') : [];
            
            options.forEach(opt => {
                // Verificamos si el valor está en el array de valores de la BD
                // Hacemos trim() por si acaso hay espacios
                const checked = values.some(val => val.trim() === opt) ? 'checked' : '';
                
                // Usamos 'fieldName' para el atributo 'name'
                container.append(`
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="${fieldName}[]" value="${opt}" ${checked}>
                        <label class="form-check-label">${opt}</label>
                    </div>
                `);
            });
        }

        // Agregar fila de familiar
        function addFamiliarRow(data = {}) {
            const index = $('.familiar-edit-card').length + 1;
            const html = `
                <div class="familiar-edit-card" id="familiar-row-${index}">
                    <i class="fas fa-trash remove-familiar-btn" onclick="$('#familiar-row-${index}').remove()"></i>
                    <h6>Familiar ${index}</h6>
                    <input type="hidden" name="familiares_id[]" value="${data.id || ''}">
                    <div class="row g-2">
                        <div class="col-md-3"><input type="text" class="form-control" name="familiar_nombre[]" placeholder="Nombre" value="${data.nombre || ''}" required></div>
                        <div class="col-md-3"><input type="text" class="form-control" name="familiar_parentesco[]" placeholder="Parentesco" value="${data.parentesco || ''}" required></div>
                        <div class="col-md-2"><input type="number" class="form-control" name="familiar_edad[]" placeholder="Edad" value="${data.edad || ''}"></div>
                        <div class="col-md-2"><input type="text" class="form-control" name="familiar_escolaridad[]" placeholder="Escolaridad" value="${data.escolaridad || ''}"></div>
                        <div class="col-md-2"><input type="text" class="form-control" name="familiar_ocupacion[]" placeholder="Ocupación" value="${data.ocupacion || ''}"></div>
                        <div class="col-md-2">
                            <select class="form-select" name="familiar_depende[]" onchange="toggleField('familiar_tipo_dep_${index}', this.value === 'si')">
                                <option value="no" ${data.depende === 'no' ? 'selected' : ''}>No</option>
                                <option value="si" ${data.depende === 'si' ? 'selected' : ''}>Sí</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <input type="text" class="form-control mt-1" id="familiar_tipo_dep_${index}" name="familiar_tipo_dependencia[]" placeholder="Tipo de dependencia" value="${data.tipo_dependencia || ''}" ${data.depende !== 'si' ? 'disabled' : ''}>
                        </div>
                    </div>
                </div>
            `;
            $('#edit-familiares-container').append(html);
        }

        $('#add-familiar-row-btn').click(function() { addFamiliarRow(); });

        // Cancelar Edición Principal
        $('#cancel-edit-principal, #cancel-edit-principal-btn').click(function() {
            $('#edit-principal-page').hide();
            $('#dashboard-page').show();
        });

        // Guardar Cambios Principal
         $('#form-edit-principal').on('submit', function(e) {
            e.preventDefault();
            
            Swal.fire({
                title: 'Guardando...',
                didOpen: () => Swal.showLoading(),
                allowOutsideClick: false
            });

            // Serializar el formulario
            const formData = $(this).serialize();
            
            console.log('Datos a enviar:', formData); // Para depuración
            
            $.ajax({
                url: 'actualizar_registro_principal.php',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(res) {
                    Swal.close();
                    if (res.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Éxito',
                            text: res.message || 'Registro actualizado correctamente',
                            confirmButtonColor: '#2d8659'
                        }).then(() => {
                            registrosTable.ajax.reload();
                            $('#edit-principal-page').hide();
                            $('#dashboard-page').show();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: res.message || 'No se pudo actualizar el registro',
                            confirmButtonColor: '#d33'
                        });
                    }
                },
                error: function(xhr, status, error) {
                    Swal.close();
                    console.error('Error al actualizar:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error al conectar con el servidor: ' + error,
                        confirmButtonColor: '#d33'
                    });
                }
            });
        });


        // 2. EDITAR VISITA SOCIAL (VIVIENDA)
        $(document).on('click', '.edit-vivienda-btn', function(e) {
            e.preventDefault();
            const cedula = $(this).data('cedula');
            const nombre = $(this).data('nombre');
            
            // Verificar si el registro tiene visita social
            const fila = $(this).closest('tr');
            const tieneVivienda = fila.find('.badge-superacion, .badge-atencion, .badge-aliados, .badge-estancamiento, .badge-estabilidad').length > 0;
            
            // Si no tiene visita social (aparece "Falta visita social")
            if (!tieneVivienda) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Visita social no registrada',
                    text: 'Esta persona aún no tiene una visita social registrada. No se puede editar.',
                    confirmButtonColor: '#2d8659'
                });
                return; // Salir de la función
            }
            
            // Si tiene visita social, continuar con el proceso normal
            // Cambiar vista
            $('.page').hide();
            $('#edit-vivienda-page').show();
            
            // Mostrar loader
            Swal.fire({
                title: 'Cargando datos...',
                didOpen: () => Swal.showLoading(),
                allowOutsideClick: false
            });
            
            // Generar checkboxes de servicios estáticos
            const serviciosOpts = ['Agua', 'Electricidad', 'Servicio de cable / SimpleTV / Multitel', 'Internet', 'Gas', 'Transporte propio', 'Transporte público', 'Servicio de recolección de desechos', 'Pozo séptico', 'Cloacas', 'Otro'];
            populateCheckboxes('edit-viv-servicios-container', 'servicios', serviciosOpts, ''); // Se llenan con los datos reales luego

            // Generar estructura de enseres
            generateEnseresEditStructure();
            
            // Llenar datos básicos
            $('#edit-viv-cedula').val(cedula);
            $('#edit-viv-nombre_completo').val(nombre);
            $('#edit-viv-cedula_readonly').val(cedula);

            // Cargar datos de vivienda
            $.ajax({
                url: 'obtener_registro_vivienda.php',
                type: 'POST',
                data: { cedula: cedula },
                dataType: 'json',
                success: function(response) {
                    Swal.close();
                    
                    if (!response.success) {
                        // Si no hay registro, mostramos un mensaje pero permitimos continuar
                        Swal.fire({
                            icon: 'info',
                            title: 'Sin registro previo',
                            text: response.message || 'No se encontró registro de vivienda. Puede crear uno nuevo.',
                            confirmButtonColor: '#2d8659'
                        });
                        return;
                    }
                    
                    const data = response.data;
                    
                    // Llenar campos básicos
                    $('#form-edit-vivienda input:not([type="checkbox"]), #form-edit-vivienda select, #form-edit-vivienda textarea').each(function() {
                        const name = $(this).attr('name');
                        if (name && data[name] !== undefined) {
                            $(this).val(data[name]);
                        }
                    });

                    // Llenar Checkboxes Servicios
                    populateCheckboxes('edit-viv-servicios-container', 'servicios', serviciosOpts, data.servicios || '');
                    
                    // Llenar Enseres
                    const enseresList = [
                        'cocina', 'nevera', 'freezer', 'lavadora', 'licuadora', 'microondas', 'radio', 'tv', 
                        'computadora', 'ventilador', 'aire', 'utensilios', 'cama_colchones', 'cama_colchonetas', 
                        'comedor', 'sala', 'gavetero', 'mesa_noche', 'porche'
                    ];
                    
                    enseresList.forEach(ens => {
                        if($(`#edit-viv-${ens}_tiene`).length) {
                            $(`#edit-viv-${ens}_tiene`).val(data[ens + '_tiene'] || 'No');
                            $(`#edit-viv-${ens}_estado`).val(data[ens + '_estado'] || '');
                            $(`#edit-viv-${ens}_tenencia`).val(data[ens + '_tenencia'] || '');
                            
                            // Habilitar/deshabilitar según si tiene
                            const tiene = data[ens + '_tiene'];
                            if(tiene === 'No') {
                                $(`#edit-viv-${ens}_estado`).prop('disabled', true).val('');
                                $(`#edit-viv-${ens}_tenencia`).prop('disabled', true).val('');
                            } else {
                                $(`#edit-viv-${ens}_estado`).prop('disabled', false);
                                $(`#edit-viv-${ens}_tenencia`).prop('disabled', false);
                            }
                        }
                    });

                    // Inicializar dependencias
                    setTimeout(function() {
                        $('#edit-viv-tenencia_vivienda').trigger('change');
                        $('#edit-viv-material_paredes').trigger('change');
                        $('#edit-viv-material_pisos').trigger('change');
                        $('#edit-viv-material_techo').trigger('change');
                        $('#edit-viv-requiere_mejoras').trigger('change');
                    }, 100);

                },
                error: function(xhr, status, error) {
                    Swal.close();
                    console.error('Error al cargar vivienda:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudo cargar el registro de vivienda: ' + error,
                        confirmButtonColor: '#d33'
                    });
                    // No volvemos al dashboard, permitimos que el usuario cree un nuevo registro
                }
            });
        });

        function generateEnseresEditStructure() {
            const container = $('#edit-viv-enseres-container');
            if(container.children().length > 0) return; // Ya generado

            const enseresNombres = {
                cocina: 'Cocina', nevera: 'Nevera', freezer: 'Freezer', lavadora: 'Lavadora',
                licuadora: 'Licuadora', microondas: 'Microondas', radio: 'Radio', tv: 'Televisión',
                computadora: 'Computadora/Tablet', ventilador: 'Ventilador', aire: 'Aire Acondicionado',
                utensilios: 'Utensilios básicos', cama_colchones: 'Cama colchones', cama_colchonetas: 'Cama colchonetas',
                comedor: 'Juego comedor', sala: 'Juego sala', gavetero: 'Gavetero', mesa_noche: 'Mesa noche', porche: 'Porche'
            };

            let html = '<div class="row">';
            let count = 0;
            
            for (const [key, label] of Object.entries(enseresNombres)) {
                if (count > 0 && count % 3 === 0) html += '</div><div class="row mt-3">';
                
                html += `
                    <div class="col-md-4">
                        <div class="card p-3 mb-2 h-100">
                            <h6 class="text-success">${label}</h6>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label>Tiene</label>
                                    <select class="form-select form-select-sm" name="${key}_tiene" id="edit-viv-${key}_tiene" onchange="toggleEnserEdit('${key}', this.value)">
                                        <option value="Si">Sí</option>
                                        <option value="No">No</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label>Estado</label>
                                    <select class="form-select form-select-sm" name="${key}_estado" id="edit-viv-${key}_estado" disabled>
                                        <option value="Si">Bueno</option>
                                        <option value="No">Malo</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label>Tenencia</label>
                                    <select class="form-select form-select-sm" name="${key}_tenencia" id="edit-viv-${key}_tenencia" disabled>
                                        <option value="">Seleccionar</option>
                                        <option value="Propio">Propio</option>
                                        <option value="Prestado">Prestado</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                count++;
            }
            html += '</div>';
            container.html(html);
        }

        window.toggleEnserEdit = function(key, val) {
            if(val === 'No') {
                $(`#edit-viv-${key}_estado`).prop('disabled', true).val('');
                $(`#edit-viv-${key}_tenencia`).prop('disabled', true).val('');
            } else {
                $(`#edit-viv-${key}_estado`).prop('disabled', false);
                $(`#edit-viv-${key}_tenencia`).prop('disabled', false);
            }
        };

        $('#cancel-edit-vivienda, #cancel-edit-vivienda-btn').click(function() {
            $('#edit-vivienda-page').hide();
            $('#dashboard-page').show();
        });

         $('#form-edit-vivienda').on('submit', function(e) {
            e.preventDefault();
            
            Swal.fire({
                title: 'Guardando...',
                didOpen: () => Swal.showLoading(),
                allowOutsideClick: false
            });

            // Serializar el formulario
            const formData = $(this).serialize();
            
            console.log('Datos de vivienda a enviar:', formData); // Para depuración
            
            $.ajax({
                url: 'actualizar_registro_vivienda.php',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(res) {
                    Swal.close();
                    if (res.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Éxito',
                            text: res.message || 'Visita social actualizada correctamente',
                            confirmButtonColor: '#2d8659'
                        }).then(() => {
                            $('#edit-vivienda-page').hide();
                            $('#dashboard-page').show();
                            registrosTable.ajax.reload(); // Recargar por si cambió algún estado visible
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: res.message || 'No se pudo actualizar la visita social',
                            confirmButtonColor: '#d33'
                        });
                    }
                },
                error: function(xhr, status, error) {
                    Swal.close();
                    console.error('Error al actualizar vivienda:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error al conectar con el servidor: ' + error,
                        confirmButtonColor: '#d33'
                    });
                }
            });
        });

        });

        // Manejar clic en botón Ver Detalles
         $('#registros-table tbody').on('click', '.btn-view', function() {
            const id = $(this).data('id');
            
            // Reiniciar el contenido del modal para mostrar el spinner
            $('#modal-body-content').html(`
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                </div>
            `);
            
            // Mostrar la modal
            $('#modalDetallesRegistro').modal('show');
            
            // Llamada AJAX para obtener los datos completos
            $.ajax({
                url: 'obtener_detalles_registro.php', // Nuevo script que crearemos
                type: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(response) {
                    // Llenar la modal con los datos recibidos
                    mostrarDetallesEnModal(response);
                },
                error: function(xhr, status, error) {
                    // Mostrar un mensaje de error en la modal
                    $('#modal-body-content').html(`
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Error: No se pudieron cargar los detalles del registro. Por favor, inténtelo de nuevo.
                        </div>
                    `);
                    console.error("Error al cargar detalles:", error);
                }
            });
        });

       // Función para formatear y mostrar los datos en la modal
       function mostrarDetallesEnModal(data) {
           let html = '';

           // Función auxiliar para crear una tabla
           function crearTabla(titulo, filas) {
               let tablaHTML = `
                   <h5 class="text-success mb-3"><i class="fas fa-table me-2"></i>${titulo}</h5>
                   <table class="table table-bordered table-striped">
                       <tbody>
                           ${filas.map(fila => `<tr><td>${fila.label}</td><td>${fila.value}</td></tr>`).join('')}
                       </tbody>
                   </table>
               `;
               return tablaHTML;
           }

           // Sección 1: Datos Personales
           let filasPersonales = [
               { label: 'Nombre Completo:', value: data.nombre_completo },
               { label: 'Cédula:', value: 'V-' + data.cedula },
               { label: 'Género:', value: data.genero },
               { label: 'Edad:', value: data.edad + ' años' },
               { label: 'Estado Civil:', value: data.estado_civil },
               { label: 'Teléfono:', value: data.telefono },
               { label: 'Dirección:', value: `${data.municipio}, ${data.comunidad}, ${data.sector}` },
               // CAMPOS AGREGADOS
               { label: 'Nivel Educativo:', value: data.nivel_educativo },
               { label: 'Capacitación Continua:', value: data.capacitacion_continua },
               // FIN CAMPOS AGREGADOS
               { label: 'Redes Sociales:', value: data.redes_sociales }
           ];
           html += crearTabla('Datos Personales', filasPersonales);

           // Sección 2: Datos Laborales
           let filasLaborales = [
               { label: 'Cargo:', value: data.cargo },
               { label: 'Fecha de Ingreso:', value: data.fecha_ingreso },
               { label: 'Tipo de Contrato:', value: data.tipo_contrato },
               { label: 'Unidad Organizativa:', value: data.unidad_organizativa },
               { label: 'Jornada Laboral:', value: data.jornada_laboral },
               { label: 'Salario:', value: '$' + data.salario },
               { label: 'Periodicidad de Pago:', value: data.periodicidad_pago },
               { label: 'Condiciones Especiales:', value: data.condiciones_especiales }
           ];
           html += crearTabla('Datos Laborales', filasLaborales);

           // Sección 3: Composición Familiar
           let filasFamiliares = [
               { label: 'Cantidad de Personas en el Hogar:', value: data.cantidad_personas },
               { label: 'Personas que Aportan:', value: data.cantidad_aportan },
               { label: 'Ocupación de Quienes Aportan:', value: data.ocupacion_aportan },
               { label: 'Ingreso Mensual Familiar:', value: '$' + data.ingreso_mensual_familiar },
               { label: 'Necesidad más Inmediata:', value: data.necesidad_mas_inmediata }
           ];
           html += crearTabla('Composición Familiar', filasFamiliares);

           // Sección 4: Familiares
           if (data.familiares && data.familiares.length > 0) {
               html += `<h5 class="text-success mb-3"><i class="fas fa-users me-2"></i>Detalle de Familiares</h5>`;
               data.familiares.forEach((familiar, index) => {
                   let filasFamiliar = [
                       { label: 'Nombre:', value: familiar.nombre },
                       { label: 'Parentesco:', value: familiar.parentesco },
                       { label: 'Edad:', value: familiar.edad },
                       { label: 'Escolaridad:', value: familiar.escolaridad },
                       { label: 'Ocupación:', value: familiar.ocupacion },
                       { label: 'Depende de Usted:', value: familiar.depende }
                   ];
                   if (familiar.depende === 'si') {
                       filasFamiliar.push({ label: 'Tipo de Dependencia:', value: familiar.tipo_dependencia });
                   }
                   html += `
                       <div class="card mb-3">
                           <div class="card-header">Familiar ${index + 1}</div>
                           <div class="card-body p-0">
                               <table class="table table-bordered table-striped mb-0">
                                   <tbody>
                                       ${filasFamiliar.map(fila => `<tr><td>${fila.label}</td><td>${fila.value}</td></tr>`).join('')}
                                   </tbody>
                               </table>
                           </div>
                       </div>
                   `;
               });
           }

           // Sección 5: Salud
           let filasSalud = [
               { label: 'Estado General de Salud:', value: data.estado_salud },
               { label: 'Padece Enfermedad Crónica:', value: data.enfermedad_cronica }
           ];
           if (data.enfermedad_cronica === 'si') {
               filasSalud.push({ label: 'Descripción de la Enfermedad:', value: data.descripcion_enfermedad });
           }
           filasSalud.push(
               { label: 'Acceso a Servicios de Salud:', value: data.acceso_salud },
               { label: 'Discapacidad:', value: data.discapacidad }
           );
           if (data.discapacidad === 'si') {
               filasSalud.push({ label: 'Descripción de la Discapacidad:', value: data.descripcion_discapacidad });
           }
           filasSalud.push(
               { label: 'Antecedentes Médicos:', value: data.antecedentes_medicos },
               { label: 'Otro Antecedente:', value: data.especificar_antecedente }
           );
           html += crearTabla('Salud', filasSalud);

           // Sección 6: Vida Socioafectiva
           let filasSocioafectiva = [
               { label: 'Pasatiempos e Intereses:', value: data.pasatiempos },
               { label: 'Situaciones que le Hacen Feliz:', value: data.situaciones_feliz },
               { label: 'Situaciones que le Hacen Sentir Triste:', value: data.situaciones_triste },
               { label: 'Situaciones que le Hacen Enojar:', value: data.situaciones_enojo },
               { label: 'Cómo Resuelve Problemas:', value: data.resolver_problemas },
               { label: 'Tiene Pareja:', value: data.tiene_pareja }
           ];
           if (data.tiene_pareja === 'si') {
               filasSocioafectiva.push({ label: 'Relación con Pareja:', value: data.relacion_pareja });
           }
           filasSocioafectiva.push(
               { label: 'Tiene Hijos:', value: data.tiene_hijos }
           );
           if (data.tiene_hijos === 'si') {
               filasSocioafectiva.push(
                   { label: 'Cantidad de Hijos:', value: data.cantidad_hijos },
                   { label: 'Relación con Hijos:', value: data.relacion_hijos }
               );
           }
           filasSocioafectiva.push(
               { label: 'Relación con el Resto de la Familia:', value: data.relacion_familia },
               { label: 'Sueños:', value: data.suenos },
               { label: 'Visión de Futuro:', value: data.futuro }
           );
           html += crearTabla('Vida Socioafectiva', filasSocioafectiva);

           // Sección 7: Entorno Comunitario
           let filasComunitario = [
               { label: 'Centro de Salud Cercano:', value: data.centro_salud },
               { label: 'Escuela Cercana:', value: data.escuela },
               { label: 'Cooperativa Agrícola Cercana:', value: data.cooperativa },
               { label: 'Consejo Comunal u Organización Vecinal:', value: data.consejo_comunal },
               { label: 'ONG o Fundaciones Cercanas:', value: data.ong },
               { label: 'Nivel de Integración Comunitaria:', value: data.nivel_integracion }
           ];
           html += crearTabla('Entorno Comunitario', filasComunitario);

           // Sección 8: Proyecto San José en Casa
           let filasProyecto = [
               { label: 'Inversión de Apoyo (si lo recibiera):', value: data.prestamo_inversion },
               { label: '¿Posee algún Préstamo Activo?:', value: data.prestamo_activo }
           ];
           if (data.prestamo_activo === 'si') {
               filasProyecto.push(
                   { label: 'Modalidad de Préstamo:', value: data.modalidad_prestamo },
                   { label: 'Monto del Préstamo:', value: data.monto_prestamo }
               );
           }
           html += crearTabla('Proyecto San José en Casa', filasProyecto);

           // Sección 9: Observaciones Finales
           let filasObservaciones = [
               { label: 'Observaciones:', value: data.observaciones.replace(/\n/g, '<br>') }
           ];
           html += crearTabla('Observaciones Finales', filasObservaciones);

           // Sección 10: Datos de Vivienda (NUEVA SECCIÓN)
           if (data.vivienda) {
               // Condiciones de Habitabilidad
               let filasHabitabilidad = [
                   { label: 'Tipo de vivienda:', value: data.vivienda.tipo_vivienda },
                   { label: 'Tenencia de la vivienda:', value: data.vivienda.tenencia_vivienda }
               ];
               
               if (data.vivienda.tenencia_vivienda !== 'Propia') {
                   filasHabitabilidad.push({ label: '¿Dispones de un terreno para construir?:', value: data.vivienda.dispones_terreno });
               }
               
               filasHabitabilidad.push(
                   { label: 'Número de habitaciones:', value: data.vivienda.num_habitaciones },
                   { label: 'Material predominante de las paredes:', value: data.vivienda.material_paredes }
               );
               
               if (data.vivienda.material_paredes === 'Otro') {
                   filasHabitabilidad.push({ label: 'Otro material de las paredes:', value: data.vivienda.otro_material_paredes });
               }
               
               filasHabitabilidad.push({ label: 'Material predominante de los pisos:', value: data.vivienda.material_pisos });
               
               if (data.vivienda.material_pisos === 'Otro') {
                   filasHabitabilidad.push({ label: 'Otro material del piso:', value: data.vivienda.otro_material_pisos });
               }
               
               filasHabitabilidad.push({ label: 'Material predominante del techo:', value: data.vivienda.material_techo });
               
               if (data.vivienda.material_techo === 'Otro') {
                   filasHabitabilidad.push({ label: 'Otro material del techo:', value: data.vivienda.otro_material_techo });
               }
               
               filasHabitabilidad.push(
                   { label: '¿Has planificado la compra de una vivienda?:', value: data.vivienda.planificado_compra },
                   { label: '¿Has planificado hacer reparaciones y/o mejoras?:', value: data.vivienda.planificado_reparaciones }
               );
               
               html += crearTabla('Condiciones de Habitabilidad', filasHabitabilidad);

               // Servicios
               let servicios = [];
               if (data.vivienda.servicios) {
                   servicios = data.vivienda.servicios.split(',');
               }
               
               let filasServicios = [
                   { label: 'Servicios disponibles:', value: servicios.join(', ') },
                   { label: '¿La vivienda está en condiciones de limpieza y orden?:', value: data.vivienda.vivienda_limpieza }
               ];
               
               if (data.vivienda.servicios && data.vivienda.servicios.includes('Otro')) {
                   filasServicios.push({ label: 'Otro servicio:', value: data.vivienda.otro_servicio });
               }
               
               html += crearTabla('Servicios', filasServicios);

               // Enseres
               html += `<h5 class="text-success mb-3"><i class="fas fa-couch me-2"></i>Enseres</h5>`;
               
               const enseres = [
                   { nombre: 'Cocina', tiene: data.vivienda.cocina_tiene, estado: data.vivienda.cocina_estado, tenencia: data.vivienda.cocina_tenencia },
                   { nombre: 'Nevera', tiene: data.vivienda.nevera_tiene, estado: data.vivienda.nevera_estado, tenencia: data.vivienda.nevera_tenencia },
                   { nombre: 'Freezer', tiene: data.vivienda.freezer_tiene, estado: data.vivienda.freezer_estado, tenencia: data.vivienda.freezer_tenencia },
                   { nombre: 'Lavadora', tiene: data.vivienda.lavadora_tiene, estado: data.vivienda.lavadora_estado, tenencia: data.vivienda.lavadora_tenencia },
                   { nombre: 'Licuadora', tiene: data.vivienda.licuadora_tiene, estado: data.vivienda.licuadora_estado, tenencia: data.vivienda.licuadora_tenencia },
                   { nombre: 'Microondas', tiene: data.vivienda.microondas_tiene, estado: data.vivienda.microondas_estado, tenencia: data.vivienda.microondas_tenencia },
                   { nombre: 'Radio', tiene: data.vivienda.radio_tiene, estado: data.vivienda.radio_estado, tenencia: data.vivienda.radio_tenencia },
                   { nombre: 'Televisión', tiene: data.vivienda.tv_tiene, estado: data.vivienda.tv_estado, tenencia: data.vivienda.tv_tenencia },
                   { nombre: 'Computadora/Tablet', tiene: data.vivienda.computadora_tiene, estado: data.vivienda.computadora_estado, tenencia: data.vivienda.computadora_tenencia },
                   { nombre: 'Ventilador', tiene: data.vivienda.ventilador_tiene, estado: data.vivienda.ventilador_estado, tenencia: data.vivienda.ventilador_tenencia },
                   { nombre: 'Aire acondicionado', tiene: data.vivienda.aire_tiene, estado: data.vivienda.aire_estado, tenencia: data.vivienda.aire_tenencia },
                   { nombre: 'Utensilios básicos de cocina', tiene: data.vivienda.utensilios_tiene, estado: data.vivienda.utensilios_estado, tenencia: data.vivienda.utensilios_tenencia },
                   { nombre: 'Cama con colchones', tiene: data.vivienda.cama_colchones_tiene, estado: data.vivienda.cama_colchones_estado, tenencia: data.vivienda.cama_colchones_tenencia },
                   { nombre: 'Cama con colchonetas', tiene: data.vivienda.cama_colchonetas_tiene, estado: data.vivienda.cama_colchonetas_estado, tenencia: data.vivienda.cama_colchonetas_tenencia },
                   { nombre: 'Juego de comedor', tiene: data.vivienda.comedor_tiene, estado: data.vivienda.comedor_estado, tenencia: data.vivienda.comedor_tenencia },
                   { nombre: 'Juego de sala', tiene: data.vivienda.sala_tiene, estado: data.vivienda.sala_estado, tenencia: data.vivienda.sala_tenencia },
                   { nombre: 'Gavetero', tiene: data.vivienda.gavetero_tiene, estado: data.vivienda.gavetero_estado, tenencia: data.vivienda.gavetero_tenencia },
                   { nombre: 'Mesa de noche', tiene: data.vivienda.mesa_noche_tiene, estado: data.vivienda.mesa_noche_estado, tenencia: data.vivienda.mesa_noche_tenencia },
                   { nombre: 'Porche', tiene: data.vivienda.porche_tiene, estado: data.vivienda.porche_estado, tenencia: data.vivienda.porche_tenencia }
               ];
               
               let enseresHTML = '<div class="row">';
               
               enseres.forEach(enser => {
                   if (enser.tiene === 'Si') {
                       enseresHTML += `
                           <div class="col-md-6 col-lg-4 mb-3">
                               <div class="card">
                                   <div class="card-header bg-light">
                                       <h6 class="mb-0">${enser.nombre}</h6>
                                   </div>
                                   <div class="card-body p-2">
                                       <table class="table table-sm mb-0">
                                           <tr>
                                               <td>En buen estado:</td>
                                               <td>${enser.estado}</td>
                                           </tr>
                                           <tr>
                                               <td>Tenencia:</td>
                                               <td>${enser.tenencia}</td>
                                           </tr>
                                       </table>
                                   </div>
                               </div>
                           </div>
                       `;
                   }
               });
               
               enseresHTML += '</div>';
               html += enseresHTML;

               // Mejoras
               let filasMejoras = [
                   { label: 'Condiciones estructurales:', value: data.vivienda.condiciones_estructurales },
                   { label: 'Requiere mejoras:', value: data.vivienda.requiere_mejoras }
               ];
               
               if (data.vivienda.requiere_mejoras === 'Si') {
                   filasMejoras.push({ label: 'Mejoras necesarias:', value: data.vivienda.mejoras_necesarias });
               }
               
               html += crearTabla('Mejoras de Vivienda', filasMejoras);
           } else {
               // Mostrar mensaje si no hay registro de vivienda
               html += `
                   <div class="alert alert-warning" role="alert">
                       <i class="fas fa-exclamation-triangle me-2"></i>
                       Aún no se ha registrado la visita social para esta persona.
                   </div>
               `;
           }

           // Insertar todo el HTML en el cuerpo de la modal
           $('#modal-body-content').html(html);
       }
    </script>

    <!-- Modal para mostrar detalles del registro -->
    <div class="modal fade" id="modalDetallesRegistro" tabindex="-1" aria-labelledby="modalDetallesRegistroLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="modalDetallesRegistroLabel">
                        <i class="fas fa-user me-2"></i>Detalles Completos del Registro
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="modal-body-content">
                    <!-- El contenido se cargará aquí dinámicamente con JavaScript -->
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Cargando...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>