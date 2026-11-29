<?php
require 'lib_t.php';
$metodos = ['Tarjeta', 'Efectivo', 'Transferencia'];

//  ACCIONES DEL CARRITO Y COMPRA
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    revisar_token();
    $accion = $_POST['accion'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    try {
        $m = bd_tienda();
        if ($accion === 'agregar' || $accion === 'cambiar') {
            $st = $m->prepare("SELECT p.nombre, IFNULL(SUM(i.cantidad), 0) AS stock FROM Producto p LEFT JOIN Inventario i ON i.id_producto = p.id_producto WHERE p.id_producto = ? AND p.estado = 'Activo' GROUP BY p.id_producto");
            $st->bind_param('i', $id);
            $st->execute();
            $p = $st->get_result()->fetch_assoc();
            if (!$p) { mensaje('error', 'Ese producto no está disponible.'); }
            else {
                $cant = $accion === 'agregar' ? ($_SESSION['carro'][$id] ?? 0) + 1 : (int)($_POST['cantidad'] ?? 1);
                if ($cant <= 0) unset($_SESSION['carro'][$id]);
                elseif ($cant > $p['stock']) mensaje('error', 'Solo hay ' . $p['stock'] . ' de ' . $p['nombre'] . '.');
                else { $_SESSION['carro'][$id] = $cant; mensaje('ok', $accion === 'agregar' ? $p['nombre'] . ' agregado al carrito.' : 'Carrito actualizado.'); }
            }
        } elseif ($accion === 'quitar') {
            unset($_SESSION['carro'][$id]);
        } elseif ($accion === 'vaciar') {
            $_SESSION['carro'] = [];
        } elseif ($accion === 'comprar') {
            exigir_cliente();
            $pago = $_POST['metodo_pago'] ?? '';
            if (!in_array($pago, $metodos, true)) throw new RuntimeException('Elige un método de pago.');
            if (empty($_SESSION['carro'])) throw new RuntimeException('Tu carrito está vacío.');

            $m->begin_transaction();
            try {
                $total = 0; $lineas = [];
                foreach ($_SESSION['carro'] as $idp => $cant) {
                    $st = $m->prepare("SELECT nombre, precio FROM Producto WHERE id_producto = ? AND estado = 'Activo'");
                    $st->bind_param('i', $idp); $st->execute();
                    $p = $st->get_result()->fetch_assoc();
                    if (!$p) throw new RuntimeException('Un producto del carrito ya no está disponible.');
                    // descuenta del inventario
                    $st = $m->prepare('SELECT id_inventario, cantidad FROM Inventario WHERE id_producto = ? AND cantidad > 0 ORDER BY id_inventario FOR UPDATE');
                    $st->bind_param('i', $idp); $st->execute();
                    $filas = $st->get_result()->fetch_all(MYSQLI_ASSOC);
                    if (array_sum(array_column($filas, 'cantidad')) < $cant) throw new RuntimeException('No hay suficiente existencia de ' . $p['nombre'] . '.');
                    $falta = $cant;
                    foreach ($filas as $f) {
                        if ($falta <= 0) break;
                        $quitar = min($falta, $f['cantidad']);
                        $up = $m->prepare('UPDATE Inventario SET cantidad = cantidad - ?, fecha_actualizacion = NOW() WHERE id_inventario = ?');
                        $up->bind_param('ii', $quitar, $f['id_inventario']); $up->execute();
                        $falta -= $quitar;
                    }
                    $total += $p['precio'] * $cant;
                    $lineas[] = [$idp, $cant, $p['precio']];
                }
                $estado = $pago === 'Efectivo' ? 'Pendiente' : 'Pagada';
                $st = $m->prepare('INSERT INTO Venta (id_usuario, fecha_venta, total, metodo_pago, estado) VALUES (?, CURDATE(), ?, ?, ?)');
                $st->bind_param('idss', $_SESSION['cliente']['id'], $total, $pago, $estado); $st->execute();
                $idv = $m->insert_id;
                foreach ($lineas as [$idp, $cant, $precio]) {
                    $st = $m->prepare('INSERT INTO Detalle_Venta (id_venta, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)');
                    $st->bind_param('iiid', $idv, $idp, $cant, $precio); $st->execute();
                }
                $m->commit();
                $_SESSION['carro'] = [];
                mensaje('ok', 'Compra #' . $idv . ' registrada por ' . dinero($total) . '. ¡Gracias!');
                header('Location: mis_compras.php'); exit;
            } catch (Throwable $e) { $m->rollback(); throw $e; }
        }
    } catch (mysqli_sql_exception $e) {
        mensaje('error', texto_error($e));
    } catch (RuntimeException $e) {
        mensaje('error', $e->getMessage());
    }
    $volver = ['index.php', 'carrito.php'];
    header('Location: ' . (in_array($_POST['volver'] ?? '', $volver, true) ? $_POST['volver'] : ($accion === 'agregar' ? 'index.php' : 'carrito.php'))); exit;
}

