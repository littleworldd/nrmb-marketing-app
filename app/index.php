<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Inicio de sesión */
require __DIR__ . '/includes/nucleo.php';
require __DIR__ . '/includes/plantilla.php';

if ($u = yo()) ir($u['rol'] === 'admin' ? 'panel.php' : 'mi_dia.php');

$error = '';
if (es_post()) {
    verificar_token();
    $ip = substr($_SERVER['REMOTE_ADDR'] ?? '?', 0, 45);
    $recientes = (int)q('SELECT COUNT(*) FROM intentos WHERE ip = ? AND momento > ?',
        [$ip, date('Y-m-d H:i:s', strtotime('-15 minutes'))])->fetchColumn();
    if ($recientes >= 8) {
        $error = 'Demasiados intentos. Espera 15 minutos e inténtalo de nuevo.';
    } else {
        $usr = trim($_POST['usuario'] ?? '');
        $fila = q('SELECT * FROM usuarios WHERE usuario = ? AND activo = 1', [$usr])->fetch();
        if ($fila && password_verify((string)($_POST['clave'] ?? ''), $fila['clave_hash'])) {
            iniciar_sesion();
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$fila['id'];
            $_SESSION['huella'] = huella($fila);
            q('DELETE FROM intentos WHERE ip = ?', [$ip]);
            ir($fila['rol'] === 'admin' ? 'panel.php' : 'mi_dia.php');
        }
        q('INSERT INTO intentos (ip, momento) VALUES (?, ?)', [$ip, ahora()]);
        $error = 'Usuario o contraseña incorrectos.';
    }
}

cabecera('Ingresar');
?>
<div class="caja-login">
  <div class="logo-grande">N</div>
  <h1>NRMB</h1>
  <p class="suave">Ni Robado Más Barato · Marketing</p>
  <?php if ($error): ?><div class="alerta alerta-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= campo_token() ?>
    <label>Usuario <input name="usuario" required autofocus autocomplete="username" autocapitalize="none" value="<?= e($_POST['usuario'] ?? '') ?>"></label>
    <label>Contraseña <input name="clave" type="password" required autocomplete="current-password"></label>
    <button class="boton grande">Ingresar</button>
  </form>
  <p class="suave chico">¿Olvidaste tu contraseña? Pídele a la administradora que te asigne una nueva.</p>
</div>
<?php pie();
