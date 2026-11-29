<?php
require 'lib.php';
exigir_sesion();
//  SOLO ENTRA UN ADMINISTRADOR QUE INICIO SESION CON SU CUENTA
if (empty($_SESSION['admin'])) { mensaje('error', 'Inicia sesión de nuevo.'); header('Location: salir.php'); exit; }
$yo = $_SESSION['admin'];

try {
    $m = db();
    $q = trim($_GET['q'] ?? '');

    //  AGREGAR, MODIFICAR Y ELIMINAR (POST)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        revisar_token();
        $accion = $_POST['accion'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        try {
            if ($accion === 'eliminar') {
                $st = $m->prepare("SELECT usuario FROM Cuenta WHERE id_cuenta = ? AND rol = 'administrador'");
                $st->bind_param('i', $id); $st->execute();
                $fila = $st->get_result()->fetch_assoc();
                $total = (int)$m->query("SELECT COUNT(*) n FROM Cuenta WHERE rol = 'administrador'")->fetch_assoc()['n'];
                if (!$fila) mensaje('error', 'No se encontró al administrador.');
                elseif ($fila['usuario'] === $yo) mensaje('error', 'No puedes eliminar tu propia cuenta.');
                elseif ($total <= 1) mensaje('error', 'Debe quedar al menos un administrador.');
                else {
                    $st = $m->prepare("DELETE FROM Cuenta WHERE id_cuenta = ? AND rol = 'administrador'");
                    $st->bind_param('i', $id); $st->execute();
                    mensaje('ok', 'Administrador eliminado.');
                }
            } elseif ($accion === 'guardar') {
                $usuario = trim($_POST['usuario'] ?? '');
                $clave = $_POST['clave'] ?? '';
                $clave2 = $_POST['clave2'] ?? '';
                $errores = [];
                if (!preg_match('/^[A-Za-z0-9._@-]{3,50}$/', $usuario)) $errores[] = 'el usuario debe tener de 3 a 50 caracteres (letras, números, punto, guion o @)';
                if ($id === 0 && $clave === '') $errores[] = 'la contraseña es obligatoria';
                if ($clave !== '' && strlen($clave) < 8) $errores[] = 'la contraseña debe tener al menos 8 caracteres';
                if ($clave !== $clave2) $errores[] = 'las contraseñas no coinciden';
                if ($errores) {
                    mensaje('error', 'Revisa los datos: ' . implode('; ', $errores) . '.');
                } elseif ($id === 0) {
                    $hash = password_hash($clave, PASSWORD_DEFAULT);
                    $st = $m->prepare("INSERT INTO Cuenta (usuario, contrasena, rol, id_usuario) VALUES (?, ?, 'administrador', NULL)");
                    $st->bind_param('ss', $usuario, $hash); $st->execute();
                    mensaje('ok', 'Administrador agregado correctamente.');
                } else {
                    $st = $m->prepare("SELECT usuario FROM Cuenta WHERE id_cuenta = ? AND rol = 'administrador'");
                    $st->bind_param('i', $id); $st->execute();
                    $antes = $st->get_result()->fetch_assoc();
                    if (!$antes) { mensaje('error', 'No se encontró al administrador.'); }
                    else {
                        if ($clave === '') {
                            $st = $m->prepare("UPDATE Cuenta SET usuario = ? WHERE id_cuenta = ? AND rol = 'administrador'");
                            $st->bind_param('si', $usuario, $id);
                        } else {
                            $hash = password_hash($clave, PASSWORD_DEFAULT);
                            $st = $m->prepare("UPDATE Cuenta SET usuario = ?, contrasena = ? WHERE id_cuenta = ? AND rol = 'administrador'");
                            $st->bind_param('ssi', $usuario, $hash, $id);
                        }
                        $st->execute();
                        if ($antes['usuario'] === $yo) $_SESSION['admin'] = $usuario;
                        mensaje('ok', 'Administrador modificado correctamente.');
                    }
                }
                if ($errores) { header('Location: admins.php' . ($id ? '?editar=' . $id : '')); exit; }
            }
        } catch (mysqli_sql_exception $e) {
            mensaje('error', $e->getCode() == 1062 ? 'Ese usuario ya existe.' : texto_error($e));
            header('Location: admins.php' . ($id ? '?editar=' . $id : '')); exit;
        }
        header('Location: admins.php'); exit;
    }

    //  DATOS PARA MOSTRAR
    $like = '%' . $q . '%';
    $st = $m->prepare("SELECT id_cuenta, usuario FROM Cuenta WHERE rol = 'administrador' AND usuario LIKE ? ORDER BY id_cuenta");
    $st->bind_param('s', $like); $st->execute();
    $admins = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $editando = null;
    if (isset($_GET['editar'])) {
        $st = $m->prepare("SELECT id_cuenta, usuario FROM Cuenta WHERE id_cuenta = ? AND rol = 'administrador'");
        $n = (int)$_GET['editar']; $st->bind_param('i', $n); $st->execute();
        $editando = $st->get_result()->fetch_assoc() ?: null;
    }
} catch (mysqli_sql_exception $e) {
    mensaje('error', texto_error($e)); header('Location: menu.php'); exit;
}

