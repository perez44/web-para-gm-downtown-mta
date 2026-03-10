<?php
session_start();
require_once 'auxiliar.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['regID']) || !isset($_SESSION['token'])) {
    header('Location: /web/login/index.php?IDS=1');
    exit();
}

$userID = $_SESSION['uIDForo'] ?? $_SESSION['uIDIG'] ?? null;
$dbIG = obtenerEnlaceADBIG();

// Obtener datos del usuario
$queryUser = "SELECT * FROM wcf1_user WHERE userID = " . intval($userID);
$resultUser = mysqli_query($dbIG, $queryUser);
$userData = mysqli_fetch_assoc($resultUser);

// Obtener personajes del usuario
$queryCharacters = "SELECT * FROM characters WHERE userID = " . intval($userID);
$resultCharacters = mysqli_query($dbIG, $queryCharacters);
$characters = [];
while ($char = mysqli_fetch_assoc($resultCharacters)) {
    $characters[] = $char;
}

// Estadísticas totales
$totalMoney = 0;
$totalHours = 0;
$totalItems = 0;

foreach ($characters as $char) {
    $totalMoney += $char['money'];
    $totalHours += $char['horas'];
    
    $itemsQuery = "SELECT COUNT(*) as cnt FROM player_items WHERE characterID = " . intval($char['characterID']);
    $itemsResult = mysqli_query($dbIG, $itemsQuery);
    $itemsData = mysqli_fetch_assoc($itemsResult);
    $totalItems += $itemsData['cnt'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil de Usuario - Antioquia RP</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/dashboard.css" rel="stylesheet">
    <style>
        .profile-header {
            background: linear-gradient(135deg, rgba(233, 69, 96, 0.1) 0%, rgba(15, 52, 96, 0.1) 100%);
            border: 2px solid var(--highlight);
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            text-align: center;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, var(--highlight), var(--success));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            margin: 0 auto 1rem;
            box-shadow: 0 10px 30px rgba(233, 69, 96, 0.3);
        }

        .stat-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
        }

        .stat-box {
            background: rgba(255, 255, 255, 0.05);
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
            border-left: 3px solid var(--highlight);
            transition: var(--transition);
        }

        .stat-box:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.1);
        }

        .stat-box-title {
            font-size: 0.85rem;
            color: #b0b0b0;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
        }

        .stat-box-value {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--success);
        }

        .character-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .character-item {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 1.5rem;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .character-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--highlight), var(--success));
        }

        .character-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(233, 69, 96, 0.2);
        }

        .character-name {
            font-size: 1.4rem;
            font-weight: bold;
            color: var(--success);
            margin-bottom: 1rem;
        }

        .progress-bar {
            background: linear-gradient(90deg, var(--highlight), var(--success));
            height: 8px;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="/web/login/dashboard.php">
                <i class="fas fa-crown"></i> Antioquia RP
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ml-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/web/login/dashboard.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="/web/login/profile.php">
                            <i class="fas fa-user"></i> Perfil
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/web/login/logout.php">
                            <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- MAIN CONTAINER -->
    <div class="container-main">
        <!-- PROFILE HEADER -->
        <div class="profile-header">
            <div class="profile-avatar">
                <i class="fas fa-user"></i>
            </div>
            <h1 style="color: var(--success); margin: 0;">
                <?php echo htmlspecialchars($userData['username']); ?>
            </h1>
            <p style="color: #b0b0b0; margin-top: 0.5rem;">
                <i class="fas fa-calendar"></i> Miembro desde <?php echo date('d/m/Y', strtotime($userData['regDate'] ?? 'now')); ?>
            </p>
        </div>

        <!-- OVERALL STATISTICS -->
        <div class="stat-overview">
            <div class="stat-box">
                <div class="stat-box-title"><i class="fas fa-user-circle"></i> Personajes</div>
                <div class="stat-box-value"><?php echo count($characters); ?></div>
            </div>
            <div class="stat-box">
                <div class="stat-box-title"><i class="fas fa-coins"></i> Dinero Total</div>
                <div class="stat-box-value">$<?php echo number_format($totalMoney); ?></div>
            </div>
            <div class="stat-box">
                <div class="stat-box-title"><i class="fas fa-clock"></i> Horas Totales</div>
                <div class="stat-box-value"><?php echo $totalHours; ?>h</div>
            </div>
            <div class="stat-box">
                <div class="stat-box-title"><i class="fas fa-backpack"></i> Items Totales</div>
                <div class="stat-box-value"><?php echo $totalItems; ?></div>
            </div>
        </div>

        <!-- DETAILED STATISTICS -->
        <div class="character-card mt-4">
            <h2><i class="fas fa-chart-bar"></i> Estadísticas Detalladas por Personaje</h2>
            <hr style="border-color: rgba(255, 255, 255, 0.1);">

            <?php if (count($characters) > 0): ?>
                <div class="character-list">
                    <?php foreach ($characters as $char): ?>
                        <?php 
                            // Calcular porcentaje de dinero
                            $moneyPercent = ($char['money'] / max($totalMoney, 1)) * 100;
                            $hoursPercent = ($char['horas'] / max($totalHours, 1)) * 100;
                        ?>
                        <div class="character-item">
                            <div class="character-name">
                                <i class="fas fa-user-shield"></i> <?php echo htmlspecialchars($char['characterName']); ?>
                            </div>

                            <div class="mb-3">
                                <div class="info-label">
                                    <i class="fas fa-coins"></i> Dinero: $<?php echo number_format($char['money']); ?>
                                </div>
                                <div class="progress" style="height: 6px; background: rgba(255,255,255,0.05);">
                                    <div class="progress-bar" style="width: <?php echo $moneyPercent; ?>%"></div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="info-label">
                                    <i class="fas fa-clock"></i> Horas: <?php echo $char['horas']; ?>h
                                </div>
                                <div class="progress" style="height: 6px; background: rgba(255,255,255,0.05);">
                                    <div class="progress-bar" style="width: <?php echo $hoursPercent; ?>%"></div>
                                </div>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1rem;">
                                <div>
                                    <div class="info-label"><i class="fas fa-graduation-cap"></i> Nivel</div>
                                    <div class="info-value"><?php echo $char['nivel']; ?></div>
                                </div>
                                <div>
                                    <div class="info-label"><i class="fas fa-heart"></i> HP</div>
                                    <div class="info-value"><?php echo intval($char['health']); ?></div>
                                </div>
                                <div>
                                    <div class="info-label"><i class="fas fa-mars"></i> Género</div>
                                    <div class="info-value" style="font-size: 0.9rem;">
                                        <?php echo ($char['genero'] == 1 ? 'Hombre' : 'Mujer'); ?>
                                    </div>
                                </div>
                                <div>
                                    <div class="info-label"><i class="fas fa-birthday-cake"></i> Edad</div>
                                    <div class="info-value"><?php echo $char['edad']; ?></div>
                                </div>
                            </div>

                            <hr style="border-color: rgba(255, 255, 255, 0.1); margin: 1rem 0;">

                            <div>
                                <div class="info-label"><i class="fas fa-briefcase"></i> Trabajo</div>
                                <div class="info-value" style="font-size: 0.95rem;">
                                    <?php echo ($char['job'] ? htmlspecialchars($char['job']) : 'Sin trabajo'); ?>
                                </div>
                            </div>

                            <div style="margin-top: 1rem;">
                                <div class="info-label"><i class="fas fa-utensils"></i> Estado Físico</div>
                                <div style="font-size: 0.85rem;">
                                    <div>Sed: <span style="color: var(--success);"><?php echo $char['sed']; ?>/100</span></div>
                                    <div>Hambre: <span style="color: var(--success);"><?php echo $char['hambre']; ?>/100</span></div>
                                    <div>Cansancio: <span style="color: var(--success);"><?php echo $char['cansancio']; ?>/100</span></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No tienes personajes. Conéctate al servidor para crear uno.
                </div>
            <?php endif; ?>
        </div>

        <!-- ACCOUNT SECURITY -->
        <div class="character-card mt-4">
            <h2><i class="fas fa-shield-alt"></i> Seguridad de Cuenta</h2>
            <hr style="border-color: rgba(255, 255, 255, 0.1);">
            
            <div class="row">
                <div class="col-md-6">
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-user"></i> Usuario</div>
                        <div class="info-value"><?php echo htmlspecialchars($userData['username']); ?></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-shield-alt"></i> Estado</div>
                        <div class="info-value">
                            <?php echo ($userData['banned'] == 1 ? 
                                '<span style="color: var(--danger);">Baneado</span>' : 
                                '<span style="color: var(--success);">Activo</span>'); 
                            ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-3">
                <div class="col-md-6">
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-star"></i> Días VIP</div>
                        <div class="info-value"><?php echo $userData['vipDays']; ?> días</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-globe"></i> Última IP</div>
                        <div class="info-value" style="font-size: 0.9rem;"><?php echo htmlspecialchars($userData['lastIP'] ?? 'N/A'); ?></div>
                    </div>
                </div>
            </div>

            <a href="/web/login/Subs-Password.php" class="btn btn-primary mt-4">
                <i class="fas fa-key"></i> Cambiar Contraseña
            </a>
        </div>
    </div>

    <!-- SCRIPTS -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
    <script src="js/dashboard.js"></script>
</body>
</html>
<?php mysqli_close($dbIG); ?>
