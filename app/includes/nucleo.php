<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Núcleo de NRMB: conexión, sesión, seguridad y reglas del negocio. */

if (!is_file(__DIR__ . '/config.php')) {
    http_response_code(500);
    exit('Falta includes/config.php: copia includes/config.example.php como config.php y completa tus datos.');
}
require_once __DIR__ . '/config.php';
date_default_timezone_set(ZONA_HORARIA);
mb_internal_encoding('UTF-8');

/* ---------------------------------------------------------------- BD */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $ex) {
            http_response_code(500);
            $msg = $ex->getMessage();
            $cod = (int)($ex->errorInfo[1] ?? 0) ?: (int)$ex->getCode();
            if ($cod === 1045 || stripos($msg, 'Access denied for user') !== false && stripos($msg, 'to database') === false) {
                $causa = 'El <b>usuario (DB_USER)</b> o la <b>contraseña (DB_PASS)</b> no coinciden. '
                    . 'En alwaysdata ve a Bases de datos &gt; MySQL &gt; pestaña Usuarios, edita el usuario, ponle una contraseña nueva '
                    . 'y copia exactamente esa misma en DB_PASS.';
            } elseif ($cod === 1044 || $cod === 1049 || stripos($msg, 'Unknown database') !== false) {
                $causa = 'La <b>base de datos (DB_NAME)</b> no existe o el usuario no tiene permiso sobre ella. '
                    . 'En Bases de datos &gt; MySQL revisa el nombre exacto de la base y que el usuario tenga todos los permisos.';
            } elseif (in_array($cod, [2002, 2003, 2005], true) || stripos($msg, 'getaddrinfo') !== false || stripos($msg, 'Connection refused') !== false) {
                $causa = 'El <b>servidor (DB_HOST)</b> es incorrecto. Debe ser el que muestra alwaysdata en Bases de datos &gt; MySQL '
                    . '(normalmente mysql-TUCUENTA.alwaysdata.net).';
            } else {
                $causa = 'Revisa los 4 datos de la base en includes/config.php.';
            }
            exit('<div style="font-family:sans-serif;padding:20px;max-width:720px;line-height:1.5">'
                . '<h2 style="color:#c0392b">No se pudo conectar a la base de datos</h2>'
                . '<p>' . $causa . '</p>'
                . '<p>Datos que está usando la app (archivo <b>includes/config.php</b> del servidor):</p><ul>'
                . '<li>DB_HOST: <b>' . htmlspecialchars(DB_HOST) . '</b></li>'
                . '<li>DB_NAME: <b>' . htmlspecialchars(DB_NAME) . '</b></li>'
                . '<li>DB_USER: <b>' . htmlspecialchars(DB_USER) . '</b></li>'
                . '<li>DB_PASS: ' . (DB_PASS === 'PON_AQUI_LA_CONTRASENA_DE_LA_BASE' ? '<b style="color:#c0392b">todavía no la cambias</b>' : strlen(DB_PASS) . ' caracteres') . '</li></ul>'
                . '<p style="color:#6b7280;font-size:14px">Detalle técnico: ' . htmlspecialchars($msg) . '</p></div>');
        }
    }
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st;
}

function ajuste(string $nombre, ?string $valor = null): ?string
{
    if ($valor === null) {
        $v = q('SELECT valor FROM ajustes WHERE nombre = ?', [$nombre])->fetchColumn();
        return $v === false ? null : $v;
    }
    q('INSERT INTO ajustes (nombre, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)', [$nombre, $valor]);
    return $valor;
}

/* ------------------------------------------------------------ Fechas */
function ahora(): string { return date('Y-m-d H:i:s'); }
function hoy(): string { return date('Y-m-d'); }

/** Momento exacto en que se cierra un día (ej. 2026-11-22 23:59:00). */
function cierre_de(string $fecha): string { return $fecha . ' ' . HORA_CIERRE . ':00'; }

/** Último día que ya quedó cerrado. */
function ultimo_dia_cerrado(): string
{
    return ahora() >= cierre_de(hoy()) ? hoy() : date('Y-m-d', strtotime('-1 day'));
}

const DIAS_SEMANA = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
const MESES = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto',
               'septiembre', 'octubre', 'noviembre', 'diciembre'];

