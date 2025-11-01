<?php
require_once 'config.php';
header('Content-Type: application/json');

if (!estaSesionIniciada()) {
    echo json_encode(['exito' => false, 'mensaje' => 'No autorizado']);
    exit;
}

$datos = json_decode(file_get_contents('php://input'), true);

if (isset($datos['carrito']) && isset($datos['total'])) {
    // Guardar en la sesión
    $_SESSION['carrito_temporal'] = json_encode($datos['carrito']);
    $_SESSION['total_temporal'] = $datos['total'];
    
    echo json_encode(['exito' => true]);
} else {
    echo json_encode(['exito' => false, 'mensaje' => 'Datos incompletos']);
}
?>