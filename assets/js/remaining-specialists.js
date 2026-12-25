(() => {
  for (const root of document.querySelectorAll('[data-yrs-switch]')) {
    const buttons = [...root.querySelectorAll('.yrs-controls button')];
    const panels = [...root.querySelectorAll('[data-yrs-panel]')];
    if (!buttons.length || panels.length !== buttons.length) continue;
    const value = root.querySelector('[data-yrs-value]');
    const caption = root.querySelector('[data-yrs-caption]');
    function select(i) {
      root.dataset.stage = String(i);
      buttons.forEach((button, j) => {
        button.setAttribute('aria-pressed', String(i === j));
        button.classList.toggle('yrs-past', j < i);
        panels[j].hidden = i !== j;
        panels[j].classList.toggle('yrs-active', i === j);
      });
      if (value) value.textContent = panels[i].dataset.value;
      if (caption) caption.textContent = panels[i].dataset.caption;
      root.querySelectorAll('[data-yrs-zone]').forEach(zone => zone.classList.toggle('yrs-zone-active',Number(zone.dataset.yrsZone) === i));
    }
    buttons.forEach((button, i) => button.addEventListener('click', () => select(i)));
    root.querySelector('.yrs-controls').hidden = false;
    select(0);
  }
})();
