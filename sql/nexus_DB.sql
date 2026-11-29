-- NEXUS: base de datos reconstruida (11 tablas, 7 vistas y datos de prueba)
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS nexus_DB;
CREATE DATABASE nexus_DB CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE nexus_DB;

--  TABLAS
CREATE TABLE Usuario (
  id_usuario INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL,
  apellido_p VARCHAR(50) NOT NULL,
  apellido_m VARCHAR(50),
  correo VARCHAR(100) NOT NULL UNIQUE
);
CREATE TABLE Cuenta (
  id_cuenta INT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(100) NOT NULL UNIQUE,
  contrasena VARCHAR(100) NOT NULL,
  rol VARCHAR(20) NOT NULL,
  id_usuario INT,
  FOREIGN KEY (id_usuario) REFERENCES Usuario(id_usuario) ON DELETE CASCADE
);
CREATE TABLE Producto (
  id_producto INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  descripcion VARCHAR(200),
  categoria VARCHAR(40) NOT NULL,
  precio DECIMAL(10,2) NOT NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'Activo',
  imagen VARCHAR(100)
);
CREATE TABLE Inventario (
  id_inventario INT AUTO_INCREMENT PRIMARY KEY,
  id_producto INT NOT NULL,
  cantidad INT NOT NULL,
  ubicacion VARCHAR(60) NOT NULL,
  fecha_actualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_producto) REFERENCES Producto(id_producto)
);
CREATE TABLE Venta (
  id_venta INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  fecha_venta DATE NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  metodo_pago VARCHAR(30) NOT NULL,
  estado VARCHAR(20) NOT NULL,
  FOREIGN KEY (id_usuario) REFERENCES Usuario(id_usuario)
);
CREATE TABLE Detalle_Venta (
  id_detalle INT AUTO_INCREMENT PRIMARY KEY,
  id_venta INT NOT NULL,
  id_producto INT NOT NULL,
  cantidad INT NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (id_venta) REFERENCES Venta(id_venta),
  FOREIGN KEY (id_producto) REFERENCES Producto(id_producto)
);
CREATE TABLE Contacto (
  id_contacto INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  telefono VARCHAR(20) NOT NULL,
  parentesco VARCHAR(30),
  FOREIGN KEY (id_usuario) REFERENCES Usuario(id_usuario)
);
CREATE TABLE Dispositivo (
  id_dispositivo INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  tipo VARCHAR(30) NOT NULL,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  estado VARCHAR(20) NOT NULL DEFAULT 'Activo',
  FOREIGN KEY (id_usuario) REFERENCES Usuario(id_usuario)
);
CREATE TABLE Gateway (
  id_gateway INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL,
  ubicacion VARCHAR(80) NOT NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'Activo'
);
CREATE TABLE Mensaje (
  id_mensaje INT AUTO_INCREMENT PRIMARY KEY,
  id_dispositivo INT NOT NULL,
  contenido VARCHAR(200) NOT NULL,
  tipo VARCHAR(30) NOT NULL,
  prioridad VARCHAR(20) NOT NULL,
  fecha_envio DATETIME NOT NULL,
  FOREIGN KEY (id_dispositivo) REFERENCES Dispositivo(id_dispositivo)
);
CREATE TABLE Ruta_Mensaje (
  id_ruta INT AUTO_INCREMENT PRIMARY KEY,
  id_mensaje INT NOT NULL,
  id_dispositivo INT NOT NULL,
  salto INT NOT NULL,
  FOREIGN KEY (id_mensaje) REFERENCES Mensaje(id_mensaje),
  FOREIGN KEY (id_dispositivo) REFERENCES Dispositivo(id_dispositivo)
);
CREATE TABLE Transmision (
  id_transmision INT AUTO_INCREMENT PRIMARY KEY,
  id_mensaje INT NOT NULL,
  id_gateway INT NOT NULL,
  fecha_transmision DATETIME NOT NULL,
  estado VARCHAR(20) NOT NULL,
  FOREIGN KEY (id_mensaje) REFERENCES Mensaje(id_mensaje),
  FOREIGN KEY (id_gateway) REFERENCES Gateway(id_gateway)
);

