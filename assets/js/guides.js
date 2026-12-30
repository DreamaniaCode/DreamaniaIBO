(() => {
  const query = document.getElementById('query');
  const normalize = value => value.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '');
  const cards = [...document.querySelectorAll('.cards a')].map(el => ({
    el, text: normalize(el.innerText + ' ' + el.pathname)
  }));
  function filter() {
    const words = normalize(query.value.trim()).split(/\s+/);
    let total = 0;
    for (const {el, text} of cards) {
      el.hidden = !words.every(word => text.includes(word));
      if (!el.hidden) total++;
    }
    document.querySelectorAll('.jump a').forEach(link => {
      const section = document.getElementById(link.hash.slice(1));
      link.hidden = section.hidden = !section.querySelector('.cards a:not([hidden])');
    });
    document.getElementById('matches').textContent = total;
  }
  query.addEventListener('input', filter);
  filter();
})();
