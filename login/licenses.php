<?php
require_once "auxiliar.php";

if (!verificarSesion()) {
    header('Location: index.php');
    exit();
}

$userID = $_SESSION['userID'];
$characterID = intval($_GET['character'] ?? 0);

if ($characterID <= 0) {
    header('Location: dashboard.php');
    exit();
}

if (!verificarPersonajeUsuario($characterID, $userID)) {
    header('Location: dashboard.php');
    exit();
}

$personaje = obtenerPersonajePorID($characterID);
if (!$personaje) {
    header('Location: dashboard.php');
    exit();
}

// Obtener licencias del personaje
$licencias = [
    'car_license' => [
        'nombre' => 'Licencia de Conducir',
        'valor' => $personaje['car_license'],
        'descripcion' => 'Permite conducir vehículos de pasajeros',
        'icono' => 'fas fa-car'
    ],
    'gun_license' => [
        'nombre' => 'Porte de Armas',
        'valor' => $personaje['gun_license'],
        'descripcion' => 'Permite portar y usar armas de fuego',
        'icono' => 'fas fa-gun'
    ],
    'boat_license' => [
        'nombre' => 'Licencia de Botes',
        'valor' => $personaje['boat_license'],
        'descripcion' => 'Permite operar embarcaciones pequeñas',
        'icono' => 'fas fa-ship'
    ],
    'camion_license' => [
        'nombre' => 'Licencia de Camiones',
        'valor' => $personaje['camion_license'],
        'descripcion' => 'Permite conducir vehículos pesados',
        'icono' => 'fas fa-truck'
    ],
    'barco_license' => [
        'nombre' => 'Licencia de Barcos',
        'valor' => $personaje['barco_license'],
        'descripcion' => 'Permite operar embarcaciones grandes',
        'icono' => 'fas fa-anchor'
    ]
];

// Contar licencias activas
$licenciasActivas = 0;
$licenciasInactivas = 0;

