<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Admin: eventos especiales con cantidades adicionales por trabajadora. */
require __DIR__ . '/includes/nucleo.php';
require __DIR__ . '/includes/plantilla.php';
$u = exigir_admin();
$ts = trabajadoras();

if (es_post()) {
    verificar_token();
    $acc = $_POST['accion'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($acc === 'guardar') {
        $nombre = mb_substr(trim($_POST['nombre'] ?? ''), 0, 120);
        $desc = mb_substr(trim($_POST['descripcion'] ?? ''), 0, 500);
        $ini = $_POST['fecha_inicio'] ?? '';
        $fin = trim($_POST['fecha_fin'] ?? '');
        $fin = $fin === '' ? null : $fin;
        $def = max(0, min(100, (int)($_POST['extra_defecto'] ?? 0)));
        if ($nombre === '' || !fecha_valida($ini) || ($fin !== null && (!fecha_valida($fin) || $fin < $ini))) {
            aviso('Revisa los datos: el nombre y la fecha de inicio son obligatorios, y el término no puede ser antes del inicio.', 'error');
            ir('eventos.php' . ($id ? '?editar=' . $id : ''));
        }
        if ($id) {
            q('UPDATE eventos SET nombre = ?, descripcion = ?, fecha_inicio = ?, fecha_fin = ?, extra_defecto = ? WHERE id = ?',
                [$nombre, $desc, $ini, $fin, $def, $id]);
        } else {
            q('INSERT INTO eventos (nombre, descripcion, fecha_inicio, fecha_fin, extra_defecto, creado) VALUES (?, ?, ?, ?, ?, ?)',
                [$nombre, $desc, $ini, $fin, $def, ahora()]);
            $id = (int)db()->lastInsertId();
        }
        foreach ($ts as $t) {
            $v = trim((string)($_POST['extra'][$t['id']] ?? ''));
            if ($v === '') q('DELETE FROM evento_extras WHERE evento_id = ? AND usuario_id = ?', [$id, $t['id']]);
            else q('INSERT INTO evento_extras (evento_id, usuario_id, cantidad) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE cantidad = VALUES(cantidad)',
                [$id, $t['id'], max(0, min(100, (int)$v))]);
        }
        mantenimiento(true); // envía de inmediato los avisos si el evento está a 7 días o menos
        aviso('Evento guardado. Las trabajadoras lo verán en su calendario.');
    } elseif ($acc === 'borrar' && $id) {
        q('DELETE FROM evento_extras WHERE evento_id = ?', [$id]);
        q('DELETE FROM eventos WHERE id = ?', [$id]);
        aviso('Evento eliminado.');
    }
    ir('eventos.php');
}

$ed = null;
if (!empty($_GET['editar'])) $ed = q('SELECT * FROM eventos WHERE id = ?', [(int)$_GET['editar']])->fetch() ?: null;
$extras = [];
if ($ed) foreach (q('SELECT * FROM evento_extras WHERE evento_id = ?', [$ed['id']]) as $x) $extras[(int)$x['usuario_id']] = (int)$x['cantidad'];

$lista = q('SELECT * FROM eventos ORDER BY (COALESCE(fecha_fin, fecha_inicio) < ?), fecha_inicio', [hoy()])->fetchAll();

cabecera('Eventos', 'eventos');
?>
<h1>Eventos especiales</h1>
<form method="post" class="tarjeta borde-azul" id="formulario">
  <h2><?= $ed ? 'Editar evento' : 'Nuevo evento' ?></h2>
  <?= campo_token() ?><input type="hidden" name="accion" value="guardar"><?php if ($ed): ?><input type="hidden" name="id" value="<?= (int)$ed['id'] ?>"><?php endif; ?>
  <div class="grilla-2">
    <label>Nombre del evento * <input name="nombre" required maxlength="120" value="<?= e($ed['nombre'] ?? '') ?>" placeholder="Ej: Cyber Day"></label>
    <label>Descripción (opcional) <input name="descripcion" maxlength="500" value="<?= e($ed['descripcion'] ?? '') ?>"></label>
    <label>Fecha de inicio * <input type="date" name="fecha_inicio" required value="<?= e($ed['fecha_inicio'] ?? '') ?>"></label>
    <label>Fecha de término (opcional, vacío = dura 1 día) <input type="date" name="fecha_fin" value="<?= e($ed['fecha_fin'] ?? '') ?>"></label>
  </div>
  <fieldset>
    <legend>Historias adicionales por día durante el evento</legend>
    <div class="form-linea">
      <label>Para todas <input type="number" name="extra_defecto" min="0" max="100" value="<?= (int)($ed['extra_defecto'] ?? 0) ?>"></label>
      <?php foreach ($ts as $t): ?>
        <label><?= e($t['nombre']) ?> (vacío = igual que todas) <input type="number" name="extra[<?= (int)$t['id'] ?>]" min="0" max="100" value="<?= isset($extras[(int)$t['id']]) ? $extras[(int)$t['id']] : '' ?>"></label>
      <?php endforeach; ?>
    </div>
    <p class="suave chico">Ejemplo: si la meta normal es 5 y pones 3 adicionales, ese día la meta será 8. Las trabajadoras reciben un aviso 1 semana antes y el día que comienza.</p>
  </fieldset>
  <button class="boton"><?= $ed ? 'Guardar cambios' : 'Crear evento' ?></button>
  <?php if ($ed): ?><a class="boton gris" href="eventos.php">Cancelar</a><?php endif; ?>
</form>

<h2>Todos los eventos</h2>
<?php if (!$lista): ?><p class="vacio">Aún no hay eventos.</p><?php endif; ?>
<div class="grilla-2">
<?php foreach ($lista as $e):
    $finR = $e['fecha_fin'] ?? $e['fecha_inicio'];
    $est = $finR < hoy() ? ['gris', 'Finalizado'] : ($e['fecha_inicio'] <= hoy() ? ['verde', 'En curso'] : ['azul', 'Próximo']); ?>
  <div class="tarjeta borde-<?= $est[0] ?>">
    <div class="encabezado"><b><?= e($e['nombre']) ?></b><span class="chip <?= $est[0] ?>"><?= $est[1] ?></span></div>
    <div class="suave"><?= e(fecha_corta($e['fecha_inicio'])) ?><?= $e['fecha_fin'] && $e['fecha_fin'] !== $e['fecha_inicio'] ? ' al ' . e(fecha_corta($e['fecha_fin'])) : ' (1 día)' ?></div>
    <?php if ($e['descripcion']): ?><div><?= e($e['descripcion']) ?></div><?php endif; ?>
    <div class="fila-chips"><?php foreach ($ts as $t): ?><span class="chip gris"><?= e($t['nombre']) ?>: +<?= extra_de_evento($e, (int)$t['id']) ?>/día</span><?php endforeach; ?></div>
    <div class="acciones">
      <a class="boton chico gris" href="eventos.php?editar=<?= (int)$e['id'] ?>#formulario">Editar</a>
      <form method="post" onsubmit="return confirm(<?= e(json_encode('¿Eliminar el evento ' . $e['nombre'] . '?')) ?>)"><?= campo_token() ?><input type="hidden" name="accion" value="borrar"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>"><button class="boton chico rojo">Eliminar</button></form>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php pie('eventos');
