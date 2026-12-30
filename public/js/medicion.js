// Google Analytics solo se carga si la persona acepta. Sin su permiso no se envía nada ni se crean cookies.
const id = document.documentElement.dataset.ga;
const aviso = document.getElementById('cookies');
const leer = () => { try { return localStorage.getItem('medicion'); } catch { return null; } };
const guardar = v => { try { localStorage.setItem('medicion', v); } catch { /* navegación privada */ } };

// El monto que escribe la persona no se envía a Google.
const limpia = u => {
  try { const x = new URL(u, location.href); x.searchParams.delete('monto'); x.hash = ''; return x.href; } catch { return ''; }
};
let activo = false;
const gtag = function () { window.dataLayer.push(arguments); };
const evento = (nombre, datos) => { if (activo) gtag('event', nombre, datos); };

function cargar() {
  if (activo || !id) return;
  activo = true;
  window.dataLayer = window.dataLayer || [];
  gtag('js', new Date());
  gtag('config', id, {
    page_location: limpia(location.href),
    page_referrer: document.referrer ? limpia(document.referrer) : '',
    allow_google_signals: false,
    allow_ad_personalization_signals: false,
  });
  const s = document.createElement('script');
  s.async = true;
  s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
  document.head.append(s);
}

function borrar() {
  document.cookie.split(';').map(c => c.split('=')[0].trim()).filter(c => c.startsWith('_ga')).forEach(c => {
    ['', '; domain=' + location.hostname, '; domain=.' + location.hostname.split('.').slice(-2).join('.')].forEach(d => {
      document.cookie = c + '=; Max-Age=0; path=/' + d;
    });
  });
}

if (id && aviso) {
  const decision = leer();
  if (decision === 'si') cargar();
  else if (decision !== 'no') aviso.hidden = false;
  aviso.addEventListener('click', e => {
    const v = e.target.dataset?.cookies;
    if (!v) return;
    guardar(v);
    aviso.hidden = true;
    if (v === 'si') cargar();
    else { borrar(); if (activo) location.reload(); }
  });
  document.querySelectorAll('[data-cambiar-cookies]').forEach(b => b.addEventListener('click', () => {
    aviso.hidden = false;
    aviso.querySelector('button').focus();
  }));
}

// Lo que importa medir: qué ofertas interesan y cuáles llevan a abrir una cuenta.
const datos = el => ({ entidad: el.closest('[data-entidad]')?.dataset.entidad, producto: el.closest('[data-producto]')?.dataset.producto });
document.addEventListener('click', e => {
  const a = e.target.closest?.('a.boton[target=_blank]');
  if (a) evento('ir_a_la_entidad', datos(a));
});
document.addEventListener('toggle', e => {
  if (e.target.open && e.target.closest('[data-entidad]')) evento('ver_como_abrirla', datos(e.target));
}, true);
