<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Trabajadora: registrar las historias del día. */
require __DIR__ . '/includes/nucleo.php';
require __DIR__ . '/includes/plantilla.php';
$u = exigir_trabajadora();
$uid = (int)$u['id'];

$fecha = $_GET['fecha'] ?? $_POST['fecha'] ?? hoy();
if (!fecha_valida($fecha) || ($fecha !== hoy() && !desbloqueo_vigente($uid, $fecha))) $fecha = hoy();
$abierto = dia_abierto($uid, $fecha);
$volver = 'mi_dia.php' . ($fecha !== hoy() ? '?fecha=' . $fecha : '');

if (es_post()) {
    verificar_token();
    if (!$abierto) {
        aviso('El día está cerrado. Solo la administradora puede abrirlo.', 'error');
        ir($volver);
    }
    $acc = $_POST['accion'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($acc === 'guardar') {
        $antes = conteo($uid, $fecha)['validas'];
        $red = in_array($_POST['red'] ?? '', REDES, true) ? $_POST['red'] : 'Otra';
        $enlace = trim($_POST['enlace'] ?? '');
        $com = mb_substr(trim($_POST['comentario'] ?? ''), 0, 255);
        if (!filter_var($enlace, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $enlace) || strlen($enlace) > 500) {
            aviso('El enlace no es válido. Copia el link completo del video (debe empezar con https://).', 'error');
            ir($volver);
        }
        if ($id) {
            // Solo se puede editar si aún no está aprobada; al editar vuelve a revisión
            $n = q('UPDATE historias SET red = ?, enlace = ?, comentario = ?, estado = "pendiente", motivo = "", actualizado = ?
                    WHERE id = ? AND usuario_id = ? AND fecha = ? AND estado <> "aprobado"',
                [$red, $enlace, $com, ahora(), $id, $uid, $fecha])->rowCount();
            aviso($n ? 'Historia actualizada. Quedó por revisar.' : 'No se pudo editar (ya fue aprobada).', $n ? 'ok' : 'error');
            if ($n) correo_movimiento($u, 'editada', ['red' => $red, 'enlace' => $enlace, 'comentario' => $com], $fecha);
        } else {
            $dup = q('SELECT COUNT(*) FROM historias WHERE usuario_id = ? AND fecha = ? AND enlace = ?', [$uid, $fecha, $enlace])->fetchColumn();
            if ($dup) {
                aviso('Ese enlace ya lo registraste hoy.', 'error');
                ir($volver);
            }
            q('INSERT INTO historias (usuario_id, fecha, red, enlace, comentario, estado, creado) VALUES (?, ?, ?, ?, ?, "pendiente", ?)',
                [$uid, $fecha, $red, $enlace, $com, ahora()]);
            aviso('¡Historia registrada!');
            correo_movimiento($u, 'nueva', ['red' => $red, 'enlace' => $enlace, 'comentario' => $com], $fecha);
        }
        // Aviso a la admin cuando completa la meta del día
        $meta = meta_del_dia($u, $fecha);
        if ($antes < $meta && conteo($uid, $fecha)['validas'] >= $meta) {
            $fuera = $fecha !== hoy();
            notificar_admins('verde', "{$u['nombre']} completó su meta" . ($fuera ? ' (día desbloqueado)' : ''),
                "{$u['nombre']} registró sus {$meta} historias del " . fecha_larga($fecha) . '.', 'revisar.php', "cumple-{$uid}-{$fecha}");
        }
    } elseif ($acc === 'borrar' && $id) {
        $h = q('SELECT * FROM historias WHERE id = ? AND usuario_id = ? AND fecha = ? AND estado <> "aprobado"', [$id, $uid, $fecha])->fetch();
        $n = q('DELETE FROM historias WHERE id = ? AND usuario_id = ? AND fecha = ? AND estado <> "aprobado"', [$id, $uid, $fecha])->rowCount();
        if ($n && $h) correo_movimiento($u, 'eliminada', $h, $fecha);
        aviso($n ? 'Historia eliminada.' : 'No se pudo eliminar (ya fue aprobada).', $n ? 'ok' : 'error');
    }
    ir($volver);
}

$md = meta_detalle($u, $fecha);
$c = conteo($uid, $fecha);
$lista = q('SELECT * FROM historias WHERE usuario_id = ? AND fecha = ? ORDER BY id', [$uid, $fecha])->fetchAll();
$editar = null;
if (isset($_GET['editar'])) {
    foreach ($lista as $h) if ((int)$h['id'] === (int)$_GET['editar'] && $h['estado'] !== 'aprobado') $editar = $h;
}
$otros = array_filter(dias_desbloqueados($uid), fn($d) => $d['fecha'] !== hoy());
$faltan = max(0, $md['total'] - $c['validas']);
$eventos = eventos_del_dia($fecha);
$desb = desbloqueo_vigente($uid, $fecha);
$limite = ($fecha === hoy() && ahora() < cierre_de($fecha)) ? max(cierre_de($fecha), $desb['hasta'] ?? '') : ($desb['hasta'] ?? cierre_de($fecha));

cabecera('Mi día', 'mi_dia');
?>
<?php if ($otros || $fecha !== hoy()): ?>
  <div class="alerta alerta-info">
    La administradora te abrió días anteriores:
    <div class="fila-chips">
      <a class="chip <?= $fecha === hoy() ? 'azul' : 'gris' ?>" href="mi_dia.php">Hoy</a>
      <?php foreach ($otros as $d): ?>
        <a class="chip <?= $fecha === $d['fecha'] ? 'azul' : 'gris' ?>" href="mi_dia.php?fecha=<?= e($d['fecha']) ?>"><?= e(fecha_corta($d['fecha'])) ?> (hasta <?= e(hora_corta($d['hasta'])) ?>)</a>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<h1 class="titulo-dia"><?= e(ucfirst(fecha_larga($fecha))) ?></h1>

<?php foreach ($eventos as $ev): ?>
  <div class="tarjeta borde-azul"><b>🎉 Evento: <?= e($ev['nombre']) ?></b>
    <?php if ($ev['descripcion']): ?><div class="suave"><?= e($ev['descripcion']) ?></div><?php endif; ?>
  </div>
<?php endforeach; ?>

<?php if ($md['tema']): ?>
  <div class="tarjeta borde-morado"><div class="etiqueta morado">Tema del día</div><?= nl2br(e($md['tema'])) ?></div>
<?php endif; ?>

<div class="tarjeta meta-grande <?= $faltan ? '' : 'cumplida' ?>">
  <div class="numero"><b><?= $c['validas'] ?></b> / <?= $md['total'] ?></div>
  <div class="suave">historias registradas</div>
  <?= barra($c['validas'], $md['total']) ?>
  <div class="estado-meta"><?= $faltan ? "Te faltan <b>{$faltan}</b>" : '✅ ¡Meta cumplida!' ?></div>
  <?php if ($md['extras']): ?>
    <div class="suave chico">Meta base <?= $md['base'] ?><?php foreach ($md['extras'] as $x): ?> + <?= $x['cantidad'] ?> por <?= e($x['nombre']) ?><?php endforeach; ?></div>
  <?php endif; ?>
  <div class="reloj <?= $abierto ? '' : 'cerrado' ?>" data-segundos="<?= $abierto ? max(0, strtotime($limite) - time()) : '' ?>">
    <?php if (!$abierto): ?>🔒 Día cerrado. Solo la administradora puede abrirlo.
    <?php else: ?>⏰ Puedes registrar hasta las <?= e(hora_corta($limite)) ?><?= substr($limite, 0, 10) !== $fecha ? ' del ' . e(fecha_corta($limite)) : '' ?> <span class="cuenta-regresiva"></span><?php endif; ?>
  </div>
</div>

<?php if ($abierto): ?>
<form method="post" class="tarjeta" id="formulario">
  <h2><?= $editar ? 'Editar historia' : 'Registrar historia' ?></h2>
  <?= campo_token() ?>
  <input type="hidden" name="accion" value="guardar">
  <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
  <?php if ($editar): ?><input type="hidden" name="id" value="<?= (int)$editar['id'] ?>"><?php endif; ?>
  <label>Red social
    <select name="red">
      <?php foreach (REDES as $r): ?><option <?= ($editar['red'] ?? 'Instagram') === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?>
    </select>
  </label>
  <label>Enlace del video
    <input name="enlace" type="url" inputmode="url" required placeholder="https://..." value="<?= e($editar['enlace'] ?? '') ?>">
  </label>
  <label>Comentario (opcional)
    <input name="comentario" maxlength="255" value="<?= e($editar['comentario'] ?? '') ?>">
  </label>
  <button class="boton grande"><?= $editar ? 'Guardar cambios' : '+ Agregar historia' ?></button>
  <?php if ($editar): ?><a class="boton gris grande" href="<?= e($volver) ?>">Cancelar</a><?php endif; ?>
</form>
<?php endif; ?>

<h2>Registradas (<?= count($lista) ?>)</h2>
<?php if (!$lista): ?><p class="vacio">Aún no registras historias este día.</p><?php endif; ?>
<?php foreach ($lista as $i => $h): ?>
  <div class="tarjeta historia borde-<?= ['pendiente' => 'amarillo', 'aprobado' => 'verde', 'rechazado' => 'rojo'][$h['estado']] ?>">
    <div class="historia-top">
      <b>#<?= $i + 1 ?> · <?= e($h['red']) ?></b> <?= chip_estado($h['estado']) ?>
    </div>
    <a class="enlace" href="<?= e($h['enlace']) ?>" target="_blank" rel="noopener noreferrer"><?= e($h['enlace']) ?></a>
    <?php if ($h['comentario']): ?><div class="suave"><?= e($h['comentario']) ?></div><?php endif; ?>
    <?php if ($h['estado'] === 'rechazado'): ?>
      <div class="motivo">❌ Rechazada<?= $h['motivo'] ? ': ' . e($h['motivo']) : '' ?>. No cuenta para la meta; corrígela o sube otra.</div>
    <?php endif; ?>
    <?php if ($abierto && $h['estado'] !== 'aprobado'): ?>
      <div class="acciones">
        <a class="boton chico gris" href="<?= e($volver) ?><?= $fecha !== hoy() ? '&' : '?' ?>editar=<?= (int)$h['id'] ?>#formulario">Editar</a>
        <form method="post" onsubmit="return confirm('¿Eliminar esta historia?')">
          <?= campo_token() ?><input type="hidden" name="accion" value="borrar"><input type="hidden" name="id" value="<?= (int)$h['id'] ?>"><input type="hidden" name="fecha" value="<?= e($fecha) ?>">
          <button class="boton chico rojo">Eliminar</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php pie('mi_dia');