encabezado('Administradores');
?>
<div class="cabecera foto" style="--img:url(../img/bomberos.jpg)"><div><span class="etiqueta">Módulo</span><h1>Administradores</h1></div></div>

<section class="panel">
  <h2><?= $editando ? 'Modificar administrador' : 'Nuevo administrador' ?></h2>
  <form method="post" class="rejilla" autocomplete="off">
    <?= campo_token() ?>
    <input type="hidden" name="accion" value="guardar">
    <input type="hidden" name="id" value="<?= $editando ? (int)$editando['id_cuenta'] : 0 ?>">
    <label>Usuario *<input name="usuario" value="<?= esc($editando['usuario'] ?? '') ?>" maxlength="50" required></label>
    <label>Contraseña <?= $editando ? '(vacía = no cambiar)' : '*' ?><input type="password" name="clave" minlength="8" autocomplete="new-password" <?= $editando ? '' : 'required' ?>></label>
    <label>Confirmar contraseña<input type="password" name="clave2" autocomplete="new-password" <?= $editando ? '' : 'required' ?>></label>
    <div class="botones">
      <button><?= $editando ? 'Guardar cambios' : 'Agregar administrador' ?></button>
      <?php if ($editando) echo '<a class="boton sec" href="admins.php">Cancelar</a>'; ?>
    </div>
  </form>
  <p class="nota">* campo obligatorio · la contraseña debe tener al menos 8 caracteres y se guarda cifrada.</p>
</section>

<form method="get" class="fila busca"><input type="search" name="q" value="<?= esc($q) ?>" placeholder="Buscar administrador"><button class="sec">Buscar</button></form>
<div class="scroll"><table>
  <tr><th>ID</th><th>Usuario</th><th>Rol</th><th>Acciones</th></tr>
  <?php foreach ($admins as $a): $soy = $a['usuario'] === $yo; ?>
    <tr>
      <td><?= (int)$a['id_cuenta'] ?></td>
      <td><?= esc($a['usuario']) ?><?= $soy ? ' <small>(tú)</small>' : '' ?></td>
      <td>Administrador</td>
      <td class="acc">
        <a class="boton chico" href="admins.php?editar=<?= (int)$a['id_cuenta'] ?>">Editar</a>
        <?php if (!$soy): ?>
        <form method="post" onsubmit="return confirm('¿Eliminar este administrador?')">
          <?= campo_token() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int)$a['id_cuenta'] ?>">
          <button class="chico peligro">Eliminar</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; if (!$admins) echo '<tr><td colspan="4">Sin resultados.</td></tr>'; ?>
</table></div>
<?php pie(); ?>
