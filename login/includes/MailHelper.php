<?php
/**
 * Clase MailHelper - Gestor de correos con PHPMailer
 * Archivo: login/includes/MailHelper.php
 * 
 * Proporciona interfaz simple para enviar correos verificación
 */

require_once __DIR__ . '/../../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../config/mail_config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class MailHelper {
    private $mail;
    private $lastError = '';
    private $rateLimit = [];

    public function __construct() {
        $this->mail = new PHPMailer(true);
        $this->configureMailer();
    }

    /**
     * Configurar PHPMailer con credenciales SMTP
     */
    private function configureMailer() {
        try {
            $this->mail->isSMTP();
            $this->mail->Host = MAIL_HOST;
            $this->mail->Port = MAIL_PORT;
            $this->mail->SMTPAuth = true;
            $this->mail->Username = MAIL_USERNAME;
            $this->mail->Password = MAIL_PASSWORD;
            $this->mail->SMTPSecure = MAIL_ENCRYPTION;
            $this->mail->SMTPAutoTLS = false;
            $this->mail->Timeout = MAIL_TIMEOUT;
            $this->mail->CharSet = 'UTF-8';
            $this->mail->isHTML(true);
            
            // Permitir conexiones sin certificado válido (importante para algunos servidores)
            $this->mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );

            if (MAIL_DEBUG) {
                $this->mail->SMTPDebug = SMTP::DEBUG_SERVER;
            }
        } catch (Exception $e) {
            $this->lastError = 'Error en configuración: ' . $e->getMessage();
        }
    }

    /**
     * Probar conexión SMTP
     */
    public function probarConexion() {
        try {
            $this->mail->smtpConnect([
                'timeout' => MAIL_TIMEOUT
            ]);
            return true;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Enviar código de verificación
     * 
     * @param string $email Email de destino
     * @param string $codigo Código de verificación
     * @param string $tipo Tipo: email_change, password_change, account_recovery
     * @return array ['success' => bool, 'message' => string, 'error' => string]
     */
    public function enviarCodigoVerificacion($email, $codigo, $tipo = 'email_change') {
        // Validar rate limit
        if (!$this->verificarRateLimit($email)) {
            return [
                'success' => false,
                'error' => 'Demasiadas solicitudes. Intenta en 1 minuto.',
                'message' => ''
            ];
        }

        try {
            // Limpiar destinatarios previos
            $this->mail->clearAllRecipients();
            $this->mail->clearReplyTos();

            // Configurar destinatario
            $this->mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
            $this->mail->addAddress($email);

            // Determinar asunto y cuerpo según tipo
            switch ($tipo) {
                case 'email_change':
                    $this->mail->Subject = 'Código de Verificación - Cambio de Email';
                    $cuerpo = $this->generarCuerpoEmail($codigo, 'Cambio de Email', 
                        'Para completar el cambio de tu email, ingresa este código en tu panel:');
                    break;

                case 'password_change':
                    $this->mail->Subject = 'Código de Verificación - Cambio de Contraseña';
                    $cuerpo = $this->generarCuerpoEmail($codigo, 'Cambio de Contraseña',
                        'Para completar el cambio de contraseña, ingresa este código:');
                    break;

                case 'account_recovery':
                    $this->mail->Subject = 'Código de Recuperación de Cuenta';
                    $cuerpo = $this->generarCuerpoEmail($codigo, 'Recuperación de Cuenta',
                        'Para recuperar tu cuenta, ingresa este código:');
                    break;

                default:
                    $this->mail->Subject = 'Código de Verificación';
                    $cuerpo = $this->generarCuerpoEmail($codigo, 'Verificación',
                        'Tu código de verificación es:');
            }

            $this->mail->Body = $cuerpo;
            $this->mail->AltBody = strip_tags($cuerpo);

            // Enviar
            $this->mail->send();

            // Registrar envío exitoso en rate limit
            $this->rateLimit[$email] = [
                'count' => ($this->rateLimit[$email]['count'] ?? 0) + 1,
                'timestamp' => time()
            ];

            return [
                'success' => true,
                'message' => 'Código enviado exitosamente a ' . $email,
                'error' => ''
            ];

        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return [
                'success' => false,
                'error' => $this->procesarErrorPHPMailer($e->getMessage()),
                'message' => ''
            ];
        }
    }

    /**
     * Enviar correo personalizado
     * 
     * @param string $email Email de destino
     * @param string $asunto Asunto del correo
     * @param string $cuerpo Cuerpo del correo (HTML)
     * @return array ['success' => bool, 'message' => string, 'error' => string]
     */
    public function enviarCorreoCustom($email, $asunto, $cuerpo) {
        try {
            $this->mail->clearAllRecipients();
            $this->mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
            $this->mail->addAddress($email);
            $this->mail->Subject = $asunto;
            $this->mail->Body = $cuerpo;
            $this->mail->AltBody = strip_tags($cuerpo);

            $this->mail->send();

            return [
                'success' => true,
                'message' => 'Correo enviado',
                'error' => ''
            ];

        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'message' => ''
            ];
        }
    }

    /**
     * Generar cuerpo HTML del correo
     */
    private function generarCuerpoEmail($codigo, $tipo, $descripcion) {
        $html = "
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; background-color: #f5f5f5; margin: 0; padding: 20px; }
                .container { max-width: 600px; margin: 0 auto; background-color: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); overflow: hidden; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; }
                .content { padding: 30px; }
                .codigo-box { background-color: #f9f9f9; border: 2px solid #667eea; border-radius: 8px; padding: 20px; text-align: center; margin: 20px 0; }
                .codigo { font-size: 36px; font-weight: bold; color: #667eea; letter-spacing: 4px; font-family: monospace; }
                .codigo-info { font-size: 12px; color: #999; margin-top: 10px; }
                .descripcion { color: #555; line-height: 1.6; margin: 20px 0; }
                .advertencia { background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; border-radius: 4px; font-size: 12px; color: #856404; }
                .footer { background-color: #f9f9f9; border-top: 1px solid #eee; padding: 20px; text-align: center; font-size: 12px; color: #999; }
                .btn { display: inline-block; background-color: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 4px; margin: 15px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🔐 Código de Verificación</h1>
                    <p style='margin: 10px 0 0 0;'>$tipo</p>
                </div>
                
                <div class='content'>
                    <p class='descripcion'>$descripcion</p>
                    
                    <div class='codigo-box'>
                        <div class='codigo'>$codigo</div>
                        <div class='codigo-info'>Válido por 30 minutos</div>
                    </div>
                    
                    <p style='color: #666; line-height: 1.6;'>
                        Por favor, ingresa este código en tu panel de control para completar la verificación.
                    </p>
                    
                    <div class='advertencia'>
                        <strong>⚠️ Seguridad:</strong> Nunca compartas este código con nadie. 
                        Nuestro equipo de soporte NUNCA te pedirá este código por correo o teléfono.
                    </div>
                </div>
                
                <div class='footer'>
                    <p>Este es un correo automático. Por favor, no respondas a este mensaje.</p>
                    <p>Si no solicitaste este código, ignora este correo.</p>
                    <p>&copy; " . date('Y') . " Tu Servidor. Todos los derechos reservados.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        return $html;
    }

    /**
     * Procesar errores de PHPMailer
     */
    private function procesarErrorPHPMailer($error) {
        if (strpos($error, 'SMTP connect() failed') !== false) {
            return 'Error de conexión con el servidor SMTP. Verifica tu conexión a internet y la configuración del servidor.';
        } elseif (strpos($error, 'SMTP ERROR') !== false) {
            if (strpos($error, 'authentication failed') !== false) {
                return 'Error de autenticación SMTP. Verifica el email y la contraseña de aplicación en mail_config.php.';
            }
            return 'Error SMTP: ' . substr($error, 0, 150);
        } elseif (strpos($error, 'Could not authenticate') !== false) {
            return 'No se pudo autenticar. Verifica las credenciales SMTP (email y contraseña de aplicación).';
        } elseif (strpos($error, 'Invalid address') !== false) {
            return 'Dirección de correo inválida.';
        } elseif (strpos($error, 'Timeout') !== false) {
            return 'Tiempo de conexión agotado. Intenta de nuevo en unos momentos.';
        } elseif (strpos($error, 'Connection refused') !== false) {
            return 'Conexión rechazada por el servidor SMTP. Verifica el host y el puerto.';
        }
        return 'Error al enviar correo. Detalle: ' . substr($error, 0, 100);
    }

    /**
     * Verificar rate limit
     */
    private function verificarRateLimit($email) {
        $limite = MAIL_RATE_LIMIT;
        $intervalo = MAIL_RATE_LIMIT_INTERVAL;

        if (!isset($this->rateLimit[$email])) {
            $this->rateLimit[$email] = ['count' => 0, 'timestamp' => time()];
            return true;
        }

        $ahora = time();
        $diferencia = $ahora - $this->rateLimit[$email]['timestamp'];

        // Si pasó el intervalo, resetear contador
        if ($diferencia > $intervalo) {
            $this->rateLimit[$email] = ['count' => 0, 'timestamp' => $ahora];
            return true;
        }

        // Si no pasó el intervalo, verificar límite
        if ($this->rateLimit[$email]['count'] >= $limite) {
            return false;
        }

        return true;
    }

    /**
     * Obtener último error
     */
    public function getLastError() {
        return $this->lastError;
    }
}

?>
