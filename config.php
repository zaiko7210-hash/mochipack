<?php
// Configuración de base de datos
define('BD_HOST', 'localhost');
define('BD_NOMBRE', 'tienda_mochilas');
define('BD_USUARIO', 'root');
define('BD_CONTRASENA', '');

// Conexión a la base de datos
function obtenerConexionBD() {
    try {
        $pdo = new PDO(
            "mysql:host=" . BD_HOST . ";dbname=" . BD_NOMBRE . ";charset=utf8mb4",
            BD_USUARIO,
            BD_CONTRASENA,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        die("Error de conexión: " . $e->getMessage());
    }
}

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar si el usuario está logueado
function estaSesionIniciada() {
    return isset($_SESSION['id_usuario']);
}

// Obtener información del usuario actual
function obtenerUsuarioActual() {
    if (!estaSesionIniciada()) {
        return null;
    }
    
    $pdo = obtenerConexionBD();
    // CORREGIDO: usar nombre_usuario y nombre_completo (con guiones bajos)
    $stmt = $pdo->prepare("SELECT id, nombre_usuario, correo, nombre_completo FROM usuarios WHERE id = ?");
    $stmt->execute([$_SESSION['id_usuario']]);
    return $stmt->fetch();
}
?>