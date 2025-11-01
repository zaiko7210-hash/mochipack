create database if not exists tienda_mochilas;
use tienda_mochilas;

create table if not exists usuarios (
    id int auto_increment primary key,
    nombre_usuario varchar(50) unique not null,
    correo varchar(100) unique not null,
    contrasena varchar(255) not null,
    nombre_completo varchar(100),
    fecha_creacion timestamp default current_timestamp,
    es_admin TINYINT(1) DEFAULT 0
);

create table if not exists productos (
    id int auto_increment primary key,
    nombre varchar(255) not null,
    descripcion text,
    precio decimal(10, 2) not null,
    icono varchar(100),
    stock int default 0,
    fecha_creacion timestamp default current_timestamp,
    categoria varchar(255) default 'Mochilas'
);

insert into productos (nombre, descripcion, precio, icono, stock, categoria) values
('Mochila aventurera', 'perfecta para tus viajes y excursiones', 45.99, 'imagenes/maleta-roja.jpeg', 50, 'Mochilas'),
('Mochila urbana', 'Diseño moderno para el día a día', 39.99, 'imagenes/maleta-cater.jpeg', 75,'Mochilas'),
('mochila deportiva', 'Ideal para el gimnasio y deportes', 42.99, 'imagenes/maleta-azul.jpeg', 60,'Mochilas'),
('Mochila escolar', 'Espaciosa y cómoda para estudiantes', 35.99, 'imagenes/maleta-gris.jpeg', 100,'Mochilas'),
('Mochila premium', 'Materiales de lujo y diseño exclusivo', 89.99, 'imagenes/maleta-truper.jpeg', 25,'Mochilas'),
('Mochila compacta', 'Ligera y práctica para uso diario', 29.99, 'imagenes/maleta-under.jpeg', 80,'Mochilas'),

('Cartuchera Escolar Grande', 'Cartuchera con 3 compartimentos', 15.99, 'imagenes/cartuchera-grande.jpeg', 80, 'Cartucheras'),
('Cartuchera de Tela', 'Diseño colorido y resistente', 12.99, 'imagenes/cartuchera-tela.jpeg', 100, 'Cartucheras'),
('Estuche con Cierre', 'Ideal para lapiceros y marcadores', 9.99, 'imagenes/cartuchera-infantil.jpeg', 120, 'Cartucheras'),
('Cartuchera Premium', 'Material de alta calidad', 19.99, 'imagenes/cartuchera-premium.jpeg', 50, 'Cartucheras'),

('Gabacha Térmica', 'Mantiene los alimentos frescos', 25.99, 'imagenes/gabacha-verde.jpeg', 60, 'Loncheras'),
('Lonchera Infantil', 'Diseño con personajes divertidos', 18.99, 'imagenes/gabacha-café.jpeg', 75, 'Loncheras'),
('Lonchera Compacta', 'Perfecta para snacks', 14.99, 'imagenes/gabacha-gris.jpeg', 90, 'Loncheras'),

('Bolsa con cierre', 'Para mayor seguridad', 3.99, 'imagenes/bolsa-azul.jpeg', 150, 'Accesorios'),
('Bolsa de compras', 'Seguridad adicional', 8.99, 'imagenes/bolsa-compras.jpeg', 100, 'Accesorios'),
('Mochila pequeña', 'Protección contra lluvia', 12.99, 'imagenes/mochila-pequeña.jpeg', 70, 'Accesorios'); select * from productos; 

create table if not exists ordenes (
    id int auto_increment primary key,
    id_orden varchar(50) unique not null,
    id_usuario int not null,
    total decimal(10, 2) not null,
    estado VARCHAR(30) DEFAULT 'pendiente',
    fecha_creacion timestamp default current_timestamp,
    foreign key (id_usuario) references usuarios(id),
    nombre_cliente VARCHAR(100) AFTER id_usuario,
	apellido_cliente VARCHAR(100) AFTER nombre_cliente,
	telefono VARCHAR(20) AFTER apellido_cliente,
	direccion TEXT AFTER telefono,
	notas TEXT AFTER direccion,
    metodo_pago VARCHAR(20) DEFAULT 'contraentrega' AFTER total,
	comprobante_pago VARCHAR(255) NULL AFTER metodo_pago
);

create table if not exists items_orden (
    id int auto_increment primary key,
    id_orden varchar(50) not null,
    id_producto int not null,
    nombre_producto varchar(255) not null,
    cantidad int not null,
    precio decimal(10, 2) not null,
    foreign key (id_orden) references ordenes(id_orden),
    foreign key (id_producto) references productos(id)
);

create table if not exists categorias (
    id int auto_increment primary key,
    nombre varchar(50) unique not null,
    descripcion text,
    icono varchar(10),
    orden int default 0
);

insert into categorias (nombre, descripcion, icono, orden) values
('Maletas', 'Mochilas de diferentes tipos y tamaños', '', 1),
('Cartucheras', 'Cartucheras y estuches escolares', '', 2),
('Gabachas', 'Loncheras térmicas y porta alimentos', '', 3),
('Accesorios', 'Accesorios y complementos', '', 4); select * from categorias;

UPDATE categorias SET nombre = 'Gabachas' WHERE id = 3;
UPDATE productos SET icono = 'imagenes/cartuchera-tela.jpeg' WHERE id = 56;
UPDATE productos SET icono = 'imagenes/cartuchera-infantil.jpeg' WHERE id = 57;
UPDATE productos SET icono = 'imagenes/cartuchera-premium.jpeg' WHERE id = 58;
UPDATE productos SET icono = 'imagenes/maleta-truper.jpeg' WHERE id = 5;
UPDATE productos SET icono = 'imagenes/maleta-under.jpeg' WHERE id = 6;

-- Para hacer administrador a un usuario existente, ejecuta:
-- UPDATE usuarios SET es_admin = 1 WHERE nombre_usuario = 'tu_usuario';
-- Verificar los productos por categoría
SELECT categoria, COUNT(*) as total_productos 
FROM productos 
GROUP BY categoria 
ORDER BY categoria;

INSERT INTO usuarios (nombre_usuario, correo, contrasena, nombre_completo, es_admin) VALUES
('admin', 'adin@mochipack.com', 'admin123', 'Administrador', 1);
select * from usuarios