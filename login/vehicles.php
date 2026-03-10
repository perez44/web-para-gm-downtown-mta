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

// Verificar que el personaje pertenece al usuario
if (!verificarPersonajeUsuario($characterID, $userID)) {
    header('Location: dashboard.php');
    exit();
}

// Obtener datos del personaje
$personaje = obtenerPersonajePorID($characterID);
if (!$personaje) {
    header('Location: dashboard.php');
    exit();
}

// Obtener vehículos del personaje
$enlace = obtenerEnlaceADBIG();
$vehiculos = [];

if ($enlace) {
    $sql = "SELECT v.*, 
                   CASE 
                       WHEN v.model IN (400, 401, 402, 403, 404, 405, 406, 407, 408, 409, 410, 411, 412, 413, 414, 415, 416, 417, 418, 419, 420, 421, 422, 423, 424, 425, 426, 427, 428, 429, 430, 431, 432, 433, 434, 435, 436, 437, 438, 439, 440, 441, 442, 443, 444, 445, 446, 447, 448, 449, 450, 451, 452, 453, 454, 455, 456, 457, 458, 459, 460, 461, 462, 463, 464, 465, 466, 467, 468, 469, 470, 471, 472, 473, 474, 475, 476, 477, 478, 479, 480, 481, 482, 483, 484, 485, 486, 487, 488, 489, 490, 491, 492, 493, 494, 495, 496, 497, 498, 499, 500, 501, 502, 503, 504, 505, 506, 507, 508, 509, 510, 511, 512, 513, 514, 515, 516, 517, 518, 519, 520, 521, 522, 523, 524, 525, 526, 527, 528, 529, 530, 531, 532, 533, 534, 535, 536, 537, 538, 539, 540, 541, 542, 543, 544, 545, 546, 547, 548, 549, 550, 551, 552, 553, 554, 555, 556, 557, 558, 559, 560, 561, 562, 563, 564, 565, 566, 567, 568, 569, 570, 571, 572, 573, 574, 575, 576, 577, 578, 579, 580, 581, 582, 583, 584, 585, 586, 587, 588, 589, 590, 591, 592, 593, 594, 595, 596, 597, 598, 599) THEN 'Automóvil'
                       WHEN v.model IN (448, 461, 462, 463, 468, 471, 521, 522, 523, 581, 586) THEN 'Motocicleta'
                       WHEN v.model IN (431, 437, 544, 564) THEN 'Autobús'
                       WHEN v.model IN (433, 432, 447, 470, 548, 563) THEN 'Militar'
                       WHEN v.model IN (417, 425, 447, 460, 469, 476, 487, 488, 497, 511, 512, 513, 519, 520, 548, 553, 563, 577, 592) THEN 'Aeronave'
                       WHEN v.model IN (430, 446, 452, 453, 454, 472, 473, 484, 493, 595) THEN 'Embarcación'
                       ELSE 'Otro'
                   END as tipo_vehiculo
            FROM vehicles v
            WHERE v.characterID = ?
            ORDER BY v.vehicleID DESC";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $vehiculos[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    mysqli_close($enlace);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ANTIOQUIA RP - Vehículos de <?php echo $personaje['characterName']; ?></title>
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

        .vehicles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }

        .vehicle-card {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 15px;
            padding: 1.5rem;
            transition: all 0.3s;
        }

        .vehicle-card:hover {
            border-color: var(--blanco-puro);
            transform: translateY(-5px);
            box-shadow: var(--sombra-intensa);
        }

        .vehicle-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--gris-oscuro);
        }

        .vehicle-id {
            background: var(--gris-oscuro);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            color: var(--gris-claro);
        }

        .vehicle-title {
            font-size: 1.5rem;
            font-weight: 900;
        }

        .vehicle-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1rem;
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
        }

        .detail-value {
            font-weight: bold;
            font-size: 1.1rem;
        }

        .health-bar {
            height: 10px;
            background: var(--gris-oscuro);
            border-radius: 5px;
            overflow: hidden;
            margin-top: 0.3rem;
        }

        .health-fill {
            height: 100%;
            border-radius: 5px;
            transition: width 1s ease-in-out;
        }

        .health-green {
            background: var(--verde-exito);
        }

        .health-yellow {
            background: var(--amarillo-advertencia);
        }

        .health-red {
            background: var(--rojo-error);
        }

        .fuel-bar {
            height: 10px;
            background: var(--gris-oscuro);
            border-radius: 5px;
            overflow: hidden;
            margin-top: 0.3rem;
        }

        .fuel-fill {
            height: 100%;
            background: var(--azul-info);
            border-radius: 5px;
            transition: width 1s ease-in-out;
        }

        .no-vehicles {
            text-align: center;
            padding: 4rem;
            color: var(--gris-claro);
        }

        .no-vehicles i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--gris-medio);
        }

        .no-vehicles h3 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            .navbar-container {
                flex-direction: column;
                gap: 1rem;
            }
            
            .vehicles-grid {
                grid-template-columns: 1fr;
            }
            
            .vehicle-details {
                grid-template-columns: 1fr;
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
            <h1 class="character-name">Vehículos de <?php echo $personaje['characterName']; ?></h1>
            <div class="character-subtitle">
                ID: <?php echo $characterID; ?> | Nivel: <?php echo $personaje['nivel']; ?> | Horas: <?php echo $personaje['horas']; ?>h
            </div>
        </div>
    </div>

    <!-- CONTENIDO PRINCIPAL -->
    <div class="main-container">
        <!-- ESTADÍSTICAS -->
        <div class="stats-summary">
            <div class="stat-card">
                <div class="stat-value"><?php echo count($vehiculos); ?></div>
                <div class="stat-label">Total Vehículos</div>
            </div>
            
            <?php
            $tipos = ['Automóvil' => 0, 'Motocicleta' => 0, 'Aeronave' => 0, 'Embarcación' => 0];
            $totalSalud = 0;
            $totalCombustible = 0;
            
            foreach ($vehiculos as $v) {
                if (isset($tipos[$v['tipo_vehiculo']])) {
                    $tipos[$v['tipo_vehiculo']]++;
                }
                $totalSalud += $v['health'];
                $totalCombustible += $v['fuel'];
            }
            
            $promedioSalud = count($vehiculos) > 0 ? round(($totalSalud / count($vehiculos)) / 1000 * 100) : 0;
            $promedioCombustible = count($vehiculos) > 0 ? round($totalCombustible / count($vehiculos)) : 0;
            ?>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $tipos['Automóvil']; ?></div>
                <div class="stat-label">Automóviles</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $tipos['Motocicleta']; ?></div>
                <div class="stat-label">Motocicletas</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $promedioSalud; ?>%</div>
                <div class="stat-label">Salud Promedio</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $promedioCombustible; ?>%</div>
                <div class="stat-label">Combustible Promedio</div>
            </div>
        </div>

        <!-- LISTA DE VEHÍCULOS -->
        <?php if (!empty($vehiculos)): ?>
            <div class="vehicles-grid">
                <?php foreach ($vehiculos as $vehiculo): 
                    $saludPorcentaje = round(($vehiculo['health'] / 1000) * 100);
                    $saludColor = $saludPorcentaje > 70 ? 'green' : ($saludPorcentaje > 30 ? 'yellow' : 'red');
                    $combustibleColor = $vehiculo['fuel'] > 50 ? 'green' : ($vehiculo['fuel'] > 25 ? 'yellow' : 'red');
                ?>
                    <div class="vehicle-card" style="animation: fadeIn 0.5s ease-out;">
                        <div class="vehicle-header">
                            <div class="vehicle-title">
                                <i class="fas fa-car"></i> <?php echo $vehiculo['model']; ?>
                            </div>
                            <div class="vehicle-id">ID: <?php echo $vehiculo['vehicleID']; ?></div>
                        </div>
                        
                        <div class="vehicle-details">
                            <div class="detail-item">
                                <div class="detail-label">Placa</div>
                                <div class="detail-value"><?php echo $vehiculo['numberplate']; ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Tipo</div>
                                <div class="detail-value"><?php echo $vehiculo['tipo_vehiculo']; ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Salud</div>
                                <div class="detail-value <?php echo $saludColor; ?>"><?php echo round(($vehiculo['health'] / 1000) * 100); ?>%</div>
                                <div class="health-bar">
                                    <div class="health-fill health-<?php echo $saludColor; ?>" 
                                         style="width: <?php echo round(($vehiculo['health'] / 1000) * 100); ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Combustible</div>
                                <div class="detail-value <?php echo $combustibleColor; ?>"><?php echo $vehiculo['fuel']; ?>%</div>
                                <div class="fuel-bar">
                                    <div class="fuel-fill" style="width: <?php echo $vehiculo['fuel']; ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Kilometraje</div>
                                <div class="detail-value"><?php echo number_format($vehiculo['km']); ?> km</div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Seguro</div>
                                <div class="detail-value <?php echo $vehiculo['seguro'] ? 'green' : 'red'; ?>">
                                    <?php echo $vehiculo['seguro'] ? 'ACTIVO' : 'INACTIVO'; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="detail-item" style="grid-column: 1 / -1;">
                            <div class="detail-label">Ubicación</div>
                            <div class="detail-value">
                                X: <?php echo round($vehiculo['posX'], 2); ?> | 
                                Y: <?php echo round($vehiculo['posY'], 2); ?> | 
                                Z: <?php echo round($vehiculo['posZ'], 2); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-vehicles">
                <i class="fas fa-car-crash"></i>
                <h3>No tienes vehículos</h3>
                <p>Este personaje no posee ningún vehículo registrado.</p>
            </div>
        <?php endif; ?>
        
        <!-- BOTONES DE ACCIÓN -->
        <div style="text-align: center; margin-top: 3rem; padding-top: 2rem; border-top: 2px solid var(--gris-oscuro);">
            <a href="characters.php?id=<?php echo $characterID; ?>" class="btn-back">
                <i class="fas fa-arrow-left"></i> Volver al Personaje
            </a>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animar barras de progreso
            const healthBars = document.querySelectorAll('.health-fill');
            const fuelBars = document.querySelectorAll('.fuel-fill');
            
            healthBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => {
                    bar.style.width = width;
                }, 300);
            });
            
            fuelBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => {
                    bar.style.width = width;
                }, 600);
            });
            
            // Efecto hover en tarjetas
            const cards = document.querySelectorAll('.vehicle-card');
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
    </script>
</body>
</html>