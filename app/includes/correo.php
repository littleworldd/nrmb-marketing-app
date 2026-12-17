<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Correos a la administradora cuando una trabajadora sube, edita o elimina una historia.
 * Por defecto usa el envío de correo de alwaysdata (función mail de PHP).
 * Opcional: si en config.php defines SMTP_HOST, SMTP_PUERTO, SMTP_USUARIO y SMTP_CLAVE
 * (un buzón de alwaysdata), se envía por SMTP autenticado. */

defined('CORREO_ADMIN') || define('CORREO_ADMIN', '');
defined('SMTP_HOST') || define('SMTP_HOST', '');
defined('SMTP_PUERTO') || define('SMTP_PUERTO', 465);
defined('SMTP_USUARIO') || define('SMTP_USUARIO', '');
defined('SMTP_CLAVE') || define('SMTP_CLAVE', '');

function correo_admin(): string
{
    $c = ajuste('correo_admin');
    return $c !== null && $c !== '' ? $c : CORREO_ADMIN;
}
function correo_activo(): bool { return ajuste('correo_activo') !== '0'; }

function url_sitio(): string
{
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host === '') return ajuste('url_sitio') ?? '';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $url = 'https://' . $host . $dir;
    if (ajuste('url_sitio') !== $url) ajuste('url_sitio', $url);
    return $url;
}
function remitente(): string
{
    if (SMTP_USUARIO !== '') return SMTP_USUARIO;
    $host = parse_url(url_sitio(), PHP_URL_HOST) ?: 'localhost';
    return 'no-responder@' . preg_replace('/^www\./', '', $host);
}

/** Envía un correo HTML con versión de texto. Devuelve '' si salió bien o el error. */
function enviar_correo(string $para, string $asunto, string $html, string $texto): string
{
    $limite = 'nrmb' . bin2hex(random_bytes(8));
    $de = remitente();
    $cuerpo = "--$limite\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($texto))
        . "--$limite\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($html)) . "--$limite--\r\n";
    $asuntoEnc = '=?UTF-8?B?' . base64_encode($asunto) . '?=';
    $cab = [
        'From' => '=?UTF-8?B?' . base64_encode('NRMB Marketing') . "?= <$de>",
        'Reply-To' => $de,
        'MIME-Version' => '1.0',
        'Content-Type' => "multipart/alternative; boundary=\"$limite\"",
        'Date' => date('r'),
        'Message-ID' => '<' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($de, '@'), 1) . '>',
        'X-Mailer' => 'NRMB',
    ];
    if (SMTP_HOST !== '') return enviar_smtp($para, $asuntoEnc, $cab, $cuerpo);
    $lineas = [];
    foreach ($cab as $k => $v) $lineas[] = "$k: $v";
    $ok = @mail($para, $asuntoEnc, $cuerpo, implode("\r\n", $lineas), '-f' . $de);
    return $ok ? '' : 'El servidor no aceptó el correo (función mail).';
}

