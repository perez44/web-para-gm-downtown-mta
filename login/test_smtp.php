<?php
/**
 * PRUEBA DE CONEXIÓN SMTP CON PHPMAILER
 * Archivo: test_smtp.php
 * Acceso: http://localhost/login/test_smtp.php
 */

header('Content-Type: text/html; charset=UTF-8');

echo "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Prueba SMTP - PHPMailer</title>
    <style>
        * { margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .container { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 10px 40px rgba(0,0,0,0.3); max-width: 600px; width: 90%; }
        h1 { color: #333; margin-bottom: 20px; text-align: center; }
        .status { padding: 15px; margin: 15px 0; border-radius: 5px; border-left: 5px solid; }
        .success { background: #d4edda; border-color: #28a745; color: #155724; }
        .error { background: #f8d7da; border-color: #dc3545; color: #721c24; }
        .info { background: #d1ecf1; border-color: #0c5460; color: #0c5460; }
        .config-box { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; }
        .config-item { margin: 8px 0; font-family: monospace; font-size: 13px; }
        button { background: #667eea; color: white; border: none; padding: 12px 30px; border-radius: 5px; cursor: pointer; font-size: 16px; margin-top: 15px; }
        button:hover { background: #5568d3; }
        input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; }
        label { display: block; margin-top: 15px; font-weight: bold; color: #333; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔧 Prueba SMTP - PHPMailer</h1>";

// Verificar que existe mail_config.php
if (!file_exists(__DIR__ . '/config/mail_config.php')) {
    echo "<div class='status error'>❌ ERROR: No se encuentra mail_config.php</div>";
    echo "</div></body></html>";
    exit;
}

require_once __DIR__ . '/config/mail_config.php';
require_once __DIR__ . '/includes/MailHelper.php';

echo "<div class='config-box'>
    <h3>⚙️ Configuración SMTP:</h3>
    <div class='config-item'><strong>Host:</strong> " . MAIL_HOST . "</div>
    <div class='config-item'><strong>Puerto:</strong> " . MAIL_PORT . "</div>
    <div class='config-item'><strong>Usuario:</strong> " . MAIL_USERNAME . "</div>
    <div class='config-item'><strong>Encriptación:</strong> " . MAIL_ENCRYPTION . "</div>
    <div class='config-item'><strong>De:</strong> " . MAIL_FROM_NAME . " &lt;" . MAIL_FROM_EMAIL . "&gt;</div>
</div>";

// Prueba 1: Verificar conexión SMTP
echo "<h2>Prueba 1: Conexión SMTP</h2>";
try {
    $mail = new MailHelper();
    if ($mail->probarConexion()) {
        echo "<div class='status success'>✓ Conexión SMTP exitosa</div>";
    } else {
        echo "<div class='status error'>✗ Error en conexión: " . htmlspecialchars($mail->getLastError()) . "</div>";
    }
} catch (Exception $e) {
    echo "<div class='status error'>✗ Excepción: " . htmlspecialchars($e->getMessage()) . "</div>";
}

// Prueba 2: Enviar correo de prueba
echo "<h2>Prueba 2: Enviar Correo de Prueba</h2>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $tipo = $_POST['tipo'] ?? 'email_change';
    
    if (empty($email)) {
        echo "<div class='status error'>❌ Por favor ingresa un email</div>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<div class='status error'>❌ Email inválido</div>";
    } else {
        echo "<div class='status info'>⏳ Enviando correo a: " . htmlspecialchars($email) . "</div>";
        
        try {
            $mail = new MailHelper();
            $resultado = $mail->enviarCodigoVerificacion($email, 'PRUEBA12', $tipo);
            
            if ($resultado['success']) {
                echo "<div class='status success'>✓ " . htmlspecialchars($resultado['message']) . "</div>";
            } else {
                echo "<div class='status error'>✗ Error: " . htmlspecialchars($resultado['error']) . "</div>";
            }
        } catch (Exception $e) {
            echo "<div class='status error'>✗ Excepción: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}

echo "
<form method='POST'>
    <label for='email'>Email de prueba:</label>
    <input type='email' id='email' name='email' placeholder='tu@email.com' required>
    
    <label for='tipo'>Tipo de verificación:</label>
    <select id='tipo' name='tipo' style='width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px;'>
        <option value='email_change'>Cambio de Email</option>
        <option value='password_change'>Cambio de Contraseña</option>
        <option value='account_recovery'>Recuperación de Cuenta</option>
    </select>
    
    <button type='submit'>📧 Enviar Email de Prueba</button>
</form>

<div class='status info' style='margin-top: 30px;'>
    <h3>ℹ️ Información:</h3>
    <ul style='margin-left: 20px; line-height: 1.8;'>
        <li>Este archivo prueba la conexión SMTP con Gmail</li>
        <li>Verifica que mail_config.php esté correctamente configurado</li>
        <li>Intenta enviar un correo de prueba a tu email</li>
        <li>Si todo funciona, tu sistema de emails está listo</li>
        <li><strong>⚠️ Elimina este archivo después de probar</strong></li>
    </ul>
</div>
    </div>
</body>
</html>";
?>
