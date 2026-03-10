<?php
/**
 * Página de Información Completa del Personaje
 * Muestra todos los detalles sin duplicación
 */

require_once "auxiliar.php";
require_once "facciones_functions.php";

// Verificar autenticación
if (!verificarSesion()) {
    header('Location: index.php');
    exit();
}

$userID = $_SESSION['userID'];
$characterID = intval($_GET['id'] ?? 0);

if (!$characterID) {
    header('Location: dashboard.php');
    exit();
}

$character = [];
$enlace = obtenerEnlaceADBIG();
$vehiculos = [];
$multas = [];
$prestamos = [];
$sanciones = [];
$interiors = [];
$faccionesPorID = [];
$faccionesComoDirectivo = [];

if ($enlace) {
    // Verificar que el personaje pertenece al usuario
    $sql = "SELECT * FROM characters WHERE characterID = ? AND userID = ? LIMIT 1";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $characterID, $userID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $character = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
    }
    
    if (!$character) {
        mysqli_close($enlace);
        header('Location: dashboard.php');
        exit();
    }
    
    // Obtener vehículos
    $sql = "SELECT * FROM vehicles WHERE characterID = ? ORDER BY vehicleID DESC";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $vehiculos[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener multas
    $sql = "SELECT * FROM multas WHERE characterID = ? ORDER BY fecha DESC";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $multas[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener préstamos
    $sql = "SELECT * FROM prestamos WHERE characterID = ? ORDER BY prestamoID DESC";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $prestamos[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener sanciones (userID es correcto según la BD)
    $sql = "SELECT * FROM sanciones WHERE userID = ? ORDER BY fecha DESC";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $userID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $sanciones[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener propiedades
    $sql = "SELECT * FROM construcciones WHERE charIDTitular = ? ORDER BY construccionID DESC";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $interiors[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener info de facciones
    $sql = "SELECT ctf.*, f.factionTag, f.factionType, f.factionID, f.factionPresupuesto
            FROM character_to_factions ctf
            JOIN factions f ON ctf.factionID = f.factionID
            WHERE ctf.characterID = ?";
    
    $factions = [];
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $factions[] = $row;
            
            // Agrupar por factionID
            if (!isset($faccionesPorID[$row['factionID']])) {
                $faccionesPorID[$row['factionID']] = [
                    'factionTag' => $row['factionTag'],
                    'factionID' => $row['factionID'],
                    'factionType' => $row['factionType'],
                    'factionPresupuesto' => $row['factionPresupuesto'],
                    'esDirectivo' => $row['factionLeader'] > 0,
                    'posicion' => $row['factionLeader'] == 1 ? 'Líder' : ($row['factionLeader'] == 2 ? 'Directivo' : 'Miembro'),
                    'rango' => obtenerNombreRango($row['factionID'], $row['factionRank']),
                    'sueldo' => $row['factionSueldo']
                ];
            }
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener licencias
    $character['licenses'] = [];
    if ($character['car_license']) $character['licenses'][] = 'Conducir';
    if ($character['gun_license']) $character['licenses'][] = 'Armas';
    if ($character['boat_license']) $character['licenses'][] = 'Barcos';
    if ($character['camion_license']) $character['licenses'][] = 'Camión';
    
    mysqli_close($enlace);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ANTIOQUIA RP PERSONAJE | <?php echo htmlspecialchars($character['characterName'] ?? 'Personaje'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        :root {
            --negro-puro: #000000;
            --negro-oscuro: #111111;
            --negro-medio: #222222;
            --gris-oscuro: #333333;
            --gris-claro: #888888;
            --blanco-puro: #FFFFFF;
            --verde-exito: #00FF00;
            --rojo-error: #FF0000;
            --amarillo-advertencia: #FFFF00;
            --azul-info: #0088FF;
            --morado-admin: #8000FF;
        }

        body {
            background: linear-gradient(135deg, var(--negro-puro) 0%, var(--negro-oscuro) 50%, var(--negro-medio) 100%);
            color: var(--blanco-puro);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        .navbar {
            background: rgba(0, 0, 0, 0.9);
            border-bottom: 3px solid var(--morado-admin);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-container {
            max-width: 1200px;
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
            color: var(--morado-admin);
        }

        .navbar-title {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--blanco-puro);
        }

        .navbar-title span {
            color: var(--morado-admin);
        }

        .nav-link {
            color: var(--blanco-puro);
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: all 0.3s;
        }

        .nav-link:hover {
            background: rgba(128, 0, 255, 0.2);
        }

        .char-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--azul-info);
            text-decoration: none;
            margin-bottom: 2rem;
            transition: all 0.3s;
        }

        .back-btn:hover {
            color: var(--morado-admin);
            transform: translateX(-5px);
        }

        .char-header {
            background: linear-gradient(135deg, rgba(128, 0, 255, 0.3), rgba(0, 136, 255, 0.2));
            border: 2px solid var(--morado-admin);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 2rem;
        }

        .char-avatar {
            width: 160px;
            height: 240px;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--morado-admin);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.5rem;
            color: var(--morado-admin);
        }

        .char-header-info h1 {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--morado-admin);
        }

        .char-badges {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .char-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 15px;
            font-weight: bold;
            font-size: 0.85rem;
        }

        .char-badge.level {
            background: var(--azul-info);
            color: white;
        }

        .char-badge.age {
            background: var(--verde-exito);
            color: #000;
        }

        .char-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
        }

        .char-stat {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 0.8rem;
            text-align: center;
        }

        .char-stat-val {
            font-size: 1.3rem;
            font-weight: bold;
            color: var(--morado-admin);
        }

        .char-stat-lbl {
            font-size: 0.75rem;
            color: var(--gris-claro);
            margin-top: 0.3rem;
            text-transform: uppercase;
        }

        .tabs {
            margin-bottom: 2rem;
        }

        .tab-btns {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid rgba(128, 0, 255, 0.2);
            padding-bottom: 0.5rem;
        }

        .tab-btn {
            background: rgba(0, 0, 0, 0.3);
            color: white;
            border: 2px solid rgba(128, 0, 255, 0.3);
            padding: 0.6rem 1.2rem;
            border-radius: 8px 8px 0 0;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }

        .tab-btn:hover {
            border-color: var(--morado-admin);
            background: rgba(128, 0, 255, 0.1);
        }

        .tab-btn.active {
            background: linear-gradient(135deg, rgba(128, 0, 255, 0.5), rgba(0, 136, 255, 0.3));
            border-color: var(--morado-admin);
        }

        .tab-pane {
            display: none;
        }

        .tab-pane.active {
            display: block;
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        table.data-tbl {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        table.data-tbl thead {
            background: rgba(128, 0, 255, 0.2);
            border-bottom: 2px solid var(--morado-admin);
        }

        table.data-tbl th {
            padding: 0.8rem;
            text-align: left;
            color: var(--morado-admin);
            font-weight: bold;
            text-transform: uppercase;
            font-size: 0.85rem;
        }

        table.data-tbl td {
            padding: 0.8rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        table.data-tbl tr:hover {
            background: rgba(128, 0, 255, 0.1);
        }

        .badge-status {
            padding: 0.3rem 0.6rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
            display: inline-block;
        }

        .badge-pagado {
            background: rgba(0, 255, 0, 0.2);
            color: var(--verde-exito);
        }

        .badge-nopagado {
            background: rgba(255, 0, 0, 0.2);
            color: var(--rojo-error);
        }

        .faction-card {
            background: rgba(0, 0, 0, 0.3);
            border-left: 4px solid var(--morado-admin);
            border-radius: 8px;
            padding: 1.2rem;
            margin-bottom: 1rem;
        }

        .faction-tag {
            display: inline-block;
            background: var(--morado-admin);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-weight: bold;
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
        }

        .faction-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 0.8rem;
        }

        .faction-detail {
            font-size: 0.9rem;
        }

        .faction-detail-label {
            color: var(--gris-claro);
            font-size: 0.75rem;
            text-transform: uppercase;
        }

        .faction-detail-value {
            font-weight: bold;
            color: var(--azul-info);
            margin-top: 0.2rem;
        }

        .license-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .license {
            background: rgba(0, 255, 0, 0.2);
            border: 2px solid var(--verde-exito);
            color: var(--verde-exito);
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
            font-size: 0.9rem;
        }

        .empty {
            text-align: center;
            padding: 2rem;
            color: var(--gris-claro);
        }

        .empty i {
            font-size: 2.5rem;
            opacity: 0.5;
            margin-bottom: 0.5rem;
        }

        .btn-pagar {
            background: var(--verde-exito);
            color: #000;
            border: none;
            padding: 0.4rem 0.8rem;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            font-size: 0.8rem;
            transition: all 0.3s;
        }

        .btn-pagar:hover {
            background: #00DD00;
            transform: scale(1.05);
        }

        @media (max-width: 768px) {
            .char-header {
                grid-template-columns: 1fr;
            }

            .char-avatar {
                margin: 0 auto;
            }

            .char-stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .tab-btns {
                flex-direction: column;
            }

            .tab-btn {
                width: 100%;
            }

            .faction-details {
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
                <div class="navbar-logo"><i class="fas fa-crown"></i></div>
                <div class="navbar-title">ANTIOQUIA RP <span>PERSONAJE</span></div>
            </a>
            <div>
                <a href="characters.php" class="nav-link"><i class="fas fa-arrow-left"></i> Atrás</a>
            </div>
        </div>
    </nav>

    <div class="char-container">
        <!-- HEADER -->
        <div class="char-header">
            <div class="char-avatar">
                <i class="fas fa-user"></i>
            </div>
            
            <div class="char-header-info">
                <h1><?php echo htmlspecialchars($character['characterName']); ?></h1>
                
                <div class="char-badges">
                    <span class="char-badge level">
                        <i class="fas fa-star"></i> Nivel <?php echo $character['nivel']; ?>
                    </span>
                    <span class="char-badge age">
                        <i class="fas fa-birthday-cake"></i> <?php echo $character['edad']; ?> años
                    </span>
                </div>

                <div class="char-stats">
                    <div class="char-stat">
                        <div class="char-stat-val"><?php echo $character['health']; ?></div>
                        <div class="char-stat-lbl">Salud</div>
                    </div>
                    <div class="char-stat">
                        <div class="char-stat-val"><?php echo $character['hambre']; ?></div>
                        <div class="char-stat-lbl">Hambre</div>
                    </div>
                    <div class="char-stat">
                        <div class="char-stat-val"><?php echo $character['sed']; ?></div>
                        <div class="char-stat-lbl">Sed</div>
                    </div>
                    <div class="char-stat">
                        <div class="char-stat-val">$<?php echo number_format($character['money'] + $character['banco']); ?></div>
                        <div class="char-stat-lbl">Total</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TABS -->
        <div class="tabs">
            <div class="tab-btns">
                <button class="tab-btn active" onclick="cambiarTab(this, 'info')">
                    <i class="fas fa-info-circle"></i> Información
                </button>
                <button class="tab-btn" onclick="cambiarTab(this, 'vehiculos')">
                    <i class="fas fa-car"></i> Vehículos
                </button>
                <button class="tab-btn" onclick="cambiarTab(this, 'multas')">
                    <i class="fas fa-gavel"></i> Multas
                </button>
                <button class="tab-btn" onclick="cambiarTab(this, 'prestamos')">
                    <i class="fas fa-money-bill"></i> Préstamos
                </button>
                <button class="tab-btn" onclick="cambiarTab(this, 'sanciones')">
                    <i class="fas fa-ban"></i> Sanciones
                </button>
                <button class="tab-btn" onclick="cambiarTab(this, 'facciones')">
                    <i class="fas fa-flag"></i> Facciones
                </button>
                <button class="tab-btn" onclick="cambiarTab(this, 'propiedades')">
                    <i class="fas fa-home"></i> Propiedades
                </button>
            </div>

            <!-- TAB: Información -->
            <div class="tab-pane active" id="info">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;">Datos Personales</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                    <div style="background: rgba(0,0,0,0.3); padding: 1rem; border-radius: 8px;">
                        <div style="color: var(--gris-claro); font-size: 0.8rem; text-transform: uppercase; margin-bottom: 0.3rem;">Nombre</div>
                        <div style="font-size: 1.1rem;"><?php echo htmlspecialchars($character['characterName']); ?></div>
                    </div>
                    <div style="background: rgba(0,0,0,0.3); padding: 1rem; border-radius: 8px;">
                        <div style="color: var(--gris-claro); font-size: 0.8rem; text-transform: uppercase; margin-bottom: 0.3rem;">Edad</div>
                        <div style="font-size: 1.1rem;"><?php echo $character['edad']; ?> años</div>
                    </div>
                    <div style="background: rgba(0,0,0,0.3); padding: 1rem; border-radius: 8px;">
                        <div style="color: var(--gris-claro); font-size: 0.8rem; text-transform: uppercase; margin-bottom: 0.3rem;">Nivel</div>
                        <div style="font-size: 1.1rem;"><?php echo $character['nivel']; ?></div>
                    </div>
                    <div style="background: rgba(0,0,0,0.3); padding: 1rem; border-radius: 8px;">
                        <div style="color: var(--gris-claro); font-size: 0.8rem; text-transform: uppercase; margin-bottom: 0.3rem;">Género</div>
                        <div style="font-size: 1.1rem;"><?php echo ($character['genero'] == 1 ? 'Hombre' : 'Mujer'); ?></div>
                    </div>
                    <div style="background: rgba(0,0,0,0.3); padding: 1rem; border-radius: 8px;">
                        <div style="color: var(--gris-claro); font-size: 0.8rem; text-transform: uppercase; margin-bottom: 0.3rem;">Tu Eyo</div>
                        <div style="font-size: 0.9rem;"><?php echo htmlspecialchars($character['yo'] ?? 'Sin descripción'); ?></div>
                    </div>
                </div>

                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;">
                    <i class="fas fa-certificate"></i> Licencias
                </h3>
                <?php if (!empty($character['licenses'])): ?>
                    <div class="license-grid">
                        <?php foreach ($character['licenses'] as $lic): ?>
                            <div class="license">
                                <i class="fas fa-check-circle"></i> <?php echo $lic; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty">
                        <i class="fas fa-certificate"></i>
                        <p>Sin licencias</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- TAB: Vehículos -->
            <div class="tab-pane" id="vehiculos">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;">
                    <i class="fas fa-car"></i> Vehículos del Personaje
                </h3>
                <?php if (!empty($vehiculos)): ?>
                    <table class="data-tbl">
                        <thead>
                            <tr>
                                <th>Placa</th>
                                <th>Modelo</th>
                                <th>Salud</th>
                                <th>Gasolina</th>
                                <th>Cepo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vehiculos as $v): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($v['numberplate']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($v['model']); ?></td>
                                    <td>
                                        <?php 
                                        $healthPorcentaje = ($v['health'] / 1000) * 100;
                                        $colorSalud = ($healthPorcentaje > 50 ? '#00FF00' : ($healthPorcentaje > 25 ? '#FFFF00' : '#FF0000'));
                                        $colorSaludOscuro = ($healthPorcentaje > 50 ? '#00DD00' : ($healthPorcentaje > 25 ? '#FFDD00' : '#DD0000'));
                                        ?>
                                        <div style="background: rgba(255,255,255,0.1); border-radius: 5px; height: 20px; overflow: hidden; position: relative;">
                                            <div style="background: linear-gradient(90deg, <?php echo $colorSalud; ?>, <?php echo $colorSaludOscuro; ?>); width: <?php echo $healthPorcentaje; ?>%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: bold;">
                                                <?php echo round($healthPorcentaje, 1); ?>%
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $v['fuel']; ?>%</td>
                                    <td>
                                        <?php 
                                        $estado = ($v['cepo'] == 1) ? 'Embargado' : 'Sin Cepo';
                                        $clase = ($v['cepo'] == 1) ? 'badge-nopagado' : 'badge-pagado';
                                        ?>
                                        <span class="badge-status <?php echo $clase; ?>"><?php echo $estado; ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty"><i class="fas fa-car"></i><p>Sin vehículos</p></div>
                <?php endif; ?>
            </div>

            <!-- TAB: Multas -->
            <div class="tab-pane" id="multas">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;">
                    <i class="fas fa-gavel"></i> Multas
                </h3>
                <?php if (!empty($multas)): ?>
                    <table class="data-tbl">
                        <thead>
                            <tr>
                                <th>Cantidad</th>
                                <th>Razón</th>
                                <th>Agente</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($multas as $m): ?>
                                <tr>
                                    <td><strong>$<?php echo number_format($m['cantidad']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($m['razon'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($m['agente'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($m['fecha'])); ?></td>
                                    <td>
                                        <?php 
                                        // estado 0 = pagado, estado 1 = no pagado
                                        $estado_texto = ($m['estado'] == 1) ? 'No Pagada' : 'Pagada';
                                        $clase = ($m['estado'] == 1) ? 'badge-nopagado' : 'badge-pagado';
                                        ?>
                                        <span class="badge-status <?php echo $clase; ?>"><?php echo $estado_texto; ?></span>
                                    </td>
                                    <td>
                                        <?php if ($m['estado'] == 1): ?>
                                            <button class="btn-pagar" onclick="abrirModalPagarMulta(<?php echo $m['ind']; ?>, <?php echo $m['cantidad']; ?>, <?php echo $characterID; ?>)">
                                                <i class="fas fa-check"></i> Pagar
                                            </button>
                                        <?php else: ?>
                                            <span style="color: var(--gris-claro);">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty"><i class="fas fa-gavel"></i><p>Sin multas</p></div>
                <?php endif; ?>
            </div>

            <!-- TAB: Préstamos -->
            <div class="tab-pane" id="prestamos">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;">
                    <i class="fas fa-money-bill"></i> Préstamos
                </h3>
                <?php if (!empty($prestamos)): ?>
                    <table class="data-tbl">
                        <thead>
                            <tr>
                                <th>Cantidad</th>
                                <th>Pagado</th>
                                <th>Cuota</th>
                                <th>Límite Fecha</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($prestamos as $p): ?>
                                <tr>
                                    <td><strong>$<?php echo number_format($p['cantidad']); ?></strong></td>
                                    <td>$<?php echo number_format($p['pagado']); ?></td>
                                    <td><?php echo $p['cuota']; ?></td>
                                    <td><?php echo date('d/m/Y', $p['flimite']); ?></td>
                                    <td>
                                        <button class="btn-pagar" onclick="abrirModalPagarPrestamo(<?php echo $p['prestamoID']; ?>, <?php echo $p['cantidad']; ?>, <?php echo $p['pagado']; ?>, <?php echo $characterID; ?>)">
                                            <i class="fas fa-check"></i> Pagar
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty"><i class="fas fa-money-bill"></i><p>Sin préstamos</p></div>
                <?php endif; ?>
            </div>

            <!-- TAB: Sanciones -->
            <div class="tab-pane" id="sanciones">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;">
                    <i class="fas fa-ban"></i> Sanciones
                </h3>
                <?php if (!empty($sanciones)): ?>
                    <table class="data-tbl">
                        <thead>
                            <tr>
                                <th>ID Sanción</th>
                                <th>Staff</th>
                                <th>Regla</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sanciones as $s): ?>
                                <tr>
                                    <td><strong>#<?php echo $s['sancionID']; ?></strong></td>
                                    <td><?php echo ($s['staffID'] > 0 ? 'ID: ' . $s['staffID'] : 'Sistema'); ?></td>
                                    <td><?php echo ($s['regla'] > 0 ? 'Regla #' . $s['regla'] : 'N/A'); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($s['fecha'])); ?></td>
                                    <td>
                                        <?php 
                                        $estado_s = ($s['validez'] == 1) ? 'Activa' : 'Inactiva';
                                        $clase_s = ($s['validez'] == 1) ? 'badge-nopagado' : 'badge-pagado';
                                        ?>
                                        <span class="badge-status <?php echo $clase_s; ?>"><?php echo $estado_s; ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty"><i class="fas fa-ban"></i><p>Sin sanciones</p></div>
                <?php endif; ?>
            </div>

            <!-- TAB: Facciones -->
            <div class="tab-pane" id="facciones">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;">
                    <i class="fas fa-flag"></i> Facciones
                </h3>
                <?php if (!empty($faccionesPorID)): ?>
                    <?php foreach ($faccionesPorID as $fID => $fData): ?>
                        <div class="faction-card">
                            <span class="faction-tag"><?php echo htmlspecialchars($fData['factionTag']); ?></span>
                            <?php if ($fData['esDirectivo']): ?>
                                <span style="display: inline-block; background: var(--amarillo-advertencia); color: #000; padding: 0.3rem 0.6rem; border-radius: 12px; font-weight: bold; font-size: 0.8rem; margin-left: 0.5rem;">
                                    <i class="fas fa-crown"></i> <?php echo $fData['posicion']; ?>
                                </span>
                            <?php endif; ?>

                            <div class="faction-details">
                                <div class="faction-detail">
                                    <div class="faction-detail-label">Rango</div>
                                    <div class="faction-detail-value"><?php echo htmlspecialchars($fData['rango']); ?></div>
                                </div>
                                <div class="faction-detail">
                                    <div class="faction-detail-label">Posición</div>
                                    <div class="faction-detail-value"><?php echo htmlspecialchars($fData['posicion']); ?></div>
                                </div>
                                <div class="faction-detail">
                                    <div class="faction-detail-label">Sueldo</div>
                                    <div class="faction-detail-value">$<?php echo number_format($fData['sueldo']); ?></div>
                                </div>
                            </div>

                            <button class="btn-pagar" style="margin-top: 1rem; background: var(--azul-info); color: white;" onclick="abrirDetallesFaccion(<?php echo $fID; ?>, '<?php echo htmlspecialchars($fData['factionTag']); ?>', <?php echo ($fData['posicion'] == 'Directivo' || $fData['posicion'] == 'Líder') ? 'true' : 'false'; ?>)">
                                <i class="fas fa-eye"></i> Ver Miembros
                            </button>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty"><i class="fas fa-flag"></i><p>Sin facciones</p></div>
                <?php endif; ?>
            </div>

    </div>

    <!-- MODAL DETALLES FACCIÓN -->
    <div id="modalDetallesFaccion" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 2000; overflow-y: auto;">
        <div style="background: linear-gradient(135deg, #111111, #222222); border: 2px solid #8000FF; border-radius: 15px; padding: 2rem; margin: 2rem auto; max-width: 900px; color: #fff;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 2px solid rgba(128,0,255,0.3); padding-bottom: 1rem;">
                <h2 style="color: #8000FF; margin: 0;"><i class="fas fa-flag"></i> Miembros de <span id="faccionTagModal"></span></h2>
                <button onclick="cerrarModalDetalles()" style="background: none; border: none; color: #fff; font-size: 1.5rem; cursor: pointer;">×</button>
            </div>

            <table class="data-tbl" style="width: 100%; border-collapse: collapse; margin-bottom: 1.5rem;">
                <thead>
                    <tr style="background: rgba(128,0,255,0.2); border-bottom: 2px solid #8000FF;">
                        <th style="padding: 0.8rem; text-align: left; color: #8000FF; font-weight: bold; text-transform: uppercase;">Nombre</th>
                        <th style="padding: 0.8rem; text-align: left; color: #8000FF; font-weight: bold; text-transform: uppercase;">Rango</th>
                        <th style="padding: 0.8rem; text-align: left; color: #8000FF; font-weight: bold; text-transform: uppercase;">Posición</th>
                        <th style="padding: 0.8rem; text-align: left; color: #8000FF; font-weight: bold; text-transform: uppercase;">Sueldo</th>
                        <th id="encabezadoAcciones" style="padding: 0.8rem; text-align: left; color: #8000FF; font-weight: bold; text-transform: uppercase; display: none;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tablaMiembrosFaccion" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                    <tr><td colspan="5" style="text-align: center; padding: 2rem; color: #888;">Cargando...</td></tr>
                </tbody>
            </table>

            <input type="hidden" id="factionIDDetalles">
            <input type="hidden" id="esDirectivoDetalles">
        </div>
    </div>

    <!-- MODAL GESTIÓN MIEMBRO -->
    <div id="modalGestionarMiembro" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 2001; overflow-y: auto;">
        <div style="background: linear-gradient(135deg, #111111, #222222); border: 2px solid #8000FF; border-radius: 15px; padding: 2rem; margin: 2rem auto; max-width: 600px; color: #fff;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 2px solid rgba(128,0,255,0.3); padding-bottom: 1rem;">
                <h2 style="color: #8000FF; margin: 0;"><i class="fas fa-edit"></i> Gestionar a <span id="nombreMiembroGestion"></span></h2>
                <button onclick="cerrarModalGestion()" style="background: none; border: none; color: #fff; font-size: 1.5rem; cursor: pointer;">×</button>
            </div>

            <div style="display: flex; gap: 1rem; margin-bottom: 1.5rem;">
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                    <input type="radio" name="posicion" value="0"> Miembro
                </label>
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                    <input type="radio" name="posicion" value="2"> Directivo
                </label>
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                    <input type="radio" name="posicion" value="1"> Líder
                </label>
            </div>

            <div style="margin-bottom: 1.5rem;">
                <label style="display: block; margin-bottom: 0.5rem; color: #8000FF; font-weight: bold;">Rango:</label>
                <select id="selectRangoMiembro" style="width: 100%; padding: 0.5rem; background: #333; color: #fff; border: 1px solid #8000FF; border-radius: 5px;">
                    <option value="">Selecciona un rango...</option>
                </select>
            </div>

            <div style="margin-bottom: 1.5rem; display: none;" id="grupoSueldo">
                <label style="display: block; margin-bottom: 0.5rem; color: #8000FF; font-weight: bold;">Sueldo:</label>
                <input type="number" id="sueldoMiembro" style="width: 100%; padding: 0.5rem; background: #333; color: #fff; border: 1px solid #8000FF; border-radius: 5px;">
            </div>

            <div style="display: flex; gap: 1rem;">
                <button onclick="aplicarGestionMiembro()" style="flex: 1; padding: 0.8rem; background: #00FF00; color: #000; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">
                    <i class="fas fa-save"></i> Guardar
                </button>
                <button onclick="cerrarModalGestion()" style="flex: 1; padding: 0.8rem; background: #FF0000; color: #fff; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">
                    <i class="fas fa-times"></i> Cancelar
                </button>
            </div>

            <input type="hidden" id="characterIDGestion">
            <input type="hidden" id="factionIDGestion">
        </div>
    </div>

            <!-- TAB: Propiedades -->
            <div class="tab-pane" id="propiedades">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;">
                    <i class="fas fa-home"></i> Propiedades
                </h3>
                <?php if (!empty($interiors)): ?>
                    <table class="data-tbl">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Tipo</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $enlaceInteriores = obtenerEnlaceADBIG();
                            foreach ($interiors as $int): 
                                $interiorData = null;
                                if ($enlaceInteriores) {
                                    $sqlInt = "SELECT interiorName, locked FROM interiors WHERE interiorID = ? LIMIT 1";
                                    if ($stmtInt = mysqli_prepare($enlaceInteriores, $sqlInt)) {
                                        mysqli_stmt_bind_param($stmtInt, "i", $int['interiorID']);
                                        mysqli_stmt_execute($stmtInt);
                                        $resultInt = mysqli_stmt_get_result($stmtInt);
                                        $interiorData = mysqli_fetch_assoc($resultInt);
                                        mysqli_stmt_close($stmtInt);
                                    }
                                }
                                $nombreInterior = $interiorData ? htmlspecialchars($interiorData['interiorName']) : 'Interior #' . $int['interiorID'];
                                $estado = ($interiorData && $interiorData['locked'] == 1) ? 'Cerrada' : 'Abierta';
                                $claseEstado = ($interiorData && $interiorData['locked'] == 1) ? 'badge-nopagado' : 'badge-pagado';
                            ?>
                                <tr>
                                    <td><strong><?php echo $nombreInterior; ?></strong></td>
                                    <td><?php echo ($int['tipoConstruccion'] == 0) ? 'Casa' : 'Negocio'; ?></td>
                                    <td><span class="badge-status <?php echo $claseEstado; ?>"><?php echo $estado; ?></span></td>
                                    <td>
                                        <?php if ($interiorData && $interiorData['locked'] == 0): ?>
                                            <button class="btn-pagar" style="background: #FF6B6B;" onclick="cerrarPropiedad(<?php echo $int['interiorID']; ?>)">
                                                <i class="fas fa-lock"></i> Cerrar
                                            </button>
                                        <?php else: ?>
                                            <span style="color: var(--gris-claro);">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php 
                            endforeach; 
                            if ($enlaceInteriores) {
                                mysqli_close($enlaceInteriores);
                            }
                            ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty"><i class="fas fa-home"></i><p>Sin propiedades</p></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function cambiarTab(btnElement, tabName) {
            // Ocultar todos los tabs
            const panes = document.querySelectorAll('.tab-pane');
            panes.forEach(pane => pane.classList.remove('active'));

            // Remover active de todos los botones
            const btns = document.querySelectorAll('.tab-btn');
            btns.forEach(btn => btn.classList.remove('active'));

            // Mostrar tab seleccionado
            const tabElement = document.getElementById(tabName);
            if (tabElement) {
                tabElement.classList.add('active');
            }

            // Marcar botón como activo
            if (btnElement) {
                btnElement.classList.add('active');
            }
        }

        function pagarMulta(multaID, characterID) {
            if (!confirm('¿Está seguro de que desea pagar esta multa?')) {
                return;
            }

            showNotification('Funcionalidad en desarrollo', 'info');
        }

        function abrirDetallesFaccion(factionID, factionTag, esDirectivo) {
            document.getElementById('factionIDDetalles').value = factionID;
            document.getElementById('esDirectivoDetalles').value = esDirectivo ? '1' : '0';
            document.getElementById('faccionTagModal').textContent = factionTag;

            fetch(`api/get_faction_details_v2.php?faction_id=${factionID}`)
                .then(response => {
                    if (!response.ok) throw new Error('Error en la respuesta');
                    return response.json();
                })
                .then(data => {
                    if (data.error) throw new Error(data.error);

                    const tabla = document.getElementById('tablaMiembrosFaccion');
                    tabla.innerHTML = '';

                    if (!data.miembros || data.miembros.length === 0) {
                        const fila = document.createElement('tr');
                        fila.innerHTML = '<td colspan="5" style="text-align: center; color: #888;">No hay miembros en esta facción</td>';
                        tabla.appendChild(fila);
                        return;
                    }

                    const esDirectivoActual = document.getElementById('esDirectivoDetalles').value == '1';
                    document.getElementById('encabezadoAcciones').style.display = esDirectivoActual ? 'table-cell' : 'none';

                    data.miembros.forEach(miembro => {
                        const fila = document.createElement('tr');
                        fila.style.borderBottom = '1px solid rgba(255,255,255,0.1)';

                        let posicion = 'Miembro';
                        let icono = '<i class="fas fa-user"></i>';

                        if (miembro.factionLeader == 1) {
                            posicion = 'Líder';
                            icono = '<i class="fas fa-crown"></i>';
                        } else if (miembro.factionLeader == 2) {
                            posicion = 'Directivo';
                            icono = '<i class="fas fa-star"></i>';
                        }

                        const sueldo = parseInt(miembro.factionSueldo) || 0;

                        fila.innerHTML = `
                            <td style="padding: 0.8rem;"><strong>${miembro.characterName}</strong></td>
                            <td style="padding: 0.8rem;">${miembro.rankName || 'Sin Rango'}</td>
                            <td style="padding: 0.8rem;">${icono} ${posicion}</td>
                            <td style="padding: 0.8rem;">$${new Intl.NumberFormat('es-ES').format(sueldo)}</td>
                            <td style="padding: 0.8rem; display: ${esDirectivoActual ? 'table-cell' : 'none'};">
                                ${esDirectivoActual ? `<button style="background: #8000FF; color: white; border: none; padding: 0.4rem 0.8rem; border-radius: 5px; cursor: pointer;" onclick="abrirGestionMiembro(${miembro.characterID}, ${factionID}, '${miembro.characterName}', ${miembro.factionLeader}, ${miembro.factionRank}, ${sueldo})">
                                    <i class="fas fa-edit"></i> Editar
                                </button>` : '-'}
                            </td>
                        `;
                        tabla.appendChild(fila);
                    });
                })
                .catch(error => {
                    const tabla = document.getElementById('tablaMiembrosFaccion');
                    tabla.innerHTML = '<tr><td colspan="5" style="text-align: center; color: red;">Error: ' + error.message + '</td></tr>';
                });

            document.getElementById('modalDetallesFaccion').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function cerrarModalDetalles() {
            document.getElementById('modalDetallesFaccion').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        function abrirGestionMiembro(characterID, factionID, characterName, posicionActual, rangoActual, sueldoActual) {
            document.getElementById('characterIDGestion').value = characterID;
            document.getElementById('factionIDGestion').value = factionID;
            document.getElementById('nombreMiembroGestion').textContent = characterName;

            document.querySelector('input[name="posicion"][value="0"]').checked = posicionActual == 0;
            document.querySelector('input[name="posicion"][value="2"]').checked = posicionActual == 2;
            document.querySelector('input[name="posicion"][value="1"]').checked = posicionActual == 1;

            const esDirectivoActual = document.getElementById('esDirectivoDetalles').value == '1';
            const grupoSueldo = document.getElementById('grupoSueldo');
            if (grupoSueldo) {
                grupoSueldo.style.display = esDirectivoActual ? 'block' : 'none';
            }

            const sueldoInput = document.getElementById('sueldoMiembro');
            if (sueldoInput) {
                sueldoInput.value = sueldoActual || 0;
            }

            const factionID_modal = document.getElementById('factionIDGestion').value;
            fetch(`api/get_faction_ranks_v2.php?faction_id=${factionID_modal}`)
                .then(response => response.json())
                .then(rangos => {
                    const select = document.getElementById('selectRangoMiembro');
                    select.innerHTML = '<option value="">Selecciona un rango...</option>';
                    rangos.forEach(rango => {
                        const option = document.createElement('option');
                        option.value = rango.factionRankID;
                        option.textContent = rango.factionRankName;
                        if (rango.factionRankID == rangoActual) {
                            option.selected = true;
                        }
                        select.appendChild(option);
                    });
                });

            document.getElementById('modalGestionarMiembro').style.display = 'block';
            document.getElementById('modalDetallesFaccion').style.display = 'none';
            document.body.style.overflow = 'hidden';
        }

        function cerrarModalGestion() {
            document.getElementById('modalGestionarMiembro').style.display = 'none';
            document.getElementById('modalDetallesFaccion').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function aplicarGestionMiembro() {
            const characterID = document.getElementById('characterIDGestion').value;
            const factionID = document.getElementById('factionIDGestion').value;
            const nuevoRango = document.getElementById('selectRangoMiembro').value;
            const posicion = document.querySelector('input[name="posicion"]:checked').value;
            const esDirectivoActual = document.getElementById('esDirectivoDetalles').value == '1';

            if (!nuevoRango) {
                showNotification('Por favor selecciona un rango', 'error');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            form.innerHTML = `
                <input type="hidden" name="action" value="cambiar_rango_miembro">
                <input type="hidden" name="character_id" value="${characterID}">
                <input type="hidden" name="faction_id" value="${factionID}">
                <input type="hidden" name="nuevo_rango" value="${nuevoRango}">
                <input type="hidden" name="posicion" value="${posicion}">
            `;

            if (esDirectivoActual) {
                const sueldoInput = document.getElementById('sueldoMiembro');
                const nuevoSueldo = parseInt(sueldoInput.value) || 0;
                
                // Validar que no exceda 10 millones
                if (nuevoSueldo > 10000000) {
                    showNotification('El sueldo máximo permitido es $10,000,000', 'error');
                    return;
                }
                
                const inputSueldo = document.createElement('input');
                inputSueldo.type = 'hidden';
                inputSueldo.name = 'nuevo_sueldo';
                inputSueldo.value = nuevoSueldo;
                form.appendChild(inputSueldo);
            }

            document.body.appendChild(form);
            form.submit();
        }

        function abrirModalPagarMulta(multaID, cantidad, characterID) {
            const modal = document.createElement('div');
            modal.id = 'modalPagarMulta';
            modal.style.cssText = 'display: block; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 3000; overflow-y: auto;';
            
            modal.innerHTML = `
                <div style="background: linear-gradient(135deg, #111111, #222222); border: 2px solid #8000FF; border-radius: 15px; padding: 2rem; margin: 2rem auto; max-width: 500px; color: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 2px solid rgba(128,0,255,0.3); padding-bottom: 1rem;">
                        <h2 style="color: #8000FF; margin: 0;"><i class="fas fa-gavel"></i> Pagar Multa</h2>
                        <button onclick="cerrarModalPagarMulta()" style="background: none; border: none; color: #fff; font-size: 1.5rem; cursor: pointer;">×</button>
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: #8000FF; font-weight: bold;">Cantidad de la Multa:</label>
                        <input type="text" value="$${new Intl.NumberFormat('es-ES').format(${cantidad})}" disabled style="width: 100%; padding: 0.8rem; background: #333; color: #00FF00; border: 1px solid #8000FF; border-radius: 5px; font-weight: bold;">
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: #8000FF; font-weight: bold;">Cantidad a Abonar:</label>
                        <input type="number" id="cantidadAbonarMulta" min="0" max="${cantidad}" value="${cantidad}" style="width: 100%; padding: 0.8rem; background: #333; color: #fff; border: 1px solid #8000FF; border-radius: 5px;">
                        <small style="color: #888; display: block; margin-top: 0.3rem;">Máximo: $${new Intl.NumberFormat('es-ES').format(${cantidad})}</small>
                    </div>

                    <div style="display: flex; gap: 1rem;">
                        <button onclick="procesarPagoMulta(${multaID}, ${cantidad}, ${characterID})" style="flex: 1; padding: 0.8rem; background: #00FF00; color: #000; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">
                            <i class="fas fa-check"></i> Abonar
                        </button>
                        <button onclick="cerrarModalPagarMulta()" style="flex: 1; padding: 0.8rem; background: #FF0000; color: #fff; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            document.body.style.overflow = 'hidden';
        }

        function cerrarModalPagarMulta() {
            const modal = document.getElementById('modalPagarMulta');
            if (modal) {
                modal.remove();
                document.body.style.overflow = 'auto';
            }
        }

        function procesarPagoMulta(multaID, cantidadTotal, characterID) {
            const cantidadAbono = parseInt(document.getElementById('cantidadAbonarMulta').value) || 0;
            
            if (cantidadAbono <= 0) {
                showNotification('La cantidad a abonar debe ser mayor a 0', 'error');
                return;
            }
            
            if (cantidadAbono > cantidadTotal) {
                showNotification('No puedes abonar más de lo que cuesta la multa', 'error');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            form.innerHTML = `
                <input type="hidden" name="action" value="pagar_multa">
                <input type="hidden" name="multa_id" value="${multaID}">
                <input type="hidden" name="cantidad_abono" value="${cantidadAbono}">
                <input type="hidden" name="character_id" value="${characterID}">
            `;
            
            document.body.appendChild(form);
            form.submit();
        }

        function abrirModalPagarPrestamo(prestamoID, cantidadTotal, pagado, characterID) {
            const faltante = cantidadTotal - pagado;
            
            const modal = document.createElement('div');
            modal.id = 'modalPagarPrestamo';
            modal.style.cssText = 'display: block; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 3000; overflow-y: auto;';
            
            modal.innerHTML = `
                <div style="background: linear-gradient(135deg, #111111, #222222); border: 2px solid #8000FF; border-radius: 15px; padding: 2rem; margin: 2rem auto; max-width: 500px; color: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 2px solid rgba(128,0,255,0.3); padding-bottom: 1rem;">
                        <h2 style="color: #8000FF; margin: 0;"><i class="fas fa-money-bill"></i> Pagar Préstamo</h2>
                        <button onclick="cerrarModalPagarPrestamo()" style="background: none; border: none; color: #fff; font-size: 1.5rem; cursor: pointer;">×</button>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.3rem; color: #888; font-size: 0.9rem;">Total del Préstamo:</label>
                        <input type="text" value="$${new Intl.NumberFormat('es-ES').format(${cantidadTotal})}" disabled style="width: 100%; padding: 0.8rem; background: #333; color: #0088FF; border: 1px solid #8000FF; border-radius: 5px; font-weight: bold;">
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.3rem; color: #888; font-size: 0.9rem;">Ya Pagado:</label>
                        <input type="text" value="$${new Intl.NumberFormat('es-ES').format(${pagado})}" disabled style="width: 100%; padding: 0.8rem; background: #333; color: #00FF00; border: 1px solid #8000FF; border-radius: 5px; font-weight: bold;">
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.3rem; color: #888; font-size: 0.9rem;">Faltante:</label>
                        <input type="text" value="$${new Intl.NumberFormat('es-ES').format(${faltante})}" disabled style="width: 100%; padding: 0.8rem; background: #333; color: #FF6B6B; border: 1px solid #8000FF; border-radius: 5px; font-weight: bold;">
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: #8000FF; font-weight: bold;">Cantidad a Abonar:</label>
                        <input type="number" id="cantidadAbonarPrestamo" min="0" max="${faltante}" value="${faltante}" style="width: 100%; padding: 0.8rem; background: #333; color: #fff; border: 1px solid #8000FF; border-radius: 5px;">
                        <small style="color: #888; display: block; margin-top: 0.3rem;">Máximo: $${new Intl.NumberFormat('es-ES').format(${faltante})}</small>
                    </div>

                    <div style="display: flex; gap: 1rem;">
                        <button onclick="procesarPagoPrestamo(${prestamoID}, ${faltante}, ${characterID})" style="flex: 1; padding: 0.8rem; background: #00FF00; color: #000; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">
                            <i class="fas fa-check"></i> Abonar
                        </button>
                        <button onclick="cerrarModalPagarPrestamo()" style="flex: 1; padding: 0.8rem; background: #FF0000; color: #fff; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            document.body.style.overflow = 'hidden';
        }

        function cerrarModalPagarPrestamo() {
            const modal = document.getElementById('modalPagarPrestamo');
            if (modal) {
                modal.remove();
                document.body.style.overflow = 'auto';
            }
        }

        function procesarPagoPrestamo(prestamoID, faltante, characterID) {
            const cantidadAbono = parseInt(document.getElementById('cantidadAbonarPrestamo').value) || 0;
            
            if (cantidadAbono <= 0) {
                showNotification('La cantidad a abonar debe ser mayor a 0', 'error');
                return;
            }
            
            if (cantidadAbono > faltante) {
                showNotification('No puedes abonar más de lo que falta', 'error');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            form.innerHTML = `
                <input type="hidden" name="action" value="pagar_prestamo">
                <input type="hidden" name="prestamo_id" value="${prestamoID}">
                <input type="hidden" name="cantidad_abono" value="${cantidadAbono}">
                <input type="hidden" name="character_id" value="${characterID}">
            `;
            
            document.body.appendChild(form);
            form.submit();
        }

        function cerrarPropiedad(interiorID) {
            if (!confirm('¿Está seguro de que desea cerrar esta propiedad?')) {
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            form.innerHTML = `
                <input type="hidden" name="action" value="cerrar_propiedad">
                <input type="hidden" name="interior_id" value="${interiorID}">
            `;
            
            document.body.appendChild(form);
            form.submit();
        }
    </script>
</body>
</html>
