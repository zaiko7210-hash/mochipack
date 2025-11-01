<?php
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_usuario = $_POST['nombre_usuario'] ?? '';
    $contrasena = $_POST['contrasena'] ?? '';
    
    if (empty($nombre_usuario) || empty($contrasena)) {
        $error = 'Por favor, completa todos los campos';
    } else {
        $pdo = obtenerConexionBD();
        $stmt = $pdo->prepare("SELECT id, nombre_usuario, contrasena, nombre_completo, es_admin FROM usuarios WHERE nombre_usuario = ? OR correo = ?");
        $stmt->execute([$nombre_usuario, $nombre_usuario]);
        $usuario = $stmt->fetch();
        
        if ($usuario && password_verify($contrasena, $usuario['contrasena'])) {
            $_SESSION['id_usuario'] = $usuario['id'];
            $_SESSION['nombre_usuario'] = $usuario['nombre_usuario'];
            $_SESSION['nombre_completo'] = $usuario['nombre_completo'];
            $_SESSION['es_admin'] = isset($usuario['es_admin']) ? $usuario['es_admin'] : 0;
            
            // Redirigir según el tipo de usuario
            if ($_SESSION['es_admin'] == 1) {
                header('Location: admin/panel.php');
            } else {
                header('Location: tienda.php');
            }
            exit;
        } else {
            $error = 'Usuario o contraseña incorrectos';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - MochiPack</title>
    <link rel="stylesheet" href="login.css">
    
</head>
<body>
    <div class="contenedor-auth">
        <div class="caja-auth">
            <div class="logo-auth">🎒 MochiPack</div>
            <h2>Iniciar Sesión</h2>
            
            <?php if ($error): ?>
                <div class="mensaje-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="grupo-formulario">
                    <label>Usuario o Correo</label>
                    <input type="text" name="nombre_usuario" required autofocus>
                </div>
                
                <div class="grupo-formulario">
                    <label>Contraseña</label>
                    <input type="password" name="contrasena" required>
                </div>
                
                <button type="submit" class="boton-auth">Iniciar Sesión</button>
            </form>
            
            <p class="enlace-auth">
                ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
            </p>
            
            <div class="volver-inicio">
                <a href="inicio.php">← Volver al inicio</a>
            </div>
        </div>
    </div>
</body>
</html>