<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienvenido - Antioquia RP Portal</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #ecf0f1;
        }

        .welcome-container {
            background: rgba(10, 10, 20, 0.95);
            backdrop-filter: blur(10px);
            border: 2px solid #e94560;
            border-radius: 20px;
            padding: 3rem;
            max-width: 700px;
            box-shadow: 0 20px 60px rgba(233, 69, 96, 0.3);
            animation: slideInUp 0.6s ease;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .welcome-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .welcome-logo {
            font-size: 4rem;
            color: #e94560;
            margin-bottom: 1rem;
        }

        .welcome-title {
            font-size: 2.5rem;
            color: #00d4aa;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .welcome-subtitle {
            font-size: 1.1rem;
            color: #b0b0b0;
        }

        .welcome-content {
            margin: 2rem 0;
        }

        .step-box {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .step-box:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: #e94560;
            transform: translateX(5px);
        }

        .step-number {
            display: inline-block;
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #e94560, #0f3460);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 1rem;
            color: white;
        }

        .step-title {
            font-size: 1.2rem;
            color: #00d4aa;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
        }

        .step-description {
            color: #b0b0b0;
            font-size: 0.95rem;
            margin-left: 3rem;
        }

        .button-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn-custom {
            padding: 1rem;
            border: none;
            border-radius: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            color: white;
        }

        .btn-primary {
            background: linear-gradient(135deg, #e94560, #0f3460);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(233, 69, 96, 0.4);
            color: white;
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #00d4aa;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: #00d4aa;
        }

        .info-box {
            background: rgba(0, 212, 170, 0.1);
            border-left: 3px solid #00d4aa;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1.5rem;
            font-size: 0.9rem;
        }

        @media (max-width: 600px) {
            .welcome-container {
                padding: 1.5rem;
            }

            .welcome-title {
                font-size: 1.8rem;
            }

            .button-group {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="welcome-container">
        <!-- HEADER -->
        <div class="welcome-header">
            <div class="welcome-logo">
                <i class="fas fa-crown"></i>
            </div>
            <h1 class="welcome-title">Antioquia RP</h1>
            <p class="welcome-subtitle">Downtown RolePlay - Portal de Usuario</p>
        </div>

        <!-- CONTENIDO -->
        <div class="welcome-content">
            <p style="text-align: center; color: #b0b0b0; margin-bottom: 2rem;">
                ¡Bienvenido al nuevo portal web! Aquí encontrarás todo lo necesario para comenzar.
            </p>

            <!-- PASO 1 -->
            <div class="step-box">
                <div class="step-title">
                    <span class="step-number">1</span>
                    Verificar Instalación
                </div>
                <div class="step-description">
                    Valida que todos los archivos y configuraciones estén en su lugar.
                </div>
            </div>

            <!-- PASO 2 -->
            <div class="step-box">
                <div class="step-title">
                    <span class="step-number">2</span>
                    Configurar Base de Datos
                </div>
                <div class="step-description">
                    Edita auxiliar.php con tus credenciales de BD.
                </div>
            </div>

            <!-- PASO 3 -->
            <div class="step-box">
                <div class="step-title">
                    <span class="step-number">3</span>
                    Completar Setup
                </div>
                <div class="step-description">
                    Sigue la guía de instalación paso a paso.
                </div>
            </div>

            <!-- PASO 4 -->
            <div class="step-box">
                <div class="step-title">
                    <span class="step-number">4</span>
                    Probar Login
                </div>
                <div class="step-description">
                    Accede al portal y prueba todas las funcionalidades.
                </div>
            </div>

            <div class="info-box">
                <i class="fas fa-info-circle"></i> <strong>Nota:</strong> Lee el archivo README.md para documentación completa.
            </div>
        </div>

        <!-- BOTONES -->
        <div class="button-group">
            <a href="verify.php" class="btn-custom btn-secondary">
                <i class="fas fa-check-circle"></i> Verificar
            </a>
            <a href="setup.php" class="btn-custom btn-primary">
                <i class="fas fa-arrow-right"></i> Setup
            </a>
        </div>

        <!-- LINK RÁPIDO -->
        <div style="text-align: center; margin-top: 2rem;">
            <a href="index.php?IDS=1" style="color: #e94560; text-decoration: none;">
                <strong>→ Ir al Login</strong>
            </a>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
</body>
</html>
