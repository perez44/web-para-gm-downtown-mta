<?php
require_once "../auxiliar.php";

// Verificar autenticación y permisos
if (!verificarSesion() || !esDesarrollador($_SESSION['userID'])) {
    header('Content-Type: application/json');
    http_response_code(403);
    echo json_encode(['success' => false, 'mensaje' => 'Acceso denegado']);
    exit();
}

$serial = isset($_GET['serial']) ? trim($_GET['serial']) : '';

if (empty($serial)) {
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode(['success' => false, 'mensaje' => 'Serial no especificado']);
    exit();
}

// Buscar usuario por serial
$enlace = obtenerEnlaceADBIG();
if (!$enlace) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'mensaje' => 'Error de conexión']);
    exit();
}

$sql = "SELECT userID, username, banned FROM wcf1_user WHERE regSerial = ? LIMIT 1";

if ($stmt = mysqli_prepare($enlace, $sql)) {
    mysqli_stmt_bind_param($stmt, "s", $serial);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $userID, $username, $banned);
    
    if (mysqli_stmt_fetch($stmt)) {
        mysqli_stmt_close($stmt);
        mysqli_close($enlace);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'userID' => $userID,
            'username' => $username,
            'banned' => $banned
        ]);
    } else {
        mysqli_stmt_close($stmt);
        mysqli_close($enlace);
        
        header('Content-Type: application/json');
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'mensaje' => 'No se encontró ningún usuario con ese serial'
        ]);
    }
} else {
    mysqli_close($enlace);
    
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'mensaje' => 'Error en la consulta']);
}
?>
