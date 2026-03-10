<?php
require_once "auxiliar.php";

// Verificar autenticación y permisos
if (!verificarSesion() || !esDesarrollador($_SESSION['userID'])) {
    header('Location: dashboard.php');
    exit();
}

$logs = [];
$filtro = isset($_GET['search']) ? sanitizarEntrada($_GET['search']) : '';
$tipo = isset($_GET['tipo']) ? sanitizarEntrada($_GET['tipo']) : '';

// Simulamos un sistema de logs básico (estos deberían estar guardados en BD)
$logs = [
    ['fecha' => date('Y-m-d H:i:s'), 'tipo' => 'login', 'usuario' => $_SESSION['username'], 'accion' => 'Acceso al panel'],
    ['fecha' => date('Y-m-d H:i:s', time()-3600), 'tipo' => 'admin', 'usuario' => $_SESSION['username'], 'accion' => 'Visualización de usuarios'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Logs - ANTIOQUIA RP Admin</title>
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
        .badge-log { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 15px; font-size: 0.8rem; }
        .badge-login { background: #4caf50; }
        .badge-admin { background: #ff9800; }
        .badge-error { background: #f44336; }
    </style>
</head>
<body>
    <div class="container-admin">
        <div class="header-admin">
            <h1><i class="fas fa-clipboard-list"></i> Ver Logs</h1>
            <a href="dashboard.php" class="btn-back"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Fecha y Hora</th>
                        <th>Tipo</th>
                        <th>Usuario</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><small><?php echo $log['fecha']; ?></small></td>
                            <td>
                                <span class="badge-log badge-<?php echo $log['tipo']; ?>">
                                    <?php echo ucfirst($log['tipo']); ?>
                                </span>
                            </td>
                            <td><?php echo $log['usuario']; ?></td>
                            <td><?php echo $log['accion']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p style="margin-top: 1rem; color: #aaa;"><small>Total de registros: <?php echo count($logs); ?></small></p>
    </div>
</body>
</html>
