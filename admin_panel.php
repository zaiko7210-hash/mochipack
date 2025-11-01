<?php
require_once 'config.php';

// Verificar que esté logueado y sea admin
if (!estaSesionIniciada() || !isset($_SESSION['es_admin']) || $_SESSION['es_admin'] != 1) {
    header('Location: ../admin_login.php');
    exit;
}

$usuario = obtenerUsuarioActual();
$pdo = obtenerConexionBD();

$mensaje = '';
$error = '';

// AGREGAR PRODUCTO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'agregar') {
    $nombre = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $precio = $_POST['precio'] ?? 0;
    $icono = $_POST['icono'] ?? '🎒';
    $stock = $_POST['stock'] ?? 0;
    
    if (empty($nombre) || empty($precio)) {
        $error = 'El nombre y el precio son obligatorios';
    } else {
        $stmt = $pdo->prepare("INSERT INTO productos (nombre, descripcion, precio, icono, stock) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$nombre, $descripcion, $precio, $icono, $stock])) {
            $mensaje = 'Producto agregado exitosamente';
        } else {
            $error = 'Error al agregar el producto';
        }
    }
}

// ELIMINAR PRODUCTO
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    $stmt = $pdo->prepare("DELETE FROM productos WHERE id = ?");
    if ($stmt->execute([$id])) {
        $mensaje = 'Producto eliminado exitosamente';
    } else {
        $error = 'Error al eliminar el producto';
    }
}

// EDITAR PRODUCTO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'editar') {
    $id = $_POST['id'] ?? 0;
    $nombre = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $precio = $_POST['precio'] ?? 0;
    $icono = $_POST['icono'] ?? '🎒';
    $stock = $_POST['stock'] ?? 0;
    
    if (empty($nombre) || empty($precio)) {
        $error = 'El nombre y el precio son obligatorios';
    } else {
        $stmt = $pdo->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, icono = ?, stock = ? WHERE id = ?");
        if ($stmt->execute([$nombre, $descripcion, $precio, $icono, $stock, $id])) {
            $mensaje = 'Producto actualizado exitosamente';
        } else {
            $error = 'Error al actualizar el producto';
        }
    }
}

// Obtener todos los productos
$productos = $pdo->query("SELECT * FROM productos ORDER BY id DESC")->fetchAll();

// Si se está editando, obtener el producto
$productoEditar = null;
if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->execute([$_GET['editar']]);
    $productoEditar = $stmt->fetch();
}
?>

<?php
// Obtener estadísticas rápidas del día actual
$hoy = date('Y-m-d 00:00:00');
$ahoraFin = date('Y-m-d 23:59:59');

