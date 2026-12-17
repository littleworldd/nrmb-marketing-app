<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Trabajadora: resumen de sus últimos 30 días (solo lectura). */
require __DIR__ . '/includes/nucleo.php';
require __DIR__ . '/includes/plantilla.php';
$u = exigir_trabajadora();
$uid = (int)$u['id'];

$semana = resumen($u, lunes_de(hoy()), hoy());
$mes = resumen($u, date('Y-m-01'), hoy());
$cierres = q('SELECT * FROM cierres WHERE usuario_id = ? ORDER BY fecha DESC LIMIT 30', [$uid])->fetchAll();

cabecera('Historial', 'historial');
?>
<h1>Mi historial</h1>
<div class="grilla-2">
  <div class="tarjeta centro"><div class="suave">Esta semana</div><div class="numero"><b><?= $semana['validas'] ?></b>/<?= $semana['meta'] ?></div><?= barra($semana['validas'], $semana['meta']) ?></div>
  <div class="tarjeta centro"><div class="suave">Este mes</div><div class="numero"><b><?= $mes['validas'] ?></b>/<?= $mes['meta'] ?></div><?= barra($mes['validas'], $mes['meta']) ?></div>
</div>

<h2>Días anteriores</h2>
<?php if (!$cierres): ?><p class="vacio">Todavía no hay días cerrados.</p><?php endif; ?>
<?php foreach ($cierres as $ci):
    $c = conteo($uid, $ci['fecha']);
    $ok = $c['validas'] >= $ci['meta']; ?>
  <details class="tarjeta borde-<?= $ok ? 'verde' : 'rojo' ?>">
    <summary>
      <span><?= e(ucfirst(fecha_larga($ci['fecha']))) ?></span>
      <span class="chip <?= $ok ? 'verde' : 'rojo' ?>"><?= $c['validas'] ?>/<?= (int)$ci['meta'] ?></span>
    </summary>
    <?php foreach (q('SELECT * FROM historias WHERE usuario_id = ? AND fecha = ? ORDER BY id', [$uid, $ci['fecha']]) as $h): ?>
      <div class="linea-historia"><?= chip_estado($h['estado']) ?> <?= e($h['red']) ?> · <a href="<?= e($h['enlace']) ?>" target="_blank" rel="noopener noreferrer">ver video</a>
        <?php if ($h['estado'] === 'rechazado' && $h['motivo']): ?><div class="motivo"><?= e($h['motivo']) ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if (!$c['total']): ?><p class="suave">Sin historias registradas.</p><?php endif; ?>
  </details>
<?php endforeach; ?>
<?php pie('historial');
