<?php
require_once "../auxiliar.php";

// Verificar autenticación y permisos
if (!verificarSesion() || (!esRol1($_SESSION['userID']) && !tieneAccesoStaff($_SESSION['userID']))) {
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

$enlace = obtenerEnlaceADBIG();
$personajes = [];

if ($enlace) {
    $sql = "SELECT c.characterID, c.characterName, i.`index`, i.item, i.name, i.value, i.value2
            FROM characters c
            LEFT JOIN items i ON i.owner = c.characterID
            WHERE c.userID = ?
            ORDER BY c.characterID ASC, i.`index` DESC";

    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $userID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {
            $characterID = $row['characterID'];
            if (!isset($personajes[$characterID])) {
                $personajes[$characterID] = [
                    'characterID' => $characterID,
                    'characterName' => $row['characterName'],
                    'items' => []
                ];
            }

            if ($row['index'] !== null) {
                $personajes[$characterID]['items'][] = [
                    'index' => $row['index'],
                    'item' => $row['item'],
                    'name' => $row['name'],
                    'value' => $row['value'],
                    'value2' => $row['value2']
                ];
            }
        }
        mysqli_stmt_close($stmt);
    }
    mysqli_close($enlace);
}

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'personajes' => array_values($personajes)
]);
?>
