<?php
require __DIR__ . '/includes/nucleo.php';
iniciar_sesion();
$_SESSION = [];
session_destroy();
header('Location: index.php');
