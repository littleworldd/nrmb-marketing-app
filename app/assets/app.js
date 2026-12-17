// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
// NRMB: tiempo real, cuenta regresiva del cierre y selección múltiple
(function () {
  // ---- Volver a la misma posición tras una actualización automática
  try {
    var guardado = JSON.parse(sessionStorage.getItem('nrmb-scroll') || 'null');
    if (guardado && guardado.p === location.pathname + location.search) window.scrollTo(0, guardado.y);
    sessionStorage.removeItem('nrmb-scroll');
  } catch (e) {}

  // ---- Tiempo real: consulta cambios cada 10 segundos
  var version = document.body.getAttribute('data-version');
  if (version) {
    var sucio = false, aviso = null;
    document.addEventListener('input', function (ev) { if (ev.target.closest('form')) sucio = true; });
    document.addEventListener('submit', function () { sucio = false; version = null; });
    var escribiendo = function () {
      var a = document.activeElement;
      return sucio || (a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) && a.type !== 'checkbox');
    };
    var recargar = function () {
      try { sessionStorage.setItem('nrmb-scroll', JSON.stringify({ p: location.pathname + location.search, y: window.scrollY })); } catch (e) {}
      location.reload();
    };
    var mostrarAviso = function () {
      if (aviso) return;
      aviso = document.createElement('button');
      aviso.type = 'button';
      aviso.className = 'aviso-cambios';
      aviso.textContent = '↻ Hay novedades · tocar para actualizar';
      aviso.onclick = recargar;
      document.body.appendChild(aviso);
    };
    var consultar = function () {
      if (document.hidden || !version) return;
      fetch('estado.php', { cache: 'no-store', credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d.salir) { location.href = 'index.php'; return; }
          if (d.v && version && d.v !== version) {
            if (escribiendo()) mostrarAviso(); else recargar();
          }
        }).catch(function () {});
    };
    setInterval(consultar, 10000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) consultar(); });
  }

  // ---- Cuenta regresiva del cierre
  document.querySelectorAll('.reloj[data-segundos]').forEach(function (el) {
    var seg = parseInt(el.getAttribute('data-segundos'), 10);
    var span = el.querySelector('.cuenta-regresiva');
    if (isNaN(seg) || !span) return;
    var fin = new Date(Date.now() + seg * 1000);
    function tic() {
      var ms = fin - new Date();
      if (ms <= 0) { location.reload(); return; }
      var h = Math.floor(ms / 3600000), m = Math.floor(ms % 3600000 / 60000);
      span.textContent = '(quedan ' + (h ? h + ' h ' : '') + m + ' min)';
      if (ms < 3600000) el.style.background = '#faefd9';
    }
    tic(); setInterval(tic, 30000);
  });

  // ---- Seleccionar todos (Revisar videos)
  var todos = document.getElementById('marcar-todos');
  if (todos) todos.addEventListener('change', function () {
    document.querySelectorAll('.sel').forEach(function (c) { c.checked = todos.checked; });
  });
})();
