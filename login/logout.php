<?php
require_once "auxiliar.php";

// Verificar si hay sesión activa
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Registrar logout
if (isset($_SESSION['userID'])) {
    registrarLog('LOGOUT', $_SESSION['userID'], "Usuario: " . ($_SESSION['username'] ?? 'Desconocido'));
}

// Destruir sesión
destruirSesion();

// Redireccionar
if (isset($_GET['reauth']) && $_GET['reauth'] == '1') {
    header('Location: index.php?IDS=' . ($_GET['IDS'] ?? '1'));
    exit();
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cerrar Sesión - ANTIOQUIA RP</title>
    <style>
        body {
            background: #000;
            color: #fff;
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        
        .logout-container {
            text-align: center;
            padding: 3rem;
            border: 2px solid #fff;
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.05);
            animation: pulseHard 2s infinite;
        }
        
        h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
        }
        
        .spinner {
            border: 5px solid rgba(255, 255, 255, 0.3);
            border-top: 5px solid #fff;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 2rem;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @keyframes pulseHard {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>
    <div class="logout-container">
        <h1>Sesión Cerrada</h1>
        <p>Has cerrado sesión correctamente. Redirigiendo...</p>
        <div class="spinner"></div>
    </div>
    
    <script>
        setTimeout(function() {
            window.location.href = 'index.php';
        }, 2000);
    </script>
</body>
</html>