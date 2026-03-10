<?php
/**
 * Script de Verificación de Instalación
 * Verifica que todos los archivos y configuraciones estén correctas
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);

$checks = [
    'passed' => [],
    'failed' => [],
    'warnings' => []
];

// Función para verificar archivo
function checkFile($path, $required = true) {
    global $checks;
    
    if (file_exists($path)) {
        $checks['passed'][] = "✓ Archivo existe: $path";
        return true;
    } else {
        if ($required) {
            $checks['failed'][] = "✗ CRÍTICO: Archivo no encontrado: $path";
        } else {
            $checks['warnings'][] = "⚠ Archivo no encontrado: $path";
        }
        return false;
    }
}

// Función para verificar carpeta
function checkDirectory($path, $required = true) {
    global $checks;
    
    if (is_dir($path)) {
        $checks['passed'][] = "✓ Carpeta existe: $path";
        return true;
    } else {
        if ($required) {
            $checks['failed'][] = "✗ CRÍTICO: Carpeta no encontrada: $path";
        } else {
            $checks['warnings'][] = "⚠ Carpeta no encontrada: $path";
        }
        return false;
    }
}

// Función para verificar permisos
function checkPermissions($path, $permissions = 'r') {
    global $checks;
    
    if (!file_exists($path) && !is_dir($path)) {
        return false;
    }
    
    $readable = is_readable($path);
    $writable = is_writable($path);
    
    if ($permissions === 'r' && $readable) {
        $checks['passed'][] = "✓ Lectura permitida: $path";
        return true;
    } elseif ($permissions === 'w' && $readable && $writable) {
        $checks['passed'][] = "✓ Lectura/Escritura permitida: $path";
        return true;
    } else {
        $checks['warnings'][] = "⚠ Permisos insuficientes: $path";
        return false;
    }
}

// Verificar extensión PHP
function checkPHPExtension($ext) {
    global $checks;
    
    if (extension_loaded($ext)) {
        $checks['passed'][] = "✓ Extensión instalada: $ext";
        return true;
    } else {
        $checks['failed'][] = "✗ CRÍTICO: Extensión no instalada: $ext";
        return false;
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación de Instalación - Antioquia RP</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1a1a2e, #16213e);
            color: #ecf0f1;
            min-height: 100vh;
            padding: 2rem;
        }

        .container {
            max-width: 900px;
            margin-top: 2rem;
        }

        .header {
            text-align: center;
            margin-bottom: 3rem;
            color: #00d4aa;
        }

        .check-section {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .check-section h3 {
            color: #e94560;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .check-item {
            padding: 0.5rem 1rem;
            margin-bottom: 0.5rem;
            border-radius: 5px;
            background: rgba(0, 0, 0, 0.2);
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }

        .check-item.passed {
            color: #00d4aa;
            border-left: 3px solid #00d4aa;
        }

        .check-item.failed {
            color: #e74c3c;
            border-left: 3px solid #e74c3c;
            background: rgba(231, 76, 60, 0.1);
        }

        .check-item.warning {
            color: #ffa500;
            border-left: 3px solid #ffa500;
            background: rgba(255, 165, 0, 0.1);
        }

        .status-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .status-badge.success {
            background: rgba(0, 212, 170, 0.2);
            color: #00d4aa;
            border: 1px solid #00d4aa;
        }

        .status-badge.error {
            background: rgba(231, 76, 60, 0.2);
            color: #e74c3c;
            border: 1px solid #e74c3c;
        }

        .status-badge.warning {
            background: rgba(255, 165, 0, 0.2);
            color: #ffa500;
            border: 1px solid #ffa500;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-check-circle"></i> Verificación de Instalación</h1>
            <p>Antioquia RP - Downtown RolePlay Portal</p>
        </div>

        <?php
        // =====================
        // VERIFICACIONES
        // =====================

        // 1. ARCHIVOS CRÍTICOS
        echo '<div class="check-section">';
        echo '<h3><i class="fas fa-file"></i> Archivos Críticos</h3>';
        
        checkFile('index.php');
        checkFile('dashboard.php');
        checkFile('profile.php');
        checkFile('check.php');
        checkFile('logout.php');
        checkFile('auxiliar.php');
        checkFile('config.php');
        checkFile('README.md', false);
        
        echo '</div>';

        // 2. CARPETAS NECESARIAS
        echo '<div class="check-section">';
        echo '<h3><i class="fas fa-folder"></i> Carpetas</h3>';
        
        checkDirectory('css', true);
        checkDirectory('js', true);
        checkDirectory('api', true);
        checkDirectory('captcha', false);
        
        echo '</div>';

        // 3. ARCHIVOS CSS/JS
        echo '<div class="check-section">';
        echo '<h3><i class="fas fa-palette"></i> Recursos (CSS/JS)</h3>';
        
        checkFile('css/dashboard.css');
        checkFile('js/dashboard.js');
        checkFile('captcha/securimage.php', false);
        
        echo '</div>';

        // 4. API
        echo '<div class="check-section">';
        echo '<h3><i class="fas fa-plug"></i> API</h3>';
        
        checkFile('api/user_data.php');
        
        echo '</div>';

        // 5. PERMISOS
        echo '<div class="check-section">';
        echo '<h3><i class="fas fa-lock"></i> Permisos</h3>';
        
        checkPermissions('.', 'r');
        checkPermissions('css', 'r');
        checkPermissions('js', 'r');
        checkPermissions('api', 'r');
        
        echo '</div>';

        // 6. EXTENSIONES PHP
        echo '<div class="check-section">';
        echo '<h3><i class="fas fa-code"></i> Extensiones PHP</h3>';
        
        checkPHPExtension('mysqli');
        checkPHPExtension('json');
        checkPHPExtension('session');
        
        echo '</div>';

        // 7. INFORMACIÓN DEL SISTEMA
        echo '<div class="check-section">';
        echo '<h3><i class="fas fa-info-circle"></i> Información del Sistema</h3>';
        echo '<div class="check-item">';
        echo 'Versión PHP: ' . phpversion();
        echo '</div>';
        echo '<div class="check-item">';
        echo 'Versión MySQL: ' . (extension_loaded('mysqli') ? 'Disponible' : 'No disponible');
        echo '</div>';
        echo '<div class="check-item">';
        echo 'Zona Horaria: ' . date_default_timezone_get();
        echo '</div>';
        echo '<div class="check-item">';
        echo 'Memoria Disponible: ' . ini_get('memory_limit');
        echo '</div>';
        echo '</div>';

        // RESUMEN
        echo '<div class="check-section">';
        echo '<h3><i class="fas fa-flag-checkered"></i> Resumen</h3>';
        
        $total_passed = count($checks['passed']);
        $total_failed = count($checks['failed']);
        $total_warnings = count($checks['warnings']);
        
        if ($total_failed === 0) {
            echo '<span class="status-badge success"><i class="fas fa-check-circle"></i> LISTO PARA INSTALAR</span>';
        } elseif ($total_failed > 0) {
            echo '<span class="status-badge error"><i class="fas fa-times-circle"></i> ERRORES CRÍTICOS</span>';
        }
        
        if ($total_warnings > 0) {
            echo '<span class="status-badge warning"><i class="fas fa-exclamation-circle"></i> ADVERTENCIAS</span>';
        }
        
        echo '<p>';
        echo '<strong style="color: #00d4aa;">✓ Pasadas:</strong> ' . $total_passed . '<br>';
        if ($total_warnings > 0) {
            echo '<strong style="color: #ffa500;">⚠ Advertencias:</strong> ' . $total_warnings . '<br>';
        }
        if ($total_failed > 0) {
            echo '<strong style="color: #e74c3c;">✗ Errores:</strong> ' . $total_failed . '<br>';
        }
        echo '</p>';
        echo '</div>';

        // RESULTADOS DETALLADOS
        if (!empty($checks['passed'])) {
            echo '<div class="check-section">';
            echo '<h3 style="color: #00d4aa;"><i class="fas fa-check"></i> Verificaciones Exitosas</h3>';
            foreach ($checks['passed'] as $check) {
                echo '<div class="check-item passed">' . htmlspecialchars($check) . '</div>';
            }
            echo '</div>';
        }

        if (!empty($checks['warnings'])) {
            echo '<div class="check-section">';
            echo '<h3 style="color: #ffa500;"><i class="fas fa-exclamation-triangle"></i> Advertencias</h3>';
            foreach ($checks['warnings'] as $check) {
                echo '<div class="check-item warning">' . htmlspecialchars($check) . '</div>';
            }
            echo '</div>';
        }

        if (!empty($checks['failed'])) {
            echo '<div class="check-section">';
            echo '<h3 style="color: #e74c3c;"><i class="fas fa-times"></i> Errores Críticos</h3>';
            foreach ($checks['failed'] as $check) {
                echo '<div class="check-item failed">' . htmlspecialchars($check) . '</div>';
            }
            echo '</div>';
        }
        ?>

        <!-- RECOMENDACIONES -->
        <div class="check-section">
            <h3><i class="fas fa-lightbulb"></i> Próximos Pasos</h3>
            <ol style="padding-left: 1rem;">
                <li>Completa la guía de instalación en <code>setup.php</code></li>
                <li>Configura las credenciales de BD en <code>auxiliar.php</code></li>
                <li>Verifica los permisos de las carpetas</li>
                <li>Accede a <code>index.php</code> para probar el login</li>
                <li>Lee el archivo <code>README.md</code> para más información</li>
            </ol>
        </div>

        <!-- BOTONES -->
        <div style="text-align: center; margin-top: 2rem;">
            <a href="setup.php" class="btn btn-primary" style="margin-right: 1rem;">
                <i class="fas fa-play-circle"></i> Ir a Setup
            </a>
            <a href="index.php?IDS=1" class="btn btn-success">
                <i class="fas fa-sign-in-alt"></i> Ir a Login
            </a>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
</body>
</html>
