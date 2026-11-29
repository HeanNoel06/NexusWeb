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
        echo '<div class="msg ' . esc($tipo) . '">' . esc($texto) . '</div>';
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
    if (!hash_equals($_SESSION['token'] ?? '', $_POST['token'] ?? '')) { http_response_code(400); exit('Solicitud no válida.'); }
}

//  TABLAS Y COLUMNAS (se leen de la base de datos)
function lista_tablas($m) {
    $r = $m->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME");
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

//  PAGINA
function encabezado($titulo, $menu = true) {
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . esc($titulo) . ' · NEXUS</title><link rel="stylesheet" href="css/estilo.css"></head><body>';
    if ($menu) {
        $c = $_SESSION['conn'];
        echo '<header class="barra"><a class="logo" href="menu.php">NEXUS</a><nav>';
        echo '<a href="menu.php">Inicio</a><a href="consulta.php">Consulta</a><a href="admin.php">Administración</a></nav>';
        echo '<div class="quien"><span>' . esc($c['usuario']) . ' @ ' . esc($c['bd']) . '</span><a class="salir" href="salir.php">Cerrar sesión</a></div></header>';
    }
    echo '<main>';
}
function pie() { echo '</main></body></html>'; }

function selector_tabla($tablas, $t, $pagina) {
    echo '<form method="get" action="' . $pagina . '" class="fila"><label>Tabla</label><select name="t" onchange="this.form.submit()">';
    foreach ($tablas as $x) echo '<option' . ($x === $t ? ' selected' : '') . '>' . esc($x) . '</option>';
    echo '</select><noscript><button>Ver</button></noscript></form>';
}
