<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* =====================================================================
 *  CONFIGURACIÓN DE NRMB  (copia este archivo como config.php y edítalo)
 *  Reemplaza TUCUENTA por el nombre de tu cuenta de alwaysdata y pon
 *  la contraseña del usuario de base de datos que creaste en alwaysdata.
 * ===================================================================== */

// --- Base de datos MySQL (alwaysdata > Bases de datos > MySQL) ---
define('DB_HOST', 'mysql-TUCUENTA.alwaysdata.net');
define('DB_NAME', 'TUCUENTA_nrmb');
define('DB_USER', 'TUCUENTA');
define('DB_PASS', 'PON_AQUI_LA_CONTRASENA_DE_LA_BASE');

// --- Clave secreta para la tarea programada (cron.php?clave=...) ---
// Cámbiala por cualquier texto largo y difícil de adivinar.
define('CLAVE_CRON', 'cambia-esta-clave-por-una-larga-123');

// --- Reglas del negocio (puedes ajustarlas si cambian) ---
define('ZONA_HORARIA', 'America/Santiago'); // hora de Chile
define('HORA_CIERRE', '23:59');             // desde esta hora el día se cierra
define('META_MINIMA', 5);                   // mínimo de historias diarias
define('MESES_GUARDADOS', 12);              // meses de registros que se conservan

// --- Avisos por correo (opcional) ---
// Correo que recibe los avisos (también se puede cambiar desde la app, menú Usuarios).
define('CORREO_ADMIN', 'admin@ejemplo.com');
// SMTP autenticado (opcional). Si lo dejas vacío se usa la función mail() de PHP.
define('SMTP_HOST', '');
define('SMTP_PUERTO', 465);
define('SMTP_USUARIO', '');
define('SMTP_CLAVE', '');
