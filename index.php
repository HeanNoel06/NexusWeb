<?php
require 'lib.php';
require 'config.php';
//  SI YA HAY SESION, IR AL MENU
if (!empty($_SESSION['conn'])) { header('Location: menu.php'); exit; }

$v = ['srv' => ADMIN_SERVIDOR, 'puerto' => ADMIN_PUERTO, 'bd' => ADMIN_BD, 'usuario' => ADMIN_USUARIO];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    //  CAMPO VACIO = DATO GUARDADO EN config.php
    foreach ($v as $k => $por_defecto) $v[$k] = trim($_POST[$k] ?? '') ?: $por_defecto;
    $clave = $_POST['clave'] ?? '';
    if ($clave === '' && $v['usuario'] === ADMIN_USUARIO) $clave = ADMIN_CLAVE;
    $admin = true;
    if ($v['srv'] === '' || $v['bd'] === '' || $v['usuario'] === '' || $clave === '') {
        mensaje('error', 'Llena todos los campos.');
    } elseif (!ctype_digit($v['puerto']) || $v['puerto'] < 1 || $v['puerto'] > 65535) {
        mensaje('error', 'El puerto debe ser un número entre 1 y 65535.');
    } elseif (strtolower($v['usuario']) === 'root') {
        mensaje('error', 'No se permite entrar con el usuario root. Usa un usuario con permisos limitados.');
    } else {
        try {
            $m = abrir($v['srv'], $v['puerto'], $v['bd'], $v['usuario'], $clave);
            $m->close();
            if (($_POST['accion'] ?? '') === 'probar') {
                mensaje('ok', 'Conexión exitosa con ' . $v['bd'] . '.');
            } else {
                session_regenerate_id(true);
                $_SESSION['conn'] = $v + ['clave' => $clave];
                mensaje('ok', 'Bienvenido, ' . $v['usuario'] . '.');
                header('Location: menu.php'); exit;
            }
        } catch (mysqli_sql_exception $e) {
            mensaje('error', 'Error de conexión: ' . texto_error($e));
        }
    }
}
$admin = $admin ?? false;
encabezado('Acceso', false);
?>
<div class="portada">
  <section class="hero">
    <div class="fondos"><span style="background-image:url(img/inundacion.jpg)"></span><span style="background-image:url(img/bomberos.jpg)"></span><span style="background-image:url(img/sismo.jpg)"></span><span style="background-image:url(img/rescate.jpg)"></span></div>
    <div class="hero-txt">
      <span class="etiqueta">Taller de Bases de Datos</span>
      <h1>NEXUS</h1>
      <p>Gestión de productos, inventario, usuarios y ventas, conectada a la red de comunicación de emergencia.</p>
      <ul><li>Conexión segura sin usuario root</li><li>Consultas parametrizadas</li><li>Validación de datos en cada registro</li></ul>
    </div>
  </section>
  <section class="acceso">
    <h2>Bienvenido a NEXUS</h2>
    <p class="sub">Elige cómo quieres entrar.</p>
    <?php mostrar_mensaje(); ?>
    <input class="tab" type="radio" name="modo" id="t-cli" <?= $admin ? '' : 'checked' ?>>
    <input class="tab" type="radio" name="modo" id="t-adm" <?= $admin ? 'checked' : '' ?>>
    <div class="tabs"><label for="t-cli">Soy cliente</label><label for="t-adm">Administrador</label></div>

    <div class="pn p-cli">
      <form method="post" action="tienda/cliente.php" autocomplete="off">
        <?= campo_token() ?><input type="hidden" name="accion" value="entrar"><input type="hidden" name="ir" value="catalogo">
        <label>Correo<input type="email" name="correo" placeholder="tucorreo@mail.com" required></label>
        <div class="botones"><button>Entrar a la tienda</button></div>
      </form>
      <p class="sub" style="margin-top:18px"><a href="tienda/cliente.php">Crear cuenta</a> · <a href="tienda/index.php">Ver catálogo sin entrar</a></p>
    </div>

    <div class="pn p-adm">
      <form method="post" autocomplete="off">
        <p class="sub">Entra con la cuenta del sistema. Los datos de conexión ya están guardados.</p>
        <details class="avanzado" <?= $admin ? 'open' : '' ?>>
          <summary>Datos de conexión</summary>
          <div class="dos">
            <label>Servidor<input name="srv" value="<?= esc($v['srv']) ?>"></label>
            <label>Puerto<input name="puerto" value="<?= esc($v['puerto']) ?>" inputmode="numeric"></label>
          </div>
          <label>Base de datos<input name="bd" value="<?= esc($v['bd']) ?>"></label>
          <label>Usuario<input name="usuario" value="<?= esc($v['usuario']) ?>"></label>
          <label>Contraseña<input name="clave" type="password" placeholder="Usar la guardada" autocomplete="new-password"></label>
        </details>
        <div class="botones">
          <button name="accion" value="probar" class="sec">Probar conexión</button>
          <button name="accion" value="entrar">Conectar</button>
        </div>
      </form>
    </div>
  </section>
</div>
<?php pie(); ?>
