<?php
require_once 'config.php';

if (!estaSesionIniciada()) {
    header('Location: login.php');
    exit;
}

$usuario = obtenerUsuarioActual();

// Verificar que el usuario se obtuvo correctamente
if (!$usuario) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$pdo = obtenerConexionBD();

// Obtener todas las órdenes del usuario
$stmt = $pdo->prepare("
    SELECT o.*, COUNT(io.id) as cantidad_items
    FROM ordenes o
    LEFT JOIN items_orden io ON o.id_orden = io.id_orden
    WHERE o.id_usuario = ?
    GROUP BY o.id
    ORDER BY o.fecha_creacion DESC
");
$stmt->execute([$_SESSION['id_usuario']]);
$ordenes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Compras - MochiPack</title>
    <link rel="stylesheet" href="ordenes.css">
</head>
<body>
    <header>
        <div class="contenido-encabezado">
            <div class="logo"> MochiPack</div>
            <div class="derecha-encabezado">
                <span class="bienvenida-usuario">¡Hola, <?php echo htmlspecialchars($usuario['nombre_completo']); ?>!</span>
                <a href="tienda.php" class="enlace-ordenes"> Tienda</a>
                <a href="cerrar_sesion.php" class="boton-salir">Cerrar Sesión</a>
            </div>
        </div>
    </header>

    <div class="contenedor">
        <h1 class="titulo-pagina"> Historial de Compras</h1>
        
        <?php if (empty($ordenes)): ?>
            <div class="ordenes-vacias">
                <p>Aún no has realizado ninguna compra</p>
                <a href="tienda.php" class="volver-tienda">Ir a la tienda</a>
            </div>
        <?php else: ?>
            <div class="lista-ordenes">
                <?php foreach ($ordenes as $orden): ?>
                    <div class="tarjeta-orden" onclick="verDetallesOrden('<?php echo $orden['id_orden']; ?>')">
                        <div class="encabezado-orden">
                            <div>
                                <h3>Orden #<?php echo htmlspecialchars($orden['id_orden']); ?></h3>
                                <p class="fecha-orden"><?php echo date('d/m/Y H:i', strtotime($orden['fecha_creacion'])); ?></p>
                            </div>
                            <div class="estado-orden estado-<?php echo $orden['estado']; ?>">
                                <?php echo ucfirst($orden['estado']); ?>
                            </div>
                        </div>
                        <div class="info-orden">
                            <span>Productos: <?php echo $orden['cantidad_items']; ?></span>
                            <span class="total-orden">Total: Q<?php echo number_format($orden['total'], 2); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="modal-orden" id="modalOrden">
        <div class="contenido-modal-orden">
            <div class="encabezado-modal-orden">
                <h2>Detalle de Orden</h2>
                <span class="cerrar-modal" onclick="cerrarModalOrden()">×</span>
            </div>
            <div id="detallesOrden"></div>
        </div>
    </div>

    <script src="ordenes.js"></script>
</body>
</html>