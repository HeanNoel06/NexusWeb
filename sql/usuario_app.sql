-- USUARIO DE LA APLICACION WEB (NO ES ROOT)
-- Ejecutar como root:  sudo mariadb < sql/usuario_app.sql

USE nexus_DB;
CREATE USER IF NOT EXISTS 'nexus_app'@'localhost' IDENTIFIED BY 'Nexus_App_2026!';

-- Permisos para consultar y administrar registros (sin DROP, ALTER ni CREATE)
GRANT SELECT, INSERT, UPDATE, DELETE ON nexus_DB.* TO 'nexus_app'@'localhost';

FLUSH PRIVILEGES;
SHOW GRANTS FOR 'nexus_app'@'localhost';

-- Usuario de la tienda (clientes): solo lo necesario para comprar
CREATE USER IF NOT EXISTS 'nexus_tienda'@'localhost' IDENTIFIED BY 'Nexus_Tienda_2026!';
GRANT SELECT ON nexus_DB.Producto TO 'nexus_tienda'@'localhost';
GRANT SELECT, UPDATE ON nexus_DB.Inventario TO 'nexus_tienda'@'localhost';
GRANT SELECT, INSERT ON nexus_DB.Usuario TO 'nexus_tienda'@'localhost';
GRANT SELECT, INSERT ON nexus_DB.Cuenta TO 'nexus_tienda'@'localhost';
GRANT SELECT, INSERT ON nexus_DB.Venta TO 'nexus_tienda'@'localhost';
GRANT SELECT, INSERT ON nexus_DB.Detalle_Venta TO 'nexus_tienda'@'localhost';
FLUSH PRIVILEGES;
SHOW GRANTS FOR 'nexus_tienda'@'localhost';
