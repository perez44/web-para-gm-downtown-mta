<?php
/**
 * API de Datos del Usuario
 * Archivo que proporciona funciones para obtener información del usuario y sus personajes
 * Se conecta a la base de datos del servidor MTA
 */

header('Content-Type: application/json');

require_once '../auxiliar.php';
session_start();

// Verificar autenticación
if (!isset($_SESSION['userID'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autenticado']);
    exit();
}

$userID = $_SESSION['userID'];
$dbIG = obtenerEnlaceADBIG();

if (!$dbIG) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de conexión a base de datos']);
    exit();
}

// Determinar la acción solicitada
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_user_stats':
        echo json_encode(getUserStats($userID, $dbIG));
        break;
    
    case 'get_user_email':
        echo json_encode(getUserEmail($userID, $dbIG));
        break;
    
    case 'get_characters':
        echo json_encode(getCharacters($userID, $dbIG));
        break;
    
    case 'get_character_detail':
        $characterID = intval($_GET['characterID'] ?? 0);
        echo json_encode(getCharacterDetail($characterID, $dbIG));
        break;
    
    case 'get_character_items':
        $characterID = intval($_GET['characterID'] ?? 0);
        echo json_encode(getCharacterItems($characterID, $dbIG));
        break;
    
    case 'update_character_name':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $characterID = intval($_POST['characterID'] ?? 0);
            $newName = mysqli_real_escape_string($dbIG, $_POST['new_name'] ?? '');
            echo json_encode(updateCharacterName($characterID, $newName, $userID, $dbIG));
        }
        break;
    
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Acción no válida']);
}

/**
 * Obtener estadísticas del usuario
 */
function getUserStats($userID, $dbIG) {
    $query = "SELECT * FROM wcf1_user WHERE userID = " . intval($userID);
    $result = mysqli_query($dbIG, $query);
    
    if (!$result) {
        return ['error' => 'Error en la consulta'];
    }
    
    $userData = mysqli_fetch_assoc($result);
    
    if (!$userData) {
        return ['error' => 'Usuario no encontrado'];
    }
    
    return [
        'success' => true,
        'username' => htmlspecialchars($userData['username']),
        'banned' => $userData['banned'],
        'vipDays' => $userData['vipDays'],
        'lastIP' => htmlspecialchars($userData['lastIP']),
        'registrationDate' => $userData['regDate'] ?? 'N/A'
    ];
}

/**
 * Obtener email del usuario
 */
function getUserEmail($userID, $dbIG) {
    $query = "SELECT email FROM user_emails WHERE userID = " . intval($userID) . " AND isPrimary = 1 LIMIT 1";
    $result = mysqli_query($dbIG, $query);
    
    if (!$result) {
        return ['error' => 'Error en la consulta', 'success' => false];
    }
    
    $userData = mysqli_fetch_assoc($result);
    
    if (!$userData || empty($userData['email'])) {
        return ['error' => 'Correo no encontrado', 'success' => false];
    }
    
    return [
        'success' => true,
        'email' => htmlspecialchars($userData['email'])
    ];
}

/**
 * Obtener todos los personajes del usuario
 */
function getCharacters($userID, $dbIG) {
    $query = "SELECT characterID, characterName, money, horas, nivel, health, genero, edad, job 
              FROM characters 
              WHERE userID = " . intval($userID) . " 
              ORDER BY lastLogin DESC";
    
    $result = mysqli_query($dbIG, $query);
    
    if (!$result) {
        return ['error' => 'Error en la consulta'];
    }
    
    $characters = [];
    while ($char = mysqli_fetch_assoc($result)) {
        $characters[] = [
            'characterID' => $char['characterID'],
            'name' => htmlspecialchars($char['characterName']),
            'money' => intval($char['money']),
            'hours' => intval($char['horas']),
            'level' => intval($char['nivel']),
            'health' => intval($char['health']),
            'gender' => $char['genero'] == 1 ? 'Hombre' : 'Mujer',
            'age' => intval($char['edad']),
            'job' => htmlspecialchars($char['job'] ?? 'N/A')
        ];
    }
    
    return [
        'success' => true,
        'count' => count($characters),
        'characters' => $characters
    ];
}

