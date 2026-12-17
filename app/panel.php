<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Admin: panel general. */
require __DIR__ . '/includes/nucleo.php';
require __DIR__ . '/includes/plantilla.php';
$u = exigir_admin();

if (es_post()) {
    verificar_token();
    $acc = $_POST['accion'] ?? '';
    if ($acc === 'desbloquear') {
        $tid = (int)($_POST['trabajadora'] ?? 0);
        $f = $_POST['fecha'] ?? '';
        $horas = max(1, min(72, (int)($_POST['horas'] ?? 2)));
        $t = q('SELECT * FROM usuarios WHERE id = ? AND rol = "trabajadora"', [$tid])->fetch();
        if (!$t || !fecha_valida($f) || $f > hoy()) {
            aviso('Datos inválidos para el desbloqueo.', 'error');
        } else {
            $hasta = date('Y-m-d H:i:s', strtotime("+{$horas} hours"));
            q('INSERT INTO desbloqueos (usuario_id, fecha, hasta, creado) VALUES (?, ?, ?, ?)', [$tid, $f, $hasta, ahora()]);
            notificar($tid, 'amarillo', 'Día desbloqueado',
                'La administradora te abrió el ' . fecha_larga($f) . ' para modificar hasta las ' . hora_corta($hasta)
                . ($hasta > date('Y-m-d 23:59:59') ? ' del ' . fecha_corta($hasta) : '') . '.',
                'mi_dia.php' . ($f !== hoy() ? '?fecha=' . $f : ''));
            aviso("Listo: {$t['nombre']} puede modificar el " . fecha_corta($f) . ' hasta las ' . hora_corta($hasta) . '.');
        }
    } elseif ($acc === 'bloquear') {
        q('UPDATE desbloqueos SET hasta = ? WHERE id = ?', [ahora(), (int)($_POST['id'] ?? 0)]);
        aviso('Desbloqueo cancelado.');
    }
    ir('panel.php');
}

$ts = trabajadoras();
$hoy = hoy();
$cerrado = ahora() >= cierre_de($hoy);
$rojas = q('SELECT * FROM notificaciones WHERE usuario_id = ? AND nivel = "rojo" AND leida = 0 ORDER BY id DESC LIMIT 10', [$u['id']])->fetchAll();
$pend = pendientes_revision();
$proximos = q('SELECT * FROM eventos WHERE COALESCE(fecha_fin, fecha_inicio) >= ? ORDER BY fecha_inicio LIMIT 5', [$hoy])->fetchAll();
$desb = q('SELECT d.*, u.nombre FROM desbloqueos d JOIN usuarios u ON u.id = d.usuario_id WHERE d.hasta > ? ORDER BY d.hasta', [ahora()])->fetchAll();

cabecera('Panel', 'panel');
?>
<div class="encabezado">
  <h1>Hola, <?= e($u['nombre']) ?></h1>
  <span class="chip <?= $cerrado ? 'rojo' : 'verde' ?>"><?= ucfirst(fecha_larga($hoy)) ?> · <?= $cerrado ? 'día cerrado' : 'abierto hasta las ' . HORA_CIERRE ?></span>
</div>

<?php if ($rojas): ?>
  <div class="tarjeta fondo-rojo borde-rojo">
    <h2 class="rojo-txt">⚠️ Tareas pendientes (<?= count($rojas) ?>)</h2>
    <?php foreach ($rojas as $n): ?><div class="linea-alerta"><b><?= e($n['titulo']) ?></b> · <?= e($n['mensaje']) ?></div><?php endforeach; ?>
    <a class="boton chico rojo" href="notificaciones.php?ver=rojas">Ver y marcar como vistas</a>
  </div>
<?php endif; ?>

<?php if ($pend): ?>
  <a class="tarjeta fondo-amarillo borde-amarillo enlace-tarjeta" href="revisar.php">🎬 Tienes <b><?= $pend ?></b> video<?= $pend > 1 ? 's' : '' ?> por revisar →</a>
<?php endif; ?>

