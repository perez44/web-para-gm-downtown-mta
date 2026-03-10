<?php
require_once "../auxiliar.php";

// Verificar autenticación y permisos
if (!verificarSesion() || !esDesarrollador($_SESSION['userID'])) {
    header('Content-Type: application/json');
    http_response_code(403);
    echo json_encode(['success' => false, 'mensaje' => 'Acceso denegado']);
    exit();
}

$userID = isset($_GET['userID']) ? intval($_GET['userID']) : null;

if (!$userID) {
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode(['success' => false, 'mensaje' => 'ID de usuario no especificado']);
    exit();
}

// Obtener datos del usuario incluyendo serial
$datosUsuario = obtenerDatosUsuarioAdmin($userID);

header('Content-Type: application/json');

if ($datosUsuario) {
    echo json_encode([
        'success' => true,
        'serial' => $datosUsuario['regSerial'] ?? 'No disponible',
        'username' => $datosUsuario['username']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'mensaje' => 'Usuario no encontrado'
    ]);
}
?>