--  DATOS
INSERT INTO Usuario (nombre, apellido_p, apellido_m, correo) VALUES
('Ana','López','Ruiz','ana.lopez@mail.com'),
('Luis','Pérez','Soto','luis.perez@mail.com'),
('María','García','Díaz','maria.garcia@mail.com'),
('Jorge','Ramírez','Cruz','jorge.ramirez@mail.com'),
('Sofía','Torres','Vega','sofia.torres@mail.com'),
('Carlos','Mendoza','León','carlos.mendoza@mail.com'),
('Elena','Castro','Ríos','elena.castro@mail.com'),
('Pedro','Navarro','Gil','pedro.navarro@mail.com'),
('Laura','Ortiz','Peña','laura.ortiz@mail.com'),
('Diego','Flores','Mora','diego.flores@mail.com'),
('Paola','Reyes','Luna','paola.reyes@mail.com'),
('Raúl','Herrera','Salas','raul.herrera@mail.com');
-- Cuentas de acceso (contraseñas guardadas con hash). admin: Admin_2026!  clientes: Cliente_2026!
INSERT INTO Cuenta (usuario, contrasena, rol, id_usuario) VALUES ('admin','$2y$10$5ApRREVpdrJoxya487t3p.npTnM2aQZ4IimCKRxIy6MsEJUBlEuLG','administrador',NULL);
INSERT INTO Cuenta (usuario, contrasena, rol, id_usuario) SELECT correo,'$2y$10$jRPXJT2aBWU2WmTUrpVNPOVo1PhY9mLcD0iri3hJP5u6NTr2VxdZ2','cliente',id_usuario FROM Usuario;
INSERT INTO Producto (nombre, descripcion, categoria, precio, estado, imagen) VALUES
('Gateway NEXUS','Puerta de enlace para la red de emergencia','Gateway',2499.00,'Activo','gateway.svg'),
('Nodo NEXUS','Dispositivo portátil de comunicación','Dispositivo',899.00,'Activo','nodo.svg'),
('Nodo NEXUS Pro','Nodo con mayor alcance y batería','Dispositivo',1399.00,'Activo','nodo_pro.svg'),
('Antena de largo alcance','Antena para ampliar la cobertura','Accesorio',450.00,'Activo','antena.svg'),
('Batería de respaldo','Batería externa de 10000 mAh','Accesorio',350.00,'Activo','bateria.svg'),
('Panel solar','Panel de carga de 20 W','Accesorio',780.00,'Activo','panel_solar.svg'),
('Estuche rígido','Protege el nodo contra golpes y agua','Accesorio',220.00,'Activo','estuche.svg'),
('Botiquín táctico','Botiquín de primeros auxilios','Seguridad',650.00,'Activo','botiquin.jpg'),
('Cable USB-C','Cable de carga de 1 m','Accesorio',90.00,'Activo','cable.svg'),
('Kit de instalación','Soportes y tornillos para gateway','Accesorio',180.00,'Descontinuado','kit.svg');
INSERT INTO Inventario (id_producto, cantidad, ubicacion) VALUES
(1,15,'Almacén Ensenada'),(2,60,'Almacén Ensenada'),(3,25,'Almacén Ensenada'),(4,40,'Almacén Tijuana'),
(5,80,'Almacén Tijuana'),(6,18,'Almacén Ensenada'),(7,100,'Almacén Tijuana'),(8,35,'Almacén Ensenada'),
(9,200,'Almacén Tijuana'),(10,5,'Almacén Ensenada');
INSERT INTO Venta (id_usuario, fecha_venta, total, metodo_pago, estado) VALUES
(1,'2026-09-02',1348.00,'Tarjeta','Pagada'),
(2,'2026-09-05',2499.00,'Transferencia','Pagada'),
(3,'2026-09-12',1399.00,'Tarjeta','Pagada'),
(1,'2026-09-20',450.00,'Efectivo','Pagada'),
(4,'2026-10-01',1550.00,'Tarjeta','Pagada'),
(5,'2026-10-08',870.00,'Efectivo','Pendiente'),
(6,'2026-10-15',2899.00,'Transferencia','Pagada'),
(7,'2026-10-22',790.00,'Tarjeta','Cancelada'),
(3,'2026-11-03',1129.00,'Tarjeta','Pagada'),
(8,'2026-11-10',899.00,'Efectivo','Pagada');
INSERT INTO Detalle_Venta (id_venta, id_producto, cantidad, precio_unitario) VALUES
(1,2,1,899.00),(1,4,1,450.00)
,(2,1,1,2499.00),(3,3,1,1399.00),(4,4,1,450.00),
(5,2,1,899.00),(5,8,1,650.00),(6,5,1,350.00),(6,7,1,220.00),(6,9,3,90.00),
(7,1,1,2499.00),(7,4,1,450.00)
,(8,5,1,350.00),(8,7,2,220.00),(9,2,1,899.00),(9,7,1,220.00),(10,2,1,899.00);
INSERT INTO Contacto (id_usuario, nombre, telefono, parentesco) VALUES
(1,'Rosa Ruiz','646-111-0001','Madre'),(2,'Marta Soto','646-111-0002','Madre'),
(3,'Pablo Díaz','646-111-0003','Hermano'),(4,'Irma Cruz','646-111-0004','Esposa'),
(5,'Hugo Vega','646-111-0005','Padre'),(6,'Nora León','646-111-0006','Hermana'),
(7,'Iván Ríos','646-111-0007','Amigo'),(8,'Alma Gil','646-111-0008','Esposa');
INSERT INTO Dispositivo (id_usuario, tipo, codigo, estado) VALUES
(1,'Nodo','NX-0001','Activo'),(2,'Nodo','NX-0002','Activo'),(3,'Nodo Pro','NX-0003','Activo'),
(4,'Nodo','NX-0004','Activo'),(5,'Nodo','NX-0005','Inactivo'),(6,'Nodo Pro','NX-0006','Activo'),
(7,'Nodo','NX-0007','Activo'),(8,'Nodo','NX-0008','Activo');
INSERT INTO Gateway (nombre, ubicacion, estado) VALUES
('Gateway Centro','Ensenada, Centro','Activo'),('Gateway Norte','Ensenada, Zona Norte','Activo'),
('Gateway Valle','Valle de Guadalupe','Activo'),('Gateway Costa','Playa Hermosa','Inactivo');
INSERT INTO Mensaje (id_dispositivo, contenido, tipo, prioridad, fecha_envio) VALUES
(1,'Necesito ayuda médica en la calle Primera','Emergencia','Alta','2026-10-03 14:20:00'),
(2,'Sismo sentido, estoy a salvo','Aviso','Baja','2026-10-04 09:05:00'),
(3,'Inundación en la colonia, necesito rescate','Emergencia','Alta','2026-10-10 18:40:00'),
(4,'Incendio cerca de mi casa','Emergencia','Alta','2026-10-18 22:15:00'),
(6,'Todo en orden en el refugio','Aviso','Baja','2026-10-25 11:30:00'),
(7,'Camino bloqueado por deslave','Aviso','Media','2026-11-02 07:50:00'),
(8,'Necesito agua y alimentos','Emergencia','Media','2026-11-12 16:10:00');
INSERT INTO Ruta_Mensaje (id_mensaje, id_dispositivo, salto) VALUES
(1,2,1),(1,3,2),(3,4,1),(3,6,2),(4,7,1),(7,6,1),(7,8,2);
INSERT INTO Transmision (id_mensaje, id_gateway, fecha_transmision, estado) VALUES
(1,1,'2026-10-03 14:20:05','Entregado'),(2,1,'2026-10-04 09:05:07','Entregado'),
(3,2,'2026-10-10 18:40:09','Entregado'),(4,2,'2026-10-18 22:15:04','Entregado'),
(5,3,'2026-10-25 11:30:20','Entregado'),(6,3,'2026-11-02 07:50:12','Fallido'),
(7,1,'2026-11-12 16:10:06','Entregado');

