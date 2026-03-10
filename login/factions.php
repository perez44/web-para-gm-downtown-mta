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

$esDesarrollador = esDesarrollador($userID);

// Obtener facciones del personaje
$enlace = obtenerEnlaceADBIG();
$facciones = [];

if ($enlace) {
    $sql = "SELECT ctf.*, 
                   f.factionTag, 
                   f.factionType,
                   f.factionPresupuesto,
                   fr.factionRankName,
                   g.groupName
            FROM character_to_factions ctf
            JOIN factions f ON ctf.factionID = f.factionID
            JOIN wcf1_group g ON f.groupID = g.groupID
            LEFT JOIN faction_ranks fr ON f.factionID = fr.factionID AND ctf.factionRank = fr.factionRankID
            WHERE ctf.characterID = ?
            ORDER BY ctf.factionLeader DESC, ctf.factionRank DESC";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $facciones[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener estadísticas de las facciones
    foreach ($facciones as &$faccion) {
        $factionID = $faccion['factionID'];
        
        // Contar miembros totales
        $sql = "SELECT COUNT(*) as total_miembros,
                       SUM(CASE WHEN factionLeader = 1 THEN 1 ELSE 0 END) as total_lideres
                FROM character_to_factions 
                WHERE factionID = ?";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $factionID);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $totalMiembros, $totalLideres);
            mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);
            
            $faccion['total_miembros'] = $totalMiembros;
            $faccion['total_lideres'] = $totalLideres;
        }
        
        // Obtener miembros destacados
        $sql = "SELECT c.characterName, ctf.factionRank, ctf.factionLeader,
                       fr.factionRankName
                FROM character_to_factions ctf
                JOIN characters c ON ctf.characterID = c.characterID
                LEFT JOIN faction_ranks fr ON ctf.factionID = fr.factionID AND ctf.factionRank = fr.factionRankID
                WHERE ctf.factionID = ?
                ORDER BY ctf.factionLeader DESC, ctf.factionRank DESC
                LIMIT 5";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $factionID);
            mysqli_stmt_execute($stmt);
            $resultMiembros = mysqli_stmt_get_result($stmt);
            $miembros = [];
            
            while ($miembro = mysqli_fetch_assoc($resultMiembros)) {
                $miembros[] = $miembro;
            }
            
            $faccion['miembros_destacados'] = $miembros;
            mysqli_stmt_close($stmt);
        }
    }
    
    mysqli_close($enlace);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ANTIOQUIA RP - Facciones de <?php echo $personaje['characterName']; ?></title>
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

        .btn-create-faction {
            background: transparent;
            border: 2px solid var(--verde-exito);
            color: var(--verde-exito);
            padding: 0.5rem 1.2rem;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }

        .btn-create-faction:hover {
            background: rgba(0, 255, 0, 0.15);
            transform: scale(1.05);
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

        .factions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 2rem;
        }

        .faction-card {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 15px;
            padding: 1.5rem;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .faction-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--sombra-intensa);
        }

        .faction-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--verde-exito), var(--azul-info));
        }

        .faction-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--gris-oscuro);
        }

        .faction-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .faction-tag {
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--blanco-puro);
            text-shadow: 0 0 10px rgba(255, 255, 255, 0.5);
        }

        .faction-name {
            font-size: 1.2rem;
            font-weight: bold;
        }

        .faction-id {
            background: var(--gris-oscuro);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            color: var(--gris-claro);
        }

        .faction-body {
            margin-bottom: 1.5rem;
        }

        .faction-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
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

        .player-info {
            background: rgba(255, 255, 255, 0.05);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .player-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .player-name {
            font-size: 1.2rem;
            font-weight: bold;
        }

        .player-rank {
            background: var(--azul-info);
            color: var(--blanco-puro);
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .player-leader {
            background: var(--amarillo-advertencia);
            color: #000;
        }

        .player-sueldo {
            color: var(--gris-claro);
            font-size: 0.9rem;
        }

        .members-list {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid var(--gris-oscuro);
            border-radius: 8px;
            padding: 0.5rem;
        }

        .member-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem;
            background: rgba(255, 255, 255, 0.05);
            margin-bottom: 0.5rem;
            border-radius: 5px;
        }

        .member-name {
            font-weight: bold;
        }

        .member-rank {
            font-size: 0.8rem;
            color: var(--gris-claro);
        }

        .faction-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 2px solid var(--gris-oscuro);
        }

        .faction-type {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
        }

        .type-gubernamental {
            background: rgba(0, 136, 255, 0.2);
            color: var(--azul-info);
            border: 1px solid var(--azul-info);
        }

        .type-civil {
            background: rgba(255, 102, 0, 0.2);
            color: #FF6600;
            border: 1px solid #FF6600;
        }

        .faction-presupuesto {
            color: var(--gris-claro);
            font-size: 0.9rem;
        }

        .no-factions {
            text-align: center;
            padding: 4rem;
            color: var(--gris-claro);
            grid-column: 1 / -1;
        }

        .no-factions i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--gris-medio);
        }

        .no-factions h3 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes glow {
            0% { text-shadow: 0 0 5px rgba(255, 255, 255, 0.5); }
            50% { text-shadow: 0 0 20px rgba(255, 255, 255, 0.8); }
            100% { text-shadow: 0 0 5px rgba(255, 255, 255, 0.5); }
        }

        @media (max-width: 768px) {
            .navbar-container {
                flex-direction: column;
                gap: 1rem;
            }
            
            .factions-grid {
                grid-template-columns: 1fr;
            }
            
            .faction-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .faction-details {
                grid-template-columns: 1fr;
            }
            
            .faction-footer {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
        }

        /* TEMA VERDE/NEGRO */
        body {
            background: linear-gradient(135deg, #000 0%, #0a0a0a 50%, #111 100%);
            color: #eaffea;
        }

        .navbar {
            border-bottom-color: #00FF1F;
            background: rgba(0, 0, 0, 0.9);
        }

        .navbar-logo,
        .navbar-title {
            color: #00FF1F;
        }

        .btn-back,
        .btn-create-faction {
            border-color: #00FF1F;
            color: #00FF1F;
        }

        .btn-back:hover,
        .btn-create-faction:hover {
            background: rgba(0, 255, 31, 0.15);
        }

        .hero {
            border-bottom-color: #00FF1F;
        }

        .stat-card,
        .faction-card,
        .no-factions {
            border-color: rgba(0, 255, 31, 0.3);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.6);
        }

        .stat-card:hover {
            border-color: #00FF1F;
        }

        .faction-tag,
        .faction-type,
        .detail-value,
        .member-name,
        .member-rank {
            color: #00FF1F;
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

            <?php if ($esDesarrollador): ?>
                <a href="admin_factions.php" class="btn-create-faction">
                    <i class="fas fa-plus-circle"></i> Crear Facción
                </a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- HERO SECTION -->
    <div class="hero">
        <div class="hero-content">
            <h1 class="character-name">Facciones de <?php echo $personaje['characterName']; ?></h1>
            <div class="character-subtitle">
                ID: <?php echo $characterID; ?> | Nivel: <?php echo $personaje['nivel']; ?>
            </div>
        </div>
    </div>

    <!-- CONTENIDO PRINCIPAL -->
    <div class="main-container">
        <!-- ESTADÍSTICAS -->
        <div class="stats-summary">
            <div class="stat-card">
                <div class="stat-value"><?php echo count($facciones); ?></div>
                <div class="stat-label">Total Facciones</div>
            </div>
            
            <?php
            $esLider = false;
            $tipoGubernamental = 0;
            $tipoCivil = 0;
            $totalMiembros = 0;
            
            foreach ($facciones as $faccion) {
                if ($faccion['factionLeader'] == 1) {
                    $esLider = true;
                }
                if ($faccion['factionType'] == 1) {
                    $tipoGubernamental++;
                } else {
                    $tipoCivil++;
                }
                $totalMiembros += $faccion['total_miembros'];
            }
            ?>
            
            <div class="stat-card">
                <div class="stat-value <?php echo $esLider ? 'amarillo-advertencia' : 'gris-claro'; ?>">
                    <?php echo $esLider ? 'SÍ' : 'NO'; ?>
                </div>
                <div class="stat-label">Es Líder</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $tipoGubernamental; ?></div>
                <div class="stat-label">Gubernamentales</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $tipoCivil; ?></div>
                <div class="stat-label">Civiles</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $totalMiembros; ?></div>
                <div class="stat-label">Miembros Totales</div>
            </div>
        </div>

        <!-- GRID DE FACCIONES -->
        <div class="factions-grid">
            <?php if (!empty($facciones)): ?>
                <?php foreach ($facciones as $faccion): 
                    $tipoClase = $faccion['factionType'] == 1 ? 'type-gubernamental' : 'type-civil';
                    $tipoTexto = $faccion['factionType'] == 1 ? 'GUBERNAMENTAL' : 'CIVIL';
                    $esLider = $faccion['factionLeader'] == 1;
                ?>
                    <div class="faction-card" style="animation: fadeIn 0.5s ease-out;">
                        <div class="faction-header">
                            <div class="faction-title">
                                <div class="faction-tag"><?php echo $faccion['factionTag']; ?></div>
                                <div>
                                    <div class="faction-name"><?php echo $faccion['groupName']; ?></div>
                                    <span class="faction-type <?php echo $tipoClase; ?>"><?php echo $tipoTexto; ?></span>
                                </div>
                            </div>
                            <div class="faction-id">ID: <?php echo $faccion['factionID']; ?></div>
                        </div>
                        
                        <div class="faction-body">
                            <!-- INFORMACIÓN DEL JUGADOR EN LA FACCIÓN -->
                            <div class="player-info">
                                <div class="player-title">
                                    <div class="player-name">
                                        <?php echo $personaje['characterName']; ?>
                                        <?php if ($esLider): ?>
                                            <span style="color: var(--amarillo-advertencia);">👑</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="player-rank <?php echo $esLider ? 'player-leader' : ''; ?>">
                                        <?php echo $faccion['factionRankName'] ?: 'Rango ' . $faccion['factionRank']; ?>
                                    </span>
                                </div>
                                <div class="player-sueldo">
                                    Sueldo: $<?php echo number_format($faccion['factionSueldo']); ?> | 
                                    Miembro desde: <?php echo date('d/m/Y'); ?>
                                </div>
                            </div>
                            
                            <!-- DETALLES DE LA FACCIÓN -->
                            <div class="faction-details">
                                <div class="detail-item">
                                    <div class="detail-label">Total Miembros</div>
                                    <div class="detail-value"><?php echo $faccion['total_miembros']; ?></div>
                                </div>
                                
                                <div class="detail-item">
                                    <div class="detail-label">Líderes</div>
                                    <div class="detail-value"><?php echo $faccion['total_lideres']; ?></div>
                                </div>
                                
                                <div class="detail-item">
                                    <div class="detail-label">Presupuesto</div>
                                    <div class="detail-value">$<?php echo number_format($faccion['factionPresupuesto']); ?></div>
                                </div>
                                
                                <div class="detail-item">
                                    <div class="detail-label">Tu Rango</div>
                                    <div class="detail-value"><?php echo $faccion['factionRank']; ?></div>
                                </div>
                            </div>
                            
                            <!-- MIEMBROS DESTACADOS -->
                            <?php if (!empty($faccion['miembros_destacados'])): ?>
                                <div class="detail-item" style="grid-column: 1 / -1;">
                                    <div class="detail-label">Miembros Destacados</div>
                                    <div class="members-list">
                                        <?php foreach ($faccion['miembros_destacados'] as $miembro): 
                                            $esEsteJugador = $miembro['characterName'] == $personaje['characterName'];
                                        ?>
                                            <div class="member-item <?php echo $esEsteJugador ? 'player-info' : ''; ?>">
                                                <div>
                                                    <div class="member-name">
                                                        <?php echo $miembro['characterName']; ?>
                                                        <?php if ($miembro['factionLeader'] == 1): ?>
                                                            <span style="color: var(--amarillo-advertencia);">👑</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="member-rank">
                                                        <?php echo $miembro['factionRankName'] ?: 'Rango ' . $miembro['factionRank']; ?>
                                                    </div>
                                                </div>
                                                <?php if ($esEsteJugador): ?>
                                                    <span style="color: var(--azul-info); font-weight: bold;">TÚ</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="faction-footer">
                            <span class="faction-type <?php echo $tipoClase; ?>"><?php echo $tipoTexto; ?></span>
                            <div class="faction-presupuesto">
                                Presupuesto: $<?php echo number_format($faccion['factionPresupuesto']); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-factions">
                    <i class="fas fa-user-times"></i>
                    <h3>Sin Facciones</h3>
                    <p>Este personaje no pertenece a ninguna facción.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- INFORMACIÓN ADICIONAL -->
        <div style="margin-top: 2rem; padding: 1.5rem; background: rgba(255, 255, 255, 0.05); border-radius: 10px; border: 2px solid var(--gris-medio);">
            <h3 style="margin-bottom: 1rem; color: var(--blanco-puro);">
                <i class="fas fa-info-circle"></i> Información sobre Facciones
            </h3>
            <ul style="color: var(--gris-claro); padding-left: 1.5rem; line-height: 1.6;">
                <li>Las facciones gubernamentales incluyen policía, servicios médicos y gobierno.</li>
                <li>Las facciones civiles incluyen empresas, medios de comunicación y talleres.</li>
                <li>Como líder de facción, tienes permisos especiales para gestionar miembros y recursos.</li>
                <li>El rango determina tus permisos y responsabilidades dentro de la facción.</li>
                <li>Los sueldos se pagan automáticamente cada cierto tiempo según la configuración de la facción.</li>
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
        document.addEventListener('DOMContentLoaded', function() {
            // Animar tarjetas
            const cards = document.querySelectorAll('.faction-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
            
            // Efecto glow en tags de facción
            const factionTags = document.querySelectorAll('.faction-tag');
            factionTags.forEach(tag => {
                setInterval(() => {
                    tag.style.animation = 'glow 2s infinite';
                    setTimeout(() => {
                        tag.style.animation = '';
                    }, 2000);
                }, Math.random() * 5000 + 3000);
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
            
            // Scroll suave en lista de miembros
            const membersLists = document.querySelectorAll('.members-list');
            membersLists.forEach(list => {
                list.addEventListener('wheel', function(e) {
                    e.preventDefault();
                    this.scrollTop += e.deltaY;
                });
            });
        });
    </script>
</body>
</html>