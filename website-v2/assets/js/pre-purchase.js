(() => {
 const page = document.querySelector('.ypi');
 if (!page) return;
 const chart = page.querySelector('.pi-explorer');
 const pins = [...chart.querySelectorAll('.pi-pin')];
 const marks = [...chart.querySelectorAll('[data-part]')];
 const panels = buttons => buttons.map(btn => document.getElementById(btn.getAttribute('aria-controls')));
 const notes = panels(pins);
 let current = 0;
 function select(buttons, targets, i) {
   buttons.forEach((btn,j) => {
     btn.setAttribute('aria-pressed',String(i === j));
     targets[j].hidden = i !== j;
   });
 }
 function area(i) {
   current = (i + pins.length) % pins.length;
   select(pins, notes, current);
   const zone = pins[current].dataset.zone;
   marks.forEach(mark => mark.classList.toggle('on', mark.dataset.part === zone));
 }
 function connect(buttons, activate) {
   buttons.forEach((btn,i) => {
     btn.addEventListener('click', () => activate(i));
     btn.addEventListener('keydown', e => {
       if (!['ArrowLeft','ArrowRight'].includes(e.key)) return;
       e.preventDefault();
       const j = (i + (e.key==='ArrowRight'?1:-1) + buttons.length) % buttons.length;
       buttons[j].focus({preventScroll:true});
       activate(j);
     });
   });
 }
 if (pins.length && notes.every(Boolean)) {
   chart.classList.add('pi-active');
   connect(pins, area);
   marks.forEach(mark => mark.addEventListener('click', () => {
      const i=pins.findIndex(pin=>pin.dataset.zone===mark.dataset.part);
      if (i>=0) area(i);
   }));
   chart.querySelectorAll('.pi-turn button').forEach((btn,i) =>
     btn.addEventListener('click',()=>area(current + (i?1:-1))));
   area(0);
   chart.querySelector('.pi-turn').hidden=false;
   chart.querySelector('.pi-pins').hidden=false;
 }
 const stages=[...page.querySelectorAll('.ys-workflow-step')];
 const sections=panels(stages);
 if(stages.length && sections.every(Boolean)){
    const stage=i=>select(stages,sections,i);
    connect(stages,stage);
    stage(0);
    page.querySelector('.ys-workflow-steps').hidden=false;
 }
})();
