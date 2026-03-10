<?php
/**
 * Archivo de diagnóstico para PHPMailer
 * Accede a: http://localhost/login/api/debug_mail.php
 */

header('Content-Type: application/json; charset=UTF-8');

// Verificar que existen los archivos necesarios
$archivos = [
    'config' => '../config/mail_config.php',
    'helper' => '../includes/MailHelper.php',
    'phpmailer_src' => '../../PHPMailer/src/PHPMailer.php'
];

$diagnostico = [
    'timestamp' => date('Y-m-d H:i:s'),
    'archivos' => [],
    'configuracion' => [],
    'conexion' => [],
    'errores' => []
];

// 1. Verificar archivos
foreach ($archivos as $nombre => $ruta) {
    $ruta_completa = __DIR__ . '/' . $ruta;
    $existe = file_exists($ruta_completa);
    $diagnostico['archivos'][$nombre] = [
        'existe' => $existe,
        'ruta' => $ruta,
        'ruta_completa' => $ruta_completa
    ];
}

// 2. Verificar configuración
try {
    require_once '../config/mail_config.php';
    
    $diagnostico['configuracion'] = [
        'MAIL_DRIVER' => defined('MAIL_DRIVER') ? MAIL_DRIVER : 'NO DEFINIDO',
        'MAIL_HOST' => defined('MAIL_HOST') ? MAIL_HOST : 'NO DEFINIDO',
        'MAIL_PORT' => defined('MAIL_PORT') ? MAIL_PORT : 'NO DEFINIDO',
        'MAIL_USERNAME' => defined('MAIL_USERNAME') ? substr(MAIL_USERNAME, 0, 5) . '***' : 'NO DEFINIDO',
        'MAIL_PASSWORD' => defined('MAIL_PASSWORD') ? '***SECRETO***' : 'NO DEFINIDO',
        'MAIL_FROM_EMAIL' => defined('MAIL_FROM_EMAIL') ? MAIL_FROM_EMAIL : 'NO DEFINIDO',
        'MAIL_ENCRYPTION' => defined('MAIL_ENCRYPTION') ? MAIL_ENCRYPTION : 'NO DEFINIDO'
    ];
} catch (Exception $e) {
    $diagnostico['errores'][] = 'Error al cargar configuración: ' . $e->getMessage();
}

// 3. Verificar MailHelper
try {
    if (file_exists(__DIR__ . '/../includes/MailHelper.php')) {
        require_once '../includes/MailHelper.php';
        $diagnostico['configuracion']['MailHelper'] = 'Cargado correctamente';
        
        // Intentar crear instancia
        $mail = new MailHelper();
        $diagnostico['conexion']['instancia_creada'] = true;
    } else {
        $diagnostico['errores'][] = 'MailHelper.php no encontrado';
    }
} catch (Exception $e) {
    $diagnostico['errores'][] = 'Error al crear MailHelper: ' . $e->getMessage();
    $diagnostico['conexion']['error'] = $e->getMessage();
}

// 4. Información del servidor
$diagnostico['servidor'] = [
    'PHP_VERSION' => phpversion(),
    'OS' => php_uname(),
    'CURL' => extension_loaded('curl') ? 'Disponible' : 'NO DISPONIBLE',
    'OPENSSL' => extension_loaded('openssl') ? 'Disponible' : 'NO DISPONIBLE',
    'FSOCKOPEN' => function_exists('fsockopen') ? 'Disponible' : 'NO DISPONIBLE'
];

echo json_encode($diagnostico, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
?>
