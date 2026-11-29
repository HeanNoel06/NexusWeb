<?php
require 'lib.php';
require 'config.php';
require 'tienda/config.php';
//  SI YA HAY SESION, IR A SU LUGAR
if (!empty($_SESSION['conn'])) { header('Location: menu.php'); exit; }
if (!empty($_SESSION['cliente'])) { header('Location: tienda/index.php'); exit; }

$v = ['srv' => ADMIN_SERVIDOR, 'puerto' => ADMIN_PUERTO, 'bd' => ADMIN_BD];
$abrir_datos = false;
$mostrar_datos = isset($_GET['conexion']);   // index.php?conexion muestra los datos de conexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    revisar_token();
    //  CAMPO VACIO = DATO GUARDADO EN config.php
    foreach ($v as $k => $por_defecto) $v[$k] = trim($_POST[$k] ?? '') ?: $por_defecto;
    $usuario = trim($_POST['usuario'] ?? '');
    $clave = $_POST['clave'] ?? '';
    if (!ctype_digit($v['puerto']) || $v['puerto'] < 1 || $v['puerto'] > 65535) {
        mensaje('error', 'El puerto debe ser un número entre 1 y 65535.'); $abrir_datos = $mostrar_datos = true;
    } elseif (($_POST['accion'] ?? '') === 'probar') {
        try {
            abrir($v['srv'], $v['puerto'], $v['bd'], ADMIN_USUARIO, ADMIN_CLAVE)->close();
            mensaje('ok', 'Conexión exitosa con ' . $v['bd'] . '.');
        } catch (mysqli_sql_exception $e) { mensaje('error', 'Error de conexión: ' . texto_error($e)); }
        $abrir_datos = $mostrar_datos = true;
    } elseif ($usuario === '' || $clave === '') {
        mensaje('error', 'Escribe tu usuario y tu contraseña.');
    } elseif (strtolower($usuario) === 'root') {
        mensaje('error', 'No se permite entrar con el usuario root.');
    } else {
        try {
            //  BUSCAR LA CUENTA Y REVISAR LA CONTRASEÑA
            $m = abrir($v['srv'], $v['puerto'], $v['bd'], TIENDA_USUARIO, TIENDA_CLAVE);
            $st = $m->prepare('SELECT c.contrasena, c.rol, c.id_usuario, u.nombre FROM Cuenta c LEFT JOIN Usuario u ON u.id_usuario = c.id_usuario WHERE c.usuario = ?');
            $st->bind_param('s', $usuario); $st->execute();
            $c = $st->get_result()->fetch_assoc();
            $m->close();
            if (!$c || !password_verify($clave, $c['contrasena'])) {
                mensaje('error', 'Usuario o contraseña incorrectos. Si aún no tienes cuenta, créala con el enlace de abajo.');
            } elseif ($c['rol'] === 'administrador') {
                abrir($v['srv'], $v['puerto'], $v['bd'], ADMIN_USUARIO, ADMIN_CLAVE)->close();
                session_regenerate_id(true);
                $_SESSION['conn'] = $v + ['usuario' => ADMIN_USUARIO, 'clave' => ADMIN_CLAVE];
                $_SESSION['admin'] = $usuario;
                mensaje('ok', 'Bienvenido, administrador.');
                header('Location: menu.php'); exit;
            } else {
                session_regenerate_id(true);
                $_SESSION['cliente'] = ['id' => $c['id_usuario'], 'nombre' => $c['nombre']];
                mensaje('ok', 'Hola, ' . $c['nombre'] . '.');
                header('Location: tienda/index.php'); exit;
            }
        } catch (mysqli_sql_exception $e) {
            mensaje('error', 'Error de conexión: ' . texto_error($e)); $abrir_datos = $mostrar_datos = true;
        }
    }
}
encabezado('Acceso', false);
?>
<div class="portada">
  <section class="hero">
    <div class="fondos"><span style="background-image:url(img/inundacion.jpg)"></span><span style="background-image:url(img/bomberos.jpg)"></span><span style="background-image:url(img/sismo.jpg)"></span><span style="background-image:url(img/rescate.jpg)"></span></div>
    <div class="hero-txt">
      <img class="logo-grande" src="img/logo.svg" alt="Logo de NEXUS">
      <h1>NEXUS</h1>
      <p>Gestión de productos, inventario, usuarios y ventas, conectada a la red de comunicación de emergencia.</p>
      <ul><li>Conexión segura sin usuario root</li><li>Consultas parametrizadas</li><li>Validación de datos en cada registro</li></ul>
    </div>
  </section>
  <section class="acceso">
    <h2>Iniciar sesión</h2>
    <p class="sub">Entra con tu usuario. El sistema te lleva a tu lugar.</p>
    <?php mostrar_mensaje(); ?>
    <form method="post" autocomplete="off">
      <?= campo_token() ?>
      <label>Usuario o correo<input name="usuario" required autofocus></label>
      <label>Contraseña<input name="clave" type="password"></label>
      <?php if ($mostrar_datos): ?>
      <details class="avanzado" <?= $abrir_datos ? 'open' : '' ?>>
        <summary>Datos de conexión</summary>
        <div class="dos">
          <label>Servidor<input name="srv" value="<?= esc($v['srv']) ?>"></label>
          <label>Puerto<input name="puerto" value="<?= esc($v['puerto']) ?>" inputmode="numeric"></label>
        </div>
        <label>Base de datos<input name="bd" value="<?= esc($v['bd']) ?>"></label>
      </details>
      <?php endif; ?>
      <div class="botones">
        <button name="accion" value="probar" class="sec" formnovalidate>Probar conexión</button>
        <button name="accion" value="entrar">Entrar</button>
      </div>
    </form>
    <a class="boton sec crear" href="tienda/cliente.php">¿Primera vez? Crear cuenta de cliente</a>
    <p class="sub" style="margin-top:14px;text-align:center"><a href="tienda/index.php">Ver el catálogo sin entrar</a></p>
    <p class="demo">Demo · administrador: <b>admin</b> / Admin_2026! · cliente: <b>ana.lopez@mail.com</b> / Cliente_2026!</p>
  </section>
</div>
<?php pie(); ?>
