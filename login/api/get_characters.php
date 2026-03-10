<?php
require_once "../auxiliar.php";

// Verificar autenticación
if (!verificarSesion()) {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['success' => false, 'mensaje' => 'No autenticado']);
    exit();
}

$userID = isset($_GET['userID']) ? intval($_GET['userID']) : null;

if (!$userID) {
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode(['success' => false, 'mensaje' => 'ID de usuario no especificado']);
    exit();
}

// Verificar que solo admin pueda ver personajes de otros usuarios
if ($_SESSION['userID'] != $userID && !esDesarrollador($_SESSION['userID'])) {
    header('Content-Type: application/json');
    http_response_code(403);
    echo json_encode(['success' => false, 'mensaje' => 'Acceso denegado']);
    exit();
}

// Obtener personajes del usuario
$personajes = obtenerPersonajesUsuario($userID);

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'personajes' => $personajes
]);
?>
