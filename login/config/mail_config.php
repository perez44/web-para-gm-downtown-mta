<?php
/**
 * Configuración de SMTP para PHPMailer
 * Archivo: login/config/mail_config.php
 * 
 * INSTRUCCIONES:
 * 1. Completa los datos de tu servidor SMTP
 * 2. Para Gmail, usa contraseña de aplicación (https://myaccount.google.com/apppasswords)
 * 3. NO comitas este archivo con datos reales a repositorio
 */

// ========== CONFIGURACIÓN GMAIL (RECOMENDADO) ==========
// Descomenta estas líneas si usas Gmail

define('MAIL_DRIVER', 'smtp');
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'yesierxzpruebas@gmail.com');  // Tu email de Gmail
define('MAIL_PASSWORD', 'uohf omyq ccdg sldg');   // Contraseña de aplicación (16 caracteres)
define('MAIL_FROM_EMAIL', 'yesierxzpruebas@gmail.com');
define('MAIL_FROM_NAME', 'Antioquia RP Support');
define('MAIL_ENCRYPTION', 'tls');


// ========== OTRAS OPCIONES ==========
// Descomenta según tu proveedor

// --- Outlook/Office365 ---
// define('MAIL_HOST', 'smtp.office365.com');
// define('MAIL_PORT', 587);
// define('MAIL_USERNAME', 'tu@outlook.com');
// define('MAIL_PASSWORD', 'tu_contraseña');
// define('MAIL_ENCRYPTION', 'tls');

// --- Yahoo ---
// define('MAIL_HOST', 'smtp.mail.yahoo.com');
// define('MAIL_PORT', 465);
// define('MAIL_USERNAME', 'tu@yahoo.com');
// define('MAIL_PASSWORD', 'tu_contraseña');
// define('MAIL_ENCRYPTION', 'ssl');

// --- SendGrid ---
// define('MAIL_HOST', 'smtp.sendgrid.net');
// define('MAIL_PORT', 587);
// define('MAIL_USERNAME', 'apikey');
// define('MAIL_PASSWORD', 'SG.xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
// define('MAIL_ENCRYPTION', 'tls');


// ========== CONFIGURACIÓN GENERAL ==========
define('MAIL_RETRY_LIMIT', 3);           // Reintentos si falla
define('MAIL_TIMEOUT', 30);              // Timeout en segundos
define('MAIL_DEBUG', false);             // Cambiar a true para debug
define('MAIL_RATE_LIMIT', 5);            // Max 5 correos por minuto
define('MAIL_RATE_LIMIT_INTERVAL', 60);  // Intervalo en segundos

?>
