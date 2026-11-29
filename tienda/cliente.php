<?php
require 'lib_t.php';

//  SALIR
if (isset($_GET['salir'])) { unset($_SESSION['cliente'], $_SESSION['carro']); mensaje('ok', 'Cerraste tu sesión.'); header('Location: ../index.php'); exit; }

//  CREAR CUENTA DE CLIENTE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    revisar_token();
    $nombre = trim($_POST['nombre'] ?? ''); $ap = trim($_POST['apellido_p'] ?? ''); $am = trim($_POST['apellido_m'] ?? '');
    $correo = trim($_POST['correo'] ?? ''); $clave = $_POST['clave'] ?? '';
    if ($nombre === '' || $ap === '') mensaje('error', 'Nombre y apellido paterno son obligatorios.');
    elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) mensaje('error', 'Escribe un correo válido.');
    elseif (strlen($clave) < 6) mensaje('error', 'La contraseña debe tener al menos 6 caracteres.');
    else {
        try {
            $m = bd_tienda();
            $m->begin_transaction();
            $st = $m->prepare('INSERT INTO Usuario (nombre, apellido_p, apellido_m, correo) VALUES (?, ?, ?, ?)');
            $st->bind_param('ssss', $nombre, $ap, $am, $correo); $st->execute();
            $id = $m->insert_id;
            $hash = password_hash($clave, PASSWORD_DEFAULT);
            $st = $m->prepare("INSERT INTO Cuenta (usuario, contrasena, rol, id_usuario) VALUES (?, ?, 'cliente', ?)");
            $st->bind_param('ssi', $correo, $hash, $id); $st->execute();
            $m->commit();
            session_regenerate_id(true);
            $_SESSION['cliente'] = ['id' => $id, 'nombre' => $nombre];
            mensaje('ok', 'Cuenta creada. ¡Bienvenido, ' . $nombre . '!');
            header('Location: index.php'); exit;
        } catch (mysqli_sql_exception $e) {
            if (isset($m)) $m->rollback();
            mensaje('error', $e->getCode() == 1062 ? 'Ese correo ya está registrado. Inicia sesión.' : texto_error($e));
        }
    }
    header('Location: cliente.php'); exit;
}

cabecera('Crear cuenta');
?>
<div class="dos-col">
  <form class="caja formulario" method="post" autocomplete="off">
    <h2>Crear cuenta de cliente</h2><p class="sub">Con tu correo y una contraseña podrás iniciar sesión.</p>
    <?= campo_token() ?>
    <label>Nombre<input name="nombre" maxlength="50" required></label>
    <label>Apellido paterno<input name="apellido_p" maxlength="50" required></label>
    <label>Apellido materno<input name="apellido_m" maxlength="50"></label>
    <label>Correo<input type="email" name="correo" maxlength="100" required></label>
    <label>Contraseña (mínimo 6)<input type="password" name="clave" minlength="6" required></label>
    <button class="btn lleno">Crear cuenta</button>
    <p class="sub">¿Ya tienes cuenta? <a href="../index.php">Inicia sesión</a></p>
  </form>
</div>
<?php pie_tienda();
