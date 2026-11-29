<?php
require 'lib.php';
exigir_sesion();

//  VALIDAR UN VALOR SEGUN EL TIPO DE COLUMNA
function validar($c, $v) {
    if ($v === '') return null;
    $num = ['int', 'tinyint', 'smallint', 'mediumint', 'bigint'];
    if (in_array($c['tipo'], $num) && !preg_match('/^-?\d+$/', $v)) return 'debe ser un número entero';
    if (in_array($c['tipo'], ['decimal', 'float', 'double']) && !is_numeric($v)) return 'debe ser un número';
    if ($c['tipo'] === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) return 'debe tener el formato AAAA-MM-DD';
    if (in_array($c['tipo'], ['datetime', 'timestamp']) && !preg_match('/^\d{4}-\d{2}-\d{2}([ T]\d{2}:\d{2}(:\d{2})?)?$/', $v)) return 'debe tener el formato AAAA-MM-DD HH:MM:SS';
    if ($c['largo'] && mb_strlen($v) > $c['largo']) return 'máximo ' . $c['largo'] . ' caracteres';
    return null;
}

try {
    $m = db();
    [$tablas, $t] = elegir_tabla($m);
    $cols = $t ? columnas($m, $t) : [];
    $pk = null;
    foreach ($cols as $c) if ($c['llave'] === 'PRI') { $pk = $pk === null ? $c['nombre'] : false; }
    $editables = array_values(array_filter($cols, fn($c) => !str_contains($c['extra'], 'auto_increment') && !str_contains($c['extra'], 'GENERATED')));

    //  GUARDAR, MODIFICAR Y ELIMINAR (POST)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $t && $pk) {
        revisar_token();
        $accion = $_POST['accion'] ?? '';
        $volver = 'admin.php?t=' . urlencode($t);
        if ($accion === 'eliminar') {
            $st = $m->prepare("DELETE FROM `$t` WHERE `$pk` = ?");
            $id = $_POST['id'] ?? '';
            $st->bind_param('s', $id);
            try {
                $st->execute();
                mensaje($st->affected_rows ? 'ok' : 'error', $st->affected_rows ? 'Registro eliminado.' : 'No se encontró el registro.');
            } catch (mysqli_sql_exception $e) { mensaje('error', texto_error($e)); }
            header('Location: ' . $volver); exit;
        }
        if ($accion === 'guardar') {
            $valores = []; $errores = [];
            foreach ($editables as $c) {
                $v = trim($_POST['f_' . $c['nombre']] ?? '');
                $obligatorio = $c['nulo'] === 'NO' && $c['def'] === null;
                if ($v === '' && $obligatorio) $errores[] = $c['nombre'] . ' es obligatorio';
                elseif ($e = validar($c, $v)) $errores[] = $c['nombre'] . ' ' . $e;
                //  SI ESTA VACIO Y LA COLUMNA TIENE VALOR POR DEFECTO, NO SE ENVIA
                if ($v === '' && $c['nulo'] === 'NO' && $c['def'] !== null) continue;
                $valores[$c['nombre']] = $v === '' ? null : $v;
            }
            $id = $_POST['id'] ?? '';
            if ($errores) {
                $_SESSION['form'] = ['v' => $valores, 'id' => $id];
                mensaje('error', 'Revisa los datos: ' . implode('; ', $errores) . '.');
                header('Location: ' . $volver . ($id !== '' ? '&editar=' . urlencode($id) : '')); exit;
            }
            $nombres = array_keys($valores);
            $tipos = str_repeat('s', count($nombres));
            try {
                if ($id === '') {
                    $sql = "INSERT INTO `$t` (`" . implode('`, `', $nombres) . '`) VALUES (' . implode(', ', array_fill(0, count($nombres), '?')) . ')';
                    $st = $m->prepare($sql); $st->bind_param($tipos, ...array_values($valores));
                    $st->execute();
                    mensaje('ok', 'Registro agregado correctamente.');
                } else {
                    $sql = "UPDATE `$t` SET `" . implode('` = ?, `', $nombres) . "` = ? WHERE `$pk` = ?";
                    $st = $m->prepare($sql); $st->bind_param($tipos . 's', ...array_values($valores), ...[$id]);
                    $st->execute();
                    mensaje('ok', 'Registro modificado correctamente.');
                }
                unset($_SESSION['form']);
            } catch (mysqli_sql_exception $e) {
                $_SESSION['form'] = ['v' => $valores, 'id' => $id];
                mensaje('error', texto_error($e));
                header('Location: ' . $volver . ($id !== '' ? '&editar=' . urlencode($id) : '')); exit;
            }
            header('Location: ' . $volver); exit;
        }
    }

    //  DATOS PARA MOSTRAR
    $filas = $t ? $m->query("SELECT * FROM `$t` LIMIT 500")->fetch_all(MYSQLI_ASSOC) : [];
    $editando = $_GET['editar'] ?? null;
    $actual = [];
    if ($editando !== null && $pk) {
        $st = $m->prepare("SELECT * FROM `$t` WHERE `$pk` = ?");
        $st->bind_param('s', $editando); $st->execute();
        $actual = $st->get_result()->fetch_assoc() ?: [];
        if (!$actual) $editando = null;
    }
    if (!empty($_SESSION['form'])) { $actual = $_SESSION['form']['v'] + $actual; unset($_SESSION['form']); }
} catch (mysqli_sql_exception $e) {
    mensaje('error', texto_error($e)); header('Location: menu.php'); exit;
}

