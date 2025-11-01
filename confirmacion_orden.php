<?php
require_once 'config.php';

if (!estaSesionIniciada()) {
    header('Location: login.php');
    exit;
}

$usuario = obtenerUsuarioActual();
$mensaje_exito = $_SESSION['mensaje_exito'] ?? '';
$id_orden = $_SESSION['id_orden_reciente'] ?? '';
$metodo_pago = $_SESSION['metodo_pago_orden'] ?? 'contraentrega';
$total_orden = $_SESSION['total_orden'] ?? 0;

// Limpiar mensajes de la sesión
unset($_SESSION['mensaje_exito']);
unset($_SESSION['id_orden_reciente']);
unset($_SESSION['metodo_pago_orden']);
unset($_SESSION['total_orden']);

// Si no hay mensaje, redirigir
if (empty($mensaje_exito)) {
    header('Location: tienda.php');
    exit;
}

// Calcular IVA
$subtotal = $total_orden / 1.12;
$iva = $total_orden - $subtotal;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido Confirmado - MochiPack</title>
    <link rel="stylesheet" href="estilos.css">
    <style>
        .contenedor-confirmacion {
            max-width: 700px;
            margin: 60px auto;
            padding: 20px;
        }

        .tarjeta-confirmacion {
            background: white;
            border-radius: 15px;
            padding: 50px 40px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .icono-exito {
            font-size: 80px;
            margin-bottom: 20px;
            animation: aparecer 0.6s ease;
        }

        @keyframes aparecer {
            from { transform: scale(0); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .tarjeta-confirmacion h1 {
            color: #2ecc71;
            font-size: 32px;
            margin-bottom: 15px;
        }

        .tarjeta-confirmacion p {
            color: #555;
            font-size: 18px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .numero-orden {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 30px 0;
            border-left: 4px solid #2ecc71;
        }

        .numero-orden strong {
            color: #004aad;
            font-size: 24px;
        }

        .alerta-pago {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
            text-align: left;
        }

        .alerta-pago h3 {
            color: #856404;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alerta-pago p {
            color: #856404;
            font-size: 16px;
            margin: 8px 0;
        }

        .alerta-exito {
            background: #d4edda;
            border: 2px solid #28a745;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
            text-align: left;
        }

        .alerta-exito h3 {
            color: #155724;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alerta-exito p {
            color: #155724;
            font-size: 16px;
            margin: 8px 0;
        }

        .botones-accion {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .boton-accion {
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .boton-primario {
            background: #004aad;
            color: white;
        }

        .boton-primario:hover {
            background: #007bff;
            transform: translateY(-2px);
        }

        .boton-secundario {
            background: #95a5a6;
            color: white;
        }

        .boton-secundario:hover {
            background: #7f8c8d;
        }

        .info-adicional {
            background: #e8f5e9;
            padding: 20px;
            border-radius: 10px;
            margin-top: 30px;
            text-align: left;
        }

        .info-adicional h3 {
            color: #27ae60;
            margin-bottom: 15px;
        }

        .info-adicional ul {
            color: #555;
            line-height: 1.8;
        }

        @media (max-width: 768px) {
            .tarjeta-confirmacion {
                padding: 30px 20px;
            }
            
            .botones-accion {
                flex-direction: column;
            }
            
            .boton-accion {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="contenido-encabezado">
            <div class="logo"> MochiPack</div>
            <div class="derecha-encabezado">
                <span class="bienvenida-usuario">¡Hola, <?php echo htmlspecialchars($usuario['nombre_completo']); ?>!</span>
                <a href="cerrar_sesion.php" class="boton-salir">Cerrar Sesión</a>
            </div>
        </div>
    </header>

    <div class="contenedor-confirmacion">
        <div class="tarjeta-confirmacion">
            <div class="icono-exito">✅</div>
            <h1>¡Pedido Confirmado!</h1>
            <p><?php echo htmlspecialchars($mensaje_exito); ?></p>

            <div class="numero-orden">
                <p style="margin: 0; color: #777;">Número de Orden:</p>
                <strong><?php echo htmlspecialchars($id_orden); ?></strong>
            </div>

            <?php if ($metodo_pago === 'transferencia'): ?>
                <!-- Mensaje para pago por transferencia -->
                <div class="alerta-pago">
                    <h3> Pago por Transferencia/Depósito</h3>
                    <p><strong>Tu comprobante ha sido recibido correctamente.</strong></p>
                    <p> Nuestro equipo verificará tu pago en las próximas 24 horas.</p>
                    <p> Te notificaremos por SMS cuando tu pago sea confirmado.</p>
                    <p> Una vez verificado, procesaremos tu pedido inmediatamente.</p>
                </div>
            <?php else: ?>
                <!-- Mensaje para pago contra entrega -->
                <div class="alerta-exito">
                    <h3> Pago Contra Entrega</h3>
                    <p><strong>Tu pedido será procesado inmediatamente.</strong></p>
                    <p> Prepara el monto exacto para cuando llegue tu pedido.</p>
                    <p> Tendrás que pagar al recibir tu paquete.</p>
                </div>
            <?php endif; ?>

            <p style="font-size: 16px; margin-top: 20px;">
                Hemos recibido tu pedido y pronto lo procesaremos.<br>
                Recibirás una confirmación por SMS al número proporcionado.
            </p>

            <div class="botones-accion">
                <a href="mis_ordenes.php" class="boton-accion boton-primario">
                     Ver Mis Órdenes
                </a>
                <a href="tienda.php" class="boton-accion boton-secundario">
                     Seguir Comprando
                </a>
            </div>

            <div class="info-adicional">
                <h3> ¿Qué sigue ahora?</h3>
                <ul>
                    <?php if ($metodo_pago === 'transferencia'): ?>
                        <li>✓ Verificaremos tu comprobante en 24 horas</li>
                        <li>✓ Recibirás confirmación de pago por SMS</li>
                        <li>✓ Tu pedido será procesado tras verificar el pago</li>
                    <?php else: ?>
                        <li>✓ Recibirás una confirmación por SMS</li>
                        <li>✓ Tu pedido será procesado en 24-48 horas</li>
                    <?php endif; ?>
                    <li>✓ El envío llegará en 3-5 días hábiles</li>
                    <li>✓ Puedes rastrear tu pedido en "Mis Órdenes"</li>
                    <?php if ($metodo_pago === 'contraentrega'): ?>
                        <li>✓ Prepara el pago en efectivo para la entrega</li>
                    <?php endif; ?>
                </ul>
            </div>

            <div style="margin-top: 30px; padding: 15px; background: #fff3cd; border-radius: 8px;">
                <p style="color: #856404; margin: 0; font-weight: 600;">
                    📞 ¿Preguntas? Contáctanos:<br>
                    WhatsApp: +502 4004-1546 | Email: soporte@mochipack.com
                </p>
            </div>
        </div>
    </div>
</body>
</html>