<?php
require 'lib.php';
exigir_sesion();
try {
    $m = db();
    $quien = $m->query('SELECT CURRENT_USER() u')->fetch_assoc()['u'];
    $tablas = lista_tablas($m);
    $filas = (int)$m->query("SELECT COALESCE(SUM(TABLE_ROWS),0) n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'")->fetch_assoc()['n'];
    $m->close();
} catch (mysqli_sql_exception $e) {
    mensaje('error', 'Se perdió la conexión: ' . texto_error($e)); header('Location: salir.php'); exit;
}
encabezado('Menú principal');
?>
<div class="banner" style="--img:url(../img/rescate.jpg)"><span class="etiqueta">Panel</span><h1>Hola, <?= esc($_SESSION['admin'] ?? $_SESSION['conn']['usuario']) ?></h1>
<p class="sub">Estás conectado a <b><?= esc($_SESSION['conn']['bd']) ?></b>. ¿Qué quieres hacer hoy?</p></div>
<div class="datos">
  <div class="dato"><small>Usuario conectado</small><b><?= esc($quien) ?></b></div>
  <div class="dato"><small>Tablas</small><b><?= count($tablas) ?></b></div>
  <div class="dato"><small>Registros (aprox.)</small><b><?= number_format($filas) ?></b></div>
  <div class="dato"><small>Estado</small><b class="vivo">● Conectado</b></div>
</div>
<div class="tarjetas">
  <a class="tarjeta" href="consulta.php"><span class="foto-wrap"><span class="foto" style="--img:url(../img/botiquin_tactico.jpg)"></span></span><div class="cuerpo"><span class="ic"><?= icono('buscar') ?></span><h2>Consulta de información</h2><p>Ver los registros de una tabla, buscar por un campo y actualizar la vista.</p><em>Abrir módulo</em></div></a>
  <a class="tarjeta" href="admin.php"><span class="foto-wrap"><span class="foto" style="--img:url(../img/botiquin_rojo.jpg)"></span></span><div class="cuerpo"><span class="ic"><?= icono('editar') ?></span><h2>Administración de registros</h2><p>Registrar, modificar y eliminar registros con validación de campos.</p><em>Abrir módulo</em></div></a>
  <a class="tarjeta" href="admins.php"><span class="foto-wrap"><span class="foto" style="--img:url(../img/bomberos.jpg)"></span></span><div class="cuerpo"><span class="ic"><?= icono('persona') ?></span><h2>Administradores</h2><p>Ver, agregar, modificar y eliminar las cuentas de administrador.</p><em>Abrir módulo</em></div></a>
  <a class="tarjeta" href="salir.php"><span class="foto-wrap"><span class="foto" style="--img:url(../img/inundacion.jpg)"></span></span><div class="cuerpo"><span class="ic"><?= icono('salir') ?></span><h2>Salir</h2><p>Cerrar la sesión y desconectarse de MariaDB.</p><em>Cerrar sesión</em></div></a>
</div>
<?php pie(); ?>
