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
define('DB_SERVER_HOST', '154.223.16.5');
define('DB_SERVER_USER', 'u298_wOaBDqGYKo');
define('DB_SERVER_PASS', 'v2q8@T!KdNe!FY@Ki.GgYM+1');
define('DB_SERVER_NAME', 's298_antrp2026');

// Conectar a la base de datos
$enlace = mysqli_connect(DB_SERVER_HOST, DB_SERVER_USER, DB_SERVER_PASS, DB_SERVER_NAME);

if (!$enlace || mysqli_connect_errno()) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de conexión a base de datos: ' . mysqli_connect_error()]);
    exit;
}

mysqli_set_charset($enlace, "utf8");

// 1. Obtener datos de la facción
$query_faction = "SELECT factionPresupuesto FROM factions WHERE factionID = " . intval($faction_id);
$result_faction = mysqli_query($enlace, $query_faction);

if (!$result_faction) {
    http_response_code(500);
    echo json_encode(['error' => 'Error en consulta de facción: ' . mysqli_error($enlace)]);
    mysqli_close($enlace);
    exit;
}

$faccion = mysqli_fetch_assoc($result_faction);

if (!$faccion) {
    http_response_code(404);
    echo json_encode(['error' => 'Facción no encontrada']);
    mysqli_close($enlace);
    exit;
}

// 2. Obtener miembros de la facción
$query_miembros = "
    SELECT 
        c.characterID,
        c.characterName,
        c.genero,
        c.nivel,
        c.job,
        ctf.factionLeader,
        ctf.factionRank,
        ctf.factionSueldo
    FROM characters c
    INNER JOIN character_to_factions ctf ON c.characterID = ctf.characterID
    WHERE ctf.factionID = " . intval($faction_id) . "
    ORDER BY ctf.factionLeader DESC, ctf.factionRank DESC
";

$result_miembros = mysqli_query($enlace, $query_miembros);

if (!$result_miembros) {
    http_response_code(500);
    echo json_encode(['error' => 'Error en consulta de miembros: ' . mysqli_error($enlace)]);
    mysqli_close($enlace);
    exit;
}

$miembros = [];
while ($row = mysqli_fetch_assoc($result_miembros)) {
    // Obtener nombre del rango
    $query_rank = "SELECT factionRankName FROM faction_ranks WHERE factionID = " . intval($faction_id) . " AND factionRankID = " . intval($row['factionRank']);
    $result_rank = mysqli_query($enlace, $query_rank);
    $rank_row = mysqli_fetch_assoc($result_rank);
    $rankName = $rank_row ? $rank_row['factionRankName'] : 'Sin Rango';
    
    $miembros[] = [
        'characterID' => (int)$row['characterID'],
        'characterName' => $row['characterName'],
        'genero' => (int)$row['genero'],
        'nivel' => (int)$row['nivel'],
        'job' => $row['job'],
        'factionLeader' => (int)$row['factionLeader'],
        'factionRank' => (int)$row['factionRank'],
        'factionSueldo' => (int)$row['factionSueldo'],
        'rankName' => $rankName
    ];
}

mysqli_close($enlace);

// Devolver respuesta JSON
echo json_encode([
    'success' => true,
    'presupuesto' => (int)$faccion['factionPresupuesto'],
    'miembros' => $miembros,
    'total_miembros' => count($miembros)
]);

exit;
?>
