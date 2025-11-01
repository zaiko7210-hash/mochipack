<?php
require_once 'config.php';

$error = '';
$exito = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_usuario = $_POST['nombre_usuario'] ?? '';
    $correo = $_POST['correo'] ?? '';
    $nombre_completo = $_POST['nombre_completo'] ?? '';
    $contrasena = $_POST['contrasena'] ?? '';
    $confirmar_contrasena = $_POST['confirmar_contrasena'] ?? '';
    
    if (empty($nombre_usuario) || empty($correo) || empty($contrasena) || empty($nombre_completo)) {
        $error = 'Por favor, completa todos los campos';
    } elseif ($contrasena !== $confirmar_contrasena) {
        $error = 'Las contraseñas no coinciden';
    } elseif (strlen($contrasena) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } else {
        $pdo = obtenerConexionBD();
        
        // Verificar si el usuario ya existe
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE nombre_usuario = ? OR correo = ?");
        $stmt->execute([$nombre_usuario, $correo]);
        
        if ($stmt->fetch()) {
            $error = 'El usuario o correo ya está registrado';
        } else {
            // Crear nuevo usuario
            $contrasena_hash = password_hash($contrasena, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre_usuario, correo, nombre_completo, contrasena) VALUES (?, ?, ?, ?)");
            
            if ($stmt->execute([$nombre_usuario, $correo, $nombre_completo, $contrasena_hash])) {
                $exito = 'Cuenta creada exitosamente. Redirigiendo...';
                header('Refresh: 2; URL=login.php');
            } else {
                $error = 'Error al crear la cuenta';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - MochiPack</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>
    <div class="contenedor-auth">
        <div class="caja-auth">
            <div class="logo-auth"> MochiPack</div>
            <h2>Crear Cuenta</h2>
            
            <?php if ($error): ?>
                <div class="mensaje-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($exito): ?>
                <div class="mensaje-exito"><?php echo htmlspecialchars($exito); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="grupo-formulario">
                    <label>Nombre Completo</label>
                    <input type="text" name="nombre_completo"   required>
                </div>
                
                <div class="grupo-formulario">
                    <label>Usuario</label>
                    <input type="text" name="nombre_usuario" required>
                </div>
                
                <div class="grupo-formulario">
                    <label>Correo Electrónico</label>
                    <input type="email" name="correo" required>
                </div>
                
                <div class="grupo-formulario">
                    <label>Contraseña</label>
                    <input type="password" name="contrasena" required>
                </div>
                
                <div class="grupo-formulario">
                    <label>Confirmar Contraseña</label>
                    <input type="password" name="confirmar_contrasena" required>
                </div>
                
                <button type="submit" class="boton-auth">Registrarse</button>
            </form>
            
            <p class="enlace-auth">
                ¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a>
            </p>
            <div class="volver-inicio">
                <a href="inicio.php">← Volver al inicio</a>
            </div>
        </div>
    </div>
</body>
</html>