encabezado('Administración');
?>
<div class="cabecera foto" style="--img:url(../img/botiquin_rojo.jpg)"><div><span class="etiqueta">Módulo</span><h1>Administración de registros</h1></div></div>
<?php selector_tabla($tablas, $t, 'admin.php'); ?>
<?php if (!$pk): ?>
  <div class="msg error">Esta tabla no tiene una llave primaria simple, así que aquí solo se puede consultar.</div>
<?php else: ?>
<section class="panel">
  <h2><?= $editando !== null ? 'Modificar registro ' . esc($editando) : 'Nuevo registro' ?></h2>
  <form method="post" class="rejilla">
    <?= campo_token() ?>
    <input type="hidden" name="accion" value="guardar">
    <input type="hidden" name="id" value="<?= esc($editando ?? '') ?>">
    <?php foreach ($editables as $c):
        $obl = $c['nulo'] === 'NO' && $c['def'] === null;
        $val = $actual[$c['nombre']] ?? '';
        $tipo = in_array($c['tipo'], ['int','tinyint','smallint','bigint','decimal','float','double']) ? 'number' : 'text';
        $paso = in_array($c['tipo'], ['decimal','float','double']) ? ' step="any"' : '';
        if ($c['tipo'] === 'text' || ($c['largo'] && $c['largo'] > 120)) { ?>
      <label><?= esc($c['nombre']) ?><?= $obl ? ' *' : '' ?><textarea name="f_<?= esc($c['nombre']) ?>" rows="2"><?= esc($val) ?></textarea></label>
    <?php } else { ?>
      <label><?= esc($c['nombre']) ?><?= $obl ? ' *' : '' ?><input type="<?= $tipo ?>"<?= $paso ?> name="f_<?= esc($c['nombre']) ?>" value="<?= esc($val) ?>"<?= $c['largo'] ? ' maxlength="' . (int)$c['largo'] . '"' : '' ?> placeholder="<?= esc($c['tipo']) ?>"></label>
    <?php } endforeach; ?>
    <div class="botones">
      <button><?= $editando !== null ? 'Guardar cambios' : 'Agregar registro' ?></button>
      <?php if ($editando !== null) echo '<a class="boton sec" href="admin.php?t=' . urlencode($t) . '">Cancelar</a>'; ?>
    </div>
  </form>
  <p class="nota">* campo obligatorio</p>
</section>
<?php endif; ?>
<div class="scroll"><table>
  <tr><?php foreach ($cols as $c) echo '<th>' . esc($c['nombre']) . '</th>'; ?><?= $pk ? '<th>Acciones</th>' : '' ?></tr>
  <?php foreach ($filas as $f): ?>
    <tr>
      <?php foreach ($cols as $c) echo '<td>' . ($f[$c['nombre']] === null ? '<i>NULL</i>' : esc($f[$c['nombre']])) . '</td>'; ?>
      <?php if ($pk): $id = $f[$pk]; ?>
      <td class="acc">
        <a class="boton chico" href="admin.php?t=<?= urlencode($t) ?>&editar=<?= urlencode($id) ?>">Editar</a>
        <form method="post" onsubmit="return confirm('¿Eliminar este registro?')">
          <?= campo_token() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= esc($id) ?>">
          <button class="chico peligro">Eliminar</button>
        </form>
      </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; if (!$filas) echo '<tr><td colspan="' . (count($cols) + 1) . '">Sin registros.</td></tr>'; ?>
</table></div>
<?php pie(); ?>
