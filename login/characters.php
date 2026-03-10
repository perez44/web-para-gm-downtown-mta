<?php
require_once "auxiliar.php";

// Verificar autenticación
if (!verificarSesion()) {
    header('Location: index.php');
    exit();
}

$userID = $_SESSION['userID'];
$characterID = intval($_GET['id'] ?? 0);

if ($characterID <= 0) {
    header('Location: dashboard.php');
    exit();
}

// Obtener datos del personaje
$enlace = obtenerEnlaceADBIG();
$datosPersonaje = null;
$vehiculos = [];
$items = [];
$multas = [];
$licencias = [];
$facciones = [];

if ($enlace) {
    // Datos básicos del personaje
    $sql = "SELECT c.*, 
                   (SELECT COUNT(*) FROM vehicles WHERE characterID = c.characterID) as total_vehiculos,
                   (SELECT COUNT(*) FROM items WHERE owner = c.characterID) as total_items,
                   (SELECT COUNT(*) FROM multas WHERE characterID = c.characterID AND estado = 1) as multas_pendientes
            FROM characters c 
            WHERE c.characterID = ? AND c.userID = ?";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $characterID, $userID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $datosPersonaje = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
    }
    
    if (!$datosPersonaje) {
        mysqli_close($enlace);
        header('Location: dashboard.php');
        exit();
    }
    
    // Vehículos del personaje
    $sql = "SELECT vehicleID, model, numberplate, health, fuel, posX, posY, posZ 
            FROM vehicles 
            WHERE characterID = ? 
            ORDER BY vehicleID DESC";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $vehiculos[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Items del personaje
    $sql = "SELECT item, value, name 
            FROM items 
            WHERE owner = ? 
            ORDER BY `index` DESC 
            LIMIT 50";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $items[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Multas del personaje
    $sql = "SELECT ind, cantidad, agente, razon, fecha, estado 
            FROM multas 
            WHERE characterID = ? 
            ORDER BY fecha DESC 
            LIMIT 20";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $multas[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Licencias
    $licencias = [
        'car_license' => $datosPersonaje['car_license'],
        'gun_license' => $datosPersonaje['gun_license'],
        'boat_license' => $datosPersonaje['boat_license'],
        'camion_license' => $datosPersonaje['camion_license'],
        'barco_license' => $datosPersonaje['barco_license']
    ];
    
    // Facciones del personaje
    $sql = "SELECT f.factionTag, f.factionID, fr.factionRankName, ctf.factionRank
            FROM character_to_factions ctf
            JOIN factions f ON ctf.factionID = f.factionID
            LEFT JOIN faction_ranks fr ON f.factionID = fr.factionID AND ctf.factionRank = fr.factionRankID
            WHERE ctf.characterID = ?";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $facciones[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Sanciones del usuario
    $sql = "SELECT COUNT(*) as total_sanciones 
            FROM sanciones 
            WHERE userID = ?";
    
    $totalSanciones = 0;
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $userID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $totalSanciones);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
    }
    
    mysqli_close($enlace);
}

// Sanitizar datos para mostrar
function sanitizarDatos($datos) {
    if (!is_array($datos)) return htmlspecialchars($datos);
    
    $sanitized = [];
    foreach ($datos as $key => $value) {
        if (is_array($value)) {
            $sanitized[$key] = sanitizarDatos($value);
        } else {
            $sanitized[$key] = htmlspecialchars($value);
        }
    }
    return $sanitized;
}

