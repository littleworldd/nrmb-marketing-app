<div align="center">

# NRMB · Gestión de Marketing Digital

**Aplicación web para coordinar, revisar y medir la publicación diaria de historias en redes sociales de un equipo de ventas.**

![PHP](https://img.shields.io/badge/PHP-8-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-SQL-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?logo=javascript&logoColor=black)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-Responsive-1572B6?logo=css3&logoColor=white)
![Apache](https://img.shields.io/badge/Apache-.htaccess-D22128?logo=apache&logoColor=white)
[![Licencia: Todos los derechos reservados](https://img.shields.io/badge/licencia-todos%20los%20derechos%20reservados-red)](LICENSE)

[Ver presentación](https://littleworldd.github.io/nrmb-marketing-app/) · [Funcionalidades](#-funcionalidades) · [Tecnologías](#-tecnologías-y-lenguajes) · [Instalación](#-instalación)

</div>

---

## 📌 Sobre el proyecto

**NRMB** (*Ni Robado Más Barato*) es una aplicación web hecha a medida para un negocio de retail con varias sucursales. Cada trabajadora debe publicar una cantidad mínima de historias (Instagram, TikTok, etc.) al día; la administradora necesitaba una forma simple de **controlar metas, revisar la calidad de cada video y obtener informes**, sin planillas manuales ni mensajes sueltos.

La app resuelve ese flujo de punta a punta:

1. La trabajadora registra desde su celular el enlace de cada historia publicada.
2. La administradora recibe un aviso (en la app y por correo), revisa el video y lo **aprueba o rechaza** con un motivo.
3. El progreso hacia la meta diaria se actualiza en **tiempo real** en todas las pantallas.
4. A las 23:59 el día se cierra automáticamente y queda registrado para estadísticas e informes.

> Proyecto desarrollado y desplegado en producción (hosting compartido alwaysdata), usado a diario por el equipo.

## 🖼️ Capturas

| Panel de la administradora (escritorio) | Vista de la trabajadora (celular) |
|:---:|:---:|
| <img src="docs/img/panel-admin.png" alt="Panel de administración" width="560"> | <img src="docs/img/vista-trabajadora.png" alt="Vista de la trabajadora en celular" width="240"> |

*Las capturas usan datos de demostración.*

## ✨ Funcionalidades

**Para la administradora**
- 📊 **Panel general** con el avance diario de cada trabajadora (aprobadas, por revisar, rechazadas, cuántas faltan).
- ✅ **Revisión de videos**: aprobar o rechazar historias con motivo, también en lote (selección múltiple).
- 🎯 **Metas y temas**: meta diaria por trabajadora y "tema del día" (por ejemplo, *mostrar ofertas de zapatillas*).
- 🎉 **Eventos especiales** (Black Friday, Cyber Day…) que suman historias extra a la meta durante su vigencia.
- 📅 **Calendario** mensual con el historial de cumplimiento.
- 📈 **Estadísticas** semanales y mensuales.
- 📤 **Exportación de informes en Excel (.xlsx) y PDF**, generados con código propio sin librerías externas.
- 🔓 **Desbloqueo fuera de horario**: permite a una trabajadora modificar un día ya cerrado durante un tiempo limitado.
- 👥 **Gestión de usuarios**: cuentas, sucursales, contraseñas y metas.
- ✉️ **Avisos por correo** (HTML + texto) cada vez que se sube, edita o elimina una historia.

**Para las trabajadoras**
- 📱 Interfaz **mobile-first** con barra de navegación inferior.
- ➕ Registro rápido de historias (red social, enlace y comentario).
- ⏰ Cuenta regresiva hasta el cierre del día.
- 🔔 Notificaciones de aprobaciones, rechazos y eventos.
- 🗂️ Historial de los últimos 30 días.

**Automático**
- 🔄 **Tiempo real** por *polling* liviano: las pantallas se actualizan solas cuando hay cambios, sin perder lo que se está escribiendo.
- 🌙 **Cierre diario a las 23:59**, avisos de eventos y **limpieza mensual** de datos antiguos (tarea programada o ejecución perezosa al abrir la app).

## 🛠️ Tecnologías y lenguajes

| Capa | Tecnología | Uso |
|---|---|---|
| Backend | **PHP 8** (sin frameworks) | Lógica de negocio, sesiones, generación de PDF y XLSX, envío de correos |
| Base de datos | **MySQL / SQL** con PDO | 10 tablas relacionales con índices, consultas preparadas |
| Frontend | **HTML5 + CSS3** | Diseño responsive propio (escritorio y celular), sin frameworks CSS |
| Interactividad | **JavaScript (vanilla)** | Tiempo real, cuenta regresiva, selección múltiple |
| Servidor | **Apache** (`.htaccess`) | HTTPS forzado, cabeceras de seguridad, bloqueo de carpetas internas |
| Formatos | **Office Open XML (ZIP + XML)** y **PDF 1.4** | Informes generados desde cero |

## 🔐 Seguridad

- Contraseñas con `password_hash` / `password_verify` (bcrypt).
- **Consultas preparadas** (PDO) en toda la app: protección contra inyección SQL.
- **Token CSRF** en cada formulario.
- Límite de intentos de inicio de sesión por IP (8 intentos / 15 minutos).
- Sesión invalidada automáticamente si se cambia la contraseña (huella de sesión).
- Escape de toda salida HTML (protección XSS).
- Cabeceras `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` y HTTPS obligatorio.
- Credenciales fuera del repositorio: solo se publica `config.example.php`.

## 🧱 Arquitectura

```
app/
├── index.php            # Inicio de sesión
├── panel.php            # Panel de la administradora
├── revisar.php          # Aprobar / rechazar videos
├── metas.php            # Meta diaria y tema por trabajadora
├── eventos.php          # Eventos especiales con metas extra
├── calendario.php       # Calendario de cumplimiento
├── estadisticas.php     # Estadísticas semanales y mensuales
├── exportar.php         # Informes Excel / PDF
├── usuarios.php         # Gestión de cuentas
├── mi_dia.php           # Vista principal de la trabajadora
├── historial.php        # Últimos 30 días de la trabajadora
├── notificaciones.php   # Avisos dentro de la app
├── estado.php           # Endpoint JSON para el tiempo real
├── cron.php             # Tarea programada (cierre, avisos, limpieza)
├── instalar.php         # Instalador: crea tablas y cuentas iniciales
├── assets/
│   ├── app.js           # Tiempo real y utilidades de interfaz
│   └── estilo.css       # Estilos responsive
└── includes/            # (bloqueada desde el navegador)
    ├── config.example.php
    ├── nucleo.php       # Conexión, sesión, seguridad y reglas de negocio
    ├── plantilla.php    # Cabecera y pie comunes
    ├── correo.php       # Correos HTML (mail() o SMTP)
    ├── pdf.php          # Generador de PDF propio
    └── xlsx.php         # Generador de Excel propio
```

**Modelo de datos:** `usuarios`, `historias`, `config_diaria`, `eventos`, `evento_extras`, `desbloqueos`, `cierres`, `notificaciones`, `ajustes`, `intentos`.

## 🚀 Instalación

> ⚠️ **Solo para uso autorizado.** Estas instrucciones documentan cómo se instala el proyecto, pero no otorgan permiso para hacerlo. Instalar, copiar o usar este software requiere autorización escrita del autor (ver [LICENSE](LICENSE)).

Requisitos: PHP 8+, MySQL/MariaDB y Apache (funciona en hosting compartido).

```bash
git clone https://github.com/littleworldd/nrmb-marketing-app.git
cd nrmb-marketing-app/app
cp includes/config.example.php includes/config.php
```

1. Crea una base de datos MySQL y completa `includes/config.php` con el host, nombre, usuario y contraseña.
2. Cambia `CLAVE_CRON` por un texto largo y aleatorio.
3. Sube la carpeta `app/` a tu servidor y abre `https://tu-dominio/instalar.php` para crear las tablas y las cuentas iniciales.
4. **Borra `instalar.php`** del servidor.
5. (Opcional) Programa una tarea diaria a `cron.php?clave=TU_CLAVE`.

Para probarlo localmente:

```bash
php -S localhost:8000 -t app
```

## 👤 Autor

Desarrollado por **[@littleworldd](https://github.com/littleworldd)**.

## 📄 Licencia

© 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados.

Este repositorio es público solo como portafolio: puedes ver el código, pero no copiarlo, modificarlo ni usarlo sin autorización escrita. El nombre y la marca del negocio cliente pertenecen a su dueño. Detalles en [LICENSE](LICENSE).

Contacto: [@littleworldd](https://github.com/littleworldd)
