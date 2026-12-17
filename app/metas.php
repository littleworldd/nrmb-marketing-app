<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Admin: configurar la meta diaria y el tema de cada trabajadora. */
require __DIR__ . '/includes/nucleo.php';
require __DIR__ . '/includes/plantilla.php';
$u = exigir_admin();

$fecha = fecha_valida($_GET['fecha'] ?? $_POST['fecha'] ?? '') ? ($_GET['fecha'] ?? $_POST['fecha']) : hoy();
$ts = trabajadoras();

if (es_post()) {
    verificar_token();
    $acc = $_POST['accion'] ?? '';
    if ($acc === 'base') {
        foreach ($ts as $t) {
            $m = (int)($_POST['base'][$t['id']] ?? $t['meta_diaria']);
            q('UPDATE usuarios SET meta_diaria = ? WHERE id = ?', [max(META_MINIMA, min(200, $m)), $t['id']]);
        }
        aviso('Metas diarias normales guardadas.');
    } elseif ($acc === 'dia') {
        $dias = [$fecha];
        $rep = max(1, min(31, (int)($_POST['repetir'] ?? 1)));
        for ($i = 1; $i < $rep; $i++) $dias[] = date('Y-m-d', strtotime($fecha . " +{$i} days"));
        foreach ($ts as $t) {
            $mraw = trim((string)($_POST['meta'][$t['id']] ?? ''));
            $meta = $mraw === '' ? null : max(META_MINIMA, min(200, (int)$mraw));
            $tema = mb_substr(trim((string)($_POST['tema'][$t['id']] ?? '')), 0, 255);
            $tema = $tema === '' ? null : $tema;
            $cambio = false;
            foreach ($dias as $d) {
                $antes = config_dia((int)$t['id'], $d);
                if ($tema !== null && $tema !== $antes['tema'] && $d >= hoy()) $cambio = true;
                if ($meta === null && $tema === null) {
                    q('DELETE FROM config_diaria WHERE usuario_id = ? AND fecha = ?', [$t['id'], $d]);
                } else {
                    q('INSERT INTO config_diaria (usuario_id, fecha, meta, tema) VALUES (?, ?, ?, ?)
                       ON DUPLICATE KEY UPDATE meta = VALUES(meta), tema = VALUES(tema)', [$t['id'], $d, $meta, $tema]);
                }
            }
            if ($cambio) {
                $titulo = 'Tema para el ' . fecha_corta($fecha) . (count($dias) > 1 ? ' y los ' . (count($dias) - 1) . ' días siguientes' : '');
                notificar((int)$t['id'], 'morado', $titulo, $tema,
                    $fecha === hoy() ? 'mi_dia.php' : 'calendario.php?mes=' . substr($fecha, 0, 7));
            }
        }
        aviso('Configuración guardada para ' . (count($dias) > 1 ? count($dias) . ' días desde el ' : 'el ') . fecha_corta($fecha) . '.');
    }
    ir('metas.php?fecha=' . $fecha);
}

$proximos = q('SELECT c.*, u.nombre FROM config_diaria c JOIN usuarios u ON u.id = c.usuario_id WHERE c.fecha >= ? ORDER BY c.fecha, u.id LIMIT 60', [hoy()])->fetchAll();

cabecera('Metas y temas', 'metas');
?>
<h1>Metas y temas diarios</h1>

<form method="post" class="tarjeta">
  <h2>Meta diaria normal</h2>
  <p class="suave chico">Cantidad de historias que cada trabajadora debe subir todos los días (mínimo <?= META_MINIMA ?>). Los eventos especiales suman encima de esta meta.</p>
  <?= campo_token() ?><input type="hidden" name="accion" value="base"><input type="hidden" name="fecha" value="<?= e($fecha) ?>">
  <div class="form-linea">
    <?php foreach ($ts as $t): ?>
      <label><?= e($t['nombre']) ?> <input type="number" name="base[<?= (int)$t['id'] ?>]" min="<?= META_MINIMA ?>" max="200" value="<?= (int)$t['meta_diaria'] ?>"></label>
    <?php endforeach; ?>
    <button class="boton">Guardar</button>
  </div>
</form>

<form method="post" class="tarjeta">
  <h2>Día específico</h2>
  <?= campo_token() ?><input type="hidden" name="accion" value="dia">
  <div class="form-linea">
    <label>Día <input type="date" name="fecha" value="<?= e($fecha) ?>" onchange="location='metas.php?fecha='+this.value"></label>
    <label>Aplicar también a los días siguientes
      <select name="repetir"><?php foreach ([1 => 'Solo este día', 7 => '7 días', 14 => '14 días', 31 => '31 días'] as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select>
    </label>
  </div>
  <p><b><?= e(ucfirst(fecha_larga($fecha))) ?></b></p>
  <div class="grilla-2">
    <?php foreach ($ts as $t):
        $md = meta_detalle($t, $fecha);
        $c = config_dia((int)$t['id'], $fecha); ?>
      <fieldset>
        <legend><?= e($t['nombre']) ?> · <?= e($t['sucursal']) ?></legend>
        <label>Meta especial para este día (vacío = normal: <?= (int)$t['meta_diaria'] ?>)
          <input type="number" name="meta[<?= (int)$t['id'] ?>]" min="<?= META_MINIMA ?>" max="200" value="<?= e($c['meta'] ?? '') ?>" placeholder="<?= (int)$t['meta_diaria'] ?>">
        </label>
        <label>Tema específico (opcional)
          <textarea name="tema[<?= (int)$t['id'] ?>]" rows="2" maxlength="255" placeholder="Ej: mostrar ofertas de zapatillas"><?= e($c['tema'] ?? '') ?></textarea>
        </label>
        <div class="suave chico">Meta total del día: <b><?= $md['total'] ?></b><?php foreach ($md['extras'] as $x): ?> (incluye +<?= $x['cantidad'] ?> por <?= e($x['nombre']) ?>)<?php endforeach; ?></div>
      </fieldset>
    <?php endforeach; ?>
  </div>
  <button class="boton">Guardar día</button>
</form>

<div class="tarjeta">
  <h2>Próximos días configurados</h2>
  <?php if (!$proximos): ?><p class="vacio">No hay días con meta especial o tema.</p><?php else: ?>
  <div class="tabla-resp"><table class="tabla">
    <thead><tr><th>Día</th><th>Trabajadora</th><th>Meta especial</th><th>Tema</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($proximos as $p): ?>
      <tr><td data-t="Día"><?= e(fecha_corta($p['fecha'])) ?></td><td data-t="Trabajadora"><?= e($p['nombre']) ?></td>
        <td data-t="Meta"><?= $p['meta'] !== null ? (int)$p['meta'] : '<span class="suave">normal</span>' ?></td>
        <td data-t="Tema"><?= e($p['tema'] ?? '') ?></td>
        <td><a class="boton chico gris" href="metas.php?fecha=<?= e($p['fecha']) ?>">Editar</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</div>
<?php pie('metas');
