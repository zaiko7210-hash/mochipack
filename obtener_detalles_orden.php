<?php
require_once 'config.php';
header('Content-Type: application/json');

if (!estaSesionIniciada()) {
    echo json_encode(['exito' => false, 'mensaje' => 'No autorizado']);
    exit;
}

$id_orden = $_GET['id_orden'] ?? '';

if (empty($id_orden)) {
    echo json_encode(['exito' => false, 'mensaje' => 'ID de orden no proporcionado']);
    exit;
}

$pdo = obtenerConexionBD();

// Verificar que la orden pertenece al usuario
$stmt = $pdo->prepare("SELECT * FROM ordenes WHERE id_orden = ? AND id_usuario = ?");
$stmt->execute([$id_orden, $_SESSION['id_usuario']]);
$orden = $stmt->fetch();

if (!$orden) {
    echo json_encode(['exito' => false, 'mensaje' => 'Orden no encontrada']);
    exit;
}

// Obtener items de la orden
$stmt = $pdo->prepare("SELECT * FROM items_orden WHERE id_orden = ?");
$stmt->execute([$id_orden]);
$items = $stmt->fetchAll();

echo json_encode([
    'exito' => true,
    'orden' => $orden,
    'items' => $items
]);
?>