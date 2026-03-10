<?php
require_once "facciones_functions.php";

header('Content-Type: application/json');

if (!isset($_GET['faction_id'])) {
    echo json_encode(['error' => 'faction_id requerido']);
    exit;
}

$factionID = intval($_GET['faction_id']);
$rangos = obtenerRangosFaccion($factionID);

echo json_encode($rangos);
?>