function enviar_smtp(string $para, string $asunto, array $cab, string $cuerpo): string
{
    $puerto = (int)SMTP_PUERTO;
    $s = @stream_socket_client(($puerto === 465 ? 'ssl://' : 'tcp://') . SMTP_HOST . ':' . $puerto, $en, $es, 15);
    if (!$s) return "No se pudo conectar a " . SMTP_HOST . ": $es";
    stream_set_timeout($s, 15);
    $leer = function () use ($s) { $r = ''; while (($l = fgets($s, 515)) !== false) { $r .= $l; if (isset($l[3]) && $l[3] === ' ') break; } return $r; };
    $cmd = function ($c, $esperado) use ($s, $leer) { if ($c !== null) fwrite($s, $c . "\r\n"); $r = $leer(); return str_starts_with($r, (string)$esperado) ? '' : trim($r); };
    $yo = parse_url(url_sitio(), PHP_URL_HOST) ?: 'localhost';
    if ($e = $cmd(null, 220)) return $e;
    if ($e = $cmd("EHLO $yo", 250)) return $e;
    if ($puerto !== 465) {
        if ($e = $cmd('STARTTLS', 220)) return $e;
        stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if ($e = $cmd("EHLO $yo", 250)) return $e;
    }
    if ($e = $cmd('AUTH LOGIN', 334)) return $e;
    if ($e = $cmd(base64_encode(SMTP_USUARIO), 334)) return $e;
    if ($e = $cmd(base64_encode(SMTP_CLAVE), 235)) return 'Usuario o clave SMTP incorrectos: ' . $e;
    if ($e = $cmd('MAIL FROM:<' . SMTP_USUARIO . '>', 250)) return $e;
    if ($e = $cmd("RCPT TO:<$para>", 250)) return $e;
    if ($e = $cmd('DATA', 354)) return $e;
    $txt = "To: <$para>\r\nSubject: $asunto\r\n";
    foreach ($cab as $k => $v) $txt .= "$k: $v\r\n";
    $txt .= "\r\n" . preg_replace('/^\./m', '..', $cuerpo) . "\r\n.";
    if ($e = $cmd($txt, 250)) return $e;
    $cmd('QUIT', 221);
    fclose($s);
    return '';
}

/** Plantilla HTML del correo (tabla simple para que se vea bien en Gmail y celular). */
function plantilla_correo(string $titulo, string $color, array $filas, string $nota, array $botones): string
{
    $f = '';
    foreach ($filas as $k => $v) {
        $f .= '<tr><td style="padding:10px 0;border-bottom:1px solid #eadfd3;color:#8a7a6d;font-size:14px;width:38%;vertical-align:top">' . e($k) . '</td>'
            . '<td style="padding:10px 0;border-bottom:1px solid #eadfd3;color:#3b2a20;font-size:15px;font-weight:600;word-break:break-all">' . $v . '</td></tr>';
    }
    $b = '';
    foreach ($botones as [$txt, $url, $fondo]) {
        $b .= '<a href="' . e($url) . '" style="display:inline-block;margin:6px 8px 6px 0;padding:12px 20px;border-radius:10px;background:' . $fondo
            . ';color:#ffffff;text-decoration:none;font-weight:700;font-size:15px">' . e($txt) . '</a>';
    }
    return '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
        . '<body style="margin:0;padding:0;background:#faf6f1;font-family:Segoe UI,Arial,sans-serif">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#faf6f1;padding:24px 12px"><tr><td align="center">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #eadfd3">'
        . '<tr><td style="background:#7a5a44;padding:18px 24px;color:#ffffff;font-size:18px;font-weight:700;letter-spacing:.5px">'
        . '<span style="display:inline-block;width:30px;height:30px;line-height:30px;text-align:center;border-radius:8px;background:#ffffff;color:#7a5a44;margin-right:10px">N</span>NRMB · Marketing</td></tr>'
        . '<tr><td style="padding:0"><div style="height:6px;background:' . $color . '"></div></td></tr>'
        . '<tr><td style="padding:24px">'
        . '<h1 style="margin:0 0 14px;font-size:21px;line-height:1.3;color:#3b2a20">' . e($titulo) . '</h1>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $f . '</table>'
        . ($nota ? '<p style="margin:18px 0 6px;padding:12px 14px;border-radius:10px;background:#f3e8dc;color:#5a4232;font-size:14px;line-height:1.5">' . $nota . '</p>' : '')
        . '<div style="margin-top:16px">' . $b . '</div>'
        . '</td></tr><tr><td style="padding:14px 24px;background:#f3e8dc;color:#8a7a6d;font-size:12px;line-height:1.5">'
        . 'Recibes este correo porque eres la administradora de NRMB. Puedes cambiar o desactivar estos avisos en la app, menú Usuarios &gt; Correo de avisos.'
        . '</td></tr></table></td></tr></table></body></html>';
}

