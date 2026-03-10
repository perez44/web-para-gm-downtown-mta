<?php
/**
 * Publicaciones de Facciones
 * Sistema completo de publicaciones, solicitudes y gestión de reclutamiento
 */

session_start();

require_once 'auxiliar.php';

if (!isset($_SESSION['userID'])) {
    header('Location: index.php');
    exit();
}

$userID = $_SESSION['userID'];

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enlace = obtenerEnlaceADBIG();
    if ($enlace) {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'crear_publicacion') {
            $characterID = intval($_POST['characterID'] ?? 0);
            $factionID = intval($_POST['factionID'] ?? 0);
            $descripcion = $_POST['descripcion'] ?? '';
            
            // Verificar que es directivo de la facción
            $sql = "SELECT factionLeader FROM character_to_factions WHERE characterID = ? AND factionID = ?";
            if ($stmt = mysqli_prepare($enlace, $sql)) {
                mysqli_stmt_bind_param($stmt, "ii", $characterID, $factionID);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $factionMember = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);
                
                if ($factionMember && ($factionMember['factionLeader'] == 1 || $factionMember['factionLeader'] == 2)) {
                    $sql = "INSERT INTO faction_publications (factionID, characterID, titulo, descripcion, estado) VALUES (?, ?, ?, ?, 'activa')";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        $titulo = 'Reclutamiento';
                        mysqli_stmt_bind_param($stmt, "iiss", $factionID, $characterID, $titulo, $descripcion);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    }
                }
            }
            header('Location: ' . $_SERVER['HTTP_REFERER']);
            exit();
        }
        elseif ($action === 'crear_solicitud') {
            $characterID = intval($_POST['characterID'] ?? 0);
            $publicationID = intval($_POST['publicationID'] ?? 0);
            $factionID = intval($_POST['factionID'] ?? 0);
            
            // Obtener edad del personaje
            $sql = "SELECT edad FROM characters WHERE characterID = ?";
            if ($stmt = mysqli_prepare($enlace, $sql)) {
                mysqli_stmt_bind_param($stmt, "i", $characterID);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $character = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);
                
                $edad = $character['edad'] ?? 0;
                
                // Validar edad
                if ($edad >= 18) {
                    // Verificar que no existe solicitud previa
                    $sql = "SELECT requestID FROM faction_join_requests WHERE publicationID = ? AND characterID = ? AND estado = 'pendiente'";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "ii", $publicationID, $characterID);
                        mysqli_stmt_execute($stmt);
                        $result = mysqli_stmt_get_result($stmt);
                        
                        if (mysqli_num_rows($result) == 0) {
                            $sql = "INSERT INTO faction_join_requests (publicationID, factionID, characterID, userID, estado) VALUES (?, ?, ?, ?, 'pendiente')";
                            if ($stmt2 = mysqli_prepare($enlace, $sql)) {
                                mysqli_stmt_bind_param($stmt2, "iiii", $publicationID, $factionID, $characterID, $userID);
                                mysqli_stmt_execute($stmt2);
                                mysqli_stmt_close($stmt2);
                            }
                        }
                        mysqli_stmt_close($stmt);
                    }
                }
            }
            
            header('Location: ' . $_SERVER['HTTP_REFERER']);
            exit();
        }
        elseif ($action === 'eliminar_publicacion') {
            $publicationID = intval($_POST['publicationID'] ?? 0);
            
            if ($publicationID > 0) {
                // Verificar que el usuario es el autor de la publicación
                $sql = "SELECT fp.publicationID, fp.characterID, c.userID 
                        FROM faction_publications fp
                        JOIN characters c ON fp.characterID = c.characterID
                        WHERE fp.publicationID = ?";
                
                if ($stmt = mysqli_prepare($enlace, $sql)) {
                    mysqli_stmt_bind_param($stmt, "i", $publicationID);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $publication = mysqli_fetch_assoc($result);
                    mysqli_stmt_close($stmt);
                    
                    // Solo el autor o admin pueden eliminar
                    if ($publication && $publication['userID'] == $userID) {
                        // Eliminar solicitudes asociadas
                        $sql = "DELETE FROM faction_join_requests WHERE publicationID = ?";
                        if ($stmt = mysqli_prepare($enlace, $sql)) {
                            mysqli_stmt_bind_param($stmt, "i", $publicationID);
                            mysqli_stmt_execute($stmt);
                            mysqli_stmt_close($stmt);
                        }
                        
                        // Eliminar publicación
                        $sql = "DELETE FROM faction_publications WHERE publicationID = ?";
                        if ($stmt = mysqli_prepare($enlace, $sql)) {
                            mysqli_stmt_bind_param($stmt, "i", $publicationID);
                            mysqli_stmt_execute($stmt);
                            mysqli_stmt_close($stmt);
                        }
                    }
                }
            }
            
            header('Location: ' . $_SERVER['HTTP_REFERER']);
            exit();
        }
        
        mysqli_close($enlace);
    }
}

