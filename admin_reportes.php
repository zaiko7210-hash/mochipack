<?php
require_once 'config.php';

// Verificar que esté logueado y sea admin
if (!estaSesionIniciada() || !isset($_SESSION['es_admin']) || $_SESSION['es_admin'] != 1) {
    header('Location: login.php');
    exit;
}

$pdo = obtenerConexionBD();

// Obtener parámetro de período (día, semana, mes)
$periodo = $_GET['periodo'] ?? 'mes';

// Definir fechas según el período
$fechaInicio = '';
$fechaFin = date('Y-m-d 23:59:59');
$tituloReporte = '';

switch ($periodo) {
    case 'dia':
        $fechaInicio = date('Y-m-d 00:00:00');
        $tituloReporte = 'Hoy';
        break;
    case 'semana':
        $fechaInicio = date('Y-m-d 00:00:00', strtotime('-7 days'));
        $tituloReporte = 'Últimos 7 días';
        break;
    case 'mes':
    default:
        $fechaInicio = date('Y-m-d 00:00:00', strtotime('-30 days'));
        $tituloReporte = 'Últimos 30 días';
        break;
}

// 1. TOTAL DE INGRESOS
$stmtIngresos = $pdo->prepare("
    SELECT COALESCE(SUM(total), 0) as total_ingresos,
           COUNT(*) as total_ordenes
    FROM ordenes 
    WHERE fecha_creacion BETWEEN ? AND ?
    AND estado != 'cancelado'
");
$stmtIngresos->execute([$fechaInicio, $fechaFin]);
$ingresos = $stmtIngresos->fetch();

// 2. TOTAL DE PRODUCTOS VENDIDOS
$stmtProductos = $pdo->prepare("
    SELECT COALESCE(SUM(io.cantidad), 0) as total_productos
    FROM items_orden io
    INNER JOIN ordenes o ON io.id_orden = o.id_orden
    WHERE o.fecha_creacion BETWEEN ? AND ?
    AND o.estado != 'cancelado'
");
$stmtProductos->execute([$fechaInicio, $fechaFin]);
$productos = $stmtProductos->fetch();

// 3. PRODUCTOS MÁS VENDIDOS (Top 5)
$stmtMasVendidos = $pdo->prepare("
    SELECT io.nombre_producto, 
           SUM(io.cantidad) as cantidad_vendida,
           SUM(io.cantidad * io.precio) as ingresos_producto
    FROM items_orden io
    INNER JOIN ordenes o ON io.id_orden = o.id_orden
    WHERE o.fecha_creacion BETWEEN ? AND ?
    AND o.estado != 'cancelado'
    GROUP BY io.id_producto, io.nombre_producto
    ORDER BY cantidad_vendida DESC
    LIMIT 5
");
$stmtMasVendidos->execute([$fechaInicio, $fechaFin]);
$masVendidos = $stmtMasVendidos->fetchAll();

// 4. PRODUCTOS MENOS VENDIDOS (Top 5)
$stmtMenosVendidos = $pdo->prepare("
    SELECT io.nombre_producto, 
           SUM(io.cantidad) as cantidad_vendida,
           SUM(io.cantidad * io.precio) as ingresos_producto
    FROM items_orden io
    INNER JOIN ordenes o ON io.id_orden = o.id_orden
    WHERE o.fecha_creacion BETWEEN ? AND ?
    AND o.estado != 'cancelado'
    GROUP BY io.id_producto, io.nombre_producto
    ORDER BY cantidad_vendida ASC
    LIMIT 5
");
$stmtMenosVendidos->execute([$fechaInicio, $fechaFin]);
$menosVendidos = $stmtMenosVendidos->fetchAll();

// 5. VENTAS POR MÉTODO DE PAGO
$stmtMetodosPago = $pdo->prepare("
    SELECT metodo_pago, 
           COUNT(*) as total_ordenes,
           SUM(total) as total_ingresos
    FROM ordenes
    WHERE fecha_creacion BETWEEN ? AND ?
    AND estado != 'cancelado'
    GROUP BY metodo_pago
");
$stmtMetodosPago->execute([$fechaInicio, $fechaFin]);
$metodosPago = $stmtMetodosPago->fetchAll();

// 6. VENTAS POR ESTADO
$stmtEstados = $pdo->prepare("
    SELECT estado, 
           COUNT(*) as total_ordenes,
           SUM(total) as total_ingresos
    FROM ordenes
    WHERE fecha_creacion BETWEEN ? AND ?
    GROUP BY estado
");
$stmtEstados->execute([$fechaInicio, $fechaFin]);
$estados = $stmtEstados->fetchAll();

// Preparar datos para gráficas
$labelsVendidos = array_column($masVendidos, 'nombre_producto');
$dataVendidos = array_column($masVendidos, 'cantidad_vendida');

$labelsMenosVendidos = array_column($menosVendidos, 'nombre_producto');
$dataMenosVendidos = array_column($menosVendidos, 'cantidad_vendida');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes y Estadísticas - MochiPack Admin</title>
    <link rel="stylesheet" href="estilos.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .contenedor-reportes {
            max-width: 1400px;
            margin: 20px auto;
            padding: 20px;
        }

        .filtros-periodo {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .filtros-periodo h2 {
            color: #004aad;
            margin: 0;
        }

        .botones-periodo {
            display: flex;
            gap: 10px;
        }

        .btn-periodo {
            padding: 10px 20px;
            border: 2px solid #004aad;
            background: white;
            color: #004aad;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-periodo:hover {
            background: #004aad;
            color: white;
        }

        .btn-periodo.activo {
            background: #004aad;
            color: white;
        }

        .grid-metricas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .tarjeta-metrica {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }

        .tarjeta-metrica:hover {
            transform: translateY(-5px);
        }

        .tarjeta-metrica.ingresos {
            border-top: 4px solid #2ecc71;
        }

        .tarjeta-metrica.ordenes {
            border-top: 4px solid #3498db;
        }

        .tarjeta-metrica.productos {
            border-top: 4px solid #f39c12;
        }

        .tarjeta-metrica .icono {
            font-size: 50px;
            margin-bottom: 10px;
        }

        .tarjeta-metrica .valor {
            font-size: 32px;
            font-weight: bold;
            color: #333;
            margin: 10px 0;
        }

        .tarjeta-metrica .etiqueta {
            color: #666;
            font-size: 16px;
        }

        .grid-graficas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }

        .tarjeta-grafica {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .tarjeta-grafica h3 {
            color: #004aad;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }

        .canvas-container {
            position: relative;
            height: 300px;
            margin-top: 20px;
        }

        .tabla-productos {
            width: 100%;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-top: 30px;
        }

        .tabla-productos table {
            width: 100%;
            border-collapse: collapse;
        }

        .tabla-productos th {
            background: #004aad;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        .tabla-productos td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
        }

        .tabla-productos tr:hover {
            background: #f8f9fa;
        }

        .badge-metodo {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-transferencia {
            background: #e3f2fd;
            color: #1976d2;
        }

        .badge-contraentrega {
            background: #fff3cd;
            color: #856404;
        }

        .boton-volver {
            display: inline-block;
            padding: 12px 25px;
            background: #95a5a6;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            margin-bottom: 20px;
        }

        .boton-volver:hover {
            background: #7f8c8d;
        }

        @media (max-width: 768px) {
            .grid-graficas {
                grid-template-columns: 1fr;
            }

            .filtros-periodo {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="contenido-encabezado">
            <div class="logo">🎒 MochiPack - Admin</div>
            <div class="derecha-encabezado">
                <a href="admin_panel.php" class="boton-volver">← Volver al Panel</a>
                <a href="cerrar_sesion.php" class="boton-salir">Cerrar Sesión</a>
            </div>
        </div>
    </header>

    <div class="contenedor-reportes">
        <div class="filtros-periodo">
            <h2>📊 Reportes y Estadísticas - <?php echo $tituloReporte; ?></h2>
            <div class="botones-periodo">
                <a href="?periodo=dia" class="btn-periodo <?php echo $periodo == 'dia' ? 'activo' : ''; ?>">
                    Hoy
                </a>
                <a href="?periodo=semana" class="btn-periodo <?php echo $periodo == 'semana' ? 'activo' : ''; ?>">
                    Últimos 7 días
                </a>
                <a href="?periodo=mes" class="btn-periodo <?php echo $periodo == 'mes' ? 'activo' : ''; ?>">
                    Últimos 30 días
                </a>
            </div>
        </div>

        <!-- Métricas principales -->
        <div class="grid-metricas">
            <div class="tarjeta-metrica ingresos">
                <div class="icono">💰</div>
                <div class="etiqueta">Total Ingresos</div>
                <div class="valor">Q<?php echo number_format($ingresos['total_ingresos'], 2); ?></div>
            </div>

            <div class="tarjeta-metrica ordenes">
                <div class="icono">📦</div>
                <div class="etiqueta">Órdenes Realizadas</div>
                <div class="valor"><?php echo $ingresos['total_ordenes']; ?></div>
            </div>

            <div class="tarjeta-metrica productos">
                <div class="icono">🎒</div>
                <div class="etiqueta">Productos Vendidos</div>
                <div class="valor"><?php echo $productos['total_productos']; ?></div>
            </div>

            <div class="tarjeta-metrica" style="border-top: 4px solid #e74c3c;">
                <div class="icono">📈</div>
                <div class="etiqueta">Promedio por Orden</div>
                <div class="valor">
                    Q<?php 
                        $promedio = $ingresos['total_ordenes'] > 0 
                            ? $ingresos['total_ingresos'] / $ingresos['total_ordenes'] 
                            : 0;
                        echo number_format($promedio, 2); 
                    ?>
                </div>
            </div>
        </div>

        <!-- Gráficas -->
        <div class="grid-graficas">
            <!-- Gráfica de Productos Más Vendidos -->
            <div class="tarjeta-grafica">
                <h3>🏆 Top 5 Productos Más Vendidos</h3>
                <div class="canvas-container">
                    <canvas id="chartMasVendidos"></canvas>
                </div>
            </div>

            <!-- Gráfica de Productos Menos Vendidos -->
            <div class="tarjeta-grafica">
                <h3>📉 Top 5 Productos Menos Vendidos</h3>
                <div class="canvas-container">
                    <canvas id="chartMenosVendidos"></canvas>
                </div>
            </div>
        </div>

        <!-- Tabla de Métodos de Pago -->
        <div class="tabla-productos">
            <table>
                <thead>
                    <tr>
                        <th colspan="3" style="background: #2ecc71; font-size: 18px;">💳 Ventas por Método de Pago</th>
                    </tr>
                    <tr>
                        <th>Método de Pago</th>
                        <th>Total Órdenes</th>
                        <th>Ingresos</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($metodosPago as $metodo): ?>
                        <tr>
                            <td>
                                <span class="badge-metodo <?php echo $metodo['metodo_pago'] == 'transferencia' ? 'badge-transferencia' : 'badge-contraentrega'; ?>">
                                    <?php echo $metodo['metodo_pago'] == 'transferencia' ? '🏦 Transferencia' : '💵 Contra Entrega'; ?>
                                </span>
                            </td>
                            <td><?php echo $metodo['total_ordenes']; ?> órdenes</td>
                            <td style="font-weight: 700; color: #2ecc71;">Q<?php echo number_format($metodo['total_ingresos'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Tabla de Estados -->
        <div class="tabla-productos">
            <table>
                <thead>
                    <tr>
                        <th colspan="3" style="background: #3498db; font-size: 18px;">📊 Órdenes por Estado</th>
                    </tr>
                    <tr>
                        <th>Estado</th>
                        <th>Total Órdenes</th>
                        <th>Ingresos</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($estados as $estado): ?>
                        <tr>
                            <td style="text-transform: capitalize; font-weight: 600;">
                                <?php 
                                    $iconos = [
                                        'pendiente' => '⏳',
                                        'pendiente_verificacion' => '🔍',
                                        'confirmado' => '✅',
                                        'en_proceso' => '📦',
                                        'enviado' => '🚚',
                                        'entregado' => '✅',
                                        'cancelado' => '❌'
                                    ];
                                    echo ($iconos[$estado['estado']] ?? '📋') . ' ' . str_replace('_', ' ', $estado['estado']);
                                ?>
                            </td>
                            <td><?php echo $estado['total_ordenes']; ?> órdenes</td>
                            <td style="font-weight: 700; color: #2ecc71;">Q<?php echo number_format($estado['total_ingresos'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Detalle de Productos -->
        <div class="grid-graficas" style="margin-top: 30px;">
            <div class="tabla-productos">
                <table>
                    <thead>
                        <tr>
                            <th colspan="3" style="background: #2ecc71;">🏆 Productos Más Vendidos</th>
                        </tr>
                        <tr>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Ingresos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($masVendidos as $producto): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($producto['nombre_producto']); ?></td>
                                <td><?php echo $producto['cantidad_vendida']; ?> unidades</td>
                                <td style="font-weight: 700; color: #2ecc71;">Q<?php echo number_format($producto['ingresos_producto'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="tabla-productos">
                <table>
                    <thead>
                        <tr>
                            <th colspan="3" style="background: #e74c3c;">📉 Productos Menos Vendidos</th>
                        </tr>
                        <tr>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Ingresos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($menosVendidos as $producto): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($producto['nombre_producto']); ?></td>
                                <td><?php echo $producto['cantidad_vendida']; ?> unidades</td>
                                <td style="font-weight: 700; color: #666;">Q<?php echo number_format($producto['ingresos_producto'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Configuración común para las gráficas
        const commonOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            }
        };

        // Gráfica de Productos Más Vendidos
        const ctxMasVendidos = document.getElementById('chartMasVendidos').getContext('2d');
        new Chart(ctxMasVendidos, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($labelsVendidos); ?>,
                datasets: [{
                    label: 'Cantidad Vendida',
                    data: <?php echo json_encode($dataVendidos); ?>,
                    backgroundColor: [
                        '#2ecc71',
                        '#27ae60',
                        '#3498db',
                        '#2980b9',
                        '#9b59b6'
                    ],
                    borderRadius: 8
                }]
            },
            options: {
                ...commonOptions,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    ...commonOptions.plugins,
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Vendidos: ' + context.parsed.y + ' unidades';
                            }
                        }
                    }
                }
            }
        });

        // Gráfica de Productos Menos Vendidos
        const ctxMenosVendidos = document.getElementById('chartMenosVendidos').getContext('2d');
        new Chart(ctxMenosVendidos, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($labelsMenosVendidos); ?>,
                datasets: [{
                    label: 'Cantidad Vendida',
                    data: <?php echo json_encode($dataMenosVendidos); ?>,
                    backgroundColor: [
                        '#e74c3c',
                        '#c0392b',
                        '#e67e22',
                        '#d35400',
                        '#f39c12'
                    ],
                    borderRadius: 8
                }]
            },
            options: {
                ...commonOptions,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    ...commonOptions.plugins,
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Vendidos: ' + context.parsed.y + ' unidades';
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>