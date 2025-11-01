<?php
require_once 'config.php';

// Verificar si está logueado
if (!estaSesionIniciada()) {
    header('Location: login.php');
    exit;
}

// Verificar que sea usuario normal (no admin)
if (isset($_SESSION['es_admin']) && $_SESSION['es_admin'] == 1) {
    header('Location: admin_panel.php');
    exit;
}

$usuario = obtenerUsuarioActual();

// Verificar que el usuario se obtuvo correctamente
if (!$usuario) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Obtener todas las categorías
$pdo = obtenerConexionBD();
$categorias = $pdo->query("SELECT DISTINCT categoria FROM productos WHERE stock > 0 ORDER BY categoria")->fetchAll(PDO::FETCH_COLUMN);

// Obtener productos agrupados por categoría
$productosPorCategoria = [];
foreach ($categorias as $categoria) {
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE categoria = ? AND stock > 0 ORDER BY nombre");
    $stmt->execute([$categoria]);
    $productosPorCategoria[$categoria] = $stmt->fetchAll();
}

// Obtener TODOS los productos para JavaScript (necesario para el carrito)
$todosLosProductos = $pdo->query("SELECT * FROM productos WHERE stock > 0")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MochiPack - Tienda de Mochilas</title>
    <link rel="stylesheet" href="tienda.css">
</head>
<body>
    <header>
        <div class="contenido-encabezado">
            <div class="logo"> MochiPack</div>
            <div class="derecha-encabezado">
                <span class="bienvenida-usuario">¡Hola, <?php echo htmlspecialchars($usuario['nombre_completo']); ?>!</span>
                <a href="mis_ordenes.php" class="enlace-ordenes"> Mis Compras</a>
                <div class="icono-carrito" onclick="alternarCarrito()">
                     Carrito
                    <span class="contador-carrito" id="contadorCarrito">0</span>
                </div>
                <a href="cerrar_sesion.php" class="boton-salir">Cerrar Sesión</a>
            </div>
        </div>
    </header>

    <div class="hero">
        <h1>MochiPack - Tu Tienda Completa</h1>
        <p>Mochilas, Cartucheras, Loncheras y más</p>
    </div>

    <div class="contenedor">
        <!-- Menú de Navegación por Categorías -->
        <nav class="menu-categorias">
            <?php foreach ($categorias as $categoria): ?>
                <?php $cantidadProductos = count($productosPorCategoria[$categoria]); ?>
                <a href="#<?php echo strtolower(str_replace(' ', '-', $categoria)); ?>" class="btn-categoria">
                    <?php echo htmlspecialchars($categoria); ?>
                    <span class="contador-productos"><?php echo $cantidadProductos; ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Secciones de Productos por Categoría -->
        <?php foreach ($productosPorCategoria as $categoria => $productos): ?>
            <section class="seccion-categoria" id="<?php echo strtolower(str_replace(' ', '-', $categoria)); ?>">
                <h2 class="titulo-categoria">
                
                    <?php echo htmlspecialchars($categoria); ?>
                </h2>
                
                <p class="descripcion-categoria">
                    <?php 
                    $descripciones = [
                        'Maletas' => 'Encuentra la mochila perfecta para cada ocasión',
                        'Cartucheras' => 'Organiza tus útiles con estilo',
                        'Gabachas' => 'Mantén tus alimentos frescos y deliciosos',
                        'Otros' => 'Complementa tu compra con estos productos'
                    ];
                    echo isset($descripciones[$categoria]) ? $descripciones[$categoria] : 'Productos de calidad';
                    ?>
                </p>

                <div class="cuadricula-productos">
                    <?php foreach ($productos as $producto): ?>
                        <div class="tarjeta-producto">
                            <div class="imagen-producto">
                                <?php if (!empty($producto['icono']) && (strpos($producto['icono'], 'http') === 0 || file_exists($producto['icono']))): ?>
                                    <img src="<?php echo htmlspecialchars($producto['icono']); ?>" 
                                         alt="<?php echo htmlspecialchars($producto['nombre']); ?>">
                                <?php else: ?>
                                    <span style="font-size: 60px;"><?php echo $producto['icono']; ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="info-producto">
                                <div class="nombre-producto"><?php echo htmlspecialchars($producto['nombre']); ?></div>
                                <div class="descripcion-producto"><?php echo htmlspecialchars($producto['descripcion']); ?></div>
                                <div class="stock-producto">Stock: <?php echo $producto['stock']; ?> unidades</div>
                                <div class="pie-producto">
                                    <div class="precio-producto">Q<?php echo number_format($producto['precio'], 2); ?></div>
                                    <button class="agregar-carrito" onclick="agregarAlCarrito(<?php echo $producto['id']; ?>)">
                                        Agregar
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <!-- Modal del Carrito -->
    <div class="modal-carrito" id="modalCarrito">
        <div class="contenido-carrito">
            <div class="encabezado-carrito">
                <h2> Mi Carrito</h2>
                <span class="cerrar-carrito" onclick="alternarCarrito()">×</span>
            </div>
            <div id="itemsCarrito"></div>
            <div class="total-carrito">
                <h2>Total: Q<span id="totalCarrito">0</span></h2>
                <button class="boton-finalizar" onclick="finalizarCompra()">Finalizar Compra</button>
            </div>
        </div>
    </div>

    <div class="notificacion" id="notificacion">
        ✓ Producto agregado al carrito
    </div>

    <script>
        const productos = <?php echo json_encode($todosLosProductos); ?>;
        const idUsuario = <?php echo $_SESSION['id_usuario']; ?>;
    </script>
    <script src="script.js"></script>
    
    <script>
        // Scroll suave al hacer clic en las categorías
        document.querySelectorAll('.btn-categoria').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    targetElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // Animación de aparición al hacer scroll
        const observador = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.seccion-categoria').forEach(seccion => {
            observador.observe(seccion);
        });
    </script>
    
</body>
</html>
