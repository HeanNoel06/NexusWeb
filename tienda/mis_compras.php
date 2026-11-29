<?php
require 'lib_t.php';
exigir_cliente();
cabecera('Mis compras');
try {
    $m = bd_tienda();
    $st = $m->prepare('SELECT id_venta, fecha_venta, total, metodo_pago, estado FROM Venta WHERE id_usuario = ? ORDER BY id_venta DESC');
    $st->bind_param('i', $_SESSION['cliente']['id']); $st->execute();
    $ventas = $st->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $e) { $ventas = []; echo '<div class="msg error"><span class="marca"></span>' . esc(texto_error($e)) . '</div>'; }
?>
<h1>Mis compras</h1>
<?php if (!$ventas): ?><p class="vacio">Aún no tienes compras. <a href="index.php">Ir al catálogo</a></p><?php endif; ?>
<?php foreach ($ventas as $v): ?>
  <section class="caja compra">
    <div class="renglon"><h3>Compra #<?= (int)$v['id_venta'] ?></h3><span class="estado <?= esc(strtolower($v['estado'])) ?>"><?= esc($v['estado']) ?></span></div>
    <p class="sub"><?= esc($v['fecha_venta']) ?> · <?= esc($v['metodo_pago']) ?></p>
    <?php
      $d = $m->prepare('SELECT p.nombre, d.cantidad, d.precio_unitario FROM Detalle_Venta d JOIN Producto p ON p.id_producto = d.id_producto WHERE d.id_venta = ?');
      $d->bind_param('i', $v['id_venta']); $d->execute();
      foreach ($d->get_result() as $x): ?>
      <div class="renglon"><span><?= (int)$x['cantidad'] ?> × <?= esc($x['nombre']) ?></span><span><?= dinero($x['cantidad'] * $x['precio_unitario']) ?></span></div>
    <?php endforeach; ?>
    <div class="renglon total"><span>Total</span><strong><?= dinero($v['total']) ?></strong></div>
  </section>
<?php endforeach;
pie_tienda();
