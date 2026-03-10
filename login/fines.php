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

// Obtener multas del personaje
$enlace = obtenerEnlaceADBIG();
$multas = [];
$estadisticas = [
    'total' => 0,
    'pendientes' => 0,
    'pagadas' => 0,
    'total_monto' => 0,
    'pendiente_monto' => 0
];

if ($enlace) {
    $sql = "SELECT m.*, 
                   c.characterName as agente_nombre
            FROM multas m
            LEFT JOIN characters c ON m.agente = c.characterID
            WHERE m.characterID = ?
            ORDER BY m.fecha DESC";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $multas[] = $row;
            $estadisticas['total']++;
            $estadisticas['total_monto'] += $row['cantidad'];
            
            if ($row['estado'] == 1) {
                $estadisticas['pendientes']++;
                $estadisticas['pendiente_monto'] += $row['cantidad'];
            } else {
                $estadisticas['pagadas']++;
            }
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
    <title>ANTIOQUIA RP - Multas de <?php echo $personaje['characterName']; ?></title>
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

        .filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 0.5rem 1.5rem;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 20px;
            color: var(--gris-claro);
            cursor: pointer;
            transition: all 0.3s;
        }

        .filter-btn:hover, .filter-btn.active {
            background: var(--gris-medio);
            color: var(--blanco-puro);
            border-color: var(--blanco-puro);
        }

        .fines-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .fines-table th {
            background: var(--gris-oscuro);
            padding: 1rem;
            text-align: left;
            color: var(--blanco-puro);
            font-weight: bold;
            border-bottom: 2px solid var(--blanco-puro);
            position: sticky;
            top: 0;
        }

        .fines-table td {
            padding: 0.8rem 1rem;
            border-bottom: 1px solid var(--gris-oscuro);
        }

        .fines-table tr {
            transition: all 0.3s;
        }

        .fines-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: translateX(5px);
        }

        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-pendiente {
            background: rgba(255, 0, 0, 0.2);
            color: var(--rojo-error);
            border: 1px solid var(--rojo-error);
        }

        .status-pagada {
            background: rgba(0, 255, 0, 0.2);
            color: var(--verde-exito);
            border: 1px solid var(--verde-exito);
        }

        .amount {
            font-weight: bold;
        }

        .amount-pendiente {
            color: var(--rojo-error);
        }

        .amount-pagada {
            color: var(--verde-exito);
        }

        .no-fines {
            text-align: center;
            padding: 4rem;
            color: var(--gris-claro);
        }

        .no-fines i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--gris-medio);
        }

        .no-fines h3 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .table-container {
            max-height: 600px;
            overflow-y: auto;
            border: 2px solid var(--gris-medio);
            border-radius: 10px;
            padding: 1rem;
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
            
            .filters {
                justify-content: center;
            }
            
            .table-container {
                overflow-x: auto;
            }
            
            .fines-table {
                min-width: 800px;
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
            <h1 class="character-name">Multas de <?php echo $personaje['characterName']; ?></h1>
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
                <div class="stat-value"><?php echo $estadisticas['total']; ?></div>
                <div class="stat-label">Total Multas</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value <?php echo $estadisticas['pendientes'] > 0 ? 'rojo-error' : 'verde-exito'; ?>">
                    <?php echo $estadisticas['pendientes']; ?>
                </div>
                <div class="stat-label">Multas Pendientes</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $estadisticas['pagadas']; ?></div>
                <div class="stat-label">Multas Pagadas</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value">$<?php echo number_format($estadisticas['total_monto']); ?></div>
                <div class="stat-label">Total Multado</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value <?php echo $estadisticas['pendiente_monto'] > 0 ? 'rojo-error' : 'verde-exito'; ?>">
                    $<?php echo number_format($estadisticas['pendiente_monto']); ?>
                </div>
                <div class="stat-label">Por Pagar</div>
            </div>
        </div>

        <!-- FILTROS -->
        <div class="filters">
            <button class="filter-btn active" data-filter="todas">Todas</button>
            <button class="filter-btn" data-filter="pendientes">Pendientes</button>
            <button class="filter-btn" data-filter="pagadas">Pagadas</button>
        </div>

        <!-- TABLA DE MULTAS -->
        <div class="table-container">
            <?php if (!empty($multas)): ?>
                <table class="fines-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Monto</th>
                            <th>Agente</th>
                            <th>Razón</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($multas as $multa): 
                            $estado = $multa['estado'] == 1 ? 'pendiente' : 'pagada';
                            $estadoClase = $multa['estado'] == 1 ? 'pendiente' : 'pagada';
                        ?>
                            <tr data-status="<?php echo $estado; ?>" style="animation: fadeIn 0.5s ease-out;">
                                <td>#<?php echo $multa['ind']; ?></td>
                                <td class="amount amount-<?php echo $estadoClase; ?>">
                                    $<?php echo number_format($multa['cantidad']); ?>
                                </td>
                                <td>
                                    <?php if ($multa['agente_nombre']): ?>
                                        <?php echo $multa['agente_nombre']; ?>
                                    <?php else: ?>
                                        ID: <?php echo $multa['agente']; ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $multa['razon']; ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($multa['fecha'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $estadoClase; ?>">
                                        <?php echo $multa['estado'] == 1 ? 'PENDIENTE' : 'PAGADA'; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-fines">
                    <i class="fas fa-check-circle"></i>
                    <h3>Sin Multas</h3>
                    <p>Este personaje no tiene multas registradas.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- INFORMACIÓN ADICIONAL -->
        <div style="margin-top: 2rem; padding: 1.5rem; background: rgba(255, 255, 255, 0.05); border-radius: 10px; border: 2px solid var(--gris-medio);">
            <h3 style="margin-bottom: 1rem; color: var(--blanco-puro);">
                <i class="fas fa-info-circle"></i> Información sobre Multas
            </h3>
            <ul style="color: var(--gris-claro); padding-left: 1.5rem;">
                <li>Las multas pendientes deben ser pagadas en una estación de policía.</li>
                <li>Las multas no pagadas pueden resultar en arresto o suspensión de licencias.</li>
                <li>Para apelar una multa, contacta con el departamento correspondiente.</li>
                <li>El historial de multas se mantiene por motivos de registro.</li>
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
            // Filtrado de multas
            const filterBtns = document.querySelectorAll('.filter-btn');
            const tableRows = document.querySelectorAll('.fines-table tbody tr');
            
            filterBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    // Remover clase active de todos los botones
                    filterBtns.forEach(b => b.classList.remove('active'));
                    // Agregar clase active al botón clickeado
                    this.classList.add('active');
                    
                    const filter = this.getAttribute('data-filter');
                    
                    // Filtrar filas
                    tableRows.forEach(row => {
                        const status = row.getAttribute('data-status');
                        
                        if (filter === 'todas' || 
                            (filter === 'pendientes' && status === 'pendiente') ||
                            (filter === 'pagadas' && status === 'pagada')) {
                            row.style.display = 'table-row';
                            row.style.animation = 'fadeIn 0.5s ease-out';
                        } else {
                            row.style.display = 'none';
                        }
                    });
                });
            });
            
            // Animar filas de la tabla
            tableRows.forEach((row, index) => {
                row.style.opacity = '0';
                row.style.transform = 'translateX(-20px)';
                setTimeout(() => {
                    row.style.transition = 'all 0.5s ease';
                    row.style.opacity = '1';
                    row.style.transform = 'translateX(0)';
                }, index * 50);
            });
            
            // Efecto hover en filas
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.backgroundColor = 'rgba(255, 255, 255, 0.1)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.backgroundColor = '';
                });
            });
        });
    </script>
</body>
</html>