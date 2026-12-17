<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Admin: estadísticas semanales y mensuales. */
require __DIR__ . '/includes/nucleo.php';
require __DIR__ . '/includes/plantilla.php';
$u = exigir_admin();

$vista = ($_GET['vista'] ?? 'semanal') === 'mensual' ? 'mensual' : 'semanal';
$ts = trabajadoras(false);
$periodos = [];
if ($vista === 'semanal') {
    $lunes = lunes_de(hoy());
    for ($i = 0; $i < 8; $i++) {
        $ini = date('Y-m-d', strtotime($lunes . " -{$i} weeks"));
        $fin = date('Y-m-d', strtotime($ini . ' +6 days'));
        if ($fin < inicio_retencion()) break;
        $periodos[] = [$ini, min($fin, hoy()), 'Semana del ' . date('d/m', strtotime($ini)) . ' al ' . date('d/m', strtotime($fin))];
    }
} else {
    for ($i = 0; $i < MESES_GUARDADOS; $i++) {
        $ini = date('Y-m-01', strtotime(date('Y-m-01') . " -{$i} months"));
        $periodos[] = [$ini, min(date('Y-m-t', strtotime($ini)), hoy()), ucfirst(MESES[(int)date('n', strtotime($ini))]) . ' ' . date('Y', strtotime($ini))];
    }
}

$datos = [];
foreach ($periodos as $k => [$ini, $fin]) {
    foreach ($ts as $t) $datos[$k][(int)$t['id']] = resumen($t, $ini, $fin);
}

cabecera('Estadísticas', 'estadisticas');
?>
<div class="encabezado">
  <h1>Estadísticas</h1>
  <div class="fila-chips">
    <a class="chip <?= $vista === 'semanal' ? 'azul' : 'gris' ?>" href="?vista=semanal">Semanal</a>
    <a class="chip <?= $vista === 'mensual' ? 'azul' : 'gris' ?>" href="?vista=mensual">Mensual</a>
  </div>
</div>
<p class="suave chico">Se guardan los últimos <?= MESES_GUARDADOS ?> meses. Al comenzar un mes nuevo se borra automáticamente el mes más antiguo para ahorrar espacio. Las historias rechazadas no cuentan para la meta.</p>

<?php foreach ($periodos as $k => [$ini, $fin, $titulo]):
    $hay = array_sum(array_map(fn($r) => $r['meta'] + $r['validas'] + $r['rechazadas'], $datos[$k]));
    if (!$hay && $k > 0) continue; ?>
  <div class="tarjeta">
    <div class="encabezado"><h2><?= e($titulo) ?> <?= $k === 0 ? '<span class="chip azul">actual</span>' : '' ?></h2>
      <a class="boton chico gris" href="exportar.php?desde=<?= $ini ?>&hasta=<?= $fin ?>">Exportar</a></div>
    <div class="tabla-resp"><table class="tabla">
      <thead><tr><th>Trabajadora</th><th>Cumplimiento</th><th>Válidas / Meta</th><th>Aprobadas</th><th>Por revisar</th><th>Rechazadas</th><th>Días cumplidos</th><th>Faltaron</th></tr></thead>
      <tbody>
      <?php foreach ($ts as $t): $r = $datos[$k][(int)$t['id']]; ?>
        <tr>
          <td data-t="Trabajadora"><b><?= e($t['nombre']) ?></b></td>
          <td data-t="Cumplimiento" class="celda-barra"><?= barra($r['validas'], $r['meta']) ?><span class="chip <?= color_porcentaje($r['porcentaje']) ?>"><?= $r['porcentaje'] ?>%</span></td>
          <td data-t="Válidas / Meta"><?= $r['validas'] ?> / <?= $r['meta'] ?></td>
          <td data-t="Aprobadas"><?= $r['aprobadas'] ?></td>
          <td data-t="Por revisar"><?= $r['pendientes'] ?></td>
          <td data-t="Rechazadas"><?= $r['rechazadas'] ?></td>
          <td data-t="Días cumplidos"><?= $r['dias_cumplidos'] ?> de <?= $r['dias'] ?></td>
          <td data-t="Faltaron" class="<?= $r['faltan'] ? 'rojo-txt' : '' ?>"><b><?= $r['faltan'] ?></b></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
<?php endforeach; ?>
<?php pie('estadisticas');
