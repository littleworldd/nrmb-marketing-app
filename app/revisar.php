<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Admin: aprobar y rechazar videos. */
require __DIR__ . '/includes/nucleo.php';
require __DIR__ . '/includes/plantilla.php';
$u = exigir_admin();

$estado = $_GET['estado'] ?? 'pendiente';
if (!in_array($estado, ['pendiente', 'aprobado', 'rechazado', 'todos'], true)) $estado = 'pendiente';
$tid = (int)($_GET['trabajadora'] ?? 0);
$fecha = fecha_valida($_GET['fecha'] ?? '') ? $_GET['fecha'] : '';
$qs = http_build_query(array_filter(['estado' => $estado, 'trabajadora' => $tid ?: null, 'fecha' => $fecha ?: null]));

if (es_post()) {
    verificar_token();
    $acc = $_POST['accion'] ?? '';
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    if (!empty($_POST['id'])) $ids = [(int)$_POST['id']];
    $motivo = mb_substr(trim($_POST['motivo'] ?? ''), 0, 255);
    if ($ids && in_array($acc, ['aprobar', 'rechazar', 'pendiente'], true)) {
        $nuevo = ['aprobar' => 'aprobado', 'rechazar' => 'rechazado', 'pendiente' => 'pendiente'][$acc];
        foreach ($ids as $id) {
            $h = q('SELECT h.*, u.nombre FROM historias h JOIN usuarios u ON u.id = h.usuario_id WHERE h.id = ?', [$id])->fetch();
            if (!$h) continue;
            q('UPDATE historias SET estado = ?, motivo = ?, revisado = ? WHERE id = ?',
                [$nuevo, $nuevo === 'rechazado' ? $motivo : '', ahora(), $id]);
            if ($nuevo === 'rechazado') {
                notificar((int)$h['usuario_id'], 'rojo', 'Video rechazado',
                    "Tu historia de {$h['red']} del " . fecha_larga($h['fecha']) . ' fue rechazada' . ($motivo ? ": {$motivo}" : '.')
                    . ' No cuenta para la meta; corrígela o sube otra mientras el día esté abierto.',
                    'mi_dia.php' . ($h['fecha'] !== hoy() ? '?fecha=' . $h['fecha'] : ''));
            }
        }
        aviso(count($ids) . ' video' . (count($ids) > 1 ? 's' : '') . ' ' . ['aprobado' => 'aprobado', 'rechazado' => 'rechazado', 'pendiente' => 'devuelto a revisión'][$nuevo] . (count($ids) > 1 ? 's' : '') . '.');
    }
    ir('revisar.php?' . $qs);
}

$where = [];
$p = [];
if ($estado !== 'todos') { $where[] = 'h.estado = ?'; $p[] = $estado; }
if ($tid) { $where[] = 'h.usuario_id = ?'; $p[] = $tid; }
if ($fecha) { $where[] = 'h.fecha = ?'; $p[] = $fecha; }
$sql = 'SELECT h.*, u.nombre, u.sucursal FROM historias h JOIN usuarios u ON u.id = h.usuario_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY h.fecha DESC, u.id, h.id LIMIT 300';
$lista = q($sql, $p)->fetchAll();

cabecera('Revisar videos', 'revisar');
?>
<h1>Revisar videos</h1>
<form class="filtros" method="get">
  <label>Estado <select name="estado" onchange="this.form.submit()">
    <?php foreach (['pendiente' => 'Por revisar', 'aprobado' => 'Aprobados', 'rechazado' => 'Rechazados', 'todos' => 'Todos'] as $k => $v): ?>
      <option value="<?= $k ?>" <?= $estado === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
  </select></label>
  <label>Trabajadora <select name="trabajadora" onchange="this.form.submit()"><option value="">Todas</option>
    <?php foreach (trabajadoras(false) as $t): ?><option value="<?= (int)$t['id'] ?>" <?= $tid === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
  </select></label>
  <label>Día <input type="date" name="fecha" value="<?= e($fecha) ?>" onchange="this.form.submit()"></label>
  <?php if ($fecha || $tid || $estado !== 'pendiente'): ?><a class="boton chico gris" href="revisar.php">Limpiar</a><?php endif; ?>
</form>

<?php if (!$lista): ?><p class="vacio"><?= $estado === 'pendiente' ? '🎉 No hay videos por revisar.' : 'No hay videos con estos filtros.' ?></p><?php endif; ?>

<?php if ($lista): ?>
<form method="post" id="masivo">
  <?= campo_token() ?>
  <div class="barra-masiva">
    <label class="check"><input type="checkbox" id="marcar-todos"> Seleccionar todos</label>
    <button class="boton chico verde" name="accion" value="aprobar">✓ Aprobar seleccionados</button>
    <button class="boton chico rojo" name="accion" value="rechazar">✕ Rechazar seleccionados</button>
  </div>
</form>
<div class="tabla-resp">
<table class="tabla">
  <thead><tr><th></th><th>Día</th><th>Trabajadora</th><th>Red</th><th>Video</th><th>Estado</th><th>Acciones</th></tr></thead>
  <tbody>
  <?php foreach ($lista as $h): ?>
    <tr class="fila-<?= e($h['estado']) ?>">
      <td data-t=""><input type="checkbox" name="ids[]" value="<?= (int)$h['id'] ?>" form="masivo" class="sel"></td>
      <td data-t="Día"><span><?= e(fecha_corta($h['fecha'])) ?> <span class="suave chico"><?= e(hora_corta($h['creado'])) ?></span></span></td>
      <td data-t="Trabajadora"><b><?= e($h['nombre']) ?></b></td>
      <td data-t="Red"><?= e($h['red']) ?></td>
      <td data-t="Video" class="celda-enlace"><a href="<?= e($h['enlace']) ?>" target="_blank" rel="noopener noreferrer">▶ Abrir video</a>
        <?php if ($h['comentario']): ?><div class="suave chico"><?= e($h['comentario']) ?></div><?php endif; ?>
        <?php if ($h['motivo']): ?><div class="motivo chico">Motivo: <?= e($h['motivo']) ?></div><?php endif; ?></td>
      <td data-t="Estado"><?= chip_estado($h['estado']) ?></td>
      <td data-t="Acciones">
        <div class="acciones">
          <?php if ($h['estado'] !== 'aprobado'): ?>
            <form method="post"><?= campo_token() ?><input type="hidden" name="id" value="<?= (int)$h['id'] ?>"><button class="boton chico verde" name="accion" value="aprobar">✓ Aprobar</button></form>
          <?php endif; ?>
          <?php if ($h['estado'] !== 'rechazado'): ?>
            <form method="post" class="form-rechazo"><?= campo_token() ?><input type="hidden" name="id" value="<?= (int)$h['id'] ?>">
              <input name="motivo" placeholder="Motivo (opcional)" maxlength="255">
              <button class="boton chico rojo" name="accion" value="rechazar">✕ Rechazar</button></form>
          <?php endif; ?>
          <?php if ($h['estado'] !== 'pendiente'): ?>
            <form method="post"><?= campo_token() ?><input type="hidden" name="id" value="<?= (int)$h['id'] ?>"><button class="boton chico gris" name="accion" value="pendiente">↺ Deshacer</button></form>
          <?php endif; ?>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php pie('revisar');