/**
 * Obtener detalles específicos de un personaje
 */
function getCharacterDetail($characterID, $dbIG) {
    $query = "SELECT * FROM characters WHERE characterID = " . intval($characterID);
    $result = mysqli_query($dbIG, $query);
    
    if (!$result) {
        return ['error' => 'Error en la consulta'];
    }
    
    $character = mysqli_fetch_assoc($result);
    
    if (!$character) {
        return ['error' => 'Personaje no encontrado'];
    }
    
    return [
        'success' => true,
        'character' => [
            'id' => $character['characterID'],
            'name' => htmlspecialchars($character['characterName']),
            'level' => intval($character['nivel']),
            'money' => intval($character['money']),
            'health' => intval($character['health']),
            'armor' => intval($character['armor']),
            'hours' => intval($character['horas']),
            'gender' => $character['genero'] == 1 ? 'Hombre' : 'Mujer',
            'age' => intval($character['edad']),
            'job' => htmlspecialchars($character['job'] ?? 'Sin trabajo'),
            'x' => floatval($character['x']),
            'y' => floatval($character['y']),
            'z' => floatval($character['z']),
            'interior' => intval($character['interior']),
            'dimension' => intval($character['dimension']),
            'hunger' => intval($character['hambre']),
            'thirst' => intval($character['sed']),
            'tiredness' => intval($character['cansancio']),
            'lastLogin' => $character['lastLogin'],
            'lastLogout' => $character['lastLogout']
        ]
    ];
}

/**
 * Obtener items/armas de un personaje
 */
function getCharacterItems($characterID, $dbIG) {
    $query = "SELECT * FROM player_items WHERE characterID = " . intval($characterID);
    $result = mysqli_query($dbIG, $query);
    
    if (!$result) {
        return ['error' => 'Error en la consulta'];
    }
    
    $items = [];
    while ($item = mysqli_fetch_assoc($result)) {
        $items[] = [
            'id' => $item['itemID'],
            'name' => htmlspecialchars($item['itemName']),
            'quantity' => intval($item['itemQuantity']),
            'value' => intval($item['itemValue'])
        ];
    }
    
    return [
        'success' => true,
        'count' => count($items),
        'items' => $items
    ];
}

/**
 * Actualizar nombre del personaje
 */
function updateCharacterName($characterID, $newName, $userID, $dbIG) {
    // Validar que el nombre sea válido
    if (strlen($newName) == 0 || strlen($newName) > 22) {
        return [
            'success' => false,
            'error' => 'El nombre debe tener entre 1 y 22 caracteres'
        ];
    }
    
    // Verificar que el personaje pertenezca al usuario
    $checkOwnerQuery = "SELECT userID FROM characters WHERE characterID = " . intval($characterID);
    $checkResult = mysqli_query($dbIG, $checkOwnerQuery);
    $checkData = mysqli_fetch_assoc($checkResult);
    
    if (!$checkData || $checkData['userID'] != $userID) {
        return [
            'success' => false,
            'error' => 'No tienes permiso para modificar este personaje'
        ];
    }
    
    // Verificar que el nombre no esté en uso
    $checkNameQuery = "SELECT COUNT(*) as cnt FROM characters 
                       WHERE characterName = '" . mysqli_real_escape_string($dbIG, $newName) . "' 
                       AND characterID != " . intval($characterID);
    $checkNameResult = mysqli_query($dbIG, $checkNameQuery);
    $checkNameData = mysqli_fetch_assoc($checkNameResult);
    
    if ($checkNameData['cnt'] > 0) {
        return [
            'success' => false,
            'error' => 'Este nombre ya está en uso'
        ];
    }
    
    // Actualizar el nombre
    $updateQuery = "UPDATE characters 
                    SET characterName = '" . mysqli_real_escape_string($dbIG, $newName) . "' 
                    WHERE characterID = " . intval($characterID);
    
    if (mysqli_query($dbIG, $updateQuery)) {
        return [
            'success' => true,
            'message' => 'Nombre actualizado correctamente',
            'newName' => htmlspecialchars($newName)
        ];
    } else {
        return [
            'success' => false,
            'error' => 'Error al actualizar el nombre'
        ];
    }
}

mysqli_close($dbIG);
?>
