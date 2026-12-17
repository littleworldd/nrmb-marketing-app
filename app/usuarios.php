<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Admin: crear y modificar cuentas (nombre, usuario, contraseña, sucursal, meta). */
require __DIR__ . '/includes/nucleo.php';
require __DIR__ . '/includes/plantilla.php';
$u = exigir_admin();

if (es_post() && ($_POST['accion'] ?? '') === 'correo') {
    verificar_token();
    $c = trim($_POST['correo'] ?? '');
    if (!filter_var($c, FILTER_VALIDATE_EMAIL)) {
        aviso('Ese correo no es válido.', 'error');
    } else {
        ajuste('correo_admin', $c);
        ajuste('correo_activo', !empty($_POST['activo']) ? '1' : '0');
        if (!empty($_POST['probar'])) {
            $err = correo_prueba();
            aviso($err === '' ? "Correo de prueba enviado a {$c}. Revisa tu bandeja (y Spam)." : "No se pudo enviar: {$err}", $err === '' ? 'ok' : 'error');
        } else {
            aviso('Correo de avisos guardado.');
        }
    }
    ir('usuarios.php');
}

if (es_post()) {
    verificar_token();
    $id = (int)($_POST['id'] ?? 0);
    $usr = trim($_POST['usuario'] ?? '');
    $nombre = $usr; // la app muestra el mismo nombre de usuario con que se ingresa
    $suc = mb_substr(trim($_POST['sucursal'] ?? ''), 0, 80);
    $clave = (string)($_POST['clave'] ?? '');
    $meta = max(META_MINIMA, min(200, (int)($_POST['meta_diaria'] ?? META_MINIMA)));
    $activo = !empty($_POST['activo']) ? 1 : 0;
    $vuelta = 'usuarios.php' . ($id ? '?editar=' . $id : '?nuevo=1');

    $err = '';
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $usr)) $err = 'El usuario debe tener de 3 a 50 caracteres: letras sin tilde, números, punto o guion.';
    elseif ((!$id || $clave !== '') && mb_strlen($clave) < 8) $err = 'La contraseña debe tener al menos 8 caracteres.';
    elseif (q('SELECT COUNT(*) FROM usuarios WHERE usuario = ? AND id <> ?', [$usr, $id])->fetchColumn()) $err = 'Ese nombre de usuario ya existe.';
    if ($err) { aviso($err, 'error'); ir($vuelta); }

    if ($id) {
        $fila = q('SELECT * FROM usuarios WHERE id = ?', [$id])->fetch();
        if (!$fila) ir('usuarios.php');
        if ($fila['rol'] === 'admin') $activo = 1; // la administradora no se puede desactivar
        q('UPDATE usuarios SET nombre = ?, usuario = ?, sucursal = ?, meta_diaria = ?, activo = ? WHERE id = ?',
            [$nombre, $usr, $suc, $meta, $activo, $id]);
        if ($clave !== '') {
            q('UPDATE usuarios SET clave_hash = ? WHERE id = ?', [password_hash($clave, PASSWORD_DEFAULT), $id]);
            if ($id === (int)$u['id']) {
                $_SESSION['huella'] = huella(q('SELECT * FROM usuarios WHERE id = ?', [$id])->fetch());
            }
        }
        aviso("Cuenta de {$nombre} actualizada." . ($clave !== '' ? ' La nueva contraseña ya funciona.' : ''));
    } else {
        q('INSERT INTO usuarios (usuario, nombre, sucursal, rol, clave_hash, meta_diaria, activo, creado) VALUES (?, ?, ?, "trabajadora", ?, ?, ?, ?)',
            [$usr, $nombre, $suc, password_hash($clave, PASSWORD_DEFAULT), $meta, $activo, ahora()]);
        aviso("Cuenta de {$nombre} creada.");
    }
    ir('usuarios.php');
}

$ed = null;
if (!empty($_GET['editar'])) $ed = q('SELECT * FROM usuarios WHERE id = ?', [(int)$_GET['editar']])->fetch() ?: null;
$nuevo = !empty($_GET['nuevo']);
$lista = q('SELECT * FROM usuarios ORDER BY rol = "trabajadora", id')->fetchAll();

