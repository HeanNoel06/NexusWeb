<?php
//  SESION Y FUNCIONES COMUNES
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
session_start();

function esc($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); }

function mensaje($tipo, $texto) { $_SESSION['msg'] = [$tipo, $texto]; }

function mostrar_mensaje() {
    if (!empty($_SESSION['msg'])) {
        [$tipo, $texto] = $_SESSION['msg'];
        unset($_SESSION['msg']);
        echo '<div class="msg ' . esc($tipo) . '"><span class="marca"></span>' . esc($texto) . '</div>';
    }
}

//  CONEXION
function abrir($srv, $puerto, $bd, $usuario, $clave) {
    $m = new mysqli($srv, $usuario, $clave, $bd, (int)$puerto);
    $m->set_charset('utf8mb4');
    return $m;
}

function texto_error($e) {
    switch ($e->getCode()) {
        case 1045: return 'Usuario o contraseña incorrectos.';
        case 1049: return 'La base de datos no existe.';
        case 2002: case 2003: return 'No se pudo llegar al servidor. Revisa el servidor, el puerto y que MariaDB esté encendido.';
        case 1044: case 1142: case 1143: return 'Este usuario no tiene permiso para esa operación.';
        case 1451: return 'No se puede eliminar: otros registros dependen de este.';
        case 1452: return 'El dato no existe en la tabla relacionada (llave foránea).';
        case 1146: case 1054: return 'La base de datos está desactualizada. Vuelve a cargar sql/nexus_DB.sql y sql/usuario_app.sql.';
        case 1062: return 'Ya existe un registro con ese valor único.';
        default: return 'Ocurrió un error en la base de datos (código ' . $e->getCode() . ').';
    }
}

function exigir_sesion() {
    if (empty($_SESSION['conn'])) { header('Location: index.php'); exit; }
}

function db() {
    $c = $_SESSION['conn'];
    return abrir($c['srv'], $c['puerto'], $c['bd'], $c['usuario'], $c['clave']);
}

//  TOKEN CONTRA FORMULARIOS FALSOS
function token() {
    if (empty($_SESSION['token'])) $_SESSION['token'] = bin2hex(random_bytes(16));
    return $_SESSION['token'];
}
function campo_token() { return '<input type="hidden" name="token" value="' . token() . '">'; }
function revisar_token() {
    if (empty($_SESSION['token']) || !hash_equals($_SESSION['token'], $_POST['token'] ?? '')) { http_response_code(400); exit('Solicitud no válida.'); }
}

//  TABLAS Y COLUMNAS (se leen de la base de datos)
function lista_tablas($m) {
    $r = $m->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND TABLE_NAME <> 'Cuenta' ORDER BY TABLE_NAME");
    return array_column($r->fetch_all(MYSQLI_ASSOC), 'TABLE_NAME');
}

function columnas($m, $tabla) {
    $st = $m->prepare("SELECT COLUMN_NAME nombre, DATA_TYPE tipo, IS_NULLABLE nulo, COLUMN_DEFAULT def, COLUMN_KEY llave, EXTRA extra, CHARACTER_MAXIMUM_LENGTH largo FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION");
    $st->bind_param('s', $tabla);
    $st->execute();
    return $st->get_result()->fetch_all(MYSQLI_ASSOC);
}

function elegir_tabla($m) {
    $tablas = lista_tablas($m);
    $t = $_GET['t'] ?? ($tablas[0] ?? '');
    if (!in_array($t, $tablas, true)) $t = $tablas[0] ?? '';
    return [$tablas, $t];
}

//  ICONOS (SVG sencillos)
function icono($n) {
    $d = ['inicio' => 'M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z',
          'buscar' => 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zm9 16l-4-4',
          'editar' => 'M4 20h4L19 9l-4-4L4 16zm9-13l4 4',
          'salir'  => 'M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h5M15 8l4 4-4 4M19 12H9',
          'tabla'  => 'M4 5h16v14H4zM4 10h16M10 5v14',
          'mas'    => 'M12 5v14M5 12h14',
          'persona' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0'];
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="' . $d[$n] . '"/></svg>';
}

//  PAGINA
function encabezado($titulo, $menu = true) {
    $pag = basename($_SERVER['SCRIPT_NAME']);
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<link rel="icon" href="img/logo.svg"><title>' . esc($titulo) . ' · NEXUS</title>';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="css/estilo.css"></head><body class="' . ($menu ? 'con-menu' : 'sin-menu') . '">';
    if ($menu) {
        $c = $_SESSION['conn'];
        $enlaces = ['menu.php' => ['Inicio', 'inicio'], 'consulta.php' => ['Consulta', 'buscar'], 'admin.php' => ['Administración', 'editar'], 'admins.php' => ['Administradores', 'persona']];
        echo '<aside class="lateral"><a class="logo" href="menu.php"><img src="img/logo.svg" alt="">NEXUS</a><nav>';
        foreach ($enlaces as $url => [$txt, $ic]) echo '<a href="' . $url . '"' . ($pag === $url ? ' class="activo"' : '') . '>' . icono($ic) . $txt . '</a>';
        echo '</nav><div class="quien"><div class="avatar">' . esc(strtoupper(substr($_SESSION['admin'] ?? $c['usuario'], 0, 1))) . '</div><div><b>' . esc($_SESSION['admin'] ?? $c['usuario']) . '</b><small>' . esc($c['bd']) . '</small></div></div>';
        echo '<a class="salir" href="salir.php">' . icono('salir') . 'Cerrar sesión</a></aside>';
    }
    echo '<main>';
    if ($menu) mostrar_mensaje();
}
function pie() { echo '</main></body></html>'; }

function selector_tabla($tablas, $t, $pagina) {
    echo '<div class="pastillas">';
    foreach ($tablas as $x) echo '<a href="' . $pagina . '?t=' . urlencode($x) . '" class="' . ($x === $t ? 'on' : '') . '">' . esc($x) . '</a>';
    echo '</div>';
}