function fecha_corta(string $f): string { return date('d/m/Y', strtotime($f)); }
function fecha_larga(string $f): string
{
    $t = strtotime($f);
    return DIAS_SEMANA[(int)date('w', $t)] . ' ' . (int)date('j', $t) . ' de ' . MESES[(int)date('n', $t)];
}
function hora_corta(string $dt): string { return date('H:i', strtotime($dt)); }
function fecha_valida(?string $f): bool
{
    if (!$f || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) return false;
    [$y, $m, $d] = array_map('intval', explode('-', $f));
    return checkdate($m, $d, $y);
}
function lunes_de(string $f): string
{
    $t = strtotime($f);
    $n = (int)date('N', $t);
    return date('Y-m-d', strtotime('-' . ($n - 1) . ' days', $t));
}

/* ----------------------------------------------------------- Sesión */
function iniciar_sesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('nrmb');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function token(): string
{
    iniciar_sesion();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function campo_token(): string { return '<input type="hidden" name="csrf" value="' . e(token()) . '">'; }
function verificar_token(): void
{
    if (!hash_equals(token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('La sesión expiró. Vuelve atrás y recarga la página.');
    }
    // Todo formulario enviado cambia datos: al terminar se avisa a las demás pantallas (tiempo real)
    static $registrado = false;
    if (!$registrado) {
        $registrado = true;
        register_shutdown_function('marcar_cambio');
    }
}

/* ------------------------------------------------------ Tiempo real */
function marcar_cambio(): void
{
    static $hecho = false;
    if ($hecho) return;
    $hecho = true;
    try { ajuste('version', sprintf('%.4F', microtime(true))); } catch (Throwable $t) {}
}

/** Huella de lo que ve un usuario: si cambia, su pantalla se actualiza. */
function version_actual(int $uid): string
{
    $n = q('SELECT COUNT(*) c, COALESCE(MAX(id), 0) m FROM notificaciones WHERE usuario_id = ?', [$uid])->fetch();
    $c = q('SELECT COUNT(*) FROM cierres')->fetchColumn();
    return md5((ajuste('version') ?? '0') . '|' . $n['c'] . '|' . $n['m'] . '|' . $c . '|' . (ahora() >= cierre_de(hoy()) ? 'c' : 'a'));
}
function es_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }

function aviso(string $texto, string $tipo = 'ok'): void
{
    iniciar_sesion();
    $_SESSION['avisos'][] = [$tipo, $texto];
}
function ir(string $url): void
{
    if (es_post()) marcar_cambio(); // antes de redirigir, para que la propia pantalla no se recargue dos veces
    header('Location: ' . $url);
    exit;
}

/** Usuario conectado (o null). */
function yo(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    iniciar_sesion();
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $fila = q('SELECT * FROM usuarios WHERE id = ? AND activo = 1', [$_SESSION['uid']])->fetch();
        if ($fila && hash_equals((string)($_SESSION['huella'] ?? ''), huella($fila))) $u = $fila;
        else unset($_SESSION['uid']);
    }
    return $u;
}
/** Si la admin cambia la contraseña, la sesión anterior se cierra sola. */
function huella(array $u): string { return substr(hash('sha256', $u['clave_hash'] . $u['id']), 0, 32); }

function es_admin(): bool { return (yo()['rol'] ?? '') === 'admin'; }

function exigir_login(): array
{
    $u = yo();
    if (!$u) ir('index.php');
    mantenimiento();
    return $u;
}
function exigir_admin(): array
{
    $u = exigir_login();
    if ($u['rol'] !== 'admin') ir('mi_dia.php');
    return $u;
}
function exigir_trabajadora(): array
{
    $u = exigir_login();
    if ($u['rol'] !== 'trabajadora') ir('panel.php');
    return $u;
}

/* --------------------------------------------------- Reglas del día */
function trabajadoras(bool $solo_activas = true): array
{
    return q('SELECT * FROM usuarios WHERE rol = "trabajadora"' . ($solo_activas ? ' AND activo = 1' : '') . ' ORDER BY id')->fetchAll();
}
function admins(): array
{
    return q('SELECT * FROM usuarios WHERE rol = "admin" AND activo = 1')->fetchAll();
}

/** Eventos que cubren una fecha. */
function eventos_del_dia(string $fecha): array
{
    return q('SELECT * FROM eventos WHERE fecha_inicio <= ? AND COALESCE(fecha_fin, fecha_inicio) >= ? ORDER BY fecha_inicio',
        [$fecha, $fecha])->fetchAll();
}