//  MOSTRAR EL CARRITO
cabecera('Carrito');
$lineas = []; $total = 0;
try {
    $m = bd_tienda();
    foreach ($_SESSION['carro'] ?? [] as $idp => $cant) {
        $st = $m->prepare('SELECT id_producto, nombre, precio, imagen FROM Producto WHERE id_producto = ?');
        $st->bind_param('i', $idp); $st->execute();
        if ($p = $st->get_result()->fetch_assoc()) { $p['cant'] = $cant; $lineas[] = $p; $total += $p['precio'] * $cant; }
    }
} catch (mysqli_sql_exception $e) { echo '<div class="msg error"><span class="marca"></span>' . esc(texto_error($e)) . '</div>'; }
?>
<h1>Tu carrito</h1>
<?php if (!$lineas): ?>
  <p class="vacio">Todavía no agregas nada. <a href="index.php">Ver el catálogo</a></p>
<?php else: ?>
<div class="carrito">
  <div class="lista">
  <?php foreach ($lineas as $l): ?>
    <div class="linea caja">
      <img src="<?= imagen_producto($l['imagen']) ?>" alt="">
      <div class="detalle"><h3><?= esc($l['nombre']) ?></h3><span><?= dinero($l['precio']) ?> c/u</span></div>
      <form method="post" class="cantidad"><?= campo_token() ?><input type="hidden" name="accion" value="cambiar"><input type="hidden" name="id" value="<?= (int)$l['id_producto'] ?>">
        <input type="number" name="cantidad" min="0" value="<?= (int)$l['cant'] ?>"><button class="btn">Actualizar</button></form>
      <strong class="precio"><?= dinero($l['precio'] * $l['cant']) ?></strong>
      <form method="post"><?= campo_token() ?><input type="hidden" name="accion" value="quitar"><input type="hidden" name="id" value="<?= (int)$l['id_producto'] ?>"><button class="btn quitar" title="Quitar">Quitar</button></form>
    </div>
  <?php endforeach; ?>
  </div>
  <aside class="resumen caja">
    <h2>Resumen</h2>
    <div class="renglon"><span>Total</span><strong class="precio grande"><?= dinero($total) ?></strong></div>
    <?php if (empty($_SESSION['cliente'])): ?>
      <p class="sub">Para comprar necesitas iniciar sesión.</p>
      <a class="btn lleno" href="../index.php">Iniciar sesión para comprar</a>
    <?php else: ?>
      <form method="post" class="formulario"><?= campo_token() ?><input type="hidden" name="accion" value="comprar">
        <label>Método de pago<select name="metodo_pago" required><?php foreach ($metodos as $x): ?><option><?= $x ?></option><?php endforeach; ?></select></label>
        <button class="btn lleno">Comprar ahora</button>
      </form>
    <?php endif; ?>
    <form method="post"><?= campo_token() ?><input type="hidden" name="accion" value="vaciar"><button class="enlace">Vaciar carrito</button></form>
  </aside>
</div>
<?php endif;
pie_tienda();
