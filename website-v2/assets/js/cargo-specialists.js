(() => {
  for (const root of document.querySelectorAll('[data-ycs-switch]')) {
    const buttons = [...root.querySelectorAll('.ycs-controls button')];
    const panels = [...root.querySelectorAll('[data-ycs-panel]')];
    if (!buttons.length || panels.length !== buttons.length) continue;
    const value = root.querySelector('[data-ycs-value]');
    const caption = root.querySelector('[data-ycs-caption]');
    function select(i) {
      root.dataset.stage = String(i);
      buttons.forEach((button, j) => {
        button.setAttribute('aria-pressed', String(i === j));
        button.classList.toggle('ycs-past', j < i);
        panels[j].hidden = i !== j;
        panels[j].classList.toggle('ycs-active', i === j);
      });
      if (value) value.textContent = panels[i].dataset.value;
      if (caption) caption.textContent = panels[i].dataset.caption;
      root.querySelectorAll('[data-ycs-zone]').forEach(zone => zone.classList.toggle('ycs-zone-active',Number(zone.dataset.ycsZone) === i));
    }
    buttons.forEach((button, i) => button.addEventListener('click', () => select(i)));
    root.querySelector('.ycs-controls').hidden = false;
    select(0);
  }
})();
