<?php
require 'lib_t.php';

//  SALIR
if (isset($_GET['salir'])) { unset($_SESSION['cliente'], $_SESSION['carro']); mensaje('ok', 'Cerraste tu sesión.'); header('Location: ../index.php'); exit; }
if (!empty($_SESSION['cliente'])) { header('Location: index.php'); exit; }

//  LIMPIAR UN NOMBRE: QUITA ESPACIOS DE MAS Y PONE MAYUSCULA INICIAL
function limpiar_nombre($t) { return mb_convert_case(trim(preg_replace('/\s+/u', ' ', $t)), MB_CASE_TITLE, 'UTF-8'); }

$d = ['nombre' => '', 'apellido_p' => '', 'apellido_m' => '', 'correo' => ''];
$err = [];

//  CREAR CUENTA DE CLIENTE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    revisar_token();
    foreach (['nombre', 'apellido_p', 'apellido_m'] as $k) $d[$k] = limpiar_nombre($_POST[$k] ?? '');
    $d['correo'] = mb_strtolower(trim($_POST['correo'] ?? ''));
    $clave = $_POST['clave'] ?? '';
    $clave2 = $_POST['clave2'] ?? '';

    //  RESTRICCIONES (las mismas que revisa la pagina mientras escribes)
    $patron_nombre = '/^\p{L}[\p{L} \'.-]{1,49}$/u';
    if ($d['nombre'] === '') $err['nombre'] = 'Escribe tu nombre.';
    elseif (!preg_match($patron_nombre, $d['nombre'])) $err['nombre'] = 'Solo letras (de 2 a 50 caracteres).';
    if ($d['apellido_p'] === '') $err['apellido_p'] = 'Escribe tu apellido paterno.';
    elseif (!preg_match($patron_nombre, $d['apellido_p'])) $err['apellido_p'] = 'Solo letras (de 2 a 50 caracteres).';
    if ($d['apellido_m'] !== '' && !preg_match($patron_nombre, $d['apellido_m'])) $err['apellido_m'] = 'Solo letras (de 2 a 50 caracteres).';
    if ($d['correo'] === '') $err['correo'] = 'Escribe tu correo.';
    elseif (mb_strlen($d['correo']) > 100 || !filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) $err['correo'] = 'Escribe un correo válido, por ejemplo nombre@mail.com.';
    if ($clave === '') $err['clave'] = 'Escribe una contraseña.';
    elseif (strlen($clave) < 8 || strlen($clave) > 72) $err['clave'] = 'Debe tener de 8 a 72 caracteres.';
    elseif (!preg_match('/[a-z]/', $clave) || !preg_match('/[A-Z]/', $clave) || !preg_match('/\d/', $clave)) $err['clave'] = 'Debe incluir una mayúscula, una minúscula y un número.';
    elseif (preg_match('/\s/', $clave)) $err['clave'] = 'No puede tener espacios.';
    elseif (strlen($antes = explode('@', $d['correo'])[0]) >= 4 && stripos($clave, $antes) !== false) $err['clave'] = 'No puede contener tu correo.';
    if (!isset($err['clave']) && $clave !== $clave2) $err['clave2'] = 'Las contraseñas no coinciden.';

    if (!$err) {
        try {
            $m = bd_tienda();
            $m->begin_transaction();
            $st = $m->prepare('INSERT INTO Usuario (nombre, apellido_p, apellido_m, correo) VALUES (?, ?, ?, ?)');
            $st->bind_param('ssss', $d['nombre'], $d['apellido_p'], $d['apellido_m'], $d['correo']); $st->execute();
            $id = $m->insert_id;
            $hash = password_hash($clave, PASSWORD_DEFAULT);
            $st = $m->prepare("INSERT INTO Cuenta (usuario, contrasena, rol, id_usuario) VALUES (?, ?, 'cliente', ?)");
            $st->bind_param('ssi', $d['correo'], $hash, $id); $st->execute();
            $m->commit();
            session_regenerate_id(true);
            $_SESSION['cliente'] = ['id' => $id, 'nombre' => $d['nombre']];
            mensaje('ok', 'Cuenta creada. ¡Bienvenido, ' . $d['nombre'] . '!');
            header('Location: index.php'); exit;
        } catch (mysqli_sql_exception $e) {
            if (isset($m)) $m->rollback();
            if ($e->getCode() == 1062) $err['correo'] = 'Este correo ya tiene una cuenta. Inicia sesión.';
            else mensaje('error', texto_error($e));
        }
    }
}

