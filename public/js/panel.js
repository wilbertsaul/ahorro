// Selección múltiple de avisos. Sin JavaScript, las casillas y los dos botones funcionan igual.
const f = document.querySelector('form[data-avisos]');
if (f) {
  const todos = f.querySelector('[data-todos]');
  const casillas = [...f.querySelectorAll('[name="ids[]"]')];
  const boton = f.querySelector('[value=seleccionados]');
  const pintar = () => {
    const n = casillas.filter(c => c.checked).length;
    todos.checked = n === casillas.length;
    todos.indeterminate = n > 0 && n < casillas.length;
    boton.disabled = n === 0;
    boton.textContent = n ? `Atender seleccionados (${n})` : 'Atender seleccionados';
  };
  todos.closest('label').hidden = false;
  todos.addEventListener('change', () => { casillas.forEach(c => { c.checked = todos.checked; }); pintar(); });
  f.addEventListener('change', pintar);
  pintar();
}
