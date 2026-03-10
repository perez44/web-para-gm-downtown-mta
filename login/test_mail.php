<?php
/**
 * Archivo de prueba para verificar la configuración de SMTP
 * Acceso: http://localhost/login/test_mail.php
 * 
 * IMPORTANTE: Elimina este archivo después de probar
 */

require_once 'config/mail_config.php';
require_once 'includes/MailHelper.php';

// Validar que los parámetros estén configurados
if (!defined('MAIL_HOST') || !defined('MAIL_USERNAME') || !defined('MAIL_PASSWORD')) {
    die('ERROR: mail_config.php no está correctamente configurado');
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba de Configuración SMTP</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f5f5f5; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .config { background-color: #f9f9f9; padding: 15px; border-left: 4px solid #667eea; margin: 20px 0; border-radius: 4px; }
        .config p { margin: 5px 0; font-family: monospace; font-size: 12px; }
        .success { background-color: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin: 20px 0; border-left: 4px solid #28a745; }
        .error { background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin: 20px 0; border-left: 4px solid #f5c6cb; }
        .warning { background-color: #fff3cd; color: #856404; padding: 15px; border-radius: 4px; margin: 20px 0; border-left: 4px solid #ffc107; }
        .button { background-color: #667eea; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        .button:hover { background-color: #5568d3; }
        form { margin: 20px 0; }
        input { width: 100%; padding: 8px; margin: 10px 0; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        label { display: block; margin-top: 15px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Prueba de Configuración SMTP</h1>
        
        <div class="config">
            <h3>Configuración Actual:</h3>
            <p><strong>Host:</strong> <?php echo MAIL_HOST; ?></p>
            <p><strong>Puerto:</strong> <?php echo MAIL_PORT; ?></p>
            <p><strong>Usuario:</strong> <?php echo MAIL_USERNAME; ?></p>
            <p><strong>Encriptación:</strong> <?php echo MAIL_ENCRYPTION; ?></p>
            <p><strong>De:</strong> <?php echo MAIL_FROM_NAME . ' &lt;' . MAIL_FROM_EMAIL . '&gt;'; ?></p>
        </div>

        <h2>Enviar Email de Prueba:</h2>
        
        <form method="POST">
            <label for="email">Dirección de email de prueba:</label>
            <input type="email" id="email" name="email" placeholder="ejemplo@gmail.com" required>
            
            <label for="code">Código de prueba (opcional):</label>
            <input type="text" id="code" name="code" placeholder="A1B2C3" value="PRUEBASMTP">
            
            <button type="submit" class="button">Enviar Email de Prueba</button>
        </form>

        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = $_POST['email'] ?? '';
            $code = $_POST['code'] ?? 'PRUEBASMTP';
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo '<div class="error"><strong>Error:</strong> Email inválido</div>';
            } else {
                try {
                    $mail = new MailHelper();
                    $resultado = $mail->enviarCodigoVerificacion($email, $code, 'email_change');
                    
                    if ($resultado['success']) {
                        echo '<div class="success">';
                        echo '<strong>✓ Email enviado exitosamente</strong><br>';
                        echo 'Mensaje: ' . htmlspecialchars($resultado['message']) . '<br>';
                        echo 'El correo ha sido enviado a: ' . htmlspecialchars($email);
                        echo '</div>';
                    } else {
                        echo '<div class="error">';
                        echo '<strong>✗ Error al enviar email</strong><br>';
                        echo 'Error: ' . htmlspecialchars($resultado['error']);
                        echo '</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="error">';
                    echo '<strong>✗ Excepción capturada</strong><br>';
                    echo 'Error: ' . htmlspecialchars($e->getMessage());
                    echo '</div>';
                }
            }
        }
        ?>

        <div class="warning">
            <strong>⚠️ Importante:</strong><br>
            - Este archivo de prueba es solo para validar la configuración SMTP<br>
            - Elimina este archivo (test_mail.php) después de completar las pruebas<br>
            - No lo dejes en producción por seguridad
        </div>

        <hr>
        <small style="color: #666;">
            <strong>Troubleshooting:</strong><br>
            - Si recibes "Error de conexión": Verifica que tu conexión a internet sea estable<br>
            - Si recibes "Error de autenticación": Verifica el email y la contraseña en mail_config.php<br>
            - Para Gmail: Usa una contraseña de aplicación (no tu contraseña normal)<br>
            - Genera una en: https://myaccount.google.com/apppasswords
        </small>
    </div>
</body>
</html>
