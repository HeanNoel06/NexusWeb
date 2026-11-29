<?php
require 'lib.php';
//  CERRAR SESION
$_SESSION = [];
session_destroy();
session_start();
mensaje('ok', 'Sesión cerrada. La conexión se desconectó.');
header('Location: index.php');
