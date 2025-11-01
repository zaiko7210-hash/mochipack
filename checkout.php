<?php
require_once 'config.php';

// Verificar que esté logueado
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

// Obtener el carrito de la sesión (si existe)
$carrito = isset($_SESSION['carrito_temporal']) ? json_decode($_SESSION['carrito_temporal'], true) : [];
$total = isset($_SESSION['total_temporal']) ? $_SESSION['total_temporal'] : 0;

// Si no hay productos en el carrito, redirigir a la tienda
if (empty($carrito)) {
    header('Location: tienda.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Compra - MochiPack</title>
    <link rel="stylesheet" href="checkout.css">
    
</head>
<body>
    <header>
        <div class="contenido-encabezado">
            <div class="logo">   MochiPack</div>
            <div class="derecha-encabezado">
                <span class="bienvenida-usuario">¡Hola, <?php echo htmlspecialchars($usuario['nombre_completo']); ?>!</span>
                <a href="tienda.php" class="boton-cancelar">Cancelar Pedido</a>
                <a href="cerrar_sesion.php" class="boton-salir">Cerrar Sesión</a>
            </div>
        </div>
    </header>

    <div class="hero" style="padding: 40px 20px;">
        <h1>🛒 Finalizar Compra</h1>
        <p>Completa tus datos para recibir tu pedido</p>
    </div>

    <div class="contenedor-checkout">
        <!-- Formulario de datos -->
        <div class="seccion-checkout">
            <h2> Datos de Envío</h2>
            
            <form id="formCheckout" method="POST" action="procesar_orden.php" enctype="multipart/form-data">
                <div class="grupo-form-checkout">
                    <label>Nombre <span class="requerido">*</span></label>
                    <input type="text" name="nombre" id="nombre" required 
                           value="<?php echo htmlspecialchars(explode(' ', $usuario['nombre_completo'])[0] ?? ''); ?>">
                </div>

                <div class="grupo-form-checkout">
                    <label>Apellido <span class="requerido">*</span></label>
                    <input type="text" name="apellido" id="apellido" required
                           value="<?php echo htmlspecialchars(implode(' ', array_slice(explode(' ', $usuario['nombre_completo']), 1)) ?? ''); ?>">
                </div>

                <div class="grupo-form-checkout">
                    <label>Teléfono <span class="requerido">*</span></label>
                    <input type="tel" name="telefono" id="telefono" required 
                           pattern="[0-9]{4}-[0-9]{4}" placeholder="1234-5678">
                </div>

                <div class="grupo-form-checkout">
                    <label>Dirección Completa <span class="requerido">*</span></label>
                    <textarea name="direccion" id="direccion" required 
                              placeholder="Ciudad, Zona, Avenida, Nomenclatura"></textarea>
                </div>

                <div class="grupo-form-checkout">
                    <label>Notas adicionales (Opcional)</label>
                    <textarea name="notas" id="notas" placeholder="Ej: Dejar en recepción, llamar antes de llegar, etc."></textarea>
                </div>

                <h2 style="margin-top: 30px;"> Método de Pago</h2>
                
                <div class="metodo-pago-selector">
                    <div class="opcion-pago" onclick="seleccionarMetodoPago('contraentrega')">
                        <input type="radio" name="metodo_pago" id="pago_contraentrega" value="contraentrega" checked>
                        <label for="pago_contraentrega">
                            <div class="icono">💵</div>
                            <div>Pago contra entrega</div>
                        </label>
                    </div>
                    
                    <div class="opcion-pago" onclick="seleccionarMetodoPago('transferencia')">
                        <input type="radio" name="metodo_pago" id="pago_transferencia" value="transferencia">
                        <label for="pago_transferencia">
                            <div class="icono">🏦</div>
                            <div>Depósito/Transferencia</div>
                        </label>
                    </div>
                </div>

                <!-- Detalles de transferencia (oculto por defecto) -->
                <div id="detallesTransferencia" class="detalles-transferencia">
                    <h3> Datos para Transferencia o Depósito</h3>
                    
                    <div class="info-cuenta">
                        <p>
                            <strong>Banco:</strong> 
                            <span>Banco Industrial</span>
                        </p>
                        <p>
                            <strong>Tipo de cuenta:</strong> 
                            <span>Monetaria</span>
                        </p>
                        <p>
                            <strong>Número de cuenta:</strong> 
                            <span id="numCuenta">123-456789-0</span>
                            <button type="button" class="boton-copiar" onclick="copiarTexto('123-456789-0', this)">Copiar</button>
                        </p>
                        <p>
                            <strong>Nombre:</strong> 
                            <span>MochiPack Guatemala S.A.</span>
                        </p>
                    </div>

                    <div class="alerta-info">
                        ℹ️ <strong>Importante:</strong> Realiza la transferencia por el monto total de <strong>Q<?php echo number_format($total, 2); ?></strong> y sube tu comprobante de pago a continuación.
                    </div>

                    <div class="grupo-form-checkout" style="margin-top: 20px;">
                        <label>Comprobante de Pago <span class="requerido">*</span></label>
                        <div class="zona-comprobante">
                            <p style="margin-bottom: 10px; color: #666;"📎 Sube tu comprobante (JPG, PNG o PDF)</p>
                            <input type="file" name="comprobante" id="comprobante" 
                                   accept="image/jpeg,image/png,application/pdf">
                            <div id="previewComprobante" class="preview-comprobante"></div>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="carrito" id="carritoData">
                <input type="hidden" name="total" id="totalData">

                <button type="submit" class="boton-finalizar-grande">
                     Confirmar y Realizar Pedido
                </button>

                <a href="tienda.php" class="boton-volver">← Volver a la tienda</a>
            </form>

            <div class="icono-seguro">
                <span style="font-size: 40px;">🔒</span>
                <p>✓ Transacción segura y protegida</p>
            </div>
        </div>

        <!-- Resumen de la compra -->
        <div class="seccion-checkout">
            <h2> Resumen del Pedido</h2>
            
            <div class="resumen-compra">
                <h3>Productos (<?php 
                    $cantidadTotal = array_sum(array_column($carrito, 'cantidad'));
                    echo $cantidadTotal;
                ?>)</h3>
                <?php foreach ($carrito as $item): ?>
                    <?php 
                        $cantidad = isset($item['cantidad']) ? $item['cantidad'] : 1;
                        $subtotal = $item['precio'] * $cantidad;
                    ?>
                    <div class="item-resumen">
                        <span class="nombre">
                            <?php echo htmlspecialchars($item['nombre']); ?>
                            <?php if ($cantidad > 1): ?>
                                <span style="color: #666; font-size: 12px;"> (x<?php echo $cantidad; ?>)</span>
                            <?php endif; ?>
                        </span>
                        <span class="precio">Q<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Desglose de totales -->
            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 15px;">
                <div style="display: flex; justify-content: space-between; padding: 8px 0; color: #666; font-size: 14px;">
                    <span>Subtotal (sin IVA):</span>
                    <span style="font-weight: 600;">Q<?php 
                        $subtotal = $total / 1.12;
                        echo number_format($subtotal, 2); 
                    ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 8px 0; color: #666; font-size: 14px; border-bottom: 1px solid #ddd;">
                    <span>IVA (12%):</span>
                    <span style="font-weight: 600;">Q<?php 
                        $iva = $total - $subtotal;
                        echo number_format($iva, 2); 
                    ?></span>
                </div>
            </div>

            <div class="total-final">
                <span>TOTAL A PAGAR:</span>
                <span>Q<?php echo number_format($total, 2); ?></span>
            </div>

            <div style="margin-top: 25px; padding: 20px; background: #fff3cd; border-radius: 8px; border-left: 4px solid #ffc107;">
                <p style="color: #856404; font-weight: 600; margin-bottom: 10px;"> Información de Entrega</p>
                <ul style="color: #856404; font-size: 14px; line-height: 1.8; padding-left: 20px;">
                    <li>Tiempo de entrega: 3-5 días hábiles</li>
                    <li>Envío a toda Guatemala</li>
                    <li>Pago contra entrega disponible</li>
                    <li>Recibirás un mensaje de confirmación</li>
                </ul>
            </div>

            <div style="margin-top: 20px; padding: 15px; background: #e3f2fd; border-radius: 8px;">
                <p style="color: #1976d2; font-weight: 600; margin-bottom: 8px;"> ¿Necesitas ayuda?</p>
                <p style="color: #1976d2; font-size: 14px;">
                    WhatsApp: +502 4004-1546<br>
                    Email: soporte@mochipack.com
                </p>
            </div>
        </div>
    </div>

    <script>
        // Pasar datos del carrito al formulario
        const carrito = <?php echo json_encode($carrito); ?>;
        const total = <?php echo $total; ?>;

        document.getElementById('carritoData').value = JSON.stringify(carrito);
        document.getElementById('totalData').value = total;

        // Seleccionar método de pago
        function seleccionarMetodoPago(metodo) {
            // Remover clase seleccionado de todas las opciones
            document.querySelectorAll('.opcion-pago').forEach(op => {
                op.classList.remove('seleccionado');
            });
            
            // Seleccionar el radio correspondiente
            if (metodo === 'contraentrega') {
                document.getElementById('pago_contraentrega').checked = true;
                document.getElementById('detallesTransferencia').classList.remove('activo');
                document.getElementById('comprobante').removeAttribute('required');
            } else {
                document.getElementById('pago_transferencia').checked = true;
                document.getElementById('detallesTransferencia').classList.add('activo');
                document.getElementById('comprobante').setAttribute('required', 'required');
            }
            
            // Agregar clase seleccionado a la opción clickeada
            event.currentTarget.classList.add('seleccionado');
        }

        // Copiar número de cuenta
        function copiarTexto(texto, boton) {
            navigator.clipboard.writeText(texto).then(() => {
                const textoOriginal = boton.textContent;
                boton.textContent = '✓ Copiado';
                boton.style.background = '#2ecc71';
                
                setTimeout(() => {
                    boton.textContent = textoOriginal;
                    boton.style.background = '#004aad';
                }, 2000);
            });
        }

        // Preview del comprobante
        document.getElementById('comprobante').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('previewComprobante');
            
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    if (file.type === 'application/pdf') {
                        preview.innerHTML = '<p style="color: #2ecc71; font-weight: 600;">✓ PDF cargado: ' + file.name + '</p>';
                    } else {
                        preview.innerHTML = '<img src="' + e.target.result + '" alt="Comprobante">';
                    }
                }
                
                reader.readAsDataURL(file);
            }
        });

        // Validación del formulario
        document.getElementById('formCheckout').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const nombre = document.getElementById('nombre').value.trim();
            const apellido = document.getElementById('apellido').value.trim();
            const telefono = document.getElementById('telefono').value.trim();
            const direccion = document.getElementById('direccion').value.trim();
            const metodoPago = document.querySelector('input[name="metodo_pago"]:checked').value;
            const comprobante = document.getElementById('comprobante').files[0];

            if (!nombre || !apellido || !telefono || !direccion) {
                alert('Por favor completa todos los campos requeridos');
                return;
            }

            // Validar comprobante si es transferencia
            if (metodoPago === 'transferencia' && !comprobante) {
                alert('Por favor sube tu comprobante de pago para continuar');
                return;
            }

            // Confirmar orden
            const mensajeConfirmacion = metodoPago === 'transferencia' 
                ? '¿Confirmar pedido con pago por transferencia por Q' + total.toFixed(2) + '?\n\n' +
                  'Desglose:\n' +
                  'Subtotal (sin IVA): Q' + (total / 1.12).toFixed(2) + '\n' +
                  'IVA (12%): Q' + (total - (total / 1.12)).toFixed(2) + '\n' +
                  'Total: Q' + total.toFixed(2)
                : '¿Confirmar pedido con pago contra entrega por Q' + total.toFixed(2) + '?\n\n' +
                  'Desglose:\n' +
                  'Subtotal (sin IVA): Q' + (total / 1.12).toFixed(2) + '\n' +
                  'IVA (12%): Q' + (total - (total / 1.12)).toFixed(2) + '\n' +
                  'Total: Q' + total.toFixed(2);
                
            if (confirm(mensajeConfirmacion)) {
                this.submit();
            }
        });

        // Formatear teléfono automáticamente
        document.getElementById('telefono').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 4) {
                value = value.slice(0, 4) + '-' + value.slice(4, 8);
            }
            e.target.value = value;
        });

        // Inicializar primera opción como seleccionada
        document.querySelector('.opcion-pago').classList.add('seleccionado');
    </script>
</body>
</html>