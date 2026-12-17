<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Notificaciones (admin y trabajadoras). */
require __DIR__ . '/includes/nucleo.php';
require __DIR__ . '/includes/plantilla.php';
$u = exigir_login();
$uid = (int)$u['id'];

if (es_post()) {
    verificar_token();
    if (($_POST['accion'] ?? '') === 'borrar_leidas') {
        q('DELETE FROM notificaciones WHERE usuario_id = ? AND leida = 1', [$uid]);
        aviso('Notificaciones leídas eliminadas.');
    }
    ir('notificaciones.php');
}

$filtro = $_GET['ver'] ?? 'todas';
$sql = 'SELECT * FROM notificaciones WHERE usuario_id = ?' . ($filtro === 'rojas' ? ' AND nivel = "rojo"' : '') . ' ORDER BY leida, id DESC LIMIT 200';
$lista = q($sql, [$uid])->fetchAll();
// Al abrir la página quedan marcadas como leídas
q('UPDATE notificaciones SET leida = 1 WHERE usuario_id = ? AND leida = 0', [$uid]);

$iconos = ['rojo' => '⚠️', 'amarillo' => '🔔', 'verde' => '✅', 'azul' => '📅', 'morado' => '💡', 'gris' => 'ℹ️'];
cabecera('Notificaciones', 'notificaciones');
?>
<div class="encabezado">
  <h1>Notificaciones</h1>
  <form method="post"><?= campo_token() ?><input type="hidden" name="accion" value="borrar_leidas"><button class="boton chico gris">Borrar leídas</button></form>
</div>
<?php if ($u['rol'] === 'admin'): ?>
  <div class="fila-chips">
    <a class="chip <?= $filtro !== 'rojas' ? 'azul' : 'gris' ?>" href="notificaciones.php">Todas</a>
    <a class="chip <?= $filtro === 'rojas' ? 'rojo' : 'gris' ?>" href="notificaciones.php?ver=rojas">Solo faltas</a>
  </div>
  <p class="suave chico">Colores: <span class="chip rojo">falta de tareas</span> <span class="chip verde">meta cumplida</span> <span class="chip azul">eventos</span></p>
<?php endif; ?>
<?php if (!$lista): ?><p class="vacio">No tienes notificaciones.</p><?php endif; ?>
<?php foreach ($lista as $n): ?>
  <div class="tarjeta notificacion borde-<?= e($n['nivel']) ?> <?= $n['leida'] ? '' : 'nueva' ?> fondo-<?= e($n['nivel']) ?>">
    <div class="notif-top">
      <b><?= $iconos[$n['nivel']] ?? '' ?> <?= e($n['titulo']) ?></b>
      <?php if (!$n['leida']): ?><span class="chip <?= e($n['nivel']) ?>">Nueva</span><?php endif; ?>
    </div>
    <div><?= e($n['mensaje']) ?></div>
    <div class="suave chico"><?= e(fecha_corta($n['creado'])) ?> <?= e(hora_corta($n['creado'])) ?>
      <?php if ($n['enlace']): ?> · <a href="<?= e($n['enlace']) ?>">Ver</a><?php endif; ?></div>
  </div>
<?php endforeach; ?>
<?php pie('notificaciones');