<h2>Hoy</h2>
<div class="grilla-3">
<?php foreach ($ts as $t):
    $md = meta_detalle($t, $hoy);
    $c = conteo((int)$t['id'], $hoy);
    $faltan = max(0, $md['total'] - $c['validas']); ?>
  <div class="tarjeta borde-<?= $faltan ? ($cerrado ? 'rojo' : 'amarillo') : 'verde' ?>">
    <div class="encabezado"><h3><?= e($t['nombre']) ?></h3><?php if ($t['sucursal'] !== $t['nombre']): ?><span class="suave"><?= e($t['sucursal']) ?></span><?php endif; ?></div>
    <div class="numero"><b><?= $c['validas'] ?></b> / <?= $md['total'] ?></div>
    <?= barra($c['validas'], $md['total']) ?>
    <div class="fila-chips">
      <span class="chip verde"><?= $c['aprobado'] ?> aprobadas</span>
      <span class="chip amarillo"><?= $c['pendiente'] ?> por revisar</span>
      <span class="chip rojo"><?= $c['rechazado'] ?> rechazadas</span>
    </div>
    <div class="estado-meta"><?= $faltan ? "Le faltan <b>{$faltan}</b>" : '✅ Meta cumplida' ?></div>
    <?php if ($md['tema']): ?><div class="suave chico">💡 Tema: <?= e($md['tema']) ?></div><?php endif; ?>
    <div class="acciones">
      <a class="boton chico gris" href="revisar.php?trabajadora=<?= (int)$t['id'] ?>&fecha=<?= $hoy ?>&estado=todos">Ver historias</a>
      <a class="boton chico gris" href="metas.php?fecha=<?= $hoy ?>">Meta y tema</a>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$ts): ?><p class="vacio">No hay trabajadoras activas. Créalas en <a href="usuarios.php">Usuarios</a>.</p><?php endif; ?>
</div>

<div class="grilla-2">
  <div class="tarjeta">
    <h2>🔓 Abrir modificaciones fuera de horario</h2>
    <p class="suave chico">Después de las <?= HORA_CIERRE ?> las trabajadoras no pueden modificar. Aquí puedes abrirle un día a una trabajadora en específico.</p>
    <form method="post" class="form-linea">
      <?= campo_token() ?><input type="hidden" name="accion" value="desbloquear">
      <label>Trabajadora <select name="trabajadora"><?php foreach ($ts as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['nombre']) ?></option><?php endforeach; ?></select></label>
      <label>Día <input type="date" name="fecha" value="<?= $cerrado ? $hoy : date('Y-m-d', strtotime('-1 day')) ?>" max="<?= $hoy ?>"></label>
      <label>Durante <select name="horas"><?php foreach ([1, 2, 3, 6, 12, 24, 48] as $h): ?><option value="<?= $h ?>" <?= $h === 2 ? 'selected' : '' ?>><?= $h ?> hora<?= $h > 1 ? 's' : '' ?></option><?php endforeach; ?></select></label>
      <button class="boton">Desbloquear</button>
    </form>
    <?php if ($desb): ?>
      <h3>Desbloqueos activos</h3>
      <?php foreach ($desb as $d): ?>
        <div class="linea-desbloqueo">
          <span><b><?= e($d['nombre']) ?></b> · día <?= e(fecha_corta($d['fecha'])) ?> · hasta <?= e(fecha_corta($d['hasta'])) ?> <?= e(hora_corta($d['hasta'])) ?></span>
          <form method="post"><?= campo_token() ?><input type="hidden" name="accion" value="bloquear"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>"><button class="boton chico rojo">Cerrar ya</button></form>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="tarjeta">
    <h2>📅 Próximos eventos</h2>
    <?php if (!$proximos): ?><p class="vacio">No hay eventos próximos.</p><?php endif; ?>
    <?php foreach ($proximos as $e):
        $dias = (int)round((strtotime($e['fecha_inicio']) - strtotime($hoy)) / 86400); ?>
      <div class="linea-evento">
        <b><?= e($e['nombre']) ?></b>
        <span class="chip azul"><?= $dias > 0 ? "en {$dias} día" . ($dias > 1 ? 's' : '') : 'en curso' ?></span>
        <div class="suave chico"><?= e(fecha_corta($e['fecha_inicio'])) ?><?= $e['fecha_fin'] ? ' – ' . e(fecha_corta($e['fecha_fin'])) : '' ?></div>
      </div>
    <?php endforeach; ?>
    <a class="boton chico gris" href="eventos.php">Gestionar eventos</a>
  </div>
</div>
<?php pie('panel');
