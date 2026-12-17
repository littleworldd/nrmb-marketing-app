<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Admin: exportar informes en Excel o PDF. */
require __DIR__ . '/includes/nucleo.php';
require __DIR__ . '/includes/plantilla.php';
$u = exigir_admin();

$hoy = hoy();
$presets = [
    'Esta semana' => [lunes_de($hoy), $hoy],
    'Semana pasada' => [date('Y-m-d', strtotime(lunes_de($hoy) . ' -7 days')), date('Y-m-d', strtotime(lunes_de($hoy) . ' -1 day'))],
    'Este mes' => [date('Y-m-01'), $hoy],
    'Mes pasado' => [date('Y-m-01', strtotime(date('Y-m-01') . ' -1 month')), date('Y-m-t', strtotime(date('Y-m-01') . ' -1 month'))],
    'Últimos 12 meses' => [inicio_retencion(), $hoy],
];
$desde = fecha_valida($_GET['desde'] ?? '') ? $_GET['desde'] : $presets['Este mes'][0];
$hasta = fecha_valida($_GET['hasta'] ?? '') ? $_GET['hasta'] : $hoy;
if ($hasta < $desde) [$desde, $hasta] = [$hasta, $desde];
$tid = (int)($_GET['trabajadora'] ?? 0);
$formato = $_GET['formato'] ?? '';

