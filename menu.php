<?php
require 'lib.php';
exigir_sesion();
try {
    $m = db();
    $quien = $m->query('SELECT CURRENT_USER() u')->fetch_assoc()['u'];
    $tablas = lista_tablas($m);
    $m->close();
} catch (mysqli_sql_exception $e) {
    mensaje('error', 'Se perdió la conexión: ' . texto_error($e)); header('Location: salir.php'); exit;
}
encabezado('Menú principal');
mostrar_mensaje();
?>
<h1>Menú principal</h1>
<p class="sub">Conectado como <b><?= esc($quien) ?></b> a la base <b><?= esc($_SESSION['conn']['bd']) ?></b>. Tablas disponibles: <?= count($tablas) ?>.</p>
<div class="tarjetas">
  <a class="tarjeta" href="consulta.php"><h2>Consulta de información</h2><p>Ver los registros de una tabla, buscar por un campo y actualizar la vista.</p></a>
  <a class="tarjeta" href="admin.php"><h2>Administración de registros</h2><p>Registrar, modificar y eliminar registros con validación de campos.</p></a>
  <a class="tarjeta" href="salir.php"><h2>Salir</h2><p>Cerrar la sesión y desconectarse de MariaDB.</p></a>
</div>
<?php pie(); ?>
