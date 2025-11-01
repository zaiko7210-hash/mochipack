<?php
require_once 'config.php';

if (!estaSesionIniciada()) {
    header('Location: login.php');
    exit;
}

// Recibir datos del formulario POST
$nombre = $_POST['nombre'] ?? '';
$apellido = $_POST['apellido'] ?? '';
$telefono = $_POST['telefono'] ?? '';
$direccion = $_POST['direccion'] ?? '';
$notas = $_POST['notas'] ?? '';
$metodo_pago = $_POST['metodo_pago'] ?? 'contraentrega';
$carrito = json_decode($_POST['carrito'] ?? '[]', true);
$total = $_POST['total'] ?? 0;

// Validar datos básicos
if (empty($nombre) || empty($apellido) || empty($telefono) || empty($direccion) || empty($carrito)) {
    $_SESSION['mensaje_error'] = 'Por favor completa todos los campos requeridos';
    header('Location: checkout.php');
    exit;
}

// Validar comprobante si el método es transferencia
$ruta_comprobante = null;
if ($metodo_pago === 'transferencia') {
    if (!isset($_FILES['comprobante']) || $_FILES['comprobante']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['mensaje_error'] = 'Por favor sube el comprobante de pago';
        header('Location: checkout.php');
        exit;
    }
    
    // Validar tipo de archivo
    $archivo = $_FILES['comprobante'];
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $tipos_permitidos = ['jpg', 'jpeg', 'png', 'pdf'];
    
    if (!in_array($extension, $tipos_permitidos)) {
        $_SESSION['mensaje_error'] = 'Formato de comprobante no válido. Solo se permiten JPG, PNG o PDF';
        header('Location: checkout.php');
        exit;
    }
    
    // Validar tamaño (máximo 5MB)
    if ($archivo['size'] > 5 * 1024 * 1024) {
        $_SESSION['mensaje_error'] = 'El comprobante es demasiado grande. Máximo 5MB';
        header('Location: checkout.php');
        exit;
    }
}

$pdo = obtenerConexionBD();

try {
    $pdo->beginTransaction();
    
    // Generar ID de orden
    $id_orden = 'ORD-' . time() . '-' . rand(1000, 9999);
    
    // Procesar comprobante si existe
    if ($metodo_pago === 'transferencia' && isset($_FILES['comprobante'])) {
        // Crear directorio de comprobantes si no existe
        $directorio_comprobantes = 'uploads/comprobantes';
        if (!file_exists($directorio_comprobantes)) {
            mkdir($directorio_comprobantes, 0755, true);
        }
        
        // Generar nombre único para el archivo
        $archivo = $_FILES['comprobante'];
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $nombre_archivo = $id_orden . '_' . time() . '.' . $extension;
        $ruta_destino = $directorio_comprobantes . '/' . $nombre_archivo;
        
        // Mover archivo
        if (move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
            $ruta_comprobante = $ruta_destino;
        } else {
            throw new Exception('Error al guardar el comprobante');
        }
    }
    
    // Determinar estado inicial según método de pago
    $estado_inicial = ($metodo_pago === 'transferencia') ? 'pendiente_verificacion' : 'pendiente';
    
    // Crear orden con datos de envío y pago
    $stmt = $pdo->prepare("
        INSERT INTO ordenes 
        (id_orden, id_usuario, nombre_cliente, apellido_cliente, telefono, direccion, notas, total, metodo_pago, comprobante_pago, estado) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $id_orden, 
        $_SESSION['id_usuario'], 
        $nombre, 
        $apellido, 
        $telefono, 
        $direccion, 
        $notas, 
        $total,
        $metodo_pago,
        $ruta_comprobante,
        $estado_inicial
    ]);
    
    // Insertar items de la orden
    $stmt = $pdo->prepare("
        INSERT INTO items_orden 
        (id_orden, id_producto, nombre_producto, cantidad, precio) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    foreach ($carrito as $item) {
        $cantidad = isset($item['cantidad']) ? (int)$item['cantidad'] : 1;
        
        $stmt->execute([
            $id_orden,
            $item['id'],
            $item['nombre'],
            $cantidad,
            $item['precio']
        ]);
        
        // Actualizar stock (restar la cantidad comprada)
        $stmtActualizar = $pdo->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
        $stmtActualizar->execute([$cantidad, $item['id']]);
    }
    
    $pdo->commit();
    
    // Limpiar carrito temporal
    unset($_SESSION['carrito_temporal']);
    unset($_SESSION['total_temporal']);
    
    // Mensaje personalizado según método de pago
    if ($metodo_pago === 'transferencia') {
        $_SESSION['mensaje_exito'] = "¡Pedido realizado exitosamente! Tu orden está pendiente de verificación de pago. Número de orden: $id_orden";
    } else {
        $_SESSION['mensaje_exito'] = "¡Pedido realizado exitosamente! Pagarás contra entrega. Número de orden: $id_orden";
    }
    
    $_SESSION['id_orden_reciente'] = $id_orden;
    $_SESSION['metodo_pago_orden'] = $metodo_pago;
    $_SESSION['total_orden'] = $total;
    
    // Redirigir a página de confirmación
    header('Location: confirmacion_orden.php');
    exit;
    
} catch (Exception $e) {
    $pdo->rollBack();
    
    // Eliminar comprobante si se subió pero falló la transacción
    if (isset($ruta_comprobante) && file_exists($ruta_comprobante)) {
        unlink($ruta_comprobante);
    }
    
    $_SESSION['mensaje_error'] = 'Error al procesar la orden: ' . $e->getMessage();
    header('Location: checkout.php');
    exit;
}
?>