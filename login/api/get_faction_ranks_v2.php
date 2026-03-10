<?php
header('Content-Type: application/json');

// No verificar sesión - permitir acceso directo con faction_id
$faction_id = intval($_GET['faction_id'] ?? 0);

if (!$faction_id || $faction_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'faction_id inválido']);
    exit;
}

// Constantes de BD
define('DB_SERVER_HOST', '104.224.55.121');
define('DB_SERVER_USER', 'u364_tOE9tJJErA');
define('DB_SERVER_PASS', '+h9!0LDJ4g!1uKfX@iUCrAR.');
define('DB_SERVER_NAME', 's364_antrpv1_2026');

// Conectar a la base de datos
$enlace = mysqli_connect(DB_SERVER_HOST, DB_SERVER_USER, DB_SERVER_PASS, DB_SERVER_NAME);

if (!$enlace || mysqli_connect_errno()) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de conexión a base de datos']);
    exit;
}

mysqli_set_charset($enlace, "utf8");

// Obtener rangos de la facción
$query = "SELECT factionRankID, factionRankName FROM faction_ranks WHERE factionID = " . intval($faction_id) . " ORDER BY factionRankID ASC";
$result = mysqli_query($enlace, $query);

if (!$result) {
    http_response_code(500);
    echo json_encode(['error' => 'Error en consulta de rangos']);
    mysqli_close($enlace);
    exit;
}

$rangos = [];
while ($row = mysqli_fetch_assoc($result)) {
    $rangos[] = [
        'factionRankID' => (int)$row['factionRankID'],
        'factionRankName' => $row['factionRankName']
    ];
}

mysqli_close($enlace);

echo json_encode($rangos);
exit;
?>