cabecera('Crear cuenta');
$campo = function ($n, $etq, $tipo = 'text', $extra = '') use ($d, $err) {
    $v = in_array($tipo, ['password']) ? '' : esc($d[$n] ?? '');
    echo '<label class="' . (isset($err[$n]) ? 'malo' : '') . '">' . $etq . '<input type="' . $tipo . '" name="' . $n . '" value="' . $v . '" ' . $extra . '>';
    echo '<small class="aviso" data-para="' . $n . '">' . esc($err[$n] ?? '') . '</small></label>';
};
$solo_letras = 'pattern="\p{L}[\p{L} \'.\-]{1,49}" title="Solo letras, de 2 a 50 caracteres" maxlength="50"';
?>
<div class="registro">
  <form class="caja formulario" method="post" autocomplete="off" novalidate id="registro">
    <div><h2>Crear cuenta de cliente</h2><p class="sub">Con tu correo y tu contraseña podrás iniciar sesión y comprar.</p></div>
    <?= campo_token() ?>
    <div class="par">
      <?php $campo('nombre', 'Nombre *', 'text', $solo_letras . ' autocomplete="given-name" required autofocus'); ?>
      <?php $campo('apellido_p', 'Apellido paterno *', 'text', $solo_letras . ' autocomplete="family-name" required'); ?>
    </div>
    <?php $campo('apellido_m', 'Apellido materno (opcional)', 'text', $solo_letras); ?>
    <?php $campo('correo', 'Correo *', 'email', 'maxlength="100" autocomplete="email" required placeholder="nombre@mail.com"'); ?>
    <?php $campo('clave', 'Contraseña *', 'password', 'maxlength="72" autocomplete="new-password" required'); ?>
    <ul class="reglas" id="reglas">
      <li data-r="largo">Al menos 8 caracteres</li><li data-r="may">Una mayúscula</li>
      <li data-r="min">Una minúscula</li><li data-r="num">Un número</li>
    </ul>
    <?php $campo('clave2', 'Confirmar contraseña *', 'password', 'maxlength="72" autocomplete="new-password" required'); ?>
    <button class="btn lleno">Crear cuenta</button>
    <p class="sub centro">¿Ya tienes cuenta? <a href="../index.php">Inicia sesión</a></p>
  </form>
</div>
<script>
//  REVISION MIENTRAS ESCRIBES (el servidor vuelve a revisar todo)
const f = document.getElementById('registro'), c = f.clave, c2 = f.clave2;
function reglas() {
  const v = c.value, ok = {largo: v.length >= 8, may: /[A-Z]/.test(v), min: /[a-z]/.test(v), num: /\d/.test(v)};
  document.querySelectorAll('#reglas li').forEach(li => li.classList.toggle('ok', ok[li.dataset.r]));
  const a = document.querySelector('[data-para=clave2]');
  a.textContent = c2.value && c2.value !== v ? 'Las contraseñas no coinciden.' : '';
  c2.closest('label').classList.toggle('malo', !!a.textContent);
}
c.addEventListener('input', reglas); c2.addEventListener('input', reglas); reglas();
f.addEventListener('submit', e => {
  const bien = Object.values({l: c.value.length >= 8, a: /[A-Z]/.test(c.value), b: /[a-z]/.test(c.value), n: /\d/.test(c.value), i: c.value === c2.value}).every(Boolean);
  if (!bien || !f.checkValidity()) { e.preventDefault(); f.reportValidity(); }
});
</script>
<?php pie_tienda();
