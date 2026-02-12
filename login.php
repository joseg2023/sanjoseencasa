<?php
 $alert = '';
session_start();

if (isset($_SESSION['active'])) {
    header('location: dashboard.php');
    exit(); // Asegurarse de que el script se detenga después de la redirección
} else {
    if (!empty($_POST)) {
        if (empty($_POST['usuario']) || empty($_POST['clave'])) {
            $alert = '<div class="alert-custom alert-warning" role="alert">
                        <div class="alert-icon">
                          <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="alert-content">
                          <h4>Campos incompletos</h4>
                          <p>Por favor, ingrese su usuario y su contraseña para continuar.</p>
                        </div>
                        <button type="button" class="alert-close" data-dismiss="alert">
                          <i class="fas fa-times"></i>
                        </button>
                      </div>';
        } else {
            // Configuración de la conexión a la base de datos
            $servername = "localhost";
            $username = "root";
            $password = "";
            $dbname = "db_sanjose_encasa";

            // Crear la conexión
            $conexion = new mysqli($servername, $username, $password, $dbname);

            // Verificar la conexión
            if ($conexion->connect_error) {
                $alert = '<div class="alert-custom alert-danger" role="alert">
                            <div class="alert-icon">
                              <i class="fas fa-times-circle"></i>
                            </div>
                            <div class="alert-content">
                              <h4>Error de conexión</h4>
                              <p>No se pudo conectar a la base de datos. Inténtelo más tarde.</p>
                            </div>
                            <button type="button" class="alert-close" data-dismiss="alert">
                              <i class="fas fa-times"></i>
                            </button>
                          </div>';
            } else {
                $conexion->set_charset("utf8");
                
                // Escapar las entradas para prevenir inyección SQL
                $user = mysqli_real_escape_string($conexion, $_POST['usuario']);
                $clave = mysqli_real_escape_string($conexion, $_POST['clave']);
                
                // Consulta para verificar usuario y contraseña
                $query = mysqli_query($conexion, "SELECT * FROM user WHERE usuario = '$user' AND clave = '$clave'");
                
                if ($query) {
                    $resultado = mysqli_num_rows($query);
                    
                    if ($resultado > 0) {
                        $dato = mysqli_fetch_array($query);
                        $_SESSION['active'] = true;
                        $_SESSION['id_user'] = $dato['id_user'];
                        $_SESSION['nombre'] = $dato['nombre_apellido'];
                        $_SESSION['cedula'] = $dato['cedula'];
                        $_SESSION['user'] = $dato['usuario'];
                        $_SESSION['pass'] = $dato['clave'];

                        // No almacenar la contraseña en la sesión por seguridad
                        
                        mysqli_close($conexion);
                        header('location: dashboard.php');
                        exit(); // Asegurarse de que el script se detenga después de la redirección
                    } else {
                        $alert = '<div class="alert-custom alert-danger" role="alert">
                                    <div class="alert-icon">
                                      <i class="fas fa-times-circle"></i>
                                    </div>
                                    <div class="alert-content">
                                      <h4>Credenciales incorrectas</h4>
                                      <p>El usuario o la contraseña que ha ingresado no son válidos. Por favor, inténtelo de nuevo.</p>
                                    </div>
                                    <button type="button" class="alert-close" data-dismiss="alert">
                                      <i class="fas fa-times"></i>
                                    </button>
                                  </div>';
                        session_destroy();
                    }
                } else {
                    $alert = '<div class="alert-custom alert-danger" role="alert">
                                <div class="alert-icon">
                                  <i class="fas fa-times-circle"></i>
                                </div>
                                <div class="alert-content">
                                  <h4>Error en la consulta</h4>
                                  <p>Ocurrió un error al verificar sus credenciales. Inténtelo más tarde.</p>
                                </div>
                                <button type="button" class="alert-close" data-dismiss="alert">
                                  <i class="fas fa-times"></i>
                                </button>
                              </div>';
                }
                
                mysqli_close($conexion);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Panel de Administración - Proyecto San José en Casa</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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
            background-color: white;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
        }
        
        /* Patrón de fondo sutil */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(77, 175, 80, 0.03) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(45, 134, 89, 0.03) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(30, 94, 62, 0.03) 0%, transparent 50%);
            z-index: 0;
        }
        
        .login-container {
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 90%;
            max-width: 420px;
            z-index: 1;
            position: relative;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .login-header {
            background: linear-gradient(135deg, var(--verde-oscuro), var(--verde-medio));
            color: white;
            padding: 35px 20px;
            text-align: center;
            position: relative;
        }
        
        .login-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--verde-claro), var(--verde-medio));
        }
        
        .login-header h3 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .login-header p {
            margin: 8px 0 0;
            opacity: 0.9;
            font-size: 0.95rem;
        }
        
        .login-body {
            padding: 35px 30px;
        }
        
        .form-group {
            margin-bottom: 22px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--verde-oscuro);
            font-weight: 500;
            font-size: 0.95rem;
        }
        
        .form-control {
            width: 100%;
            padding: 14px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
            background-color: #fafafa;
        }
        
        .form-control:focus {
            border-color: var(--verde-medio);
            box-shadow: 0 0 0 0.2rem rgba(77, 175, 80, 0.25);
            outline: none;
            background-color: white;
        }
        
        .btn-login {
            background: linear-gradient(135deg, var(--verde-medio), var(--verde-claro));
            color: white;
            border: none;
            padding: 14px 20px;
            font-size: 16px;
            font-weight: 500;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .btn-login:hover {
            background: linear-gradient(135deg, var(--verde-oscuro), var(--verde-medio));
            transform: translateY(-2px);
            box-shadow: 0 7px 20px rgba(77, 175, 80, 0.3);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .login-footer {
            padding: 20px 30px;
            background-color: var(--verde-muy-claro);
            text-align: center;
            font-size: 13px;
            color: var(--verde-oscuro);
        }
        
        .login-footer a {
            color: var(--verde-medio);
            text-decoration: none;
            font-weight: 500;
        }
        
        .login-footer a:hover {
            text-decoration: underline;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .remember-me input[type="checkbox"] {
            margin-right: 10px;
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .remember-me label {
            margin: 0;
            cursor: pointer;
            font-size: 0.95rem;
        }
        
        .password-toggle {
            position: relative;
        }
        
        .password-toggle i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #888;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .password-toggle i:hover {
            color: var(--verde-medio);
        }
        
        /* Alertas personalizadas */
        .alert-custom {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            position: relative;
        }
        
        .alert-warning {
            background-color: #fff3cd;
            border: 1px solid #ffeeba;
            color: #856404;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        
        .alert-icon {
            margin-right: 15px;
            font-size: 1.2rem;
        }
        
        .alert-content h4 {
            margin: 0 0 5px 0;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .alert-content p {
            margin: 0;
            font-size: 0.9rem;
        }
        
        .alert-close {
            position: absolute;
            top: 10px;
            right: 10px;
            background: none;
            border: none;
            font-size: 1rem;
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.3s;
        }
        
        .alert-close:hover {
            opacity: 1;
        }
        
        /* Responsive Design */
        @media (max-width: 480px) {
            .login-container {
                width: 95%;
                margin: 20px;
                border-radius: 12px;
            }
            
            .login-header {
                padding: 30px 15px;
            }
            
            .login-header h3 {
                font-size: 1.3rem;
            }
            
            .login-header p {
                font-size: 0.9rem;
            }
            
            .login-body {
                padding: 25px 20px;
            }
            
            .form-control {
                padding: 12px 15px;
                font-size: 15px;
            }
            
            .btn-login {
                padding: 12px 20px;
                font-size: 15px;
            }
            
            .login-footer {
                padding: 15px 20px;
                font-size: 12px;
            }
        }
        
        @media (max-width: 360px) {
            .login-container {
                width: 98%;
                margin: 10px;
            }
            
            .login-header {
                padding: 25px 10px;
            }
            
            .login-body {
                padding: 20px 15px;
            }
            
            .form-group {
                margin-bottom: 18px;
            }
        }
        
        /* Animaciones adicionales */
        .login-container {
            animation: fadeInUp 0.6s ease-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Efecto hover en el contenedor */
        .login-container:hover {
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
        }
        
        /* Iconos mejorados */
        .form-group label i {
            color: var(--verde-medio);
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h3><i class="fas fa-leaf me-2"></i> San José en Casa</h3>
            <p>Panel de Administración</p>
        </div>
        
        <div class="login-body">
            <?php if (!empty($alert)) { echo $alert; } ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="usuario"><i class="fas fa-user"></i>Usuario</label>
                    <input type="text" id="usuario" name="usuario" class="form-control" placeholder="Ingrese su usuario" required>
                </div>
                
                <div class="form-group">
                    <label for="clave"><i class="fas fa-lock"></i>Contraseña</label>
                    <div class="password-toggle">
                        <input type="password" id="clave" name="clave" class="form-control" placeholder="Ingrese su contraseña" required>
                        <i class="fas fa-eye" id="toggle-password"></i>
                    </div>
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt me-2"></i>Iniciar Sesión
                </button>
            </form>
        </div>
        
        <div class="login-footer">
            <p>Proyecto San José en Casa &copy; 2025</p>
        </div>
    </div>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Toggle para mostrar/ocultar contraseña
            $('#toggle-password').click(function() {
                const passwordField = $('#clave');
                const passwordType = passwordField.attr('type');
                
                if (passwordType === 'password') {
                    passwordField.attr('type', 'text');
                    $(this).removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    passwordField.attr('type', 'password');
                    $(this).removeClass('fa-eye-slash').addClass('fa-eye');
                }
            });
            
            // Cerrar alertas personalizadas
            $('.alert-close').click(function() {
                $(this).closest('.alert-custom').fadeOut();
            });
        });
    </script>
</body>
</html>