<?php
require 'lib_t.php';

//  SALIR
if (isset($_GET['salir'])) { unset($_SESSION['cliente'], $_SESSION['carro']); mensaje('ok', 'Cerraste tu sesión.'); header('Location: index.php'); exit; }

//  ENTRAR O REGISTRARSE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    revisar_token();
    $correo = trim($_POST['correo'] ?? '');
    try {
        $m = bd_tienda();
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            mensaje('error', 'Escribe un correo válido.');
        } elseif (($_POST['accion'] ?? '') === 'registro') {
            $nombre = trim($_POST['nombre'] ?? ''); $ap = trim($_POST['apellido_p'] ?? ''); $am = trim($_POST['apellido_m'] ?? '');
            if ($nombre === '' || $ap === '') {
                mensaje('error', 'Nombre y apellido paterno son obligatorios.');
            } else {
                $st = $m->prepare('INSERT INTO Usuario (nombre, apellido_p, apellido_m, correo) VALUES (?, ?, ?, ?)');
                $st->bind_param('ssss', $nombre, $ap, $am, $correo);
                $st->execute();
                session_regenerate_id(true);
                $_SESSION['cliente'] = ['id' => $m->insert_id, 'nombre' => $nombre];
                mensaje('ok', 'Cuenta creada. ¡Bienvenido, ' . $nombre . '!');
                header('Location: ' . (($_POST['ir'] ?? '') === 'catalogo' ? 'index.php' : 'carrito.php')); exit;
            }
        } else {
            $st = $m->prepare('SELECT id_usuario, nombre FROM Usuario WHERE correo = ?');
            $st->bind_param('s', $correo);
            $st->execute();
            $u = $st->get_result()->fetch_assoc();
            if ($u) {
                session_regenerate_id(true);
                $_SESSION['cliente'] = ['id' => $u['id_usuario'], 'nombre' => $u['nombre']];
                mensaje('ok', 'Hola de nuevo, ' . $u['nombre'] . '.');
                header('Location: ' . (($_POST['ir'] ?? '') === 'catalogo' ? 'index.php' : 'carrito.php')); exit;
            }
            mensaje('error', 'No encontramos ese correo. Crea tu cuenta aquí abajo.');
        }
    } catch (mysqli_sql_exception $e) {
        mensaje('error', $e->getCode() == 1062 ? 'Ese correo ya está registrado. Usa "Entrar".' : texto_error($e));
    }
    header('Location: ' . (($_POST['ir'] ?? '') === 'catalogo' ? '../index.php' : 'cliente.php')); exit;
}

cabecera('Entrar');
?>
<div class="dos-col">
  <form class="caja formulario" method="post">
    <h2>Entrar</h2><p class="sub">Con tu correo registrado.</p>
    <?= campo_token() ?><input type="hidden" name="accion" value="entrar">
    <label>Correo<input type="email" name="correo" required></label>
    <button class="btn lleno">Entrar</button>
  </form>
  <form class="caja formulario" method="post">
    <h2>Crear cuenta</h2><p class="sub">Si es tu primera compra.</p>
    <?= campo_token() ?><input type="hidden" name="accion" value="registro">
    <label>Nombre<input name="nombre" maxlength="50" required></label>
    <label>Apellido paterno<input name="apellido_p" maxlength="50" required></label>
    <label>Apellido materno<input name="apellido_m" maxlength="50"></label>
    <label>Correo<input type="email" name="correo" maxlength="100" required></label>
    <button class="btn lleno">Crear cuenta</button>
  </form>
</div>
<?php pie_tienda();
