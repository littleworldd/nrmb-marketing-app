<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Tarea programada (alwaysdata > Avanzado > Tareas programadas).
 * Ejecuta el cierre de las 23:59, los avisos de eventos y la limpieza mensual.
 * URL: https://TUCUENTA.alwaysdata.net/cron.php?clave=LA_CLAVE_DE_config.php */
require __DIR__ . '/includes/nucleo.php';

$clave = PHP_SAPI === 'cli' ? ($argv[1] ?? '') : ($_GET['clave'] ?? '');
if (!hash_equals(CLAVE_CRON, (string)$clave)) {
    http_response_code(403);
    exit("Clave incorrecta\n");
}
mantenimiento(true);
echo 'OK ' . ahora() . "\n";
