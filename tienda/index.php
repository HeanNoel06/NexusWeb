<?php
require 'lib_t.php';
cabecera('Catálogo');
try {
    $m = bd_tienda();
    $q = trim($_GET['q'] ?? '');
    $cat = $_GET['cat'] ?? '';
    $cats = array_column($m->query("SELECT DISTINCT categoria FROM Producto WHERE estado = 'Activo' ORDER BY categoria")->fetch_all(MYSQLI_ASSOC), 'categoria');
    $like = '%' . $q . '%';
    $st = $m->prepare("SELECT p.id_producto, p.nombre, p.descripcion, p.categoria, p.precio, p.imagen, IFNULL(SUM(i.cantidad), 0) AS stock
        FROM Producto p LEFT JOIN Inventario i ON i.id_producto = p.id_producto
        WHERE p.estado = 'Activo' AND (p.nombre LIKE ? OR p.descripcion LIKE ?) AND (? = '' OR p.categoria = ?)
        GROUP BY p.id_producto ORDER BY p.categoria, p.nombre");
    $st->bind_param('ssss', $like, $like, $cat, $cat);
    $st->execute();
    $productos = $st->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $e) {
    echo '<div class="msg error"><span class="marca"></span>La tienda no está disponible: ' . esc(texto_error($e)) . '</div>';
    pie_tienda(); exit;
}
?>
<section class="banner">
  <span class="etiqueta">Tienda NEXUS</span>
  <h1>Comunicación cuando más la necesitas</h1>
  <p class="sub">Nodos, gateways y accesorios para la red de emergencia.</p>
</section>

<form class="filtros" method="get">
  <input type="search" name="q" value="<?= esc($q) ?>" placeholder="Buscar producto">
  <select name="cat" onchange="this.form.submit()">
    <option value="">Todas las categorías</option>
    <?php foreach ($cats as $c): ?><option <?= $c === $cat ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?>
  </select>
  <button class="btn">Buscar</button>
</form>

<?php if (!$productos): ?><p class="vacio">No encontramos productos con esa búsqueda.</p><?php endif; ?>
<div class="catalogo">
<?php foreach ($productos as $p): $agotado = $p['stock'] <= 0; ?>
  <article class="producto">
    <div class="pfoto"><img src="<?= imagen_producto($p['imagen']) ?>" alt="<?= esc($p['nombre']) ?>"><span class="cat"><?= esc($p['categoria']) ?></span></div>
    <div class="info">
      <h3><?= esc($p['nombre']) ?></h3>
      <p><?= esc($p['descripcion']) ?></p>
      <div class="renglon"><strong class="precio"><?= dinero($p['precio']) ?></strong>
        <span class="stock <?= $agotado ? 'no' : '' ?>"><?= $agotado ? 'Agotado' : $p['stock'] . ' disponibles' ?></span></div>
      <form method="post" action="carrito.php">
        <?= campo_token() ?><input type="hidden" name="accion" value="agregar"><input type="hidden" name="id" value="<?= (int)$p['id_producto'] ?>">
        <button class="btn lleno" <?= $agotado ? 'disabled' : '' ?>>Agregar al carrito</button>
      </form>
    </div>
  </article>
<?php endforeach; ?>
</div>
<?php pie_tienda();
