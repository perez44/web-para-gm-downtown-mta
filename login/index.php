<?php
require_once "auxiliar.php";

// Si ya está autenticado, redirigir al dashboard
if (isset($_SESSION['userID']) && isset($_SESSION['token'])) {
    if (verificarSesion()) {
        header('Location: dashboard.php');
        exit();
    }
}

// Manejar solicitudes AJAX de recuperación de cuenta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    // Verificar serial y obtener usuario
    if ($_POST['action'] === 'verify_serial') {
        $serial = sanitizarEntrada($_POST['serial'] ?? '');
        
        if (empty($serial)) {
            echo json_encode(['success' => false, 'message' => 'Serial inválido']);
            exit();
        }
        
        $enlace = obtenerEnlaceADBIG();
        if (!$enlace) {
            echo json_encode(['success' => false, 'message' => 'Error de conexión']);
            exit();
        }
        
        // Buscar usuario por serial
        $sql = "SELECT userID, username FROM wcf1_user WHERE regSerial = ?";
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $serial);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $userID, $username);
            
            if (mysqli_stmt_fetch($stmt)) {
                mysqli_stmt_close($stmt);
                mysqli_close($enlace);
                echo json_encode(['success' => true, 'usuario' => $username, 'userID' => $userID]);
            } else {
                mysqli_stmt_close($stmt);
                mysqli_close($enlace);
                echo json_encode(['success' => false, 'message' => 'Serial no encontrado en el sistema']);
            }
        } else {
            mysqli_close($enlace);
            echo json_encode(['success' => false, 'message' => 'Error en la consulta']);
        }
        exit();
    }
    
    // Cambiar contraseña
    if ($_POST['action'] === 'recover_password') {
        $serial = sanitizarEntrada($_POST['serial'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($serial) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
            exit();
        }
        
        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres']);
            exit();
        }
        
        $resultado = recuperarCuentaPorSerial($serial, $password);
        echo json_encode($resultado);
        exit();
    }
}

