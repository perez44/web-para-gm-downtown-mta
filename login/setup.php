<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - Antioquia RP Portal</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1a1a2e, #16213e);
            color: #ecf0f1;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .setup-container {
            background: rgba(10, 10, 20, 0.95);
            border: 2px solid #e94560;
            border-radius: 15px;
            padding: 3rem;
            max-width: 600px;
            box-shadow: 0 20px 60px rgba(233, 69, 96, 0.3);
        }

        .setup-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .setup-header h1 {
            color: #00d4aa;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .setup-header p {
            color: #b0b0b0;
        }

        .setup-step {
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            border-left: 3px solid #e94560;
        }

        .setup-step h3 {
            color: #00d4aa;
            margin-bottom: 1rem;
        }

        .setup-step p {
            margin: 0.5rem 0;
            font-size: 0.95rem;
        }

        .code-block {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
            overflow-x: auto;
            color: #00d4aa;
        }

        .checklist {
            list-style: none;
            padding: 0;
        }

        .checklist li {
            padding: 0.5rem 0;
            padding-left: 2rem;
            position: relative;
        }

        .checklist li::before {
            content: '✓';
            position: absolute;
            left: 0;
            color: #00d4aa;
            font-weight: bold;
            font-size: 1.2rem;
        }

        .btn-start {
            background: linear-gradient(135deg, #e94560, #0f3460);
            border: none;
            color: white;
            padding: 1rem 2rem;
            border-radius: 8px;
            font-weight: bold;
            text-transform: uppercase;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 2rem;
        }

        .btn-start:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(233, 69, 96, 0.4);
            color: white;
            text-decoration: none;
        }

        .warning-box {
            background: rgba(255, 165, 0, 0.1);
            border-left: 3px solid #ffa500;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            color: #ffa500;
            font-size: 0.9rem;
        }

        .success-box {
            background: rgba(0, 212, 170, 0.1);
            border-left: 3px solid #00d4aa;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            color: #00d4aa;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <!-- HEADER -->
        <div class="setup-header">
            <h1><i class="fas fa-crown"></i> Antioquia RP</h1>
            <p>Portal de Usuario - Downtown RolePlay</p>
            <p style="margin-top: 1rem; font-size: 0.9rem;">Guía de Instalación</p>
        </div>

        <!-- PASO 1 -->
        <div class="setup-step">
            <h3><i class="fas fa-1"></i> Estructura de Carpetas</h3>
            <p>Asegúrate de tener creadas las siguientes carpetas:</p>
            <div class="code-block">
web/login/<br>
├── css/<br>
├── js/<br>
└── api/
            </div>
            <div class="success-box">
                <i class="fas fa-info-circle"></i> Si no existen, créalas manualmente
            </div>
        </div>

        <!-- PASO 2 -->
        <div class="setup-step">
            <h3><i class="fas fa-2"></i> Archivos Necesarios</h3>
            <p>Verifica que existan los siguientes archivos:</p>
            <ul class="checklist">
                <li>index.php (Login mejorado)</li>
                <li>dashboard.php (Panel principal)</li>
                <li>profile.php (Perfil de usuario)</li>
                <li>check.php (Verificación)</li>
                <li>logout.php (Cerrar sesión)</li>
                <li>auxiliar.php (Funciones BD)</li>
                <li>config.php (Configuración)</li>
                <li>css/dashboard.css</li>
                <li>js/dashboard.js</li>
                <li>api/user_data.php</li>
            </ul>
        </div>

        <!-- PASO 3 -->
        <div class="setup-step">
            <h3><i class="fas fa-3"></i> Configurar Conexión BD</h3>
            <p>Edita el archivo <code>auxiliar.php</code> y reemplaza:</p>
            <div class="code-block">
function obtenerEnlaceADBIG() {<br>
&nbsp;&nbsp;&nbsp;&nbsp;$enlace = mysqli_connect(<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;"HOST_MYSQL",<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;"USER_DB_SERVER",<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;"PASS_DB_SERVER",<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;"DBNAME_SERVER"<br>
&nbsp;&nbsp;&nbsp;&nbsp;);<br>
}
            </div>
            <div class="warning-box">
                <i class="fas fa-exclamation-triangle"></i> Con tus credenciales reales
            </div>
        </div>

        <!-- PASO 4 -->
        <div class="setup-step">
            <h3><i class="fas fa-4"></i> Permiso de Carpetas</h3>
            <p>Ejecuta en terminal:</p>
            <div class="code-block">
chmod 755 web/login/<br>
chmod 644 web/login/*.php<br>
chmod 755 web/login/css<br>
chmod 755 web/login/js<br>
chmod 755 web/login/api<br>
mkdir -p web/login/logs<br>
chmod 777 web/login/logs
            </div>
        </div>

        <!-- PASO 5 -->
        <div class="setup-step">
            <h3><i class="fas fa-5"></i> Base de Datos</h3>
            <p>Verifica que existan estas tablas:</p>
            <ul class="checklist">
                <li>wcf1_user (Usuarios)</li>
                <li>characters (Personajes)</li>
                <li>player_items (Items)</li>
                <li>sesiones (Sesiones activas)</li>
            </ul>
            <div class="success-box">
                <i class="fas fa-check-circle"></i> Se usan tablas existentes del servidor
            </div>
        </div>

        <!-- PASO 6 -->
        <div class="setup-step">
            <h3><i class="fas fa-6"></i> HTTPS (Recomendado)</h3>
            <p>Para seguridad, configura SSL/TLS en tu servidor:</p>
            <div class="code-block">
# En nginx:<br>
listen 443 ssl;<br>
ssl_certificate /ruta/cert.pem;<br>
ssl_certificate_key /ruta/key.pem;
            </div>
        </div>

        <!-- CARACTERÍSTICAS -->
        <div class="setup-step" style="border-left-color: #00d4aa;">
            <h3 style="color: #00d4aa;"><i class="fas fa-star"></i> Características Incluidas</h3>
            <ul class="checklist">
                <li>Login centralizado con CAPTCHA</li>
                <li>Panel de control personalizado</li>
                <li>Ver estadísticas de personajes</li>
                <li>Editar nombres de personajes</li>
                <li>Gestión de cuenta</li>
                <li>Diseño moderno responsivo</li>
                <li>Animaciones fluidas</li>
                <li>API RESTful</li>
                <li>Seguridad HTTPS</li>
            </ul>
        </div>

        <!-- BOTÓN -->
        <a href="index.php?IDS=1" class="btn-start">
            <i class="fas fa-play-circle"></i> Ir al Login
        </a>

        <!-- FOOTER -->
        <div style="text-align: center; margin-top: 2rem; color: #b0b0b0; font-size: 0.9rem;">
            <p><i class="fas fa-info-circle"></i> Para más información, lee el archivo README.md</p>
            <p style="font-size: 0.85rem; margin-top: 1rem;">
                © 2019-2025 Downtown RolePlay - Todos los derechos reservados
            </p>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
</body>
</html>
