<?php
//  FUNCIONES DE LA TIENDA
require __DIR__ . '/../lib.php';
require __DIR__ . '/config.php';

function bd_tienda() {
    return abrir(TIENDA_SERVIDOR, TIENDA_PUERTO, TIENDA_BD, TIENDA_USUARIO, TIENDA_CLAVE);
}

function dinero($n) { return '$' . number_format((float)$n, 2); }

function piezas_carrito() { return array_sum($_SESSION['carro'] ?? []); }

function imagen_producto($archivo) {
    return '../img/productos/' . esc($archivo ?: 'caja.jpg');
}

//  ENCABEZADO Y PIE
function cabecera($titulo) {
    $n = piezas_carrito();
    $cli = $_SESSION['cliente'] ?? null;
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . esc($titulo) . ' · NEXUS Tienda</title>';
    echo '<link rel="icon" href="../img/logo.svg"><link rel="stylesheet" href="../css/estilo.css"><link rel="stylesheet" href="../css/tienda.css"></head><body class="tienda">';
    echo '<header class="barra"><a class="logo" href="index.php"><img src="../img/logo.svg" alt="">NEXUS</a>';
    echo '<nav><a href="index.php">Catálogo</a><a href="mis_compras.php">Mis compras</a><a href="carrito.php">Carrito' . ($n ? ' <b class="num">' . $n . '</b>' : '') . '</a></nav>';
    echo '<div class="cliente">';
    if ($cli) echo 'Hola, ' . esc($cli['nombre']) . ' · <a href="cliente.php?salir=1">Salir</a>';
    else echo '<a class="admin" href="../index.php">Iniciar sesión</a>';
    echo '</div></header><main class="contenido">';
    mostrar_mensaje();
}

function pie_tienda() { echo '</main><footer class="pie">NEXUS · Instituto Tecnológico de Ensenada</footer></body></html>'; }

function exigir_cliente() {
    if (empty($_SESSION['cliente'])) { mensaje('error', 'Inicia sesión para continuar.'); header('Location: ../index.php'); exit; }
}
