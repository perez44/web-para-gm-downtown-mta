<?php
require_once "auxiliar.php";

// Verificar autenticación y permisos
if (!verificarSesion() || !esDesarrollador($_SESSION['userID'])) {
    header('Location: dashboard.php');
    exit();
}

$enlace = obtenerEnlaceADBIG();
$vehiculos = [];
$filtro = isset($_GET['search']) ? sanitizarEntrada($_GET['search']) : '';

if ($enlace) {
    if ($filtro) {
        $sql = "SELECT v.*, c.characterName, u.username 
                FROM vehicles v
                LEFT JOIN characters c ON v.characterID = c.characterID
                LEFT JOIN wcf1_user u ON c.userID = u.userID
                WHERE v.numberplate LIKE ? OR c.characterName LIKE ? OR u.username LIKE ?
                ORDER BY v.vehicleID DESC
                LIMIT 500";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            $searchParam = "%{$filtro}%";
            mysqli_stmt_bind_param($stmt, "sss", $searchParam, $searchParam, $searchParam);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            while ($row = mysqli_fetch_assoc($result)) {
                $vehiculos[] = $row;
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $sql = "SELECT v.*, c.characterName, u.username 
                FROM vehicles v
                LEFT JOIN characters c ON v.characterID = c.characterID
                LEFT JOIN wcf1_user u ON c.userID = u.userID
                ORDER BY v.vehicleID DESC
                LIMIT 500";
        
        $result = mysqli_query($enlace, $sql);
        while ($row = mysqli_fetch_assoc($result)) {
            $vehiculos[] = $row;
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
    <title>Gestionar Vehículos - ANTIOQUIA RP Admin</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/dashboard.css" rel="stylesheet">
    <style>
        body { background-color: #1a1a1a; color: #fff; }
        .container-admin { max-width: 1200px; margin: 2rem auto; padding: 0 1rem; }
        .header-admin { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .table-responsive { background: rgba(255,255,255,.05); border-radius: 10px; overflow: hidden; margin-top: 1rem; }
        .table { margin: 0; }
        .table thead { background: linear-gradient(135deg, #9c27b0, #673ab7); }
        .table-hover tbody tr:hover { background-color: rgba(156, 39, 176, 0.2); }
        .btn-back { background: #666; color: white; padding: 0.5rem 1.5rem; border-radius: 5px; text-decoration: none; }
        .btn-back:hover { background: #777; color: white; text-decoration: none; }
        .search-box { display: flex; gap: 0.5rem; margin-bottom: 1rem; }
        .search-box input { padding: 0.75rem; border: 1px solid #666; background: #2a2a2a; color: white; border-radius: 5px; }
        .search-box button { padding: 0.75rem 1.5rem; background: #9c27b0; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .search-box button:hover { background: #7b1fa2; }
    </style>
</head>
<body>
    <div class="container-admin">
        <div class="header-admin">
            <h1><i class="fas fa-car"></i> Gestionar Vehículos</h1>
            <a href="dashboard.php" class="btn-back"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <div class="search-box">
            <form method="GET" style="display: flex; gap: 0.5rem; width: 100%;">
                <input type="text" name="search" placeholder="Buscar por placa, personaje o usuario..." value="<?php echo htmlspecialchars($filtro); ?>" style="flex: 1;">
                <button type="submit"><i class="fas fa-search"></i> Buscar</button>
                <?php if ($filtro): ?>
                    <a href="admin_vehicles.php" class="btn" style="background: #666; padding: 0.75rem 1.5rem; color: white; border-radius: 5px; text-decoration: none;">Limpiar</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Modelo</th>
                        <th>Placa</th>
                        <th>Personaje</th>
                        <th>Usuario</th>
                        <th>Salud</th>
                        <th>Gasolina</th>
                        <th>Posición</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($vehiculos) > 0): ?>
                        <?php foreach ($vehiculos as $v): ?>
                            <tr>
                                <td><?php echo $v['vehicleID']; ?></td>
                                <td><?php echo $v['model'] ?? 'N/A'; ?></td>
                                <td><strong><?php echo $v['numberplate'] ?? 'N/A'; ?></strong></td>
                                <td><?php echo $v['characterName'] ?? 'Sin propietario'; ?></td>
                                <td><?php echo $v['username'] ?? 'N/A'; ?></td>
                                <td>
                                    <div style="background: #333; border-radius: 5px; height: 20px; overflow: hidden;">
                                        <div style="background: linear-gradient(90deg, #f44336, #ff9800, #4caf50); width: <?php echo $v['health'] ?? 0; ?>%; height: 100%;"></div>
                                    </div>
                                </td>
                                <td><?php echo $v['fuel'] ?? 0; ?>%</td>
                                <td><small><?php echo round($v['posX'] ?? 0, 2); ?>, <?php echo round($v['posY'] ?? 0, 2); ?>, <?php echo round($v['posZ'] ?? 0, 2); ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center" style="padding: 2rem;">
                                <i class="fas fa-inbox"></i> No hay vehículos registrados
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <p style="margin-top: 1rem; color: #aaa;"><small>Total de vehículos: <?php echo count($vehiculos); ?></small></p>
    </div>
</body>
</html>