foreach ($licencias as $licencia) {
    if ($licencia['valor']) {
        $licenciasActivas++;
    } else {
        $licenciasInactivas++;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ANTIOQUIA RP - Licencias de <?php echo $personaje['characterName']; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --negro-puro: #000000;
            --negro-oscuro: #111111;
            --negro-medio: #222222;
            --gris-oscuro: #333333;
            --gris-medio: #666666;
            --gris-claro: #888888;
            --blanco-puro: #FFFFFF;
            --verde-exito: #00FF00;
            --rojo-error: #FF0000;
            --amarillo-advertencia: #FFFF00;
            --azul-info: #0088FF;
            --sombra-intensa: 0 10px 30px rgba(0,0,0,0.7);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background: linear-gradient(135deg, var(--negro-puro) 0%, var(--negro-oscuro) 50%, var(--negro-medio) 100%);
            color: var(--blanco-puro);
            min-height: 100vh;
        }

        .navbar {
            background: rgba(0, 0, 0, 0.9);
            border-bottom: 3px solid var(--blanco-puro);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 15px;
            text-decoration: none;
        }

        .navbar-logo {
            font-size: 2rem;
            color: var(--blanco-puro);
        }

        .navbar-title {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--blanco-puro);
        }

        .btn-back {
            background: transparent;
            border: 2px solid var(--gris-medio);
            color: var(--blanco-puro);
            padding: 0.5rem 1.5rem;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }

        .btn-back:hover {
            background: var(--gris-medio);
            transform: scale(1.05);
        }

        .hero {
            background: rgba(0, 0, 0, 0.7);
            padding: 2rem;
            margin-bottom: 2rem;
            border-bottom: 3px solid var(--blanco-puro);
        }

        .hero-content {
            max-width: 1400px;
            margin: 0 auto;
            text-align: center;
        }

        .character-name {
            font-size: 2.5rem;
            font-weight: 900;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
        }

        .character-subtitle {
            font-size: 1.2rem;
            color: var(--gris-claro);
            margin-bottom: 1.5rem;
        }

        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem 3rem;
        }

        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            transition: all 0.3s;
        }

        .stat-card:hover {
            border-color: var(--blanco-puro);
            transform: translateY(-5px);
            box-shadow: var(--sombra-intensa);
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 900;
            margin: 0.5rem 0;
        }

        .stat-label {
            color: var(--gris-claro);
            font-size: 0.9rem;
            text-transform: uppercase;
        }

        .licenses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }

        .license-card {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 15px;
            padding: 1.5rem;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .license-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--sombra-intensa);
        }

        .license-card.active {
            border-color: var(--verde-exito);
        }

        .license-card.inactive {
            border-color: var(--rojo-error);
        }

        .license-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--verde-exito), var(--azul-info));
            opacity: 0;
            transition: opacity 0.3s;
        }

        .license-card.active::before {
            opacity: 1;
        }

        .license-card.inactive::before {
            background: linear-gradient(90deg, var(--rojo-error), var(--amarillo-advertencia));
            opacity: 1;
        }

        .license-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 1.5rem;
        }

        .license-icon {
            font-size: 2.5rem;
            width: 70px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .license-card.active .license-icon {
            background: rgba(0, 255, 0, 0.2);
            color: var(--verde-exito);
            border: 2px solid var(--verde-exito);
        }

        .license-card.inactive .license-icon {
            background: rgba(255, 0, 0, 0.2);
            color: var(--rojo-error);
            border: 2px solid var(--rojo-error);
        }

        .license-title {
            font-size: 1.5rem;
            font-weight: 900;
        }

        .license-status {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-active {
            background: rgba(0, 255, 0, 0.2);
            color: var(--verde-exito);
            border: 1px solid var(--verde-exito);
        }

        .status-inactive {
            background: rgba(255, 0, 0, 0.2);
            color: var(--rojo-error);
            border: 1px solid var(--rojo-error);
        }

        .license-body {
            margin-bottom: 1.5rem;
        }

        .license-description {
            color: var(--gris-claro);
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .license-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .detail-item {
            background: rgba(255, 255, 255, 0.05);
            padding: 0.8rem;
            border-radius: 8px;
        }

        .detail-label {
            color: var(--gris-claro);
            font-size: 0.8rem;
            margin-bottom: 0.3rem;
            text-transform: uppercase;
        }

        .detail-value {
            font-weight: bold;
            font-size: 1.1rem;
        }

        .license-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 2px solid var(--gris-oscuro);
        }

        .license-number {
            color: var(--gris-claro);
            font-size: 0.9rem;
        }

        .license-action {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-renew {
            background: var(--azul-info);
            color: var(--blanco-puro);
        }

        .btn-renew:hover {
            background: #0066CC;
            transform: scale(1.05);
        }

        .btn-obtain {
            background: var(--verde-exito);
            color: #000;
        }

        .btn-obtain:hover {
            background: #00CC00;
            transform: scale(1.05);
        }

        .no-licenses {
            text-align: center;
            padding: 4rem;
            color: var(--gris-claro);
            grid-column: 1 / -1;
        }

        .no-licenses i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--gris-medio);
        }

        .no-licenses h3 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .info-box {
            margin-top: 2rem;
            padding: 1.5rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            border: 2px solid var(--gris-medio);
        }

        .info-box h3 {
            margin-bottom: 1rem;
            color: var(--blanco-puro);
        }

        .info-box ul {
            color: var(--gris-claro);
            padding-left: 1.5rem;
            line-height: 1.6;
        }

        .info-box li {
            margin-bottom: 0.5rem;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        @media (max-width: 768px) {
            .navbar-container {
                flex-direction: column;
                gap: 1rem;
            }
            
            .licenses-grid {
                grid-template-columns: 1fr;
            }
            
            .license-header {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }
            
            .license-details {
                grid-template-columns: 1fr;
            }
            
            .license-footer {
                flex-direction: column;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="dashboard.php" class="navbar-brand">
                <div class="navbar-logo">
                    <i class="fas fa-skull-crossbones"></i>
                </div>
                <div class="navbar-title">ANTIOQUIA RP</div>
            </a>
            
            <a href="characters.php?id=<?php echo $characterID; ?>" class="btn-back">
                <i class="fas fa-arrow-left"></i> Volver al Personaje
            </a>
        </div>
    </nav>

    <!-- HERO SECTION -->
    <div class="hero">
        <div class="hero-content">
            <h1 class="character-name">Licencias de <?php echo $personaje['characterName']; ?></h1>
            <div class="character-subtitle">
                ID: <?php echo $characterID; ?> | DNI: <?php echo $personaje['dni']; ?>
            </div>
        </div>
    </div>

    <!-- CONTENIDO PRINCIPAL -->
    <div class="main-container">
        <!-- ESTADÍSTICAS -->
        <div class="stats-summary">
            <div class="stat-card">
                <div class="stat-value"><?php echo count($licencias); ?></div>
                <div class="stat-label">Total Licencias</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value verde-exito"><?php echo $licenciasActivas; ?></div>
                <div class="stat-label">Licencias Activas</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value rojo-error"><?php echo $licenciasInactivas; ?></div>
                <div class="stat-label">Licencias Inactivas</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value">
                    <?php 
                    $porcentaje = count($licencias) > 0 ? round(($licenciasActivas / count($licencias)) * 100) : 0;
                    echo $porcentaje . '%';
                    ?>
                </div>
                <div class="stat-label">Completitud</div>
            </div>
        </div>

        <!-- GRID DE LICENCIAS -->
        <div class="licenses-grid">
            <?php foreach ($licencias as $key => $licencia): 
                $estaActiva = $licencia['valor'] == 1;
                $claseCard = $estaActiva ? 'active' : 'inactive';
                $claseStatus = $estaActiva ? 'status-active' : 'status-inactive';
                $textoStatus = $estaActiva ? 'ACTIVA' : 'INACTIVA';
                $numeroLicencia = $personaje['dni'] . str_pad($characterID, 3, '0', STR_PAD_LEFT) . substr($key, 0, 3);
            ?>
                <div class="license-card <?php echo $claseCard; ?>" style="animation: fadeIn 0.5s ease-out;">
                    <div class="license-header">
                        <div class="license-icon">
                            <i class="<?php echo $licencia['icono']; ?>"></i>
                        </div>
                        <div style="flex: 1;">
                            <div class="license-title"><?php echo $licencia['nombre']; ?></div>
                            <span class="license-status <?php echo $claseStatus; ?>"><?php echo $textoStatus; ?></span>
                        </div>
                    </div>
                    
                    <div class="license-body">
                        <p class="license-description"><?php echo $licencia['descripcion']; ?></p>
                        
                        <div class="license-details">
                            <div class="detail-item">
                                <div class="detail-label">Estado</div>
                                <div class="detail-value <?php echo $estaActiva ? 'verde-exito' : 'rojo-error'; ?>">
                                    <?php echo $estaActiva ? 'VÁLIDA' : 'NO VÁLIDA'; ?>
                                </div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Fecha de Emisión</div>
                                <div class="detail-value">
                                    <?php echo date('d/m/Y', strtotime($personaje['created'])); ?>
                                </div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Titular</div>
                                <div class="detail-value"><?php echo $personaje['characterName']; ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">DNI</div>
                                <div class="detail-value"><?php echo $personaje['dni']; ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="license-footer">
                        <div class="license-number">Nº: <?php echo $numeroLicencia; ?></div>
                        <?php if ($estaActiva): ?>
                            <button class="license-action btn-renew" onclick="renovarLicencia('<?php echo $key; ?>')">
                                <i class="fas fa-redo"></i> Renovar
                            </button>
                        <?php else: ?>
                            <button class="license-action btn-obtain" onclick="obtenerLicencia('<?php echo $key; ?>')">
                                <i class="fas fa-file-alt"></i> Obtener
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- INFORMACIÓN ADICIONAL -->
        <div class="info-box">
            <h3><i class="fas fa-info-circle"></i> Información sobre Licencias</h3>
            <ul>
                <li>Las licencias pueden obtenerse en las dependencias gubernamentales correspondientes.</li>
                <li>Para renovar una licencia, debes presentar documentación válida y pagar la tasa correspondiente.</li>
                <li>Conducir sin licencia válida puede resultar en multas y confiscación del vehículo.</li>
                <li>El porte de armas sin licencia está estrictamente prohibido y es penado por ley.</li>
                <li>Las licencias de embarcaciones son necesarias para operar cualquier tipo de vehículo acuático.</li>
            </ul>
        </div>
        
        <!-- BOTONES DE ACCIÓN -->
        <div style="text-align: center; margin-top: 3rem; padding-top: 2rem; border-top: 2px solid var(--gris-oscuro);">
            <a href="characters.php?id=<?php echo $characterID; ?>" class="btn-back">
                <i class="fas fa-arrow-left"></i> Volver al Personaje
            </a>
        </div>
    </div>

    <script>
        // FUNCIÓN DE NOTIFICACIONES
        function showNotification(message, type = 'success', duration = 4000) {
            const container = document.getElementById('notificationContainer');
            if (!container) {
                const newContainer = document.createElement('div');
                newContainer.id = 'notificationContainer';
                newContainer.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999;';
                document.body.appendChild(newContainer);
            }
            
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.style.cssText = `
                margin-bottom: 10px;
                padding: 15px 20px;
                border-radius: 5px;
                font-weight: 500;
                display: flex;
                align-items: center;
                justify-content: space-between;
                min-width: 300px;
                color: white;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            `;
            
            let bgColor = '#4CAF50';
            let icon = '✓';
            
            if (type === 'error') {
                bgColor = '#f44336';
                icon = '✕';
            } else if (type === 'info') {
                bgColor = '#2196F3';
                icon = 'ℹ';
            }
            
            notification.style.backgroundColor = bgColor;
            notification.innerHTML = `
                <span style="display: flex; align-items: center; gap: 10px;">
                    <strong style="font-size: 18px;">${icon}</strong>
                    <span>${message}</span>
                </span>
                <button onclick="this.parentElement.remove()" style="background: none; border: none; color: white; cursor: pointer; font-size: 20px; padding: 0;">×</button>
            `;
            
            const container2 = document.getElementById('notificationContainer') || (() => {
                const newContainer = document.createElement('div');
                newContainer.id = 'notificationContainer';
                newContainer.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999;';
                document.body.appendChild(newContainer);
                return newContainer;
            })();
            
            container2.appendChild(notification);
            
            if (duration) {
                setTimeout(() => {
                    notification.style.opacity = '0';
                    setTimeout(() => notification.remove(), 300);
                }, duration);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Animar tarjetas
            const cards = document.querySelectorAll('.license-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
            
            // Efecto hover
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px)';
                    this.style.boxShadow = '0 20px 40px rgba(0,0,0,0.8)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(-5px)';
                    this.style.boxShadow = 'var(--sombra-intensa)';
                });
            });
            
            // Efecto en botones
            const buttons = document.querySelectorAll('.license-action');
            buttons.forEach(button => {
                button.addEventListener('mouseenter', function() {
                    this.style.animation = 'pulse 0.5s';
                });
                
                button.addEventListener('mouseleave', function() {
                    this.style.animation = '';
                });
            });
        });
        
        function renovarLicencia(tipo) {
            showNotification(`Renovando licencia: ${tipo}\nEsta funcionalidad está en desarrollo.`, 'info');
        }
        
        function obtenerLicencia(tipo) {
            showNotification(`Solicitando licencia: ${tipo}\nEsta funcionalidad está en desarrollo.`, 'info');
        }
    </script>
</body>
</html>