--  VISTAS
CREATE VIEW vista_ventas_clientes AS
SELECT v.id_venta, CONCAT(u.nombre,' ',u.apellido_p) AS cliente, v.fecha_venta, v.total, v.metodo_pago, v.estado
FROM Venta v JOIN Usuario u ON u.id_usuario = v.id_usuario;
CREATE VIEW vista_productos_vendidos AS
SELECT p.id_producto, p.nombre, SUM(d.cantidad) AS unidades, SUM(d.cantidad*d.precio_unitario) AS ingresos
FROM Producto p JOIN Detalle_Venta d ON d.id_producto = p.id_producto GROUP BY p.id_producto, p.nombre;
CREATE VIEW vista_inventario AS
SELECT i.id_inventario, p.nombre AS producto, i.cantidad, i.ubicacion, i.fecha_actualizacion
FROM Inventario i JOIN Producto p ON p.id_producto = i.id_producto;
CREATE VIEW vista_clientes_frecuentes AS
SELECT u.id_usuario, CONCAT(u.nombre,' ',u.apellido_p) AS cliente, COUNT(*) AS compras, SUM(v.total) AS gastado
FROM Usuario u JOIN Venta v ON v.id_usuario = u.id_usuario GROUP BY u.id_usuario, u.nombre, u.apellido_p HAVING COUNT(*) > 1;
CREATE VIEW vista_comportamiento_clientes AS
SELECT u.id_usuario, CONCAT(u.nombre,' ',u.apellido_p) AS cliente, COUNT(v.id_venta) AS compras, IFNULL(AVG(v.total),0) AS promedio
FROM Usuario u LEFT JOIN Venta v ON v.id_usuario = u.id_usuario GROUP BY u.id_usuario, u.nombre, u.apellido_p;
CREATE VIEW vista_mensajes_emergencia AS
SELECT m.id_mensaje, d.codigo AS dispositivo, m.contenido, m.prioridad, m.fecha_envio
FROM Mensaje m JOIN Dispositivo d ON d.id_dispositivo = m.id_dispositivo WHERE m.tipo = 'Emergencia';
CREATE VIEW Vista_Gerencial_NEXUS AS
SELECT (SELECT COUNT(*) FROM Usuario) AS usuarios, (SELECT COUNT(*) FROM Venta WHERE estado='Pagada') AS ventas_pagadas,
(SELECT IFNULL(SUM(total),0) FROM Venta WHERE estado='Pagada') AS ingresos,
(SELECT COUNT(*) FROM Mensaje WHERE tipo='Emergencia') AS emergencias;