/**
 * Avisa a la administradora de un movimiento de una trabajadora.
 * Se envía después de responderle a la trabajadora, para que su pantalla no espere.
 */
function correo_movimiento(array $t, string $accion, array $h, string $fecha): void
{
    if (!correo_activo()) return;
    $para = correo_admin();
    if (!filter_var($para, FILTER_VALIDATE_EMAIL)) return;
    $url = url_sitio();
    $meta = meta_del_dia($t, $fecha);
    $c = conteo((int)$t['id'], $fecha);
    $faltan = max(0, $meta - $c['validas']);
    $textos = [
        'nueva' => ['subió una historia nueva', '#5d8251'],
        'editada' => ['editó una historia', '#a5752d'],
        'eliminada' => ['eliminó una historia', '#b8453a'],
    ];
    [$verbo, $color] = $textos[$accion];
    $quien = $t['nombre'] . ($t['sucursal'] && $t['sucursal'] !== $t['nombre'] ? ' (' . $t['sucursal'] . ')' : '');
    $asunto = "NRMB · {$t['nombre']} {$verbo} · {$c['validas']} de {$meta}";
    $progreso = '<span style="color:' . ($faltan ? '#a5752d' : '#5d8251') . '">' . $c['validas'] . ' de ' . $meta
        . ($faltan ? " · le faltan {$faltan}" : ' · ¡meta cumplida!') . '</span>';
    $filas = [
        'Trabajadora' => e($quien),
        'Acción' => e(ucfirst($verbo)),
        'Día' => e(ucfirst(fecha_larga($fecha))) . ($fecha !== hoy() ? ' <span style="color:#b8453a">(día desbloqueado)</span>' : ''),
        'Hora' => e(date('H:i')),
        'Red social' => e($h['red']),
        'Enlace' => '<a href="' . e($h['enlace']) . '" style="color:#7a5a44">' . e($h['enlace']) . '</a>',
    ];
    if ($h['comentario'] !== '') $filas['Comentario'] = e($h['comentario']);
    $filas['Avance del día'] = $progreso;
    $botones = [];
    if ($accion !== 'eliminada') $botones[] = ['▶ Ver video', $h['enlace'], '#7a5a44'];
    $botones[] = ['Revisar en NRMB', $url . '/revisar.php?trabajadora=' . $t['id'] . '&fecha=' . $fecha . '&estado=todos', '#a98468'];
    $html = plantilla_correo("{$t['nombre']} {$verbo}", $color, $filas, '', $botones);
    $texto = "$asunto\n\nTrabajadora: $quien\nDía: " . fecha_larga($fecha) . "\nHora: " . date('H:i') . "\nRed: {$h['red']}\nEnlace: {$h['enlace']}\n"
        . "Avance: {$c['validas']} de {$meta}\n\nRevisar: $url/revisar.php\n";
    register_shutdown_function(function () use ($para, $asunto, $html, $texto) {
        if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
        $err = enviar_correo($para, $asunto, $html, $texto);
        if ($err !== '') ajuste('correo_ultimo_error', mb_substr(date('d/m H:i') . ' ' . $err, 0, 250));
    });
}

function correo_prueba(): string
{
    $url = url_sitio();
    $html = plantilla_correo('¡Los avisos por correo funcionan!', '#5d8251',
        ['Enviado' => e(fecha_larga(hoy()) . ', ' . date('H:i')), 'Destino' => e(correo_admin())],
        'Desde ahora te llegará un correo cada vez que una trabajadora suba, edite o elimine una historia. Si este correo llegó a <b>Spam</b>, márcalo como "No es spam" para que los siguientes lleguen a tu bandeja.',
        [['Abrir NRMB', $url . '/panel.php', '#7a5a44']]);
    return enviar_correo(correo_admin(), 'NRMB · Correo de prueba', $html, "Los avisos por correo de NRMB funcionan.\n$url");
}