// Obtener datos
$publicaciones = [];
$characterActual = null;
$esDirectivoDeFaccion = false;
$facionesDirectivo = [];
$misPersonajes = [];

$enlace = obtenerEnlaceADBIG();
if ($enlace) {
    // Obtener personaje actual (el primero del usuario)
    $sql = "SELECT characterID, characterName, userID FROM characters WHERE userID = ? LIMIT 1";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $userID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $characterActual = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
    }
    
    // Obtener todos los personajes del usuario
    $sql = "SELECT characterID, characterName FROM characters WHERE userID = ? ORDER BY characterName";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $userID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $misPersonajes[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    if ($characterActual) {
        $characterID = $characterActual['characterID'];
        
        // Obtener publicaciones activas
        $sql = "SELECT fp.publicationID, fp.factionID, fp.titulo, fp.descripcion, fp.estado, fp.fechaCreacion, f.factionTag, c.characterID as authorID, c.characterName, c.userID as authorUserID
                FROM faction_publications fp
                JOIN factions f ON fp.factionID = f.factionID
                JOIN characters c ON fp.characterID = c.characterID
                WHERE fp.estado = 'activa'
                ORDER BY fp.fechaCreacion DESC";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                $publicaciones[] = $row;
            }
            mysqli_stmt_close($stmt);
        }
        
        // Verificar si es directivo de alguna facción
        $sql = "SELECT ctf.factionID, f.factionTag FROM character_to_factions ctf
                JOIN factions f ON ctf.factionID = f.factionID
                WHERE ctf.characterID = ? AND (ctf.factionLeader = 1 OR ctf.factionLeader = 2)";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $characterID);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                $esDirectivoDeFaccion = true;
                $facionesDirectivo[] = $row;
            }
            mysqli_stmt_close($stmt);
        }
    }
    
    mysqli_close($enlace);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ANTIOQUIA RP | Publicaciones de Facciones</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        :root {
            --negro-puro: #000000;
            --negro-oscuro: #111111;
            --negro-medio: #222222;
            --gris-oscuro: #333333;
            --gris-claro: #888888;
            --blanco-puro: #FFFFFF;
            --verde-exito: #00FF00;
            --rojo-error: #FF0000;
            --amarillo-advertencia: #FFFF00;
            --azul-info: #0088FF;
            --morado-admin: #8000FF;
        }
        
        body {
            background: var(--negro-puro);
            color: var(--blanco-puro);
        }
        
        .publications-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .publications-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .publication-card {
            background: linear-gradient(135deg, #1a1a1a, #2d2d2d);
            border: 2px solid var(--morado-admin);
            border-radius: 10px;
            padding: 2rem;
            transition: all 0.3s ease;
            position: relative;
            min-height: 280px;
            display: flex;
            flex-direction: column;
        }
        
        .publication-card:hover {
            box-shadow: 0 0 20px rgba(128, 0, 255, 0.3);
            transform: translateY(-5px);
        }
        
        .btn-eliminar-esquina {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--rojo-error);
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-eliminar-esquina:hover {
            background: #CC0000;
            transform: scale(1.1);
        }
        
        .publication-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
            border-bottom: 2px solid rgba(128, 0, 255, 0.2);
            padding-bottom: 1rem;
        }
        
        .faction-tag {
            color: var(--morado-admin);
            font-size: 1.3rem;
            font-weight: bold;
        }
        
        .publication-date {
            color: var(--gris-claro);
            font-size: 0.8rem;
            white-space: nowrap;
            position: absolute;
            bottom: 1rem;
            right: 1rem;
        }
        
        .published-by {
            margin: 0.5rem 0;
            color: #ccc;
            font-size: 0.9rem;
        }
        
        .publication-description {
            margin: 1rem 0;
            padding: 1rem;
            background: rgba(128, 0, 255, 0.1);
            border-left: 3px solid var(--morado-admin);
            border-radius: 3px;
            color: #ccc;
            min-height: 60px;
        }
        
        .btn-solicitar {
            width: 100%;
            padding: 0.8rem;
            background: var(--verde-exito);
            color: #000;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
            margin-top: 1rem;
        }
        
        .btn-solicitar:hover {
            background: #00CC00;
            transform: scale(1.02);
        }
        
        .btn-eliminar {
            width: 100%;
            padding: 0.8rem;
            background: var(--rojo-error);
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
            margin-top: 0.5rem;
        }
        
        .btn-eliminar:hover {
            background: #CC0000;
            transform: scale(1.02);
        }
        
        .btn-crear {
            background: var(--morado-admin);
            color: #fff;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .btn-crear:hover {
            background: #A020F0;
            transform: scale(1.05);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--gris-claro);
        }
        
        .empty-state i {
            font-size: 3rem;
            color: var(--morado-admin);
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="dashboard.php" class="navbar-brand">
                <div class="navbar-logo"><i class="fas fa-crown"></i></div>
                <div class="navbar-title">ANTIOQUIA RP <span>PUBLICACIONES</span></div>
            </a>
            <div>
                <a href="dashboard.php" class="nav-link"><i class="fas fa-arrow-left"></i> Atrás</a>
            </div>
        </div>
    </nav>

    <div class="publications-container">
        <h1 style="color: var(--morado-admin); margin-bottom: 2rem;">
            <i class="fas fa-newspaper"></i> Publicaciones de Facciones
        </h1>

        <?php if ($esDirectivoDeFaccion && $characterActual): ?>
            <button class="btn-crear" onclick="abrirModalCrearPublicacion()">
                <i class="fas fa-plus"></i> Crear Publicación
            </button>
        <?php endif; ?>

        <?php if (!empty($publicaciones)): ?>
            <div class="publications-grid">
                <?php foreach ($publicaciones as $pub): ?>
                    <div class="publication-card">
                        <div class="publication-header">
                            <div class="faction-tag">
                                <i class="fas fa-flag"></i> <?php echo htmlspecialchars($pub['factionTag']); ?>
                            </div>
                        </div>
                        
                        <!-- Botón eliminar en esquina para autor -->
                        <?php if ($characterActual && $userID == $pub['authorUserID']): ?>
                            <button class="btn-eliminar-esquina" onclick="confirmarEliminarPublicacion(<?php echo $pub['publicationID']; ?>, '<?php echo htmlspecialchars($pub['factionTag']); ?>')" title="Eliminar publicación">
                                <i class="fas fa-trash"></i>
                            </button>
                        <?php endif; ?>
                        
                        <!-- Fecha en esquina abajo -->
                        <div class="publication-date">
                            <?php echo date('d/m/Y', strtotime($pub['fechaCreacion'])); ?>
                        </div>

                        <div class="published-by">
                            <strong>Publicado por:</strong> <?php echo htmlspecialchars($pub['characterName']); ?>
                        </div>

                        <?php if (!empty($pub['descripcion'])): ?>
                            <div class="publication-description">
                                <?php echo nl2br(htmlspecialchars($pub['descripcion'])); ?>
                            </div>
                        <?php endif; ?>

                        <!-- Botón solicitar unirse para todos -->
                        <?php if ($characterActual): ?>
                            <button class="btn-solicitar" onclick="solicitarUnirme(<?php echo $pub['publicationID']; ?>, <?php echo $pub['factionID']; ?>, '<?php echo htmlspecialchars($pub['factionTag']); ?>')">
                                <i class="fas fa-handshake"></i> Solicitar Unirme
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-newspaper"></i>
                <p>No hay publicaciones disponibles en este momento</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            const colors = {
                success: { bg: '#00FF00', border: '#00CC00', color: '#000' },
                error: { bg: '#FF0000', border: '#CC0000', color: '#fff' },
                info: { bg: '#0088FF', border: '#0066CC', color: '#fff' },
                warning: { bg: '#FFFF00', border: '#CCCC00', color: '#000' }
            };
            const col = colors[type] || colors.info;
            
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                min-width: 300px;
                z-index: 9999;
                padding: 1rem;
                border-radius: 8px;
                background: ${col.bg};
                color: ${col.color};
                border: 2px solid ${col.border};
                font-weight: bold;
            `;
            notification.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : 'info-circle'}"></i> ${message}`;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        function abrirModalCrearPublicacion() {
            const characterID = <?php echo $characterActual ? $characterActual['characterID'] : '0'; ?>;
            
            const modal = document.createElement('div');
            modal.id = 'modalCrearPublicacion';
            modal.style.cssText = 'display: block; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 3000; overflow-y: auto;';
            
            let faccionesOptions = '';
            <?php foreach ($facionesDirectivo as $fac): ?>
                faccionesOptions += '<option value="<?php echo $fac['factionID']; ?>"><?php echo htmlspecialchars($fac['factionTag']); ?></option>';
            <?php endforeach; ?>
            
            modal.innerHTML = `
                <div style="background: linear-gradient(135deg, #111111, #222222); border: 2px solid #8000FF; border-radius: 15px; padding: 2rem; margin: 2rem auto; max-width: 600px; color: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 2px solid rgba(128,0,255,0.3); padding-bottom: 1rem;">
                        <h2 style="color: #8000FF; margin: 0;"><i class="fas fa-plus"></i> Crear Publicación</h2>
                        <button onclick="cerrarModalCrearPublicacion()" style="background: none; border: none; color: #fff; font-size: 1.5rem; cursor: pointer;">×</button>
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: #8000FF; font-weight: bold;">Facción:</label>
                        <select id="factionSelect" style="width: 100%; padding: 0.8rem; background: #333; color: #fff; border: 1px solid #8000FF; border-radius: 5px;">
                            ${faccionesOptions}
                        </select>
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: #8000FF; font-weight: bold;">Descripción (Opcional):</label>
                        <textarea id="descripcionPublicacion" placeholder="Ingrese la descripción de la publicación..." style="width: 100%; padding: 0.8rem; background: #333; color: #fff; border: 1px solid #8000FF; border-radius: 5px; min-height: 120px; resize: vertical;"></textarea>
                    </div>

                    <div style="display: flex; gap: 1rem;">
                        <button onclick="guardarPublicacion()" style="flex: 1; padding: 0.8rem; background: #00FF00; color: #000; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">
                            <i class="fas fa-check"></i> Publicar
                        </button>
                        <button onclick="cerrarModalCrearPublicacion()" style="flex: 1; padding: 0.8rem; background: #FF0000; color: #fff; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            document.body.style.overflow = 'hidden';
        }

        function cerrarModalCrearPublicacion() {
            const modal = document.getElementById('modalCrearPublicacion');
            if (modal) {
                modal.remove();
                document.body.style.overflow = 'auto';
            }
        }

        function guardarPublicacion() {
            const factionID = document.getElementById('factionSelect').value;
            const descripcion = document.getElementById('descripcionPublicacion').value.trim();
            const characterID = <?php echo $characterActual ? $characterActual['characterID'] : '0'; ?>;

            if (!factionID) {
                showNotification('Debe seleccionar una facción', 'error');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            form.innerHTML = `
                <input type="hidden" name="action" value="crear_publicacion">
                <input type="hidden" name="characterID" value="${characterID}">
                <input type="hidden" name="factionID" value="${factionID}">
                <input type="hidden" name="descripcion" value="${descripcion.replace(/"/g, '&quot;')}">
            `;
            
            document.body.appendChild(form);
            form.submit();
        }

        function solicitarUnirme(publicationID, factionID, factionTag) {
            const personajes = <?php echo json_encode($misPersonajes); ?>;
            
            if (!personajes || personajes.length === 0) {
                showNotification('No tienes personajes disponibles', 'error');
                return;
            }
            
            // Crear modal para seleccionar personaje
            const modal = document.createElement('div');
            modal.id = 'modalSeleccionarPersonaje';
            modal.style.cssText = `
                display: flex;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.85);
                z-index: 4000;
                justify-content: center;
                align-items: center;
            `;
            
            let opcionesPersonajes = '<option value="">-- Selecciona un personaje --</option>';
            personajes.forEach(p => {
                opcionesPersonajes += `<option value="${p.characterID}">${p.characterName}</option>`;
            });
            
            modal.innerHTML = `
                <div style="background: #222; border: 2px solid #8000FF; border-radius: 10px; padding: 2rem; max-width: 400px; width: 90%;">
                    <h2 style="color: #fff; margin-bottom: 1.5rem;">
                        <i class="fas fa-user-check"></i> Seleccionar Personaje
                    </h2>
                    <p style="color: #ccc; margin-bottom: 1.5rem;">
                        ¿Con qué personaje deseas unirte a <strong style="color: #8000FF;">${factionTag}</strong>?
                    </p>
                    <select id="selectPersonaje" style="width: 100%; padding: 0.8rem; margin-bottom: 1.5rem; background: #1a1a1a; color: #fff; border: 2px solid #8000FF; border-radius: 5px; font-size: 1rem;">
                        ${opcionesPersonajes}
                    </select>
                    <div style="display: flex; gap: 1rem;">
                        <button onclick="document.getElementById('modalSeleccionarPersonaje').remove()" style="flex: 1; padding: 0.8rem; background: #444; color: #fff; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; transition: all 0.3s ease;" onmouseover="this.style.background='#555'" onmouseout="this.style.background='#444'">
                            Cancelar
                        </button>
                        <button onclick="enviarSolicitud(${publicationID}, ${factionID}, document.getElementById('selectPersonaje').value)" style="flex: 1; padding: 0.8rem; background: #00FF00; color: #000; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; transition: all 0.3s ease;" onmouseover="this.style.background='#00CC00'" onmouseout="this.style.background='#00FF00'">
                            Enviar Solicitud
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            // Cerrar modal al hacer click fuera
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.remove();
                }
            });
        }
        
        function enviarSolicitud(publicationID, factionID, characterID) {
            if (!characterID) {
                showNotification('Debes seleccionar un personaje', 'error');
                return;
            }
            
            // Crear y enviar formulario
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            form.innerHTML = `
                <input type="hidden" name="action" value="crear_solicitud">
                <input type="hidden" name="characterID" value="${characterID}">
                <input type="hidden" name="publicationID" value="${publicationID}">
                <input type="hidden" name="factionID" value="${factionID}">
            `;
            
            document.body.appendChild(form);
            form.submit();
        }
        
        function confirmarEliminarPublicacion(publicationID, factionTag) {
            if (confirm(`¿Estás seguro de que deseas eliminar esta publicación de ${factionTag}?\\n\\nEsta acción no se puede deshacer.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = window.location.href;
                form.innerHTML = `
                    <input type="hidden" name="action" value="eliminar_publicacion">
                    <input type="hidden" name="publicationID" value="${publicationID}">
                `;
                
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
