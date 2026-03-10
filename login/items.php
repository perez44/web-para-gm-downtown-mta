<?php
require_once "auxiliar.php";

if (!verificarSesion()) {
    header('Location: index.php');
    exit();
}

$userID = $_SESSION['userID'];
$characterID = intval($_GET['character'] ?? 0);

if ($characterID <= 0) {
    header('Location: dashboard.php');
    exit();
}

if (!verificarPersonajeUsuario($characterID, $userID)) {
    header('Location: dashboard.php');
    exit();
}

$personaje = obtenerPersonajePorID($characterID);
if (!$personaje) {
    header('Location: dashboard.php');
    exit();
}

// Obtener items del personaje
$enlace = obtenerEnlaceADBIG();
$items = [];
$categorias = [];

if ($enlace) {
    $sql = "SELECT i.*, 
                   CASE 
                       WHEN i.item BETWEEN 1000 AND 1999 THEN 'Armas'
                       WHEN i.item BETWEEN 2000 AND 2999 THEN 'Alimentos'
                       WHEN i.item BETWEEN 3000 AND 3999 THEN 'Bebidas'
                       WHEN i.item BETWEEN 4000 AND 4999 THEN 'Documentos'
                       WHEN i.item BETWEEN 5000 AND 5999 THEN 'Herramientas'
                       WHEN i.item BETWEEN 6000 AND 6999 THEN 'Drogas'
                       WHEN i.item BETWEEN 7000 AND 7999 THEN 'Materiales'
                       WHEN i.item BETWEEN 8000 AND 8999 THEN 'Electrónicos'
                       WHEN i.item BETWEEN 9000 AND 9999 THEN 'Ropa'
                       ELSE 'Otros'
                   END as categoria
            FROM items i
            WHERE i.owner = ?
            ORDER BY i.`index` DESC";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $items[] = $row;
            $categoria = $row['categoria'];
            if (!isset($categorias[$categoria])) {
                $categorias[$categoria] = 0;
            }
            $categorias[$categoria]++;
        }
        mysqli_stmt_close($stmt);
    }
    
    mysqli_close($enlace);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ANTIOQUIA RP - Inventario de <?php echo $personaje['characterName']; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --negro-puro: #000000;
            --negro-oscuro: #111111;
            --negro-medio: #222222;
            --gris-oscuro: #333333;
            --gris-medio: #666666;
            --gris-claro: #888888;
            --blanco-puro: #FFFFFF;
            --verde-exito: #00FF00;
            --rojo-error: #FF0000;
            --amarillo-advertencia: #FFFF00;
            --azul-info: #0088FF;
            --sombra-intensa: 0 10px 30px rgba(0,0,0,0.7);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background: linear-gradient(135deg, var(--negro-puro) 0%, var(--negro-oscuro) 50%, var(--negro-medio) 100%);
            color: var(--blanco-puro);
            min-height: 100vh;
        }

        .navbar {
            background: rgba(0, 0, 0, 0.9);
            border-bottom: 3px solid var(--blanco-puro);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 15px;
            text-decoration: none;
        }

        .navbar-logo {
            font-size: 2rem;
            color: var(--blanco-puro);
        }

        .navbar-title {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--blanco-puro);
        }

        .btn-back {
            background: transparent;
            border: 2px solid var(--gris-medio);
            color: var(--blanco-puro);
            padding: 0.5rem 1.5rem;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }

        .btn-back:hover {
            background: var(--gris-medio);
            transform: scale(1.05);
        }

        .hero {
            background: rgba(0, 0, 0, 0.7);
            padding: 2rem;
            margin-bottom: 2rem;
            border-bottom: 3px solid var(--blanco-puro);
        }

        .hero-content {
            max-width: 1400px;
            margin: 0 auto;
            text-align: center;
        }

        .character-name {
            font-size: 2.5rem;
            font-weight: 900;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
        }

        .character-subtitle {
            font-size: 1.2rem;
            color: var(--gris-claro);
            margin-bottom: 1.5rem;
        }

        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem 3rem;
        }

        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            transition: all 0.3s;
        }

        .stat-card:hover {
            border-color: var(--blanco-puro);
            transform: translateY(-5px);
            box-shadow: var(--sombra-intensa);
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 900;
            margin: 0.5rem 0;
        }

        .stat-label {
            color: var(--gris-claro);
            font-size: 0.9rem;
            text-transform: uppercase;
        }

        .filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 0.5rem 1.5rem;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 20px;
            color: var(--gris-claro);
            cursor: pointer;
            transition: all 0.3s;
        }

        .filter-btn:hover, .filter-btn.active {
            background: var(--gris-medio);
            color: var(--blanco-puro);
            border-color: var(--blanco-puro);
        }

        .items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .item-card {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 15px;
            padding: 1.5rem;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .item-card:hover {
            border-color: var(--blanco-puro);
            transform: translateY(-5px);
            box-shadow: var(--sombra-intensa);
        }

        .item-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, transparent, var(--blanco-puro), transparent);
            transition: left 0.5s;
        }

        .item-card:hover::before {
            left: 100%;
        }

        .item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--gris-oscuro);
        }

        .item-id {
            background: var(--gris-oscuro);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            color: var(--gris-claro);
        }

        .item-title {
            font-size: 1.3rem;
            font-weight: 900;
        }

        .item-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .detail-item {
            background: rgba(255, 255, 255, 0.05);
            padding: 0.8rem;
            border-radius: 8px;
        }

        .detail-label {
            color: var(--gris-claro);
            font-size: 0.8rem;
            margin-bottom: 0.3rem;
            text-transform: uppercase;
        }

        .detail-value {
            font-weight: bold;
            font-size: 1.1rem;
        }

        .item-category {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 0.2rem 0.8rem;
            border-radius: 15px;
            font-size: 0.7rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .category-armas { background: rgba(255, 0, 0, 0.2); color: var(--rojo-error); border: 1px solid var(--rojo-error); }
        .category-alimentos { background: rgba(0, 255, 0, 0.2); color: var(--verde-exito); border: 1px solid var(--verde-exito); }
        .category-bebidas { background: rgba(0, 136, 255, 0.2); color: var(--azul-info); border: 1px solid var(--azul-info); }
        .category-documentos { background: rgba(255, 255, 0, 0.2); color: var(--amarillo-advertencia); border: 1px solid var(--amarillo-advertencia); }
        .category-herramientas { background: rgba(255, 102, 0, 0.2); color: #FF6600; border: 1px solid #FF6600; }
        .category-drogas { background: rgba(128, 0, 128, 0.2); color: #800080; border: 1px solid #800080; }
        .category-materiales { background: rgba(128, 128, 128, 0.2); color: var(--gris-claro); border: 1px solid var(--gris-claro); }
        .category-electronicos { background: rgba(0, 255, 255, 0.2); color: #00FFFF; border: 1px solid #00FFFF; }
        .category-ropa { background: rgba(255, 192, 203, 0.2); color: #FFC0CB; border: 1px solid #FFC0CB; }
        .category-otros { background: rgba(255, 255, 255, 0.2); color: var(--blanco-puro); border: 1px solid var(--blanco-puro); }

        .no-items {
            text-align: center;
            padding: 4rem;
            color: var(--gris-claro);
            grid-column: 1 / -1;
        }

        .no-items i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--gris-medio);
        }

        .no-items h3 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            .navbar-container {
                flex-direction: column;
                gap: 1rem;
            }
            
            .items-grid {
                grid-template-columns: 1fr;
            }
            
            .item-details {
                grid-template-columns: 1fr;
            }
            
            .filters {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="dashboard.php" class="navbar-brand">
                <div class="navbar-logo">
                    <i class="fas fa-skull-crossbones"></i>
                </div>
                <div class="navbar-title">ANTIOQUIA RP</div>
            </a>
            
            <a href="characters.php?id=<?php echo $characterID; ?>" class="btn-back">
                <i class="fas fa-arrow-left"></i> Volver al Personaje
            </a>
        </div>
    </nav>

    <!-- HERO SECTION -->
    <div class="hero">
        <div class="hero-content">
            <h1 class="character-name">Inventario de <?php echo $personaje['characterName']; ?></h1>
            <div class="character-subtitle">
                ID: <?php echo $characterID; ?> | Dinero en mano: $<?php echo number_format($personaje['money']); ?> | Banco: $<?php echo number_format($personaje['banco']); ?>
            </div>
        </div>
    </div>

    <!-- CONTENIDO PRINCIPAL -->
    <div class="main-container">
        <!-- ESTADÍSTICAS -->
        <div class="stats-summary">
            <div class="stat-card">
                <div class="stat-value"><?php echo count($items); ?></div>
                <div class="stat-label">Total Items</div>
            </div>
            
            <?php foreach ($categorias as $categoria => $cantidad): ?>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $cantidad; ?></div>
                    <div class="stat-label"><?php echo $categoria; ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- FILTROS -->
        <div class="filters">
            <button class="filter-btn active" data-filter="todos">Todos</button>
            <button class="filter-btn" data-filter="armas">Armas</button>
            <button class="filter-btn" data-filter="alimentos">Alimentos</button>
            <button class="filter-btn" data-filter="bebidas">Bebidas</button>
            <button class="filter-btn" data-filter="documentos">Documentos</button>
            <button class="filter-btn" data-filter="herramientas">Herramientas</button>
            <button class="filter-btn" data-filter="drogas">Drogas</button>
            <button class="filter-btn" data-filter="materiales">Materiales</button>
            <button class="filter-btn" data-filter="electronicos">Electrónicos</button>
            <button class="filter-btn" data-filter="ropa">Ropa</button>
            <button class="filter-btn" data-filter="otros">Otros</button>
        </div>

        <!-- LISTA DE ITEMS -->
        <div class="items-grid">
            <?php if (!empty($items)): ?>
                <?php foreach ($items as $item): 
                    $categoriaClase = strtolower(str_replace(' ', '-', $item['categoria']));
                    $valor = is_numeric($item['value']) ? number_format($item['value']) : $item['value'];
                ?>
                    <div class="item-card" data-category="<?php echo strtolower($item['categoria']); ?>" style="animation: fadeIn 0.5s ease-out;">
                        <span class="item-category category-<?php echo $categoriaClase; ?>">
                            <?php echo $item['categoria']; ?>
                        </span>
                        
                        <div class="item-header">
                            <div class="item-title">
                                <i class="fas fa-box"></i> <?php echo $item['item']; ?>
                            </div>
                            <div class="item-id">ID: <?php echo $item['index']; ?></div>
                        </div>
                        
                        <div class="item-details">
                            <div class="detail-item">
                                <div class="detail-label">Valor</div>
                                <div class="detail-value"><?php echo $valor; ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Nombre</div>
                                <div class="detail-value"><?php echo $item['name'] ?: 'Sin nombre'; ?></div>
                            </div>
                            
                            <?php if (!empty($item['value2'])): ?>
                            <div class="detail-item">
                                <div class="detail-label">Valor 2</div>
                                <div class="detail-value"><?php echo $item['value2']; ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="detail-item" style="grid-column: 1 / -1;">
                                <div class="detail-label">Descripción</div>
                                <div class="detail-value">
                                    <?php 
                                    $descripcion = "Item ID: " . $item['item'];
                                    if ($item['name']) {
                                        $descripcion .= " - " . $item['name'];
                                    }
                                    echo strlen($descripcion) > 50 ? substr($descripcion, 0, 50) . '...' : $descripcion;
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-items">
                    <i class="fas fa-box-open"></i>
                    <h3>Inventario Vacío</h3>
                    <p>Este personaje no posee items en su inventario.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- BOTONES DE ACCIÓN -->
        <div style="text-align: center; margin-top: 3rem; padding-top: 2rem; border-top: 2px solid var(--gris-oscuro);">
            <a href="characters.php?id=<?php echo $characterID; ?>" class="btn-back">
                <i class="fas fa-arrow-left"></i> Volver al Personaje
            </a>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Filtrado de items
            const filterBtns = document.querySelectorAll('.filter-btn');
            const itemCards = document.querySelectorAll('.item-card');
            
            filterBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    // Remover clase active de todos los botones
                    filterBtns.forEach(b => b.classList.remove('active'));
                    // Agregar clase active al botón clickeado
                    this.classList.add('active');
                    
                    const filter = this.getAttribute('data-filter');
                    
                    // Filtrar items
                    itemCards.forEach(card => {
                        if (filter === 'todos' || card.getAttribute('data-category') === filter) {
                            card.style.display = 'block';
                            card.style.animation = 'fadeIn 0.5s ease-out';
                        } else {
                            card.style.display = 'none';
                        }
                    });
                });
            });
            
            // Animar tarjetas
            itemCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 50);
            });
            
            // Efecto hover
            itemCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
        });
    </script>
</body>
</html>