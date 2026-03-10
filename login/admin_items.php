<?php
require_once "auxiliar.php";

// Verificar autenticación y permisos
if (!verificarSesion() || !esDesarrollador($_SESSION['userID'])) {
    header('Location: dashboard.php');
    exit();
}

$enlace = obtenerEnlaceADBIG();
$items = [];
$filtro = isset($_GET['search']) ? sanitizarEntrada($_GET['search']) : '';

// Eliminar item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar_item') {
    $itemIndex = intval($_POST['item_index'] ?? 0);
    $itemOwner = intval($_POST['item_owner'] ?? 0);

    if ($itemIndex > 0 && $itemOwner > 0) {
        $enlaceDelete = obtenerEnlaceADBIG();
        if ($enlaceDelete) {
            $sqlDelete = "DELETE FROM items WHERE `index` = ? AND owner = ? LIMIT 1";
            if ($stmtDelete = mysqli_prepare($enlaceDelete, $sqlDelete)) {
                mysqli_stmt_bind_param($stmtDelete, "ii", $itemIndex, $itemOwner);
                mysqli_stmt_execute($stmtDelete);
                mysqli_stmt_close($stmtDelete);
            }
            mysqli_close($enlaceDelete);
        }
    }
}

if ($enlace) {
    if ($filtro) {
        $sql = "SELECT i.*, c.characterName, u.username 
                FROM items i
                LEFT JOIN characters c ON i.owner = c.characterID
                LEFT JOIN wcf1_user u ON c.userID = u.userID
                WHERE i.name LIKE ? OR c.characterName LIKE ? OR u.username LIKE ?
                ORDER BY i.owner DESC
                LIMIT 500";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            $searchParam = "%{$filtro}%";
            mysqli_stmt_bind_param($stmt, "sss", $searchParam, $searchParam, $searchParam);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            while ($row = mysqli_fetch_assoc($result)) {
                $items[] = $row;
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $sql = "SELECT i.*, c.characterName, u.username 
                FROM items i
                LEFT JOIN characters c ON i.owner = c.characterID
                LEFT JOIN wcf1_user u ON c.userID = u.userID
                ORDER BY i.owner DESC
                LIMIT 500";
        
        $result = mysqli_query($enlace, $sql);
        while ($row = mysqli_fetch_assoc($result)) {
            $items[] = $row;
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
    <title>Gestionar Items - ANTIOQUIA RP Admin</title>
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
        .btn-delete-item { background: #e53935; color: white; border: none; padding: 0.35rem 0.6rem; border-radius: 6px; cursor: pointer; }
        .btn-delete-item:hover { background: #c62828; }
    </style>
</head>
<body>
    <div class="container-admin">
        <div class="header-admin">
            <h1><i class="fas fa-box"></i> Gestionar Items</h1>
            <a href="dashboard.php" class="btn-back"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <div class="search-box">
            <form method="GET" style="display: flex; gap: 0.5rem; width: 100%;">
                <input type="text" name="search" placeholder="Buscar por nombre, personaje o usuario..." value="<?php echo htmlspecialchars($filtro); ?>" style="flex: 1;">
                <button type="submit"><i class="fas fa-search"></i> Buscar</button>
                <?php if ($filtro): ?>
                    <a href="admin_items.php" class="btn" style="background: #666; padding: 0.75rem 1.5rem; color: white; border-radius: 5px; text-decoration: none;">Limpiar</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID Item</th>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>Valor</th>
                        <th>Personaje</th>
                        <th>Usuario</th>
                        <th>Cantidad</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($items) > 0): ?>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?php echo $item['index'] ?? 'N/A'; ?></td>
                                <td><?php echo htmlspecialchars($item['name'] ?? 'Sin nombre'); ?></td>
                                <td><?php echo htmlspecialchars($item['item'] ?? 'N/A'); ?></td>
                                <td><?php echo $item['value'] ?? 0; ?></td>
                                <td><?php echo $item['characterName'] ?? 'Sin propietario'; ?></td>
                                <td><?php echo $item['username'] ?? 'N/A'; ?></td>
                                <td><?php echo $item['quantity'] ?? 1; ?></td>
                                <td>
                                    <?php if (!empty($item['index']) && !empty($item['owner'])): ?>
                                        <form method="POST" onsubmit="return confirm('¿Eliminar este item?');" style="display:inline;">
                                            <input type="hidden" name="accion" value="eliminar_item">
                                            <input type="hidden" name="item_index" value="<?php echo intval($item['index']); ?>">
                                            <input type="hidden" name="item_owner" value="<?php echo intval($item['owner']); ?>">
                                            <button type="submit" class="btn-delete-item" title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center" style="padding: 2rem;">
                                <i class="fas fa-inbox"></i> No hay items registrados
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <p style="margin-top: 1rem; color: #aaa;"><small>Total de items: <?php echo count($items); ?></small></p>
    </div>
</body>
</html>
