(() => {
  const menu = document.querySelector('.sections');
  if (!menu) return;
  const active = menu.querySelector('.tab-link.active');
  if (active) {
    active.setAttribute('aria-current', 'page');
    menu.querySelector('summary').append(' · ' + active.textContent.trim());
  }
  const compact = matchMedia('(max-width: 1020px)');
  const adapt = () => { menu.open = !compact.matches; };
  compact.addEventListener('change', adapt);
  adapt();
  document.querySelectorAll('main table').forEach(table => {
    const headings = Array.from(table.tHead?.rows[0]?.cells || [], h => h.textContent.trim());
    if (!headings.length || !table.tBodies.length) return;
    for (const body of table.tBodies) {
      for (const row of body.rows) {
        for (const cell of row.cells) {
          const label = headings[cell.cellIndex];
          if (label && cell.colSpan === 1) cell.dataset.field = label;
        }
      }
    }
    table.classList.add('records');
  });
})();