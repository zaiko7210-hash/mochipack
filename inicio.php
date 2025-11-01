<?php
// Si ya está logueado, redirigir a la tienda
session_start();
if (isset($_SESSION['id_usuario'])) {
    if (isset($_SESSION['es_admin']) && $_SESSION['es_admin']) {
        header('Location: admin/panel.php');
    } else {
        header('Location: tienda.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MochiPack - Bienvenido</title>
    <link rel="stylesheet" href="inicio.css">
</head>

<body class="pagina-inicio">
    <!-- Barra de Navegación -->
    <nav class="barra-navegacion">
        <div class="nav-contenido">
            <div class="logo-grande">🎒 MochiPack</div>
            <div class="botones-nav">
                <a href="login.php" class="btn-nav btn-usuario">Iniciar Sesión</a>
                <a href="registro.php" class="btn-nav btn-admin">Registrarse</a>
            </div>
        </div>
    </nav>

    <!-- Sección Hero -->
    <section class="seccion-hero">
        <div class="icono-hero">🎒</div>
        <h1>Bienvenido a MochiPack</h1>
        <p class="subtitulo">Tu tienda online de mochilas de alta calidad</p>
    </section>

    <!-- Contenedor Principal -->
    <div class="contenedor-principal">
        <!-- Descripción del Negocio -->
        <div class="seccion-descripcion">
            <h2>¿Quiénes Somos?</h2>
            <p>
                MochiPack es tu destino número uno para encontrar la mochila perfecta. 
                Ofrecemos una amplia selección de mochilas de alta calidad para estudiantes, 
                viajeros, deportistas y profesionales. Nuestro compromiso es brindarte productos 
                duraderos, funcionales y con estilo.
            </p>
            <p>
                Con años de experiencia en el mercado, hemos ayudado a miles de clientes a 
                encontrar la mochila ideal para sus necesidades. Compra con confianza, seguridad 
                y la mejor atención al cliente.
            </p>

            <!-- Características -->
            <div class="caracteristicas">
                <div class="caracteristica">
                    <div class="caracteristica-icono">✅</div>
                    <h3>Calidad Garantizada</h3>
                    <p>Productos de alta durabilidad y materiales premium</p>
                </div>
                <div class="caracteristica">
                    <div class="caracteristica-icono">🚚</div>
                    <h3>Envío Rápido</h3>
                    <p>Entrega a domicilio en tiempo récord</p>
                </div>
                <div class="caracteristica">
                    <div class="caracteristica-icono">💳</div>
                    <h3>Pago Seguro</h3>
                    <p>Transacciones protegidas y confiables</p>
                </div>
                <div class="caracteristica">
                    <div class="caracteristica-icono">💬</div>
                    <h3>Soporte 24/7</h3>
                    <p>Atención al cliente siempre disponible</p>
                </div>
            </div>
        </div>

        <!-- Sección de Accesos -->
        <div class="seccion-accesos">
            <!-- Tarjeta Usuario -->
            <div class="tarjeta-acceso usuario">
                <div class="icono-acceso">👤</div>
                <h3>Acceso Usuario</h3>
                <p>
                    ¿Eres cliente? Ingresa aquí para navegar por nuestro catálogo, 
                    comprar productos, gestionar tus pedidos y acceder a ofertas exclusivas.
                </p>
                <ul style="text-align: left; color: #666; margin: 20px 0; padding-left: 40px;">
                    <li>Explora nuestro catálogo completo</li>
                    <li>Compra de forma rápida y segura</li>
                    <li>Historial de tus pedidos</li>
                    <li>Seguimiento de entregas</li>
                </ul>
                <a href="login.php" class="btn-acceso usuario">Ingresar como Usuario</a>
            </div>

            <!-- Tarjeta Administrador -->
            <div class="tarjeta-acceso admin">
                <div class="icono-acceso">🔐</div>
                <h3>Acceso Administrador</h3>
                <p>
                    ¿Eres administrador? Accede al panel de control para gestionar 
                    productos, órdenes, usuarios y todas las funciones del sistema.
                </p>
                <ul style="text-align: left; color: #666; margin: 20px 0; padding-left: 40px;">
                    <li>Gestionar productos e inventario</li>
                    <li>Ver y procesar órdenes</li>
                    <li>Administrar usuarios</li>
                    <li>Reportes y estadísticas</li>
                </ul>
                <a href="admin_login.php" class="btn-acceso admin">Ingresar como Admin</a>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2024 MochiPack. Todos los derechos reservados.</p>
        <p>Contacto: info@mochipack.com | Tel: +502 1234-5678</p>
    </footer>
</body>
</html>