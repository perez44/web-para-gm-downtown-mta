<?php
require_once "auxiliar.php";

// Verificar que se envió el formulario
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

$usuario = sanitizarEntrada($_POST['usuario'] ?? '');
$clave = $_POST['clave'] ?? '';

if (empty($usuario) || empty($clave)) {
    header('Location: index.php?error=Por favor ingresa usuario y contraseña');
    exit();
}

if (comprobarDatosIG($usuario, $clave)) {
    $userID = obtenerUsuarioID($usuario);
    
    if ($userID > 0) {
        // Iniciar sesión segura
        if (session_status() == PHP_SESSION_NONE) {
            iniciarSesionSegura();
        }
        
        // Configurar sesión
        $_SESSION['userID'] = $userID;
        $_SESSION['username'] = $usuario;
        $_SESSION['token'] = generarToken();
        $_SESSION['ip'] = obtenerDireccionIP();
        $_SESSION['login_time'] = time();
        
        // Registrar login exitoso
        registrarLog('LOGIN_EXITOSO', $userID, "Usuario: $usuario");
        
        // Redirigir al dashboard
        header('Location: dashboard.php');
        exit();
    }
}

// Si llegamos aquí, las credenciales son incorrectas
registrarLog('LOGIN_FALLIDO', null, "Usuario: $usuario");
header('Location: index.php?error=Usuario o contraseña incorrectos');
exit();
?>