/** Cantidad extra que un evento le pide a una trabajadora. */
function extra_de_evento(array $ev, int $uid): int
{
    $v = q('SELECT cantidad FROM evento_extras WHERE evento_id = ? AND usuario_id = ?', [$ev['id'], $uid])->fetchColumn();
    return $v === false ? (int)$ev['extra_defecto'] : (int)$v;
}

/** Configuración del día puesta por la admin (meta especial y tema). */
function config_dia(int $uid, string $fecha): array
{
    $c = q('SELECT meta, tema FROM config_diaria WHERE usuario_id = ? AND fecha = ?', [$uid, $fecha])->fetch();
    return $c ?: ['meta' => null, 'tema' => null];
}

/** Detalle de la meta: base + extras por eventos. */
function meta_detalle(array $u, string $fecha): array
{
    $c = config_dia((int)$u['id'], $fecha);
    $base = $c['meta'] !== null ? (int)$c['meta'] : (int)$u['meta_diaria'];
    $extras = [];
    foreach (eventos_del_dia($fecha) as $ev) {
        $x = extra_de_evento($ev, (int)$u['id']);
        if ($x > 0) $extras[] = ['nombre' => $ev['nombre'], 'cantidad' => $x];
    }
    $total = $base + array_sum(array_column($extras, 'cantidad'));
    return ['base' => $base, 'extras' => $extras, 'total' => $total, 'tema' => $c['tema']];
}
function meta_del_dia(array $u, string $fecha): int { return meta_detalle($u, $fecha)['total']; }

/** Conteo de historias de un día por estado. */
function conteo(int $uid, string $fecha): array
{
    $r = ['pendiente' => 0, 'aprobado' => 0, 'rechazado' => 0];
    foreach (q('SELECT estado, COUNT(*) n FROM historias WHERE usuario_id = ? AND fecha = ? GROUP BY estado', [$uid, $fecha]) as $f) {
        $r[$f['estado']] = (int)$f['n'];
    }
    $r['validas'] = $r['pendiente'] + $r['aprobado']; // las rechazadas no cuentan
    $r['total'] = $r['validas'] + $r['rechazado'];
    return $r;
}

/** Desbloqueo vigente para una trabajadora y fecha (o null). */
function desbloqueo_vigente(int $uid, string $fecha): ?array
{
    $d = q('SELECT * FROM desbloqueos WHERE usuario_id = ? AND fecha = ? AND hasta > ? ORDER BY hasta DESC LIMIT 1',
        [$uid, $fecha, ahora()])->fetch();
    return $d ?: null;
}

/** ¿La trabajadora puede modificar ese día? */
function dia_abierto(int $uid, string $fecha): bool
{
    if ($fecha === hoy() && ahora() < cierre_de($fecha)) return true;
    return desbloqueo_vigente($uid, $fecha) !== null;
}

/** Días (distintos de hoy) que la admin desbloqueó y siguen vigentes. */
function dias_desbloqueados(int $uid): array
{
    return q('SELECT fecha, MAX(hasta) hasta FROM desbloqueos WHERE usuario_id = ? AND hasta > ? GROUP BY fecha ORDER BY fecha DESC',
        [$uid, ahora()])->fetchAll();
}

/* --------------------------------------------------- Notificaciones */
/**
 * nivel: rojo (falta), amarillo (atención), verde (bien), azul (evento), morado (tema), gris (info)
 * clave: si se repite, la notificación no se duplica.
 */
