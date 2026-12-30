// Mejora opcional: sin JavaScript, el botón "Calcular" hace lo mismo.
const f = document.querySelector('form[data-auto]');
if (f) {
  const m = f.elements.monto;
  f.querySelectorAll('input[type=radio]').forEach(r => r.addEventListener('change', () => f.requestSubmit()));
  m.addEventListener('focus', () => m.select());
  m.addEventListener('blur', () => {
    const n = Number(m.value.replace(/[^\d.]/g, ''));
    if (n) m.value = n.toLocaleString('en-US', { maximumFractionDigits: 2 });
  });
}