if (in_array($formato, ['xlsx', 'pdf'], true)) {
    $ts = array_values(array_filter(trabajadoras(false), fn($t) => !$tid || (int)$t['id'] === $tid));
    $rango = fecha_corta($desde) . ' al ' . fecha_corta($hasta);
    $archivo = 'NRMB_informe_' . $desde . '_a_' . $hasta;

    // --- datos ---
    $resumenes = [];
    foreach ($ts as $t) $resumenes[] = [$t, resumen($t, $desde, $hasta)];
    $diario = [];
    foreach ($ts as $t) {
        $metas = [];
        foreach (q('SELECT fecha, meta FROM cierres WHERE usuario_id = ? AND fecha BETWEEN ? AND ?', [$t['id'], $desde, $hasta]) as $c) $metas[$c['fecha']] = (int)$c['meta'];
        if ($hoy >= $desde && $hoy <= $hasta && !isset($metas[$hoy])) $metas[$hoy] = meta_del_dia($t, $hoy);
        ksort($metas);
        foreach ($metas as $f => $m) {
            $c = conteo((int)$t['id'], $f);
            $diario[] = [$f, $t['nombre'], $m, $c['validas'], $c['aprobado'], $c['pendiente'], $c['rechazado'], $c['validas'] >= $m];
        }
    }
    $ids = implode(',', array_map(fn($t) => (int)$t['id'], $ts)) ?: '0';
    $videos = q("SELECT h.*, u.nombre FROM historias h JOIN usuarios u ON u.id = h.usuario_id
                 WHERE h.fecha BETWEEN ? AND ? AND h.usuario_id IN ($ids) ORDER BY h.fecha, u.id, h.id", [$desde, $hasta])->fetchAll();
    $eventos = q('SELECT * FROM eventos WHERE fecha_inicio <= ? AND COALESCE(fecha_fin, fecha_inicio) >= ? ORDER BY fecha_inicio', [$hasta, $desde])->fetchAll();
    $est = ['pendiente' => 'Por revisar', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado'];

    if ($formato === 'xlsx') {
        require __DIR__ . '/includes/xlsx.php';
        $x = new XlsxSimple();
        $cab = fn(array $c) => array_map(fn($v) => ['v' => $v, 's' => 'cab'], $c);
        $f = [[['v' => 'Informe NRMB · ' . $rango, 's' => 'titulo']], ['Generado el ' . fecha_corta($hoy) . ' ' . date('H:i')], []];
        $f[] = $cab(['Trabajadora', 'Sucursal', 'Meta', 'Válidas', 'Aprobadas', 'Por revisar', 'Rechazadas', 'Cumplimiento %', 'Días cumplidos', 'Días', 'Faltaron']);
        foreach ($resumenes as [$t, $r]) {
            $f[] = [$t['nombre'], $t['sucursal'], $r['meta'], $r['validas'], $r['aprobadas'], $r['pendientes'], $r['rechazadas'],
                ['v' => $r['porcentaje'], 's' => $r['porcentaje'] >= 100 ? 'ok' : 'mal'], $r['dias_cumplidos'], $r['dias'], $r['faltan']];
        }
        if ($eventos) {
            $f[] = [];
            $f[] = $cab(['Evento', 'Inicio', 'Término']);
            foreach ($eventos as $e) $f[] = [$e['nombre'], fecha_corta($e['fecha_inicio']), $e['fecha_fin'] ? fecha_corta($e['fecha_fin']) : '(1 día)'];
        }
        $x->hoja('Resumen', $f, [22, 16, 9, 9, 11, 12, 12, 15, 15, 8, 10]);

        $f = [$cab(['Día', 'Trabajadora', 'Meta', 'Válidas', 'Aprobadas', 'Por revisar', 'Rechazadas', 'Cumplió'])];
        foreach ($diario as $d) $f[] = [fecha_corta($d[0]), $d[1], $d[2], $d[3], $d[4], $d[5], $d[6], ['v' => $d[7] ? 'Sí' : 'No', 's' => $d[7] ? 'ok' : 'mal']];
        $x->hoja('Por día', $f, [12, 20, 8, 9, 11, 12, 12, 10]);

        $f = [$cab(['Día', 'Hora', 'Trabajadora', 'Red', 'Enlace', 'Comentario', 'Estado', 'Motivo rechazo'])];
        foreach ($videos as $v) $f[] = [fecha_corta($v['fecha']), hora_corta($v['creado']), $v['nombre'], $v['red'], $v['enlace'], $v['comentario'],
            ['v' => $est[$v['estado']], 's' => $v['estado'] === 'aprobado' ? 'ok' : ($v['estado'] === 'rechazado' ? 'mal' : '')], $v['motivo']];
        $x->hoja('Videos', $f, [12, 7, 18, 11, 55, 30, 12, 30]);
        $x->descargar($archivo . '.xlsx');
    }

    require __DIR__ . '/includes/pdf.php';
    $p = new PdfSimple(true, 'NRMB · Informe ' . $rango);
    $p->rect(0, 0, $p->W, 60, 'azul');
    $p->texto($p->margen, 30, 'Informe NRMB', 18, true, 'blanco');
    $p->texto($p->margen, 48, 'Periodo: ' . $rango . '   ·   Generado el ' . fecha_corta($hoy) . ' a las ' . date('H:i'), 10, false, 'blanco');
    $p->y = 80;
    $p->texto($p->margen, $p->y, 'Resumen por trabajadora', 12, true, 'azul');
    $p->y += 8;
    $filas = [];
    foreach ($resumenes as [$t, $r]) {
        $filas[] = [$t['nombre'], $t['sucursal'], $r['meta'], $r['validas'], $r['aprobadas'], $r['pendientes'], $r['rechazadas'],
            $r['porcentaje'] . '%', $r['dias_cumplidos'] . ' de ' . $r['dias'], $r['faltan'], '_color' => $r['porcentaje'] >= 100 ? 'verde' : 'rojo'];
    }
    $p->tabla([['Trabajadora', 3], ['Sucursal', 2.4], ['Meta', 1, 'R'], ['Válidas', 1.2, 'R'], ['Aprobadas', 1.4, 'R'], ['Por revisar', 1.5, 'R'],
        ['Rechazadas', 1.5, 'R'], ['Cumplimiento', 1.7, 'R'], ['Días cumplidos', 1.9, 'C'], ['Faltaron', 1.3, 'R']], $filas, 9);
    if ($eventos) {
        $p->texto($p->margen, $p->y + 6, 'Eventos del periodo', 12, true, 'azul');
        $p->y += 14;
        $p->tabla([['Evento', 4], ['Inicio', 1.5], ['Término', 1.5]], array_map(fn($e) => [$e['nombre'], fecha_corta($e['fecha_inicio']), $e['fecha_fin'] ? fecha_corta($e['fecha_fin']) : '(1 día)'], $eventos));
    }
    $p->espacio(40);
    $p->texto($p->margen, $p->y + 6, 'Detalle por día', 12, true, 'azul');
    $p->y += 14;
    $p->tabla([['Día', 1.4], ['Trabajadora', 2.6], ['Meta', 1, 'R'], ['Válidas', 1.2, 'R'], ['Aprobadas', 1.4, 'R'], ['Por revisar', 1.5, 'R'], ['Rechazadas', 1.5, 'R'], ['Cumplió', 1.2, 'C']],
        array_map(fn($d) => [fecha_corta($d[0]), $d[1], $d[2], $d[3], $d[4], $d[5], $d[6], $d[7] ? 'Sí' : 'No', '_color' => $d[7] ? null : 'rojo'], $diario));
    $p->espacio(40);
    $p->texto($p->margen, $p->y + 6, 'Videos registrados (' . count($videos) . ')', 12, true, 'azul');
    $p->y += 14;
    $p->tabla([['Día', 1.3], ['Trabajadora', 2], ['Red', 1.3], ['Enlace', 6.5], ['Estado', 1.4], ['Motivo', 2.6]],
        array_map(fn($v) => [fecha_corta($v['fecha']), $v['nombre'], $v['red'], $v['enlace'], $est[$v['estado']], $v['motivo'], '_color' => $v['estado'] === 'rechazado' ? 'rojo' : null], $videos), 8);
    $p->descargar($archivo . '.pdf');
}

cabecera('Exportar', 'exportar');
?>
<h1>Exportar informes</h1>
<form method="get" class="tarjeta">
  <p class="suave">Elige el periodo y descarga el informe con el resumen, el detalle por día y todos los videos registrados.</p>
  <div class="fila-chips">
    <?php foreach ($presets as $nom => [$a, $b]): ?>
      <a class="chip <?= $a === $desde && $b === $hasta ? 'azul' : 'gris' ?>" href="?desde=<?= $a ?>&hasta=<?= $b ?>&trabajadora=<?= $tid ?>"><?= $nom ?></a>
    <?php endforeach; ?>
  </div>
  <div class="form-linea">
    <label>Desde <input type="date" name="desde" value="<?= e($desde) ?>" min="<?= inicio_retencion() ?>"></label>
    <label>Hasta <input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
    <label>Trabajadora <select name="trabajadora"><option value="0">Todas</option>
      <?php foreach (trabajadoras(false) as $t): ?><option value="<?= (int)$t['id'] ?>" <?= $tid === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
    </select></label>
  </div>
  <div class="acciones">
    <button class="boton verde" name="formato" value="xlsx">⬇ Descargar Excel</button>
    <button class="boton rojo" name="formato" value="pdf">⬇ Descargar PDF</button>
  </div>
</form>

<h2>Vista previa</h2>
<div class="tabla-resp"><table class="tabla">
  <thead><tr><th>Trabajadora</th><th>Cumplimiento</th><th>Válidas / Meta</th><th>Aprobadas</th><th>Rechazadas</th><th>Faltaron</th></tr></thead>
  <tbody>
  <?php foreach (trabajadoras(false) as $t): if ($tid && (int)$t['id'] !== $tid) continue; $r = resumen($t, $desde, $hasta); ?>
    <tr><td data-t="Trabajadora"><b><?= e($t['nombre']) ?></b></td>
      <td data-t="Cumplimiento"><span class="chip <?= color_porcentaje($r['porcentaje']) ?>"><?= $r['porcentaje'] ?>%</span></td>
      <td data-t="Válidas / Meta"><?= $r['validas'] ?> / <?= $r['meta'] ?></td><td data-t="Aprobadas"><?= $r['aprobadas'] ?></td>
      <td data-t="Rechazadas"><?= $r['rechazadas'] ?></td><td data-t="Faltaron" class="<?= $r['faltan'] ? 'rojo-txt' : '' ?>"><b><?= $r['faltan'] ?></b></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php pie('exportar');