function notificar(int $uid, string $nivel, string $titulo, string $mensaje, string $enlace = '', ?string $clave = null): void
{
    q('INSERT IGNORE INTO notificaciones (usuario_id, nivel, titulo, mensaje, enlace, clave, leida, creado)
       VALUES (?, ?, ?, ?, ?, ?, 0, ?)', [$uid, $nivel, $titulo, $mensaje, $enlace, $clave, ahora()]);
}
function notificar_admins(string $nivel, string $titulo, string $mensaje, string $enlace = '', ?string $clave = null): void
{
    foreach (admins() as $a) {
        notificar((int)$a['id'], $nivel, $titulo, $mensaje, $enlace, $clave ? $clave . '-a' . $a['id'] : null);
    }
}
function no_leidas(int $uid): int
{
    return (int)q('SELECT COUNT(*) FROM notificaciones WHERE usuario_id = ? AND leida = 0', [$uid])->fetchColumn();
}
function pendientes_revision(): int
{
    return (int)q('SELECT COUNT(*) FROM historias WHERE estado = "pendiente"')->fetchColumn();
}

/* ------------------------------------------------- Mantenimiento
 * Se ejecuta solo (como máximo 1 vez por minuto) cuando alguien abre la
 * app, y también desde cron.php (tarea programada de alwaysdata).
 */
function mantenimiento(bool $forzar = false): void
{
    $marca = date('Y-m-d H:i');
    if (!$forzar && ajuste('ultimo_mantenimiento') === $marca) return;
    ajuste('ultimo_mantenimiento', $marca);

    // La app muestra el nombre de usuario de cada cuenta
    q('UPDATE usuarios SET nombre = usuario WHERE nombre <> usuario');

    cerrar_dias();
    avisar_eventos();
    if (ajuste('ultima_limpieza') !== hoy()) {
        limpiar_meses_antiguos();
        ajuste('ultima_limpieza', hoy());
    }
}

/** Al cerrar cada día: guarda el resultado y avisa a la admin si faltaron historias. */
function cerrar_dias(): void
{
    $hasta = ultimo_dia_cerrado();
    $limite = date('Y-m-d', strtotime('-31 days'));
    foreach (trabajadoras() as $t) {
        $ult = q('SELECT MAX(fecha) FROM cierres WHERE usuario_id = ?', [$t['id']])->fetchColumn();
        $desde = $ult ? date('Y-m-d', strtotime($ult . ' +1 day')) : substr($t['creado'], 0, 10);
        if ($desde < $limite) $desde = $limite;
        for ($f = $desde; $f <= $hasta; $f = date('Y-m-d', strtotime($f . ' +1 day'))) {
            $meta = meta_del_dia($t, $f);
            $c = conteo((int)$t['id'], $f);
            $faltan = max(0, $meta - $c['validas']);
            q('INSERT IGNORE INTO cierres (usuario_id, fecha, meta, enviadas, faltan, creado) VALUES (?, ?, ?, ?, ?, ?)',
                [$t['id'], $f, $meta, $c['validas'], $faltan, ahora()]);
            if ($faltan > 0) {
                notificar_admins('rojo',
                    "Falta de {$t['nombre']}: {$faltan} historia" . ($faltan > 1 ? 's' : ''),
                    $t['nombre'] . ($t['sucursal'] && $t['sucursal'] !== $t['nombre'] ? " ({$t['sucursal']})" : '') . " subió {$c['validas']} de {$meta} historias el " . fecha_larga($f)
                    . ". Puedes desbloquearle el día desde el Panel si corresponde.",
                    'panel.php', "falta-{$t['id']}-{$f}");
            }
        }
    }
}

/** Avisos de eventos: 1 semana antes y el día que comienza. */
function avisar_eventos(): void
{
    $hoy = hoy();
    $en7 = date('Y-m-d', strtotime('+7 days'));
    $evs = q('SELECT * FROM eventos WHERE fecha_inicio <= ? AND COALESCE(fecha_fin, fecha_inicio) >= ?', [$en7, $hoy])->fetchAll();
    $personas = array_merge(trabajadoras(), admins());
    foreach ($evs as $ev) {
        $dias = (int)round((strtotime($ev['fecha_inicio']) - strtotime($hoy)) / 86400);
        foreach ($personas as $p) {
            $extra = $p['rol'] === 'trabajadora' ? extra_de_evento($ev, (int)$p['id']) : 0;
            $txt_extra = $extra > 0 ? " Durante el evento tu meta diaria sube en {$extra} historia" . ($extra > 1 ? 's' : '') . '.' : '';
            if ($dias > 0) {
                $cuando = $dias === 7 ? 'en 1 semana' : ($dias === 1 ? 'mañana' : "en {$dias} días");
                notificar((int)$p['id'], 'azul', "Se acerca: {$ev['nombre']}",
                    "El evento \"{$ev['nombre']}\" comienza {$cuando} (" . fecha_larga($ev['fecha_inicio']) . ").{$txt_extra}",
                    'calendario.php?mes=' . substr($ev['fecha_inicio'], 0, 7), "ev{$ev['id']}-semana-u{$p['id']}");
            } else {
                notificar((int)$p['id'], 'azul', "¡Hoy comienza {$ev['nombre']}!",
                    "El evento \"{$ev['nombre']}\" ya llegó" . ($ev['fecha_fin'] ? ' y dura hasta el ' . fecha_larga($ev['fecha_fin']) : '') . ".{$txt_extra}",
                    'calendario.php?mes=' . substr($ev['fecha_inicio'], 0, 7), "ev{$ev['id']}-llegada-u{$p['id']}");
            }
        }
    }
}

/** Primer día del mes más antiguo que se conserva (12 meses incluyendo el actual). */
function inicio_retencion(): string
{
    return date('Y-m-01', strtotime(date('Y-m-01') . ' -' . (MESES_GUARDADOS - 1) . ' months'));
}

/** Borra el mes más antiguo cuando ya hay más de 12 meses guardados. */
function limpiar_meses_antiguos(): void
{
    $lim = inicio_retencion();
    q('DELETE FROM historias WHERE fecha < ?', [$lim]);
    q('DELETE FROM cierres WHERE fecha < ?', [$lim]);
    q('DELETE FROM config_diaria WHERE fecha < ?', [$lim]);
    q('DELETE FROM desbloqueos WHERE fecha < ?', [$lim]);
    q('DELETE FROM notificaciones WHERE creado < ?', [$lim . ' 00:00:00']);
    q('DELETE FROM evento_extras WHERE evento_id IN (SELECT id FROM (SELECT id FROM eventos WHERE COALESCE(fecha_fin, fecha_inicio) < ?) x)', [$lim]);
    q('DELETE FROM eventos WHERE COALESCE(fecha_fin, fecha_inicio) < ?', [$lim]);
    q('DELETE FROM intentos WHERE momento < ?', [date('Y-m-d H:i:s', strtotime('-1 day'))]);
}

/* ------------------------------------------------- Resúmenes (stats) */
/**
 * Resumen por trabajadora entre dos fechas (incluidas).
 * Para días cerrados usa la meta guardada al cierre; para hoy, la meta actual.
 */
function resumen(array $t, string $desde, string $hasta): array
{
    $uid = (int)$t['id'];
    $r = ['meta' => 0, 'validas' => 0, 'aprobadas' => 0, 'rechazadas' => 0, 'pendientes' => 0,
          'dias' => 0, 'dias_cumplidos' => 0, 'faltan' => 0];
    $metas = [];
    foreach (q('SELECT fecha, meta FROM cierres WHERE usuario_id = ? AND fecha BETWEEN ? AND ?', [$uid, $desde, $hasta]) as $c) {
        $metas[$c['fecha']] = (int)$c['meta'];
    }
    $hoy = hoy();
    if ($hoy >= $desde && $hoy <= $hasta && !isset($metas[$hoy]) && $hoy >= substr($t['creado'], 0, 10)) {
        $metas[$hoy] = meta_del_dia($t, $hoy);
    }
    $cont = [];
    foreach (q('SELECT fecha, estado, COUNT(*) n FROM historias WHERE usuario_id = ? AND fecha BETWEEN ? AND ? GROUP BY fecha, estado',
        [$uid, $desde, $hasta]) as $f) {
        $cont[$f['fecha']][$f['estado']] = (int)$f['n'];
    }
    foreach ($metas as $fecha => $meta) {
        $a = $cont[$fecha]['aprobado'] ?? 0;
        $p = $cont[$fecha]['pendiente'] ?? 0;
        $x = $cont[$fecha]['rechazado'] ?? 0;
        $r['meta'] += $meta;
        $r['aprobadas'] += $a;
        $r['pendientes'] += $p;
        $r['rechazadas'] += $x;
        $r['validas'] += $a + $p;
        $r['dias']++;
        if ($a + $p >= $meta) $r['dias_cumplidos']++;
        else if ($fecha !== $hoy) $r['faltan'] += $meta - ($a + $p);
    }
    // historias en días sin cierre (ej. antes de crear la cuenta) también se cuentan
    foreach ($cont as $fecha => $e) {
        if (isset($metas[$fecha])) continue;
        $r['aprobadas'] += $e['aprobado'] ?? 0;
        $r['pendientes'] += $e['pendiente'] ?? 0;
        $r['rechazadas'] += $e['rechazado'] ?? 0;
        $r['validas'] += ($e['aprobado'] ?? 0) + ($e['pendiente'] ?? 0);
    }
    $r['porcentaje'] = $r['meta'] > 0 ? (int)min(100, round($r['validas'] * 100 / $r['meta'])) : 0;
    return $r;
}

function color_porcentaje(int $p): string
{
    return $p >= 100 ? 'verde' : ($p >= 60 ? 'amarillo' : 'rojo');
}

const REDES = ['Instagram', 'TikTok', 'Facebook', 'YouTube', 'WhatsApp', 'Otra'];

require_once __DIR__ . '/correo.php';
