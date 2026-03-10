<?php
/**
 * API: Enviar código de verificación por email con PHPMailer
 * Archivo: login/api/enviar_codigo_email.php
 * Método: POST
 * 
 * Request JSON:
 * {
 *     "email": "usuario@ejemplo.com",
 *     "code": "A1B2C3",
 *     "type": "email_change|password_change|account_recovery|generic"
 * }
 */

header('Content-Type: application/json; charset=UTF-8');

// Incluir MailHelper
require_once '../includes/MailHelper.php';

// Obtener y validar entrada
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['email']) || !isset($input['code'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Email y código son requeridos'
    ]);
    exit;
}

$email = trim($input['email']);
$code = trim($input['code']);
$type = $input['type'] ?? 'generic';

// Validar formato email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Email inválido'
    ]);
    exit;
}

// Validar código
if (strlen($code) < 4 || strlen($code) > 20) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Código inválido'
    ]);
    exit;
}

// Crear instancia de MailHelper y enviar
try {
    $mail = new MailHelper();
    $resultado = $mail->enviarCodigoVerificacion($email, $code, $type);

    if ($resultado['success']) {
        http_response_code(200);
        echo json_encode($resultado);
    } else {
        http_response_code(500);
        echo json_encode($resultado);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error al procesar la solicitud: ' . $e->getMessage(),
        'message' => ''
    ]);
}
