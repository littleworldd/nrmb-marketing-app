<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
require __DIR__ . '/includes/nucleo.php';
iniciar_sesion();
$_SESSION = [];
session_destroy();
header('Location: index.php');
