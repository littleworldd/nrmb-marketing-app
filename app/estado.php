<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Tiempo real: las pantallas consultan aquí cada pocos segundos si hubo cambios. */
require __DIR__ . '/includes/nucleo.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$u = yo();
if (!$u) { echo json_encode(['salir' => true]); exit; }
session_write_close(); // no bloquear otras páginas de la misma sesión
mantenimiento();       // así el cierre de las 23:59 ocurre aunque nadie recargue
echo json_encode(['v' => version_actual((int)$u['id'])]);
