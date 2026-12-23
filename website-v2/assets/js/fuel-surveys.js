(() => {
  for (const root of document.querySelectorAll('[data-yfs-switch]')) {
    const buttons = [...root.querySelectorAll('button[aria-controls]')];
    const panels = [...root.querySelectorAll('[data-yfs-panel]')];
    if (!buttons.length || buttons.length !== panels.length) continue;
    function activate(index) {
      buttons.forEach((btn, i) => {
        btn.setAttribute('aria-pressed', String(i === index));
        panels[i].hidden = i !== index;
        panels[i].classList.toggle('yfs-active', i === index);
        btn.classList.toggle('yfs-past', i < index);
      });
      root.querySelectorAll('[data-yfs-zone]').forEach(zone => {
        zone.classList.toggle('yfs-zone-active', Number(zone.dataset.yfsZone) === index);
      });
    }
    buttons.forEach((btn, i) => {
      btn.disabled = false;
      btn.addEventListener('click', () => activate(i));
    });
    const controls = root.querySelector('.yfs-controls');
    if (controls) controls.hidden = false;
    root.classList.add('yfs-ready');
    activate(0);
  }
})();
