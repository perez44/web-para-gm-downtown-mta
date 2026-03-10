<?php
header('Content-Type: application/json');
require_once '../auxiliar.php';
require_once '../facciones_functions.php';

if (!isset($_SESSION['ID'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autenticado']);
    exit;
}

$faction_id = intval($_GET['faction_id'] ?? 0);

if (!$faction_id) {
    http_response_code(400);
    echo json_encode(['error' => 'faction_id requerido']);
    exit;
}

// Conectar a la base de datos
$link = obtenerEnlaceADBIG();

if (!$link) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de conexión a base de datos']);
    exit;
}

// Obtener datos de la facción
$query = "SELECT factionPresupuesto FROM factions WHERE factionID = ?";
$stmt = mysqli_prepare($link, $query);

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Error en consulta de facción']);
    mysqli_close($link);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $faction_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$faccion = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$faccion) {
    http_response_code(404);
    echo json_encode(['error' => 'Facción no encontrada']);
    mysqli_close($link);
    exit;
}

mysqli_close($link);

// Obtener miembros de la facción (esta función crea su propia conexión)
$miembros = obtenerMiembrosFaccion($faction_id);

echo json_encode([
    'presupuesto' => (int)$faccion['factionPresupuesto'],
    'miembros' => is_array($miembros) ? $miembros : []
]);
?>