// Ingresos del día
$stmtHoy = $pdo->prepare("
    SELECT COALESCE(SUM(total), 0) as ingresos_hoy,
           COUNT(*) as ordenes_hoy
    FROM ordenes 
    WHERE fecha_creacion BETWEEN ? AND ?
    AND estado != 'cancelado'
");
$stmtHoy->execute([$hoy, $ahoraFin]);
$estadisticasHoy = $stmtHoy->fetch();

// Productos vendidos hoy
$stmtProductosHoy = $pdo->prepare("
    SELECT COALESCE(SUM(io.cantidad), 0) as productos_hoy
    FROM items_orden io
    INNER JOIN ordenes o ON io.id_orden = o.id_orden
    WHERE o.fecha_creacion BETWEEN ? AND ?
    AND o.estado != 'cancelado'
");
$stmtProductosHoy->execute([$hoy, $ahoraFin]);
$productosHoy = $stmtProductosHoy->fetch();

// Producto más vendido del mes
$mesInicio = date('Y-m-d 00:00:00', strtotime('-30 days'));
$stmtTopProducto = $pdo->prepare("
    SELECT io.nombre_producto, 
           SUM(io.cantidad) as cantidad_vendida
    FROM items_orden io
    INNER JOIN ordenes o ON io.id_orden = o.id_orden
    WHERE o.fecha_creacion BETWEEN ? AND ?
    AND o.estado != 'cancelado'
    GROUP BY io.id_producto, io.nombre_producto
    ORDER BY cantidad_vendida DESC
    LIMIT 1
");
$stmtTopProducto->execute([$mesInicio, $ahoraFin]);
$topProducto = $stmtTopProducto->fetch();
?>

<style>
    .seccion-estadisticas {
        margin-bottom: 30px;
    }

    .encabezado-estadisticas {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .encabezado-estadisticas h2 {
        color: #004aad;
        margin: 0;
    }

    .btn-ver-reportes {
        padding: 10px 20px;
        background: #2ecc71;
        color: white;
        text-decoration: none;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-ver-reportes:hover {
        background: #27ae60;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
    }

    .grid-estadisticas-rapidas {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 20px;
    }

    .card-estadistica {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        transition: transform 0.3s;
    }

    .card-estadistica:hover {
        transform: translateY(-5px);
    }

    .card-estadistica.verde {
        background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
    }

    .card-estadistica.azul {
        background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
    }

    .card-estadistica.naranja {
        background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
    }

    .card-estadistica.morado {
        background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);
    }

    .card-estadistica .icono-stat {
        font-size: 40px;
        margin-bottom: 10px;
    }

    .card-estadistica .valor-stat {
        font-size: 28px;
        font-weight: bold;
        margin: 10px 0;
    }

    .card-estadistica .etiqueta-stat {
        font-size: 14px;
        opacity: 0.9;
    }

    .mini-grafica {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .mini-grafica h3 {
        color: #004aad;
        margin-bottom: 15px;
        font-size: 16px;
    }

    .mini-grafica canvas {
        max-height: 150px;
    }
</style>

<div class="seccion-estadisticas">
    <div class="encabezado-estadisticas">
        <h2>📊 Estadísticas de Hoy</h2>
        <a href="admin_reportes.php" class="btn-ver-reportes">
            📈 Ver Reportes Completos
        </a>
    </div>

    <div class="grid-estadisticas-rapidas">
        <div class="card-estadistica verde">
            <div class="icono-stat">💰</div>
            <div class="etiqueta-stat">Ingresos Hoy</div>
            <div class="valor-stat">Q<?php echo number_format($estadisticasHoy['ingresos_hoy'], 2); ?></div>
        </div>

        <div class="card-estadistica azul">
            <div class="icono-stat">📦</div>
            <div class="etiqueta-stat">Órdenes Hoy</div>
            <div class="valor-stat"><?php echo $estadisticasHoy['ordenes_hoy']; ?></div>
        </div>

        <div class="card-estadistica naranja">
            <div class="icono-stat">🎒</div>
            <div class="etiqueta-stat">Productos Vendidos Hoy</div>
            <div class="valor-stat"><?php echo $productosHoy['productos_hoy']; ?></div>
        </div>

        <div class="card-estadistica morado">
            <div class="icono-stat">🏆</div>
            <div class="etiqueta-stat">Top del Mes</div>
            <div class="valor-stat" style="font-size: 16px; line-height: 1.3;">
                <?php 
                    if ($topProducto) {
                        echo htmlspecialchars($topProducto['nombre_producto']) . '<br>';
                        echo '<span style="font-size: 14px;">(' . $topProducto['cantidad_vendida'] . ' vendidos)</span>';
                    } else {
                        echo 'Sin ventas';
                    }
                ?>
            </div>
        </div>
    </div>
</div>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Productos - Admin</title>
    <link rel="stylesheet" href="estilos.css">
    <style>
        body {
            background: #f5f5f5;
        }
        .admin-header {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        .menu-admin {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }
        .btn-admin {
            padding: 12px 25px;
            background: #6c5ce7;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        .btn-admin:hover {
            background: #5f4dd1;
            transform: translateY(-2px);
        }
        .btn-admin.activo {
            background: #e74c3c;
        }
        .formulario-producto {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .formulario-producto h2 {
            color: #333;
            margin-bottom: 20px;
        }
        .fila-formulario {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        .grupo-form {
            display: flex;
            flex-direction: column;
        }
        .grupo-form label {
            color: #555;
            font-weight: bold;
            margin-bottom: 8px;
        }
        .grupo-form input,
        .grupo-form textarea {
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .grupo-form input:focus,
        .grupo-form textarea:focus {
            border-color: #6c5ce7;
            outline: none;
        }
        .grupo-form textarea {
            min-height: 100px;
            resize: vertical;
        }
        .botones-formulario {
            display: flex;
            gap: 15px;
        }
        .btn-guardar {
            background: #2ecc71;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }
        .btn-guardar:hover {
            background: #27ae60;
        }
        .btn-cancelar {
            background: #95a5a6;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-cancelar:hover {
            background: #7f8c8d;
        }
        .lista-productos {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .lista-productos h2 {
            color: #333;
            margin-bottom: 20px;
        }
        .tabla-productos {
            width: 100%;
            border-collapse: collapse;
        }
        .tabla-productos th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: bold;
            color: #555;
            border-bottom: 2px solid #ddd;
        }
        .tabla-productos td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        .tabla-productos tr:hover {
            background: #f8f9fa;
        }
        .icono-producto {
            font-size: 30px;
        }
        .btn-accion {
            padding: 6px 12px;
            margin: 0 3px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
        }
        .btn-editar {
            background: #3498db;
            color: white;
        }
        .btn-editar:hover {
            background: #2980b9;
        }
        .btn-eliminar {
            background: #e74c3c;
            color: white;
        }
        .btn-eliminar:hover {
            background: #c0392b;
        }
    </style>

<!-- GRÁFICA DE VENTAS DE LOS ÚLTIMOS 7 DÍAS -->
<!-- Agrega este código después del widget de estadísticas en admin_panel.php -->

<?php
// Obtener ventas de los últimos 7 días
$ventasDiarias = [];
$fechasDiarias = [];

for ($i = 6; $i >= 0; $i--) {
    $fecha = date('Y-m-d', strtotime("-$i days"));
    $fechaInicio = $fecha . ' 00:00:00';
    $fechaFin = $fecha . ' 23:59:59';
    
    $stmtDia = $pdo->prepare("
        SELECT COALESCE(SUM(total), 0) as total_dia
        FROM ordenes 
        WHERE fecha_creacion BETWEEN ? AND ?
        AND estado != 'cancelado'
    ");
    $stmtDia->execute([$fechaInicio, $fechaFin]);
    $resultado = $stmtDia->fetch();
    
    // Formato de fecha corto (Lun, Mar, etc.)
    $nombreDia = strftime('%a', strtotime($fecha));
    $fechasDiarias[] = $nombreDia;
    $ventasDiarias[] = floatval($resultado['total_dia']);
}
?>

<style>
    .seccion-grafica-semanal {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 30px;
    }

    .seccion-grafica-semanal h3 {
        color: #004aad;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .canvas-container-semanal {
        position: relative;
        height: 250px;
    }
</style>

<div class="seccion-grafica-semanal">
    <h3>📈 Ventas de los Últimos 7 Días</h3>
    <div class="canvas-container-semanal">
        <canvas id="chartVentasDiarias"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    // Gráfica de Ventas Diarias
    const ctxVentasDiarias = document.getElementById('chartVentasDiarias').getContext('2d');
    new Chart(ctxVentasDiarias, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($fechasDiarias); ?>,
            datasets: [{
                label: 'Ingresos (Q)',
                data: <?php echo json_encode($ventasDiarias); ?>,
                borderColor: '#2ecc71',
                backgroundColor: 'rgba(46, 204, 113, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 5,
                pointBackgroundColor: '#2ecc71',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Ingresos: Q' + context.parsed.y.toFixed(2);
                        }
                    },
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    titleFont: {
                        size: 14
                    },
                    bodyFont: {
                        size: 13
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Q' + value.toFixed(0);
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
</script>

</head>
<body>
    <header class="admin-header">
        <div class="contenido-encabezado">
            <div class="logo">🔐 Panel de Administrador</div>
            <div class="derecha-encabezado">
                <span class="bienvenida-usuario">Admin: <?php echo htmlspecialchars($usuario['nombre_completo']); ?></span>
                <a href="cerrar_sesion.php" class="boton-salir">Cerrar Sesión</a>
            </div>
        </div>
    </header>

    <div class="admin-container">
        <!-- Menú de navegación -->
        <div class="menu-admin">
            <a href="panel.php" class="btn-admin">📊 Dashboard</a>
            <a href="productos.php" class="btn-admin activo">📦 Productos</a>
            <a href="ordenes.php" class="btn-admin">🛒 Órdenes</a>
            <a href="usuarios.php" class="btn-admin">👥 Usuarios</a>
        </div>

        <!-- Mensajes -->
        <?php if ($mensaje): ?>
            <div class="mensaje-exito" style="margin-bottom: 20px;"><?php echo $mensaje; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="mensaje-error" style="margin-bottom: 20px;"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Formulario Agregar/Editar Producto -->
        <div class="formulario-producto">
            <h2><?php echo $productoEditar ? '✏️ Editar Producto' : '➕ Agregar Nuevo Producto'; ?></h2>
            <form method="POST" action="">
                <input type="hidden" name="accion" value="<?php echo $productoEditar ? 'editar' : 'agregar'; ?>">
                <?php if ($productoEditar): ?>
                    <input type="hidden" name="id" value="<?php echo $productoEditar['id']; ?>">
                <?php endif; ?>

                <div class="fila-formulario">
                    <div class="grupo-form">
                        <label>Nombre del Producto *</label>
                        <input type="text" name="nombre" value="<?php echo $productoEditar ? htmlspecialchars($productoEditar['nombre']) : ''; ?>" required>
                    </div>
                    
                    <div class="grupo-form">
                        <label>Categoría *</label>
                        <select name="categoria" required style="padding: 10px; border: 2px solid #ddd; border-radius: 5px; font-size: 14px;">
                            <option value="Mochilas" <?php echo ($productoEditar && $productoEditar['categoria'] == 'Mochilas') ? 'selected' : ''; ?>>🎒 Mochilas</option>
                            <option value="Cartucheras" <?php echo ($productoEditar && $productoEditar['categoria'] == 'Cartucheras') ? 'selected' : ''; ?>>✏️ Cartucheras</option>
                            <option value="Loncheras" <?php echo ($productoEditar && $productoEditar['categoria'] == 'Loncheras') ? 'selected' : ''; ?>>🍱 Loncheras</option>
                            <option value="Accesorios" <?php echo ($productoEditar && $productoEditar['categoria'] == 'Accesorios') ? 'selected' : ''; ?>>🔖 Accesorios</option>
                        </select>
                    </div>
                    
                    <div class="grupo-form">
                        <label>Precio (Q) *</label>
                        <input type="number" step="0.01" name="precio" value="<?php echo $productoEditar ? $productoEditar['precio'] : ''; ?>" required>
                    </div>
                    
                    <div class="grupo-form">
                        <label>Stock (Unidades) *</label>
                        <input type="number" name="stock" value="<?php echo $productoEditar ? $productoEditar['stock'] : '0'; ?>" required>
                    </div>
                    
                    <div class="grupo-form">
                        <label>Icono/Emoji</label>
                        <input type="text" name="icono" value="<?php echo $productoEditar ? htmlspecialchars($productoEditar['icono']) : '🎒'; ?>" placeholder="🎒">
                    </div>
                </div>

                <div class="grupo-form">
                    <label>Descripción</label>
                    <textarea name="descripcion" placeholder="Escribe una descripción del producto..."><?php echo $productoEditar ? htmlspecialchars($productoEditar['descripcion']) : ''; ?></textarea>
                </div>

                <div class="botones-formulario">
                    <button type="submit" class="btn-guardar">
                        <?php echo $productoEditar ? '💾 Actualizar Producto' : '➕ Agregar Producto'; ?>
                    </button>
                    <?php if ($productoEditar): ?>
                        <a href="productos.php" class="btn-cancelar">❌ Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Lista de Productos -->
        <div class="lista-productos">
            <h2>📦 Lista de Productos (<?php echo count($productos); ?>)</h2>
            <?php if (empty($productos)): ?>
                <p style="color: #777; text-align: center; padding: 40px;">No hay productos registrados</p>
            <?php else: ?>
                <table class="tabla-productos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Icono</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($productos as $prod): ?>
                            <tr>
                                <td><strong><?php echo $prod['id']; ?></strong></td>
                                <td class="icono-producto"><?php echo $prod['icono']; ?></td>
                                <td><?php echo htmlspecialchars($prod['nombre']); ?></td>
                                <td style="max-width: 300px;"><?php echo htmlspecialchars(substr($prod['descripcion'], 0, 80)) . '...'; ?></td>
                                <td><strong>Q<?php echo number_format($prod['precio'], 2); ?></strong></td>
                                <td>
                                    <strong style="color: <?php echo $prod['stock'] < 20 ? '#e74c3c' : '#27ae60'; ?>">
                                        <?php echo $prod['stock']; ?>
                                    </strong> unidades
                                </td>
                                <td>
                                    <a href="admin_productos.php?editar=<?php echo $prod['id']; ?>" class="btn-accion btn-editar">✏️ Editar</a>
                                    <a href="admin_productos.php?eliminar=<?php echo $prod['id']; ?>" 
                                       class="btn-accion btn-eliminar" 
                                       onclick="return confirm('¿Estás seguro de eliminar este producto?')">
                                         Eliminar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>