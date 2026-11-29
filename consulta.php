<?php
require 'lib.php';
exigir_sesion();
//  CONSULTA DE REGISTROS
try {
    $m = db();
    [$tablas, $t] = elegir_tabla($m);
    $cols = $t ? columnas($m, $t) : [];
    $nombres = array_column($cols, 'nombre');
    $campo = $_GET['campo'] ?? '';
    $valor = trim($_GET['valor'] ?? '');
    if (!in_array($campo, $nombres, true)) $campo = '';
    $filas = [];
    if ($t) {
        $sql = 'SELECT * FROM `' . $t . '`';
        if ($campo !== '' && $valor !== '') {
            $sql .= ' WHERE CAST(`' . $campo . '` AS CHAR) LIKE ?';
            $st = $m->prepare($sql . ' LIMIT 500');
            $like = '%' . $valor . '%';
            $st->bind_param('s', $like);
            $st->execute();
            $filas = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        } else {
            $filas = $m->query($sql . ' LIMIT 500')->fetch_all(MYSQLI_ASSOC);
        }
    }
} catch (mysqli_sql_exception $e) {
    mensaje('error', texto_error($e)); header('Location: menu.php'); exit;
}
encabezado('Consulta');
?>
<div class="cabecera foto" style="--img:url(../img/botiquin_tactico.jpg)"><div><span class="etiqueta">Módulo</span><h1>Consulta de información</h1></div></div>
<?php selector_tabla($tablas, $t, 'consulta.php'); ?>
<form method="get" class="fila busca">
  <input type="hidden" name="t" value="<?= esc($t) ?>">
  <label>Buscar en</label>
  <select name="campo"><?php foreach ($nombres as $n) echo '<option' . ($n === $campo ? ' selected' : '') . '>' . esc($n) . '</option>'; ?></select>
  <input name="valor" value="<?= esc($valor) ?>" placeholder="Texto a buscar">
  <button>Buscar</button>
  <a class="boton sec" href="consulta.php?t=<?= urlencode($t) ?>">Actualizar</a>
</form>
<p class="cuenta"><?= count($filas) ?> registro(s)<?= $valor !== '' ? ' con «' . esc($valor) . '»' : '' ?>.</p>
<div class="scroll"><table>
  <tr><?php foreach ($nombres as $n) echo '<th>' . esc($n) . '</th>'; ?></tr>
  <?php foreach ($filas as $f): ?>
    <tr><?php foreach ($nombres as $n) echo '<td>' . ($f[$n] === null ? '<i>NULL</i>' : esc($f[$n])) . '</td>'; ?></tr>
  <?php endforeach; if (!$filas) echo '<tr><td colspan="' . max(1, count($nombres)) . '">Sin registros.</td></tr>'; ?>
</table></div>
<?php pie(); ?>
