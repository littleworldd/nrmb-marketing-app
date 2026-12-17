<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Calendario. Trabajadoras: solo ver. Admin: ver y entrar a modificar. */
require __DIR__ . '/includes/nucleo.php';
require __DIR__ . '/includes/plantilla.php';
$u = exigir_login();
$admin = $u['rol'] === 'admin';

$mes = $_GET['mes'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $mes) || !fecha_valida($mes . '-01')) $mes = date('Y-m');
$ini = $mes . '-01';
$fin = date('Y-m-t', strtotime($ini));
$ant = date('Y-m', strtotime($ini . ' -1 month'));
$sig = date('Y-m', strtotime($ini . ' +1 month'));

$eventos = q('SELECT * FROM eventos WHERE fecha_inicio <= ? AND COALESCE(fecha_fin, fecha_inicio) >= ? ORDER BY fecha_inicio', [$fin, $ini])->fetchAll();
$personas = $admin ? trabajadoras() : [$u];
$ids = array_map(fn($p) => (int)$p['id'], $personas) ?: [0];
$in = implode(',', $ids);

$temas = [];
foreach (q("SELECT usuario_id, fecha, tema, meta FROM config_diaria WHERE fecha BETWEEN ? AND ? AND usuario_id IN ($in)", [$ini, $fin]) as $t) {
    $temas[$t['fecha']][(int)$t['usuario_id']] = $t;
}
$cierres = [];
foreach (q("SELECT usuario_id, fecha, meta FROM cierres WHERE fecha BETWEEN ? AND ? AND usuario_id IN ($in)", [$ini, $fin]) as $c) {
    $cierres[$c['fecha']][(int)$c['usuario_id']] = (int)$c['meta'];
}
$validas = [];
foreach (q("SELECT usuario_id, fecha, COUNT(*) n FROM historias WHERE estado <> 'rechazado' AND fecha BETWEEN ? AND ? AND usuario_id IN ($in) GROUP BY usuario_id, fecha", [$ini, $fin]) as $h) {
    $validas[$h['fecha']][(int)$h['usuario_id']] = (int)$h['n'];
}

cabecera('Calendario', 'calendario');
?>
<div class="encabezado">
  <h1>Calendario</h1>
  <?php if ($admin): ?><a class="boton" href="eventos.php">+ Nuevo evento</a><?php else: ?><span class="chip gris">Solo lectura</span><?php endif; ?>
</div>
<div class="nav-mes">
  <a class="boton gris chico" href="?mes=<?= $ant ?>">‹</a>
  <b><?= ucfirst(MESES[(int)substr($mes, 5)]) . ' ' . substr($mes, 0, 4) ?></b>
  <a class="boton gris chico" href="?mes=<?= $sig ?>">›</a>
</div>

<div class="calendario">
  <?php foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $d): ?><div class="cal-cab"><?= $d ?></div><?php endforeach; ?>
  <?php
  $vacios = (int)date('N', strtotime($ini)) - 1;
  for ($i = 0; $i < $vacios; $i++) echo '<div class="cal-dia fuera"></div>';
  for ($f = $ini; $f <= $fin; $f = date('Y-m-d', strtotime($f . ' +1 day'))):
      $evs = array_filter($eventos, fn($e) => $e['fecha_inicio'] <= $f && ($e['fecha_fin'] ?? $e['fecha_inicio']) >= $f);
      $tag = $admin ? 'a href="metas.php?fecha=' . $f . '"' : 'div';
  ?>
    <<?= $tag ?> class="cal-dia <?= $f === hoy() ? 'hoy' : '' ?> <?= $evs ? 'con-evento' : '' ?>">
      <span class="cal-num"><?= (int)substr($f, 8) ?></span>
      <?php foreach ($evs as $e): ?><span class="cal-ev" title="<?= e($e['nombre']) ?>"><?= e($e['nombre']) ?></span><?php endforeach; ?>
      <span class="cal-puntos">
        <?php foreach ($personas as $p):
            $pid = (int)$p['id'];
            if (!empty($temas[$f][$pid]['tema'])) echo '<i class="punto morado" title="Tema: ' . e($temas[$f][$pid]['tema']) . '"></i>';
            if (isset($cierres[$f][$pid])) {
                $ok = ($validas[$f][$pid] ?? 0) >= $cierres[$f][$pid];
                echo '<i class="punto ' . ($ok ? 'verde' : 'rojo') . '" title="' . e($p['nombre']) . ': ' . ($validas[$f][$pid] ?? 0) . '/' . $cierres[$f][$pid] . '"></i>';
            }
        endforeach; ?>
      </span>
    </<?= $admin ? 'a' : 'div' ?>>
  <?php endfor; ?>
</div>
<p class="suave chico leyenda"><i class="punto verde"></i> meta cumplida <i class="punto rojo"></i> faltaron historias <i class="punto morado"></i> tiene tema <span class="cal-ev">evento</span><?= $admin ? ' · Toca un día para poner metas y temas.' : '' ?></p>

<h2>Eventos del mes</h2>
<?php if (!$eventos): ?><p class="vacio">No hay eventos este mes.</p><?php endif; ?>
<?php foreach ($eventos as $e): ?>
  <div class="tarjeta borde-azul">
    <b>📅 <?= e($e['nombre']) ?></b>
    <div class="suave"><?= e(ucfirst(fecha_larga($e['fecha_inicio']))) ?><?= $e['fecha_fin'] && $e['fecha_fin'] !== $e['fecha_inicio'] ? ' al ' . e(fecha_larga($e['fecha_fin'])) : '' ?></div>
    <?php if ($e['descripcion']): ?><div><?= e($e['descripcion']) ?></div><?php endif; ?>
    <?php if (!$admin && ($x = extra_de_evento($e, (int)$u['id'])) > 0): ?><div class="chip azul">+<?= $x ?> historias diarias para ti</div><?php endif; ?>
    <?php if ($admin): ?><div class="acciones"><a class="boton chico gris" href="eventos.php?editar=<?= (int)$e['id'] ?>">Editar</a></div><?php endif; ?>
  </div>
<?php endforeach; ?>

<?php if (!$admin):
    $mis = array_filter(array_map(fn($d) => $d[(int)$u['id']] ?? null, $temas), fn($t) => $t && $t['tema']);
    ksort($mis);
    if ($mis): ?>
  <h2>Temas asignados</h2>
  <?php foreach ($mis as $f => $t): ?>
    <div class="tarjeta borde-morado"><div class="etiqueta morado"><?= e(ucfirst(fecha_larga($f))) ?></div><?= e($t['tema']) ?></div>
  <?php endforeach; endif; endif; ?>
<?php pie('calendario');