cabecera('Usuarios', 'usuarios');
?>
<div class="encabezado"><h1>Usuarios</h1><a class="boton" href="usuarios.php?nuevo=1#formulario">+ Nueva trabajadora</a></div>
<p class="suave">Aquí puedes cambiar usuarios (el nombre que muestra la app), sucursales y contraseñas de cada cuenta. Las contraseñas no se pueden ver (están cifradas): si alguien la olvida, escribe una nueva.</p>

<form method="post" class="tarjeta borde-azul">
  <h2>✉️ Correo de avisos</h2>
  <p class="suave chico">A este correo llega un aviso cada vez que una trabajadora sube, edita o elimina una historia.</p>
  <?= campo_token() ?><input type="hidden" name="accion" value="correo">
  <div class="form-linea">
    <label style="flex:2 1 260px">Correo de la administradora <input type="email" name="correo" required value="<?= e(correo_admin()) ?>"></label>
    <label class="check"><input type="checkbox" name="activo" value="1" <?= correo_activo() ? 'checked' : '' ?>> Enviar avisos</label>
  </div>
  <div class="acciones">
    <button class="boton">Guardar</button>
    <button class="boton gris" name="probar" value="1">Guardar y enviar correo de prueba</button>
  </div>
  <?php if ($ultimo = ajuste('correo_ultimo_error')): ?><p class="motivo chico">Último error de envío: <?= e($ultimo) ?></p><?php endif; ?>
</form>

<div class="grilla-3">
<?php foreach ($lista as $p): ?>
  <div class="tarjeta borde-<?= $p['activo'] ? ($p['rol'] === 'admin' ? 'azul' : 'verde') : 'gris' ?>">
    <div class="encabezado"><h3><?= e($p['nombre']) ?></h3><span class="chip <?= $p['rol'] === 'admin' ? 'azul' : 'verde' ?>"><?= $p['rol'] === 'admin' ? 'Administradora' : 'Trabajadora' ?></span></div>
    <div class="suave">Sucursal: <?= e($p['sucursal']) ?></div>
    <?php if ($p['rol'] === 'trabajadora'): ?><div class="suave">Meta diaria: <?= (int)$p['meta_diaria'] ?></div><?php endif; ?>
    <?php if (!$p['activo']): ?><span class="chip gris">Desactivada</span><?php endif; ?>
    <div class="acciones"><a class="boton chico gris" href="usuarios.php?editar=<?= (int)$p['id'] ?>#formulario">Modificar</a></div>
  </div>
<?php endforeach; ?>
</div>

<?php if ($ed || $nuevo): ?>
<form method="post" class="tarjeta borde-azul" id="formulario" autocomplete="off">
  <h2><?= $ed ? 'Modificar cuenta de ' . e($ed['nombre']) : 'Nueva trabajadora' ?></h2>
  <?= campo_token() ?><?php if ($ed): ?><input type="hidden" name="id" value="<?= (int)$ed['id'] ?>"><?php endif; ?>
  <div class="grilla-2">
    <label>Usuario (es también el nombre que muestra la app) <input name="usuario" required maxlength="50" pattern="[A-Za-z0-9._\-]{3,50}" value="<?= e($ed['usuario'] ?? '') ?>" autocapitalize="none"></label>
    <label>Sucursal <input name="sucursal" maxlength="80" value="<?= e($ed['sucursal'] ?? '') ?>"></label>
    <label><?= $ed ? 'Nueva contraseña (vacío = no cambiar)' : 'Contraseña (mínimo 8)' ?> <input name="clave" type="text" minlength="8" <?= $ed ? '' : 'required' ?> autocomplete="new-password"></label>
    <?php if (!$ed || $ed['rol'] === 'trabajadora'): ?>
      <label>Meta diaria de historias <input type="number" name="meta_diaria" min="<?= META_MINIMA ?>" max="200" value="<?= (int)($ed['meta_diaria'] ?? META_MINIMA) ?>"></label>
      <label class="check"><input type="checkbox" name="activo" value="1" <?= ($ed['activo'] ?? 1) ? 'checked' : '' ?>> Cuenta activa (si la desactivas no podrá ingresar)</label>
    <?php else: ?>
      <input type="hidden" name="activo" value="1"><input type="hidden" name="meta_diaria" value="<?= (int)$ed['meta_diaria'] ?>">
    <?php endif; ?>
  </div>
  <button class="boton">Guardar</button> <a class="boton gris" href="usuarios.php">Cancelar</a>
</form>
<?php endif; ?>
<?php pie('usuarios');
