<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Cabecera y pie comunes. Admin: computador y celular. Trabajadora: diseño de celular. */

function cabecera(string $titulo, string $activo = ''): void
{
    $u = yo();
    $admin = $u && $u['rol'] === 'admin';
    $notif = $u ? no_leidas((int)$u['id']) : 0;
    $rojas = $u ? (int)q('SELECT COUNT(*) FROM notificaciones WHERE usuario_id = ? AND leida = 0 AND nivel = "rojo"', [$u['id']])->fetchColumn() : 0;
    $pend = $admin ? pendientes_revision() : 0;
    $clase = !$u ? 'publico' : ($admin ? 'admin' : 'movil');
    ?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#7a5a44">
<title><?= e($titulo) ?> · NRMB</title>
<link rel="stylesheet" href="assets/estilo.css?v=3">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%237a5a44'/><text x='16' y='22' font-size='14' font-family='Arial' font-weight='bold' fill='white' text-anchor='middle'>N</text></svg>">
</head>
<body class="<?= $clase ?>"<?= $u ? ' data-version="' . e(version_actual((int)$u['id'])) . '"' : '' ?>>
<?php if ($u): ?>
<header class="barra">
  <a class="marca" href="<?= $admin ? 'panel.php' : 'mi_dia.php' ?>"><span class="logo">N</span><span>NRMB</span></a>
  <div class="barra-der">
    <a class="campana <?= $rojas ? 'hay-rojo' : ($notif ? 'hay' : '') ?>" href="notificaciones.php" title="Notificaciones">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M12 22a2.5 2.5 0 0 0 2.45-2h-4.9A2.5 2.5 0 0 0 12 22Zm7-6V11a7 7 0 0 0-5.5-6.84V3.5a1.5 1.5 0 0 0-3 0v.66A7 7 0 0 0 5 11v5l-2 2v1h18v-1Z"/></svg>
      <?php if ($notif): ?><span class="globo"><?= $notif > 99 ? '99+' : $notif ?></span><?php endif; ?>
    </a>
    <span class="quien"><?= e($u['nombre']) ?></span>
    <a class="salir" href="salir.php">Salir</a>
  </div>
</header>
<?php if ($admin): ?>
<nav class="menu">
  <?php
  $items = [
      'panel' => ['panel.php', 'Panel'],
      'revisar' => ['revisar.php', 'Revisar videos' . ($pend ? " <b class=\"cuenta\">{$pend}</b>" : '')],
      'metas' => ['metas.php', 'Metas y temas'],
      'eventos' => ['eventos.php', 'Eventos'],
      'calendario' => ['calendario.php', 'Calendario'],
      'estadisticas' => ['estadisticas.php', 'Estadísticas'],
      'exportar' => ['exportar.php', 'Exportar'],
      'usuarios' => ['usuarios.php', 'Usuarios'],
  ];
  foreach ($items as $k => [$href, $txt]) {
      echo '<a href="' . $href . '"' . ($k === $activo ? ' class="activo"' : '') . '>' . $txt . '</a>';
  }
  ?>
</nav>
<?php endif; ?>
<?php endif; ?>
<main class="contenido">
<?php
    iniciar_sesion();
    foreach ($_SESSION['avisos'] ?? [] as [$tipo, $txt]) {
        echo '<div class="alerta alerta-' . e($tipo) . '">' . e($txt) . '</div>';
    }
    unset($_SESSION['avisos']);
}

function pie(string $activo = ''): void
{
    $u = yo();
    echo "</main>\n";
    if ($u && $u['rol'] === 'trabajadora') {
        $n = no_leidas((int)$u['id']);
        $tabs = [
            'mi_dia' => ['mi_dia.php', 'Mi día', 'M4 4h16v16H4z M4 9h16 M9 4v5'],
            'historial' => ['historial.php', 'Historial', 'M12 7v5l3 3 M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18'],
            'calendario' => ['calendario.php', 'Calendario', 'M3 6h18v15H3z M3 10h18 M8 3v5 M16 3v5'],
            'notificaciones' => ['notificaciones.php', 'Avisos', 'M18 16v-5a6 6 0 0 0-12 0v5l-2 2h16z M10 21h4'],
        ];
        echo '<nav class="tabs">';
        foreach ($tabs as $k => [$href, $txt, $d]) {
            echo '<a href="' . $href . '"' . ($k === $activo ? ' class="activo"' : '') . '>'
                . '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="' . $d . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>'
                . '<span>' . $txt . '</span>'
                . ($k === 'notificaciones' && $n ? '<b class="globo">' . $n . '</b>' : '')
                . '</a>';
        }
        echo '</nav>';
    }
    echo "<script src=\"assets/app.js?v=2\"></script>\n</body>\n</html>";
}

/** Barra de progreso con color según cumplimiento. */
function barra(int $hecho, int $meta): string
{
    $p = $meta > 0 ? min(100, (int)round($hecho * 100 / $meta)) : 100;
    $c = color_porcentaje($p);
    return '<div class="progreso"><div class="relleno ' . $c . '" style="width:' . $p . '%"></div></div>';
}

function chip_estado(string $estado): string
{
    $txt = ['pendiente' => 'Por revisar', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado'][$estado] ?? $estado;
    $c = ['pendiente' => 'amarillo', 'aprobado' => 'verde', 'rechazado' => 'rojo'][$estado] ?? 'gris';
    return '<span class="chip ' . $c . '">' . $txt . '</span>';
}