$datosPersonaje = sanitizarDatos($datosPersonaje);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $datosPersonaje['characterName']; ?> - ANTIOQUIA RP</title>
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
            --blanco-humo: #F5F5F5;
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

        /* NAVBAR */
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

        /* HERO SECTION */
        .hero {
            background: rgba(0, 0, 0, 0.7);
            padding: 3rem 2rem;
            margin-bottom: 2rem;
            border-bottom: 3px solid var(--blanco-puro);
        }

        .hero-content {
            max-width: 1400px;
            margin: 0 auto;
            text-align: center;
        }

        .character-avatar {
            width: 150px;
            height: 150px;
            background: linear-gradient(135deg, var(--negro-puro), var(--gris-oscuro));
            border-radius: 50%;
            border: 5px solid var(--blanco-puro);
            margin: 0 auto 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            color: var(--blanco-puro);
            animation: pulseHard 2s infinite;
        }

        .character-main-name {
            font-size: 3rem;
            font-weight: 900;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .character-id {
            font-size: 1.2rem;
            color: var(--gris-claro);
            margin-bottom: 1.5rem;
        }

        /* STATS GRID */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem 3rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .section-card {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 15px;
            padding: 2rem;
            transition: all 0.3s;
        }

        .section-card:hover {
            border-color: var(--blanco-puro);
            transform: translateY(-5px);
            box-shadow: var(--sombra-intensa);
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--gris-oscuro);
        }

        .section-icon {
            font-size: 1.5rem;
            color: var(--blanco-puro);
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--blanco-puro);
        }

        .section-badge {
            background: var(--gris-oscuro);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            color: var(--gris-claro);
        }

        /* STATS ITEMS */
        .stats-list {
            display: grid;
            gap: 1rem;
        }

        .stat-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.8rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            transition: all 0.3s;
        }

        .stat-row:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
        }

        .stat-label {
            color: var(--gris-claro);
            font-size: 0.9rem;
        }

        .stat-value {
            font-weight: bold;
            font-size: 1.1rem;
        }

        .stat-value.green {
            color: var(--verde-exito);
        }

        .stat-value.red {
            color: var(--rojo-error);
        }

        .stat-value.yellow {
            color: var(--amarillo-advertencia);
        }

        .stat-value.blue {
            color: var(--azul-info);
        }

        /* PROGRESS BARS */
        .progress-container {
            margin-top: 0.5rem;
        }

        .progress-bar {
            height: 10px;
            background: var(--gris-oscuro);
            border-radius: 5px;
            overflow: hidden;
            margin-top: 0.3rem;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--verde-exito), var(--amarillo-advertencia));
            border-radius: 5px;
            transition: width 1s ease-in-out;
        }

        /* TABLAS */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .data-table th {
            background: var(--gris-oscuro);
            padding: 1rem;
            text-align: left;
            color: var(--blanco-puro);
            font-weight: bold;
            border-bottom: 2px solid var(--blanco-puro);
        }

        .data-table td {
            padding: 0.8rem 1rem;
            border-bottom: 1px solid var(--gris-oscuro);
        }

        .data-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        /* BADGES */
        .badge {
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .badge-success {
            background: rgba(0, 255, 0, 0.2);
            color: var(--verde-exito);
            border: 1px solid var(--verde-exito);
        }

        .badge-error {
            background: rgba(255, 0, 0, 0.2);
            color: var(--rojo-error);
            border: 1px solid var(--rojo-error);
        }

        .badge-warning {
            background: rgba(255, 255, 0, 0.2);
            color: var(--amarillo-advertencia);
            border: 1px solid var(--amarillo-advertencia);
        }

        .badge-info {
            background: rgba(0, 136, 255, 0.2);
            color: var(--azul-info);
            border: 1px solid var(--azul-info);
        }

        /* ANIMATIONS */
        @keyframes pulseHard {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .navbar-container {
                flex-direction: column;
                gap: 1rem;
            }
            
            .character-main-name {
                font-size: 2rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .data-table {
                display: block;
                overflow-x: auto;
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
            
            <a href="dashboard.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Volver al Dashboard
            </a>
        </div>
    </nav>

    <!-- HERO SECTION -->
    <div class="hero">
        <div class="hero-content">
            <div class="character-avatar">
                <i class="fas fa-user-shield"></i>
            </div>
            
            <h1 class="character-main-name">
                <?php echo $datosPersonaje['characterName']; ?>
            </h1>
            
            <div class="character-id">
                ID: <?php echo $datosPersonaje['characterID']; ?> | 
                Nivel: <?php echo $datosPersonaje['nivel']; ?> | 
                Horas: <?php echo $datosPersonaje['horas']; ?>h
            </div>
            
            <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 1rem;">
                <span class="badge badge-success">
                    <i class="fas fa-money-bill-wave"></i> 
                    $<?php echo number_format($datosPersonaje['money']); ?> en mano
                </span>
                <span class="badge badge-info">
                    <i class="fas fa-university"></i> 
                    $<?php echo number_format($datosPersonaje['banco']); ?> en banco
                </span>
                <span class="badge badge-warning">
                    <i class="fas fa-heart"></i> 
                    <?php echo $datosPersonaje['health']; ?>% salud
                </span>
            </div>
        </div>
    </div>

    <!-- CONTENIDO PRINCIPAL -->
    <div class="main-container">
        <!-- GRID DE ESTADÍSTICAS -->
        <div class="stats-grid">
            <!-- INFORMACIÓN BÁSICA -->
            <div class="section-card">
                <div class="section-header">
                    <i class="fas fa-info-circle section-icon"></i>
                    <h3 class="section-title">Información Básica</h3>
                </div>
                
                <div class="stats-list">
                    <div class="stat-row">
                        <span class="stat-label">Nombre Completo</span>
                        <span class="stat-value"><?php echo $datosPersonaje['characterName']; ?></span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Género</span>
                        <span class="stat-value">
                            <?php echo $datosPersonaje['genero'] == 1 ? 'Hombre' : 'Mujer'; ?>
                        </span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Edad</span>
                        <span class="stat-value"><?php echo $datosPersonaje['edad']; ?> años</span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Trabajo</span>
                        <span class="stat-value"><?php echo $datosPersonaje['job'] ?: 'Desempleado'; ?></span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Fecha de Creación</span>
                        <span class="stat-value">
                            <?php echo date('d/m/Y H:i', strtotime($datosPersonaje['created'])); ?>
                        </span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Último Login</span>
                        <span class="stat-value">
                            <?php echo $datosPersonaje['lastLogin'] 
                                ? date('d/m/Y H:i', strtotime($datosPersonaje['lastLogin'])) 
                                : 'Nunca'; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- ESTADÍSTICAS FÍSICAS -->
            <div class="section-card">
                <div class="section-header">
                    <i class="fas fa-heartbeat section-icon"></i>
                    <h3 class="section-title">Estado Físico</h3>
                </div>
                
                <div class="stats-list">
                    <div class="stat-row">
                        <span class="stat-label">Salud</span>
                        <span class="stat-value green"><?php echo $datosPersonaje['health']; ?>%</span>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $datosPersonaje['health']; ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Armadura</span>
                        <span class="stat-value blue"><?php echo $datosPersonaje['armor']; ?>%</span>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $datosPersonaje['armor']; ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Sed</span>
                        <span class="stat-value <?php echo $datosPersonaje['sed'] < 30 ? 'red' : ($datosPersonaje['sed'] < 60 ? 'yellow' : 'green'); ?>">
                            <?php echo $datosPersonaje['sed']; ?>%
                        </span>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $datosPersonaje['sed']; ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Hambre</span>
                        <span class="stat-value <?php echo $datosPersonaje['hambre'] < 30 ? 'red' : ($datosPersonaje['hambre'] < 60 ? 'yellow' : 'green'); ?>">
                            <?php echo $datosPersonaje['hambre']; ?>%
                        </span>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $datosPersonaje['hambre']; ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Cansancio</span>
                        <span class="stat-value <?php echo $datosPersonaje['cansancio'] < 30 ? 'red' : ($datosPersonaje['cansancio'] < 60 ? 'yellow' : 'green'); ?>">
                            <?php echo $datosPersonaje['cansancio']; ?>%
                        </span>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $datosPersonaje['cansancio']; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ECONOMÍA -->
            <div class="section-card">
                <div class="section-header">
                    <i class="fas fa-chart-line section-icon"></i>
                    <h3 class="section-title">Economía</h3>
                    <span class="section-badge">Total: $<?php echo number_format($datosPersonaje['money'] + $datosPersonaje['banco']); ?></span>
                </div>
                
                <div class="stats-list">
                    <div class="stat-row">
                        <span class="stat-label">Dinero en Mano</span>
                        <span class="stat-value green">$<?php echo number_format($datosPersonaje['money']); ?></span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Dinero en Banco</span>
                        <span class="stat-value blue">$<?php echo number_format($datosPersonaje['banco']); ?></span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Nivel</span>
                        <span class="stat-value"><?php echo $datosPersonaje['nivel']; ?></span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Horas Jugadas</span>
                        <span class="stat-value"><?php echo $datosPersonaje['horas']; ?> horas</span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Vehículos</span>
                        <span class="stat-value"><?php echo $datosPersonaje['total_vehiculos']; ?></span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Items en Inventario</span>
                        <span class="stat-value"><?php echo $datosPersonaje['total_items']; ?></span>
                    </div>
                </div>
            </div>

            <!-- LICENCIAS -->
            <div class="section-card">
                <div class="section-header">
                    <i class="fas fa-id-card section-icon"></i>
                    <h3 class="section-title">Licencias</h3>
                </div>
                
                <div class="stats-list">
                    <div class="stat-row">
                        <span class="stat-label">Licencia de Carro</span>
                        <span class="stat-value <?php echo $licencias['car_license'] ? 'green' : 'red'; ?>">
                            <?php echo $licencias['car_license'] ? 'ACTIVA' : 'INACTIVA'; ?>
                        </span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Licencia de Armas</span>
                        <span class="stat-value <?php echo $licencias['gun_license'] ? 'green' : 'red'; ?>">
                            <?php echo $licencias['gun_license'] ? 'ACTIVA' : 'INACTIVA'; ?>
                        </span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Licencia de Barco</span>
                        <span class="stat-value <?php echo $licencias['boat_license'] ? 'green' : 'red'; ?>">
                            <?php echo $licencias['boat_license'] ? 'ACTIVA' : 'INACTIVA'; ?>
                        </span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Licencia de Camión</span>
                        <span class="stat-value <?php echo $licencias['camion_license'] ? 'green' : 'red'; ?>">
                            <?php echo $licencias['camion_license'] ? 'ACTIVA' : 'INACTIVA'; ?>
                        </span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Licencia de Barcos (Barco)</span>
                        <span class="stat-value <?php echo $licencias['barco_license'] ? 'green' : 'red'; ?>">
                            <?php echo $licencias['barco_license'] ? 'ACTIVA' : 'INACTIVA'; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- VEHÍCULOS -->
            <div class="section-card">
                <div class="section-header">
                    <i class="fas fa-car section-icon"></i>
                    <h3 class="section-title">Vehículos</h3>
                    <span class="section-badge"><?php echo count($vehiculos); ?> vehículos</span>
                </div>
                
                <?php if (!empty($vehiculos)): ?>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Modelo</th>
                                    <th>Placa</th>
                                    <th>Salud</th>
                                    <th>Combustible</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vehiculos as $vehiculo): ?>
                                    <tr>
                                        <td><?php echo $vehiculo['vehicleID']; ?></td>
                                        <td><?php echo $vehiculo['model']; ?></td>
                                        <td><?php echo $vehiculo['numberplate']; ?></td>
                                        <td>
                                            <span class="<?php echo $vehiculo['health'] > 500 ? 'green' : ($vehiculo['health'] > 250 ? 'yellow' : 'red'); ?>">
                                                <?php echo $vehiculo['health']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $vehiculo['fuel']; ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: var(--gris-claro); text-align: center; padding: 2rem;">
                        <i class="fas fa-car-crash"></i> No tienes vehículos
                    </p>
                <?php endif; ?>
            </div>

            <!-- FACCIONES -->
            <div class="section-card">
                <div class="section-header">
                    <i class="fas fa-flag section-icon"></i>
                    <h3 class="section-title">Facciones</h3>
                    <span class="section-badge"><?php echo count($facciones); ?> facciones</span>
                </div>
                
                <?php if (!empty($facciones)): ?>
                    <div class="stats-list">
                        <?php foreach ($facciones as $faccion): ?>
                            <div class="stat-row">
                                <div>
                                    <div style="font-weight: bold;"><?php echo $faccion['factionTag']; ?></div>
                                    <div style="font-size: 0.8rem; color: var(--gris-claro);">
                                        <?php echo $faccion['factionRankName'] ?: 'Rango ' . $faccion['factionRank']; ?>
                                    </div>
                                </div>
                                <span class="badge badge-info">ID: <?php echo $faccion['factionID']; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color: var(--gris-claro); text-align: center; padding: 2rem;">
                        <i class="fas fa-user-times"></i> No perteneces a ninguna facción
                    </p>
                <?php endif; ?>
            </div>

            <!-- MULTAS -->
            <div class="section-card">
                <div class="section-header">
                    <i class="fas fa-file-invoice-dollar section-icon"></i>
                    <h3 class="section-title">Multas</h3>
                    <span class="section-badge"><?php echo $datosPersonaje['multas_pendientes']; ?> pendientes</span>
                </div>
                
                <?php if (!empty($multas)): ?>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Monto</th>
                                    <th>Agente</th>
                                    <th>Razón</th>
                                    <th>Fecha</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($multas as $multa): ?>
                                    <tr>
                                        <td class="<?php echo $multa['estado'] == 1 ? 'red' : 'green'; ?>">
                                            $<?php echo number_format($multa['cantidad']); ?>
                                        </td>
                                        <td><?php echo $multa['agente']; ?></td>
                                        <td><?php echo $multa['razon']; ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($multa['fecha'])); ?></td>
                                        <td>
                                            <span class="badge <?php echo $multa['estado'] == 1 ? 'badge-error' : 'badge-success'; ?>">
                                                <?php echo $multa['estado'] == 1 ? 'PENDIENTE' : 'PAGADA'; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: var(--gris-claro); text-align: center; padding: 2rem;">
                        <i class="fas fa-check-circle"></i> No tienes multas
                    </p>
                <?php endif; ?>
            </div>

            <!-- SANCIONES -->
            <div class="section-card">
                <div class="section-header">
                    <i class="fas fa-gavel section-icon"></i>
                    <h3 class="section-title">Sanciones</h3>
                    <span class="section-badge"><?php echo $totalSanciones; ?> sanciones</span>
                </div>
                
                <div class="stats-list">
                    <div class="stat-row">
                        <span class="stat-label">Total de Sanciones</span>
                        <span class="stat-value <?php echo $totalSanciones > 0 ? 'red' : 'green'; ?>">
                            <?php echo $totalSanciones; ?>
                        </span>
                    </div>
                    
                    <div class="stat-row">
                        <span class="stat-label">Estado de Cuenta</span>
                        <span class="stat-value <?php echo $datosPersonaje['banned'] ? 'red' : 'green'; ?>">
                            <?php echo $datosPersonaje['banned'] ? 'BANEADO' : 'ACTIVO'; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- ITEMS RECIENTES -->
            <div class="section-card">
                <div class="section-header">
                    <i class="fas fa-box section-icon"></i>
                    <h3 class="section-title">Items Recientes</h3>
                    <span class="section-badge"><?php echo count($items); ?> items</span>
                </div>
                
                <?php if (!empty($items)): ?>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Nombre</th>
                                    <th>Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><?php echo $item['item']; ?></td>
                                        <td><?php echo $item['name'] ?: 'Sin nombre'; ?></td>
                                        <td><?php echo $item['value']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: var(--gris-claro); text-align: center; padding: 2rem;">
                        <i class="fas fa-box-open"></i> No tienes items en el inventario
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- BOTONES DE ACCIÓN -->
        <div style="text-align: center; margin-top: 3rem; padding-top: 2rem; border-top: 2px solid var(--gris-oscuro);">
            <a href="dashboard.php" class="btn-back" style="margin-right: 1rem;">
                <i class="fas fa-arrow-left"></i> Volver al Dashboard
            </a>
            
            <button onclick="abrirModalCambioNombre()" 
                    style="background: var(--azul-info); border: none; color: white; padding: 0.8rem 2rem; border-radius: 5px; cursor: pointer; font-weight: bold;">
                <i class="fas fa-edit"></i> Cambiar Nombre
            </button>
        </div>
    </div>

    <!-- MODAL PARA CAMBIAR NOMBRE -->
    <div id="modalCambioNombre" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 2000; align-items: center; justify-content: center;">
        <div style="background: var(--negro-oscuro); border: 3px solid var(--blanco-puro); border-radius: 15px; padding: 2rem; max-width: 500px; width: 90%;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.5rem; font-weight: 900;">Cambiar Nombre del Personaje</h3>
                <button onclick="cerrarModal()" style="background: none; border: none; color: var(--gris-claro); font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            
            <form method="POST" action="dashboard.php">
                <input type="hidden" name="action" value="cambiar_nombre">
                <input type="hidden" name="characterID" value="<?php echo $characterID; ?>">
                
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-weight: bold;">Nombre Actual</label>
                    <input type="text" value="<?php echo $datosPersonaje['characterName']; ?>" readonly 
                           style="width: 100%; padding: 0.8rem; background: rgba(255,255,255,0.1); border: 2px solid var(--gris-medio); border-radius: 8px; color: var(--blanco-puro);">
                </div>
                
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-weight: bold;">Nuevo Nombre</label>
                    <input type="text" name="nuevo_nombre" maxlength="22" required pattern="[a-zA-Z0-9_ ]+"
                           style="width: 100%; padding: 0.8rem; background: rgba(255,255,255,0.1); border: 2px solid var(--gris-medio); border-radius: 8px; color: var(--blanco-puro);">
                    <small style="color: var(--gris-claro); display: block; margin-top: 0.5rem;">
                        Solo letras, números, espacios y guiones bajos. Puedes cambiar el nombre una vez cada 15 días.
                    </small>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="button" onclick="cerrarModal()" 
                            style="flex: 1; padding: 1rem; background: var(--gris-oscuro); border: none; border-radius: 8px; color: var(--blanco-puro); font-weight: bold; cursor: pointer;">
                        Cancelar
                    </button>
                    <button type="submit" 
                            style="flex: 1; padding: 1rem; background: var(--azul-info); border: none; border-radius: 8px; color: var(--blanco-puro); font-weight: bold; cursor: pointer;">
                        <i class="fas fa-check"></i> Confirmar Cambio
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // MODAL FUNCTIONS
        function abrirModalCambioNombre() {
            document.getElementById('modalCambioNombre').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function cerrarModal() {
            document.getElementById('modalCambioNombre').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Cerrar modal con ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                cerrarModal();
            }
        });

        // Cerrar modal haciendo click fuera
        document.getElementById('modalCambioNombre').addEventListener('click', (e) => {
            if (e.target === document.getElementById('modalCambioNombre')) {
                cerrarModal();
            }
        });

        // ANIMAR BARRAS DE PROGRESO AL CARGAR
        document.addEventListener('DOMContentLoaded', function() {
            const progressBars = document.querySelectorAll('.progress-fill');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => {
                    bar.style.width = width;
                }, 500);
            });
            
            // Efecto de aparición en tarjetas
            const cards = document.querySelectorAll('.section-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // AUTO-REFRESH CADA 30 SEGUNDOS
        setInterval(() => {
            if (!document.hidden && Math.random() > 0.7) { // 30% de probabilidad
                location.reload();
            }
        }, 30000);
    </script>
</body>
</html>