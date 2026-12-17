<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Instalador: crea las tablas y las 3 cuentas iniciales.
 * Úsalo UNA sola vez. Después bórralo del servidor con WinSCP. */
require __DIR__ . '/includes/nucleo.php';
require __DIR__ . '/includes/plantilla.php';

$tablas = [
"CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(50) NOT NULL UNIQUE,
  nombre VARCHAR(80) NOT NULL,
  sucursal VARCHAR(80) NOT NULL DEFAULT '',
  rol ENUM('admin','trabajadora') NOT NULL DEFAULT 'trabajadora',
  clave_hash VARCHAR(255) NOT NULL,
  meta_diaria INT NOT NULL DEFAULT 5,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS historias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  fecha DATE NOT NULL,
  red VARCHAR(30) NOT NULL,
  enlace VARCHAR(500) NOT NULL,
  comentario VARCHAR(255) NOT NULL DEFAULT '',
  estado ENUM('pendiente','aprobado','rechazado') NOT NULL DEFAULT 'pendiente',
  motivo VARCHAR(255) NOT NULL DEFAULT '',
  creado DATETIME NOT NULL,
  actualizado DATETIME NULL,
  revisado DATETIME NULL,
  INDEX idx_usuario_fecha (usuario_id, fecha),
  INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS config_diaria (
  usuario_id INT NOT NULL,
  fecha DATE NOT NULL,
  meta INT NULL,
  tema VARCHAR(255) NULL,
  PRIMARY KEY (usuario_id, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS eventos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  descripcion VARCHAR(500) NOT NULL DEFAULT '',
  fecha_inicio DATE NOT NULL,
  fecha_fin DATE NULL,
  extra_defecto INT NOT NULL DEFAULT 0,
  creado DATETIME NOT NULL,
  INDEX idx_fechas (fecha_inicio, fecha_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS evento_extras (
  evento_id INT NOT NULL,
  usuario_id INT NOT NULL,
  cantidad INT NOT NULL DEFAULT 0,
  PRIMARY KEY (evento_id, usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS desbloqueos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  fecha DATE NOT NULL,
  hasta DATETIME NOT NULL,
  creado DATETIME NOT NULL,
  INDEX idx_usuario (usuario_id, hasta)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS cierres (
  usuario_id INT NOT NULL,
  fecha DATE NOT NULL,
  meta INT NOT NULL,
  enviadas INT NOT NULL,
  faltan INT NOT NULL,
  creado DATETIME NOT NULL,
  PRIMARY KEY (usuario_id, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS notificaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  nivel VARCHAR(10) NOT NULL DEFAULT 'gris',
  titulo VARCHAR(160) NOT NULL,
  mensaje VARCHAR(600) NOT NULL DEFAULT '',
  enlace VARCHAR(200) NOT NULL DEFAULT '',
  clave VARCHAR(120) NULL UNIQUE,
  leida TINYINT(1) NOT NULL DEFAULT 0,
  creado DATETIME NOT NULL,
  INDEX idx_usuario (usuario_id, leida)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS ajustes (
  nombre VARCHAR(60) PRIMARY KEY,
  valor VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS intentos (
  ip VARCHAR(45) NOT NULL,
  momento DATETIME NOT NULL,
  INDEX idx_ip (ip, momento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

foreach ($tablas as $sql) db()->exec($sql);

$ya = (int)q('SELECT COUNT(*) FROM usuarios WHERE rol = "admin"')->fetchColumn();
$errores = [];

if (!$ya && es_post()) {
    verificar_token();
    $cuentas = [
        ['admin', 'Santiago 1', 'Santiago 1', 'admin'],
        ['t1', 'Santiago 2', 'Santiago 2', 'trabajadora'],
        ['t2', 'Norte', 'Norte', 'trabajadora'],
    ];
    $datos = [];
    foreach ($cuentas as [$k, $nombre, $suc, $rol]) {
        $usr = trim($_POST["usuario_$k"] ?? '');
        $cla = (string)($_POST["clave_$k"] ?? '');
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $usr)) $errores[] = "Usuario de $nombre inválido (3 a 50 letras, números, punto, guion).";
        if (mb_strlen($cla) < 8) $errores[] = "La contraseña de $nombre debe tener al menos 8 caracteres.";
        $datos[] = [$usr, $nombre, $suc, $rol, $cla];
    }
    if (count(array_unique(array_column($datos, 0))) < 3) $errores[] = 'Los tres nombres de usuario deben ser distintos.';
    if (!$errores) {
        foreach ($datos as [$usr, $nombre, $suc, $rol, $cla]) {
            q('INSERT INTO usuarios (usuario, nombre, sucursal, rol, clave_hash, meta_diaria, activo, creado) VALUES (?,?,?,?,?,?,1,?)',
                [$usr, $usr, $suc, $rol, password_hash($cla, PASSWORD_DEFAULT), META_MINIMA, ahora()]);
        }
        ajuste('instalado', ahora());
        $ya = 1;
        $recien = true;
    }
}

cabecera('Instalación');
?>
<div class="caja-login ancha">
  <h1>Instalación de NRMB</h1>
  <?php if ($ya): ?>
    <div class="alerta alerta-ok">
      <?= !empty($recien) ? '¡Listo! Las tablas y las 3 cuentas fueron creadas.' : 'NRMB ya está instalado.' ?>
    </div>
    <div class="alerta alerta-error"><b>Importante:</b> borra el archivo <b>instalar.php</b> del servidor con WinSCP.</div>
    <p><a class="boton" href="index.php">Ir a iniciar sesión</a></p>
  <?php else: ?>
    <p>Crea los usuarios y contraseñas de las tres cuentas. La administradora podrá cambiarlos después.</p>
    <?php foreach ($errores as $er): ?><div class="alerta alerta-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post">
      <?= campo_token() ?>
      <?php foreach ([['admin', 'Santiago 1 · Administradora', 'santiago1'], ['t1', 'Santiago 2 · Trabajadora', 'santiago2'], ['t2', 'Norte · Trabajadora', 'norte']] as [$k, $txt, $sug]): ?>
        <fieldset>
          <legend><?= $txt ?></legend>
          <label>Usuario <input name="usuario_<?= $k ?>" value="<?= e($_POST["usuario_$k"] ?? $sug) ?>" required autocomplete="off"></label>
          <label>Contraseña (mínimo 8) <input name="clave_<?= $k ?>" type="text" required minlength="8" autocomplete="off"></label>
        </fieldset>
      <?php endforeach; ?>
      <button class="boton">Instalar</button>
    </form>
  <?php endif; ?>
</div>
<?php pie();
