-- USUARIO DE LA APLICACION WEB (NO ES ROOT)
-- Ejecutar como root:  sudo mariadb < sql/usuario_app.sql

USE nexus_DB;
CREATE USER IF NOT EXISTS 'nexus_app'@'localhost' IDENTIFIED BY 'Nexus_App_2026!';

-- Permisos para consultar y administrar registros (sin DROP, ALTER ni CREATE)
GRANT SELECT, INSERT, UPDATE, DELETE ON nexus_DB.* TO 'nexus_app'@'localhost';

FLUSH PRIVILEGES;
SHOW GRANTS FOR 'nexus_app'@'localhost';