// Procesar login si se envió formulario
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = sanitizarEntrada($_POST['usuario'] ?? '');
    $clave = $_POST['clave'] ?? '';
    
    if (empty($usuario) || empty($clave)) {
        $error = 'Por favor ingresa usuario y contraseña';
    } elseif (comprobarDatosIG($usuario, $clave)) {
        $userID = obtenerUsuarioID($usuario);
        
        if ($userID > 0) {
            // Crear sesión segura
            $_SESSION['userID'] = $userID;
            $_SESSION['username'] = $usuario;
            $_SESSION['token'] = generarToken();
            $_SESSION['ip'] = obtenerDireccionIP();
            $_SESSION['login_time'] = time();
            
            // Registrar login
            registrarLog('LOGIN_EXITOSO', $userID, "Usuario: $usuario");
            
            // Redirigir al dashboard
            header('Location: dashboard.php');
            exit();
        } else {
            $error = 'Error al obtener datos del usuario';
        }
    } else {
        $error = 'Usuario o contraseña incorrectos';
        registrarLog('LOGIN_FALLIDO', null, "Usuario: $usuario");
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ANTIOQUIA RP | Portal de Autenticación</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ESTILOS BASE BLANCO/NEGRO */
        :root {
            --bg-1: #000000;
            --bg-2: #050505;
            --bg-3: #0a0a0a;
            --card: rgba(0, 0, 0, 0.86);
            --card-border: rgba(255, 255, 255, 0.08);
            --text: #eaffea;
            --muted: #9bd7a2;
            --accent: #00FF1F;
            --accent-2: #00CC18;
            --danger: #ef4444;
            --shadow-strong: 0 25px 70px rgba(2, 6, 23, 0.7);
            --shadow-soft: 0 10px 30px rgba(2, 6, 23, 0.35);
            /* Compatibilidad con variables anteriores */
            --negro-puro: #000000;
            --negro-oscuro: #050505;
            --negro-medio: #0a0a0a;
            --gris-oscuro: #121212;
            --gris-medio: #1a1a1a;
            --gris-claro: #9bd7a2;
            --blanco-puro: #eaffea;
            --blanco-humo: #d9ffd9;
            --blanco-hielo: #c4ffc8;
            --rojo-acento: #ef4444;
            --rojo-error: #ef4444;
            --azul-info: #38bdf8;
            --sombra-pesada: 0 10px 30px rgba(2, 6, 23, 0.45);
            --sombra-intensa: 0 20px 60px rgba(2, 6, 23, 0.6);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Arial', sans-serif;
        }

        html, body {
            height: 100%;
            overflow: hidden;
        }

        body {
            background: radial-gradient(1200px 600px at 10% -10%, rgba(0, 255, 31, 0.08) 0%, transparent 60%),
                        radial-gradient(900px 500px at 90% 10%, rgba(0, 255, 31, 0.06) 0%, transparent 55%),
                        linear-gradient(135deg, var(--bg-1) 0%, var(--bg-2) 45%, var(--bg-3) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            color: var(--text);
        }

        body::before,
        body::after {
            content: '';
            position: absolute;
            width: 380px;
            height: 380px;
            border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, rgba(0, 255, 31, 0.28), rgba(0, 255, 31, 0.04));
            filter: blur(10px);
            z-index: 0;
        }

        body::before {
            top: -120px;
            left: -140px;
        }

        body::after {
            bottom: -140px;
            right: -120px;
        }

        /* CONTENEDOR PRINCIPAL */
        .login-wrapper {
            background: var(--card);
            backdrop-filter: blur(18px);
            border: 1px solid var(--card-border);
            border-radius: 22px;
            max-width: 460px;
            width: 92%;
            max-height: 80vh;
            box-shadow: var(--shadow-strong);
            position: relative;
            z-index: 2;
            animation: slideInDownHard 0.8s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            overflow: hidden;
        }

        .login-container {
            padding: 2.2rem 2rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
        }

        /* ANIMACIONES FUERTES */
        @keyframes slideInDownHard {
            0% {
                opacity: 0;
                transform: translateY(-100px) scale(0.8) rotateX(-90deg);
            }
            70% {
                transform: translateY(10px) scale(1.05) rotateX(5deg);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1) rotateX(0);
            }
        }

        @keyframes shakeHard {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-10px); }
            20%, 40%, 60%, 80% { transform: translateX(10px); }
        }

        @keyframes pulseHard {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        @keyframes glitch {
            0% { transform: translate(0); }
            20% { transform: translate(-2px, 2px); }
            40% { transform: translate(-2px, -2px); }
            60% { transform: translate(2px, 2px); }
            80% { transform: translate(2px, -2px); }
            100% { transform: translate(0); }
        }

        /* HEADER */
        .login-header {
            text-align: center;
            margin-bottom: 1.4rem;
            position: relative;
        }

        .login-logo {
            width: 64px;
            height: 64px;
            margin: 0 auto 0.7rem;
            display: grid;
            place-items: center;
            border-radius: 18px;
            background: linear-gradient(135deg, rgba(0, 255, 31, 0.2), rgba(0, 204, 24, 0.2));
            border: 1px solid rgba(0, 255, 31, 0.4);
            color: var(--text);
            font-size: 1.7rem;
            box-shadow: var(--shadow-soft);
            animation: pulseHard 2.5s infinite;
        }

        .login-title {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text);
            letter-spacing: 2px;
            text-transform: uppercase;
            margin: 0;
        }

        .login-title::after {
            content: '';
            display: block;
            width: 90px;
            height: 4px;
            margin: 0.9rem auto 0;
            border-radius: 999px;
            background: linear-gradient(90deg, var(--accent), var(--accent-2));
        }

        @keyframes slideLine {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .login-subtitle {
            color: var(--muted);
            font-size: 0.9rem;
            margin-top: 0.4rem;
            letter-spacing: 1px;
        }

        /* ENLACE DE RECUPERACIÓN */
        .forgot-password-link {
              display: inline-flex;
              align-items: center;
              justify-content: center;
              gap: 0.5rem;
              margin-top: 0.7rem;
              padding: 0.6rem 0.9rem;
              width: 100%;
              border-radius: 10px;
              border: 1px solid rgba(124, 255, 138, 0.4);
              background: rgba(124, 255, 138, 0.08);
              color: var(--text);
              text-decoration: none;
              font-size: 0.9rem;
              cursor: pointer;
              transition: all 0.25s ease;
        }

        .forgot-password-link:hover {
              transform: translateY(-1px);
              box-shadow: var(--shadow-soft);
        }

        /* MODAL DE RECUPERACIÓN */
        .recovery-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 3000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s;
        }

        .recovery-modal.active {
            display: flex;
        }

        .recovery-content {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 3px solid var(--blanco-puro);
            border-radius: 20px;
            padding: 2.5rem;
            max-width: 450px;
            width: 90%;
            box-shadow: var(--sombra-intensa);
            animation: slideInDownHard 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }

        .recovery-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .recovery-title {
            font-size: 1.8rem;
            font-weight: 900;
            color: var(--blanco-puro);
            text-transform: uppercase;
        }

        .recovery-close {
            background: none;
            border: none;
            color: var(--gris-claro);
            font-size: 2rem;
            cursor: pointer;
            transition: color 0.3s;
        }

        .recovery-close:hover {
            color: var(--rojo-error);
        }

        .recovery-subtitle {
            color: var(--gris-claro);
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .recovery-form {
            display: none;
        }

        .recovery-form.active {
            display: block;
        }

        .recovery-success {
            display: none;
            text-align: center;
        }

        .recovery-success.active {
            display: block;
        }

        .success-icon {
            font-size: 3rem;
            color: #4caf50;
            margin-bottom: 1rem;
        }

        .success-message {
            color: #4caf50;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* FORMULARIO */
        .form-group {
            margin-bottom: 1rem;
            position: relative;
        }

        .form-label {
            display: block;
            color: var(--muted);
            font-weight: 600;
            margin-bottom: 0.55rem;
            letter-spacing: 0.5px;
            font-size: 0.88rem;
        }

        .form-control {
            width: 100%;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 12px;
            padding: 0.95rem 1.1rem;
            font-size: 1rem;
            color: var(--text);
            transition: all 0.25s ease;
            outline: none;
        }

        .form-control:hover {
            border-color: rgba(0, 255, 31, 0.6);
        }

        .form-control:focus {
            border-color: var(--accent);
            background: rgba(15, 23, 42, 0.75);
            box-shadow: 0 0 0 3px rgba(0, 255, 31, 0.15);
            transform: translateY(-1px);
        }

        .form-control::placeholder {
            color: var(--muted);
        }

        /* MEJORAR SELECTORES */
        select.form-control {
            width: 100%;
            padding: 0.95rem 2.2rem 0.95rem 1.1rem;
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2300FF1F' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 1.1rem center;
            background-size: 1.1rem;
            cursor: pointer;
        }

        select.form-control option {
            background: #0b1220;
            color: var(--text);
        }

        select.form-control option:checked {
            background: var(--accent);
            color: #0b1220;
        }

        /* BOTÓN */
        .btn-login {
            width: 100%;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            border: none;
            border-radius: 12px;
            padding: 0.9rem;
            font-size: 1rem;
            font-weight: 700;
            color: #0b1220;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            cursor: pointer;
            transition: all 0.25s ease;
            position: relative;
            overflow: hidden;
            margin-top: 0.6rem;
            box-shadow: var(--shadow-soft);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            filter: brightness(1.05);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        /* MENSAJES DE ERROR */
        .error-message {
            background: rgba(239, 68, 68, 0.12);
            border-left: 4px solid var(--danger);
            color: #fecaca;
            padding: 0.9rem 1.2rem;
            border-radius: 10px;
            margin-bottom: 1.2rem;
            animation: shakeHard 0.5s;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .error-message i {
            font-size: 1.2rem;
        }

        /* FOOTER */
        .login-footer {
            text-align: center;
            margin-top: 1.1rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(148, 163, 184, 0.15);
        }

        .footer-text {
            color: var(--muted);
            font-size: 0.88rem;
        }

        .footer-text strong {
            color: var(--text);
            font-weight: 700;
        }

        /* EFECTO DE BORDE ANIMADO */
        .login-container::before {
            content: '';
            position: absolute;
            top: -3px;
            left: -3px;
            right: -3px;
            bottom: -3px;
            background: transparent;
            border-radius: 23px;
            z-index: -1;
            display: none;
        }

        @keyframes borderRotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .login-container::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: inherit;
            border-radius: 20px;
            z-index: -1;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .login-container {
                padding: 2rem;
            }
            
            .login-title {
                font-size: 2rem;
            }
            
            .login-logo {
                width: 64px;
                height: 64px;
                font-size: 1.6rem;
            }
        }

        @media (max-width: 480px) {
            .login-wrapper {
                border-radius: 0;
                max-width: 100%;
            }

            .login-container {
                padding: 1.5rem;
            }

            .login-title {
                font-size: 1.5rem;
            }

            .login-logo {
                width: 56px;
                height: 56px;
                font-size: 1.4rem;
            }
            
            .btn-login {
                padding: 1rem;
                font-size: 1rem;
            }
        }

        /* SISTEMA DE NOTIFICACIONES */
        .notification-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
            pointer-events: none;
        }

        .notification {
            background: rgba(0, 0, 0, 0.9);
            border-left: 4px solid #4caf50;
            border-radius: 8px;
            padding: 16px 20px;
            min-width: 300px;
            max-width: 400px;
            color: #fff;
            font-size: 0.95rem;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideInRight 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            pointer-events: auto;
        }

        .notification.success {
            border-left-color: #4caf50;
            background: rgba(0, 50, 20, 0.9);
        }

        .notification.error {
            border-left-color: #ff4444;
            background: rgba(50, 0, 0, 0.9);
        }

        .notification.info {
            border-left-color: #2196F3;
            background: rgba(0, 30, 50, 0.9);
        }

        .notification-icon {
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        .notification.success .notification-icon {
            color: #4caf50;
        }

        .notification.error .notification-icon {
            color: #ff4444;
        }

        .notification.info .notification-icon {
            color: #2196F3;
        }

        .notification-message {
            flex: 1;
            line-height: 1.4;
        }

        .notification-close {
            background: none;
            border: none;
            color: inherit;
            cursor: pointer;
            font-size: 1.2rem;
            flex-shrink: 0;
            padding: 0;
            opacity: 0.7;
            transition: opacity 0.2s;
        }

        .notification-close:hover {
            opacity: 1;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(400px) rotateZ(10deg);
            }
            to {
                opacity: 1;
                transform: translateX(0) rotateZ(0);
            }
        }

        @keyframes slideOutRight {
            from {
                opacity: 1;
                transform: translateX(0) rotateZ(0);
            }
            to {
                opacity: 0;
                transform: translateX(400px) rotateZ(-10deg);
            }
        }

        .notification.removing {
            animation: slideOutRight 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
    </style>
</head>
<body>
    <!-- CONTENEDOR DE NOTIFICACIONES -->
    <div id="notificationContainer" class="notification-container"></div>
    <!-- CONTENEDOR DE LOGIN -->
    <div class="login-wrapper">
        <!-- SECCIÓN IZQUIERDA: FORMULARIO -->
        <div class="login-container">
            <!-- HEADER -->
            <div class="login-header">
                <div class="login-logo">
                    <i class="fas fa-shield-halved"></i>
                </div>
                <h1 class="login-title">ANTIOQUIA RP</h1>
                <p class="login-subtitle">Portal de acceso</p>
            </div>

            <!-- MENSAJES DE ERROR -->
            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <!-- FORMULARIO DE LOGIN -->
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-user"></i> Usuario
                    </label>
                    <input type="text" 
                           name="usuario" 
                           class="form-control" 
                           placeholder="Ingresa tu usuario" 
                           required
                           autocomplete="username">
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-lock"></i> Contraseña
                    </label>
                    <input type="password" 
                           name="clave" 
                           class="form-control" 
                           placeholder="Ingresa tu contraseña" 
                           required
                           autocomplete="current-password">
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Iniciar sesión
                </button>
            </form>

            <a href="#" class="forgot-password-link" onclick="abrirRecuperar(event)">
                <i class="fas fa-key"></i> ¿Olvidaste tu contraseña?
            </a>

            <!-- FOOTER -->
            <div class="login-footer">
                <p class="footer-text">
                    <strong>ANTIOQUIA RP</strong> - Sistema de Gestión
                </p>
                <p class="footer-text" style="margin-top: 0.5rem; font-size: 0.8rem;">
                    <i class="fas fa-shield-alt"></i> Acceso Seguro | © 2026
                </p>
            </div>
        </div>

    </div>

    <!-- MODAL DE RECUPERACIÓN DE CUENTA -->
    <div class="recovery-modal" id="recoveryModal">
        <div class="recovery-content">
            <div class="recovery-header">
                <h2 class="recovery-title">Recuperar Cuenta</h2>
                <button class="recovery-close" onclick="cerrarRecuperar()">&times;</button>
            </div>

            <!-- PASO 1: SELECCIONAR MÉTODO -->
            <div id="recoveryMethodSelect" class="recovery-form active">
                <p class="recovery-subtitle">
                    Selecciona cómo deseas recuperar tu cuenta
                </p>

                <div style="display: flex; gap: 1rem; margin: 2rem 0;">
                    <button type="button" class="btn-login" style="flex: 1; background: linear-gradient(135deg, var(--azul-info), #0066CC);" onclick="seleccionarMetodoSerial()">
                        <i class="fas fa-key"></i> POR SERIAL
                    </button>
                    <button type="button" class="btn-login" style="flex: 1; background: linear-gradient(135deg, #00CC88, #00AA66);" onclick="seleccionarMetodoEmail()">
                        <i class="fas fa-envelope"></i> POR EMAIL
                    </button>
                </div>
            </div>

            <!-- PASO 2A: RECUPERACIÓN POR SERIAL -->
            <div id="recoveryBySerial" class="recovery-form">
                <p class="recovery-subtitle">
                    Ingresa el serial con el que registraste tu cuenta.
                </p>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-key"></i> Serial de Registro
                    </label>
                    <input type="text" 
                           id="serialInput" 
                           class="form-control" 
                           placeholder="Ingresa tu serial" 
                           required>
                </div>

                <button type="button" class="btn-login" onclick="verificarSerial()">
                    <i class="fas fa-search"></i> BUSCAR CUENTA
                </button>

                <button type="button" class="btn-login" style="background: var(--gris-oscuro); margin-top: 1rem;" onclick="volverAlSelectoMetodo()">
                    <i class="fas fa-arrow-left"></i> ATRÁS
                </button>
            </div>

            <!-- PASO 2B: RECUPERACIÓN POR EMAIL -->
            <div id="recoveryByEmail" class="recovery-form">
                <p class="recovery-subtitle">
                    Ingresa tu correo electrónico registrado.
                </p>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-envelope"></i> Correo Electrónico
                    </label>
                    <input type="email" 
                           id="emailInput" 
                           class="form-control" 
                           placeholder="tu@correo.com" 
                           required>
                </div>

                <button type="button" class="btn-login" onclick="solicitarRecuperacionEmail()">
                    <i class="fas fa-send"></i> ENVIAR CÓDIGO
                </button>

                <button type="button" class="btn-login" style="background: var(--gris-oscuro); margin-top: 1rem;" onclick="volverAlSelectoMetodo()">
                    <i class="fas fa-arrow-left"></i> ATRÁS
                </button>
            </div>

            <!-- PASO 3A: CAMBIO DE CONTRASEÑA (POR SERIAL) -->
            <div id="recoverySerialPassword" class="recovery-form">
                <p class="recovery-subtitle">
                    Cuenta encontrada. Ingresa tu nueva contraseña.
                </p>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-user"></i> Usuario
                    </label>
                    <input type="text" 
                           id="usuarioEncontrado" 
                           class="form-control" 
                           readonly
                           style="background: rgba(255, 255, 255, 0.05); cursor: not-allowed;">
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-lock"></i> Nueva Contraseña
                    </label>
                    <input type="password" 
                           id="newPassword" 
                           class="form-control" 
                           placeholder="Ingresa nueva contraseña" 
                           required
                           minlength="6">
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-lock"></i> Confirmar Contraseña
                    </label>
                    <input type="password" 
                           id="confirmPassword" 
                           class="form-control" 
                           placeholder="Confirma tu contraseña" 
                           required
                           minlength="6">
                </div>

                <div style="display: flex; gap: 1rem;">
                    <button type="button" class="btn-login" style="flex: 1; background: var(--gris-oscuro);" onclick="volverAlSelectoMetodo()">
                        <i class="fas fa-arrow-left"></i> ATRÁS
                    </button>
                    <button type="button" class="btn-login" style="flex: 1;" onclick="cambiarContraseñaPorSerial()">
                        <i class="fas fa-check"></i> CAMBIAR
                    </button>
                </div>
            </div>

            <!-- PASO 3B: VERIFICACIÓN DE EMAIL -->
            <div id="recoveryEmailVerify" class="recovery-form">
                <p class="recovery-subtitle">
                    Se ha enviado un código a tu correo. Ingresa el código para continuar.
                </p>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-key"></i> Código de Verificación
                    </label>
                    <input type="text" 
                           id="emailVerificationCode" 
                           class="form-control" 
                           placeholder="Ingresa el código" 
                           required>
                </div>

                <button type="button" class="btn-login" onclick="verificarCodigoEmail()">
                    <i class="fas fa-check"></i> VERIFICAR CÓDIGO
                </button>

                <button type="button" class="btn-login" style="background: var(--gris-oscuro); margin-top: 1rem;" onclick="volverAlSelectoMetodo()">
                    <i class="fas fa-arrow-left"></i> ATRÁS
                </button>
            </div>

            <!-- PASO 4B: CAMBIO DE CONTRASEÑA (POR EMAIL) -->
            <div id="recoveryEmailPassword" class="recovery-form">
                <p class="recovery-subtitle">
                    Ingresa tu nueva contraseña.
                </p>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-lock"></i> Nueva Contraseña
                    </label>
                    <input type="password" 
                           id="newPasswordEmail" 
                           class="form-control" 
                           placeholder="Ingresa nueva contraseña" 
                           required
                           minlength="6">
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-lock"></i> Confirmar Contraseña
                    </label>
                    <input type="password" 
                           id="confirmPasswordEmail" 
                           class="form-control" 
                           placeholder="Confirma tu contraseña" 
                           required
                           minlength="6">
                </div>

                <div style="display: flex; gap: 1rem;">
                    <button type="button" class="btn-login" style="flex: 1; background: var(--gris-oscuro);" onclick="volverAlSelectoMetodo()">
                        <i class="fas fa-arrow-left"></i> ATRÁS
                    </button>
                    <button type="button" class="btn-login" style="flex: 1;" onclick="cambiarContraseñaPorEmail()">
                        <i class="fas fa-check"></i> CAMBIAR
                    </button>
                </div>
            </div>

            <!-- MENSAJE DE ÉXITO -->
            <div class="recovery-success" id="recoverySuccess">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="success-message">¡Contraseña cambiada exitosamente!</div>
                <p class="recovery-subtitle">Ahora puedes acceder con tu nueva contraseña.</p>
                <button class="btn-login" onclick="cerrarRecuperar()">
                    <i class="fas fa-sign-in-alt"></i> VOLVER AL LOGIN
                </button>
            </div>
        </div>
    </div>

    <script>
        // FUNCIÓN DE NOTIFICACIONES
        function showNotification(message, type = 'success', duration = 4000) {
            const container = document.getElementById('notificationContainer');
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            
            let icon = '';
            if (type === 'success') {
                icon = '<i class="fas fa-check-circle notification-icon"></i>';
            } else if (type === 'error') {
                icon = '<i class="fas fa-exclamation-circle notification-icon"></i>';
            } else if (type === 'info') {
                icon = '<i class="fas fa-info-circle notification-icon"></i>';
            }
            
            notification.innerHTML = `
                ${icon}
                <div class="notification-message">${message}</div>
                <button class="notification-close" onclick="this.parentElement.remove()">×</button>
            `;
            
            container.appendChild(notification);
            
            if (duration) {
                setTimeout(() => {
                    if (notification.parentElement) {
                        notification.classList.add('removing');
                        setTimeout(() => notification.remove(), 300);
                    }
                }, duration);
            }
        }

        // INICIALIZAR EFECTOS AL CARGAR LA PÁGINA
        document.addEventListener('DOMContentLoaded', function() {
            // Efecto en botón al pasar mouse
            const btn = document.querySelector('.btn-login');
            btn.addEventListener('mouseenter', function() {
                this.style.animation = 'pulseHard 0.5s';
            });
            
            btn.addEventListener('animationend', function() {
                this.style.animation = '';
            });
            
            // Efecto en inputs al focus
            const inputs = document.querySelectorAll('.form-control');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'scale(1.02)';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'scale(1)';
                });
            });
        });

        // VALIDACIÓN DEL FORMULARIO
        document.querySelector('form').addEventListener('submit', function(e) {
            const usuario = this.querySelector('[name="usuario"]').value.trim();
            const clave = this.querySelector('[name="clave"]').value.trim();
            
            if (!usuario || !clave) {
                e.preventDefault();
                const btn = this.querySelector('.btn-login');
                btn.style.animation = 'shakeHard 0.5s';
                setTimeout(() => {
                    btn.style.animation = '';
                }, 500);
                return false;
            }
            
            // Efecto de carga en el botón
            const btn = this.querySelector('.btn-login');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> VERIFICANDO...';
            btn.disabled = true;
        });

        // FUNCIONES DE RECUPERACIÓN DE CUENTA
        function abrirRecuperar(e) {
            e.preventDefault();
            document.getElementById('recoveryModal').classList.add('active');
            document.body.style.overflow = 'hidden';
            resetRecoveryForm();
        }

        function cerrarRecuperar() {
            document.getElementById('recoveryModal').classList.remove('active');
            document.body.style.overflow = 'auto';
            resetRecoveryForm();
        }

        function resetRecoveryForm() {
            // Mostrar solo el selector de método
            document.querySelectorAll('.recovery-form').forEach(el => el.classList.remove('active'));
            document.getElementById('recoveryMethodSelect').classList.add('active');
            document.getElementById('recoverySuccess').classList.remove('active');
            
            // Limpiar inputs
            document.getElementById('serialInput').value = '';
            document.getElementById('emailInput').value = '';
            document.getElementById('usuarioEncontrado').value = '';
            document.getElementById('newPassword').value = '';
            document.getElementById('confirmPassword').value = '';
            document.getElementById('emailVerificationCode').value = '';
            document.getElementById('newPasswordEmail').value = '';
            document.getElementById('confirmPasswordEmail').value = '';
        }

        function volverAlSelectoMetodo() {
            document.querySelectorAll('.recovery-form').forEach(el => el.classList.remove('active'));
            document.getElementById('recoveryMethodSelect').classList.add('active');
        }

        function seleccionarMetodoSerial() {
            document.querySelectorAll('.recovery-form').forEach(el => el.classList.remove('active'));
            document.getElementById('recoveryBySerial').classList.add('active');
            setTimeout(() => document.getElementById('serialInput').focus(), 100);
        }

        function seleccionarMetodoEmail() {
            document.querySelectorAll('.recovery-form').forEach(el => el.classList.remove('active'));
            document.getElementById('recoveryByEmail').classList.add('active');
            setTimeout(() => document.getElementById('emailInput').focus(), 100);
        }

        // ============ RECUPERACIÓN POR SERIAL ============
        function verificarSerial() {
            const serial = document.getElementById('serialInput').value.trim();

            if (!serial) {
                showNotification('Por favor ingresa tu serial', 'error');
                return;
            }

            const btn = event.target;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> BUSCANDO...';
            btn.disabled = true;

            const formData = new FormData();
            formData.append('action', 'verify_serial');
            formData.append('serial', serial);

            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('usuarioEncontrado').value = data.usuario;
                    document.querySelectorAll('.recovery-form').forEach(el => el.classList.remove('active'));
                    document.getElementById('recoverySerialPassword').classList.add('active');
                    setTimeout(() => document.getElementById('newPassword').focus(), 100);
                } else {
                    showNotification(data.message || 'Serial no encontrado', 'error');
                }
                btn.innerHTML = '<i class="fas fa-search"></i> BUSCAR CUENTA';
                btn.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error al buscar la cuenta', 'error');
                btn.innerHTML = '<i class="fas fa-search"></i> BUSCAR CUENTA';
                btn.disabled = false;
            });
        }

        function cambiarContraseñaPorSerial() {
            const serial = document.getElementById('serialInput').value.trim();
            const password = document.getElementById('newPassword').value;
            const passwordConfirm = document.getElementById('confirmPassword').value;

            if (!password || !passwordConfirm) {
                showNotification('Por favor completa todos los campos', 'error');
                return;
            }

            if (password !== passwordConfirm) {
                showNotification('Las contraseñas no coinciden', 'error');
                return;
            }

            if (password.length < 6) {
                showNotification('La contraseña debe tener al menos 6 caracteres', 'error');
                return;
            }

            const btn = event.target;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> PROCESANDO...';
            btn.disabled = true;

            const formData = new FormData();
            formData.append('action', 'recover_password');
            formData.append('serial', serial);
            formData.append('password', password);

            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.querySelectorAll('.recovery-form').forEach(el => el.classList.remove('active'));
                    document.getElementById('recoverySuccess').classList.add('active');
                    
                    setTimeout(() => {
                        cerrarRecuperar();
                    }, 3000);
                } else {
                    showNotification(data.message || 'Error al cambiar contraseña', 'error');
                }
                btn.innerHTML = '<i class="fas fa-check"></i> CAMBIAR';
                btn.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error al procesar la solicitud', 'error');
                btn.innerHTML = '<i class="fas fa-check"></i> CAMBIAR';
                btn.disabled = false;
            });
        }

        // ============ RECUPERACIÓN POR EMAIL ============
        function solicitarRecuperacionEmail() {
            const email = document.getElementById('emailInput').value.trim();

            if (!email || !email.includes('@')) {
                showNotification('Por favor ingresa un correo válido', 'error');
                return;
            }

            const btn = event.target;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ENVIANDO...';
            btn.disabled = true;

            fetch('api/recuperar_cuenta_email.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'request_recovery_email',
                    email: email
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success || data.code) {
                    showNotification('Si el correo está registrado, recibirás un código', 'success');
                    document.querySelectorAll('.recovery-form').forEach(el => el.classList.remove('active'));
                    document.getElementById('recoveryEmailVerify').classList.add('active');
                    localStorage.setItem('recoveryEmail', email);
                    setTimeout(() => document.getElementById('emailVerificationCode').focus(), 100);
                } else {
                    showNotification('Error: ' + (data.error || 'No se pudo enviar el código'), 'error');
                }
                btn.innerHTML = '<i class="fas fa-send"></i> ENVIAR CÓDIGO';
                btn.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error al conectar con el servidor', 'error');
                btn.innerHTML = '<i class="fas fa-send"></i> ENVIAR CÓDIGO';
                btn.disabled = false;
            });
        }

        function verificarCodigoEmail() {
            const email = localStorage.getItem('recoveryEmail');
            const codigo = document.getElementById('emailVerificationCode').value.trim();

            if (!codigo) {
                showNotification('Por favor ingresa el código', 'error');
                return;
            }
            const btn = event.target;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> VERIFICANDO...';
            btn.disabled = true;

            fetch('api/recuperar_cuenta_email.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'verify_recovery_code',
                    email: email,
                    code: codigo
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // El código es válido, ir a cambiar contraseña
                    showNotification('Código verificado. Ahora ingresa tu nueva contraseña', 'success');
                    document.querySelectorAll('.recovery-form').forEach(el => el.classList.remove('active'));
                    document.getElementById('recoveryEmailPassword').classList.add('active');
                    localStorage.setItem('recoveryEmailCode', codigo);
                    setTimeout(() => document.getElementById('newPasswordEmail').focus(), 100);
                } else {
                    showNotification('Error: ' + (data.error || 'Código inválido'), 'error');
                }
                btn.innerHTML = '<i class="fas fa-check"></i> VERIFICAR CÓDIGO';
                btn.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error al conectar con el servidor', 'error');
                btn.innerHTML = '<i class="fas fa-check"></i> VERIFICAR CÓDIGO';
                btn.disabled = false;
            });
        }
        function cambiarContraseñaPorEmail() {
            const email = localStorage.getItem('recoveryEmail');
            const codigo = localStorage.getItem('recoveryEmailCode');
            const password = document.getElementById('newPasswordEmail').value;
            const passwordConfirm = document.getElementById('confirmPasswordEmail').value;

            if (!password || !passwordConfirm) {
                showNotification('Por favor completa todos los campos', 'error');
                return;
            }

            if (password !== passwordConfirm) {
                showNotification('Las contraseñas no coinciden', 'error');
                return;
            }

            if (password.length < 6) {
                showNotification('La contraseña debe tener al menos 6 caracteres', 'error');
                return;
            }

            const btn = event.target;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> PROCESANDO...';
            btn.disabled = true;

            fetch('api/recuperar_cuenta_email.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'change_recovery_password',
                    new_password: password,
                    confirm_password: passwordConfirm
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('✓ ¡Contraseña cambiada exitosamente!', 'success');
                    document.querySelectorAll('.recovery-form').forEach(el => el.classList.remove('active'));
                    document.getElementById('recoverySuccess').classList.add('active');
                    localStorage.removeItem('recoveryEmail');
                    localStorage.removeItem('recoveryEmailCode');
                    
                    setTimeout(() => {
                        cerrarRecuperar();
                    }, 3000);
                } else {
                    showNotification('Error: ' + (data.error || 'No se pudo cambiar la contraseña'), 'error');
                }
                btn.innerHTML = '<i class="fas fa-check"></i> CAMBIAR';
                btn.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error al procesar la solicitud', 'error');
                btn.innerHTML = '<i class="fas fa-check"></i> CAMBIAR';
                btn.disabled = false;
            });
        }

        // Cerrar modal con ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && document.getElementById('recoveryModal').classList.contains('active')) {
                cerrarRecuperar();
            }
        });

        // Cerrar modal clickeando fuera
        document.getElementById('recoveryModal').addEventListener('click', function(e) {
            if (e.target === this) {
                cerrarRecuperar();
            }
        });
    </script>
</body>
</html>