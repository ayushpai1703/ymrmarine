(() => {
  'use strict';
  const el = id => document.getElementById('co-' + id);
  const make = (tag, text) => { const n = document.createElement(tag); if (text !== undefined) n.textContent = text; return n; };
  const amount = (currency, value) => currency + ' ' + new Intl.NumberFormat('en-US',{maximumFractionDigits:2}).format(value);
  const validAmount = n => typeof n === 'number' && Number.isFinite(n) && n >= 0;
  let groups;
  try {
    groups = JSON.parse(el('data').textContent).groups;
    if (!Array.isArray(groups) || !groups.length || groups.some(g => !g.variants?.length || !g.rows?.length || g.rows.some(r => !['USD','EUR'].includes(r.currency) || !(r.travel===null || validAmount(r.travel)) || g.variants.some(v => !validAmount(r.fees?.[v.id]))))) throw Error('Invalid rates');
  } catch {
    document.querySelector('.co-workspace').hidden = true;
    const p = make('p','The rate sheet is temporarily unavailable. Please contact YMR Operations for a quotation.');
    el('rates').querySelector('.co-heading').after(p);
    return;
  }
  let group = groups[0], row = group.rows[0], variant = group.variants[0];
  const button = (label, action) => { const b = make('button',label); b.type='button'; b.addEventListener('click',action); return b; };
  const select = (r,v) => {
    if(row.id !== r.id) el('port').value = '';
    row=r; variant=v; update();
  };
  for(const g of groups) {
    const b=button('',() => { if(group.id===g.id) return; group=g; row=g.rows[0]; variant=g.variants[0]; el('port').value=''; render(); });
    b.className='co-tab'; b.dataset.group=g.id; 
    const labels={ 'on-off-hire':['On-hire / Off-hire','Regional survey fees'], indonesia:['Indonesia','Berth and anchorage'], bqs:['Bunker quantity','BQS · selected ports'] };
    const label=labels[g.id] || [g.title,g.scope];
    const copy=make('span'); copy.append(make('strong',label[0]),make('small',label[1]));
    const arrow=make('span','↗'); arrow.className='co-tab-arrow'; arrow.setAttribute('aria-hidden','true');
    b.append(copy,arrow); el('tabs').append(b);
  }
  function render() {
    el('group-title').textContent=group.id==='bqs'?'Bunker Quantity Surveys (BQS)':group.title;
    el('group-scope').textContent=group.scope;
    el('tabs').querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.group===group.id)));
    const grid=el('table-body'); grid.replaceChildren(); grid.dataset.category=group.id;
    for(const r of group.rows) {
      const tile=make('article'); tile.className='co-location'; tile.dataset.row=r.id; tile.setAttribute('role','listitem');
      const head=make('div'); head.className='co-location-head';
      const name=button(r.location,()=>select(r,variant)); name.dataset.row=r.id; name.className='co-location-name'; name.setAttribute('aria-label','Select '+r.location);
      const mark=make('span','↗'); mark.className='co-location-mark'; mark.setAttribute('aria-hidden','true'); head.append(name,mark);
      const prices=make('div'); prices.className='co-prices';
      for(const v of group.variants) {
        const value=amount(r.currency,r.fees[v.id]);
        const b=button('',()=>select(r,v)); b.dataset.row=r.id; b.dataset.variant=v.id; b.className='co-price';
        b.setAttribute('aria-label',r.location+' — '+v.label+' — '+value);
        const label=make('small',group.id==='bqs'?'Survey fee':v.label);
        const figure=make('strong'); figure.append(make('span',r.currency),document.createTextNode(new Intl.NumberFormat('en-US',{maximumFractionDigits:2}).format(r.fees[v.id])));
        const max = Math.max(1,...group.rows.filter(other=>other.currency===r.currency).flatMap(other=>group.variants.map(vv=>other.fees[vv.id])));
        const meter=make('span'); meter.className='co-fee-meter'; meter.setAttribute('aria-hidden','true');
        const fill=make('i'); fill.style.width=(100*r.fees[v.id]/max)+'%'; meter.append(fill);
        b.append(label,figure,meter); prices.append(b);
      }
      const travel=make('div'); travel.className='co-location-travel'; travel.append(make('span','Travel expense'),make('strong',r.travel===null?'Actuals':amount(r.currency,r.travel)));
      tile.append(head,prices,travel); grid.append(tile);
    }
    el('scope').replaceChildren();
    for(const v of group.variants) {
      const b=button(v.label,()=>select(row,v)); b.dataset.variant=v.id; el('scope').append(b);
    }
    update();
  }
  function update() {
    el('table-body').querySelectorAll('.co-location').forEach(tr=>tr.classList.toggle('co-current',tr.dataset.row===row.id));
    el('table-body').querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.row===row.id && (!b.dataset.variant || b.dataset.variant===variant.id))));
    el('scope').querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.variant===variant.id)));
    el('receipt-title').classList.toggle('co-long',row.location.length>35);
    el('receipt-title').textContent=row.location;
    el('receipt-context').textContent=group.id==='bqs'?'Bunker Quantity Survey · selected port':group.id==='indonesia'?'On-hire / Off-hire · Indonesia':'On-hire / Off-hire · all ports in listed regions';
    const fee=row.fees[variant.id], actuals=row.travel===null;
    el('fee').textContent=amount(row.currency,fee);
    el('travel').textContent=actuals?'Actuals':amount(row.currency,row.travel);
    el('bar').hidden=el('legend').hidden=actuals; el('equals').textContent=actuals?'·':'=';
    el('total-label').textContent=actuals?'Survey fee only':'Fee + travel subtotal';
    el('total').textContent=amount(row.currency,actuals?fee:fee+row.travel);
    el('total-note').textContent=actuals?'+ travel at actual cost. No fixed total.':'Survey fee and listed travel expense only.';
    if(!actuals) {const total=fee+row.travel; el('fee-bar').style.width=(total?fee/total*100:0)+'%'; el('travel-bar').style.width=(total?row.travel/total*100:0)+'%';}
    el('view').textContent='View estimate for '+row.location+' ↓';
    updateEmail();
  }
  function updateEmail(){
    const body=[
      'Hello YMR Operations,','Please confirm the commercial terms for the following attendance:', '',
      'Category: '+group.title,'Location: '+row.location,'Survey: '+variant.label,
      'Survey fee: '+el('fee').textContent,'Travel: '+(row.travel===null?'At actual cost':el('travel').textContent),
      el('total-label').textContent+': '+el('total').textContent,
      'Port / terminal: '+(el('port').value.trim() || '[Please specify]'),'Vessel: ','ETA / preferred attendance date: ','',
      'Please confirm applicability, availability, taxes and any additional costs.','Thank you.'
    ].join('\r\n');
    el('enquire').href='mailto:ops@ymrmarine.com?subject='+encodeURIComponent('Survey rate confirmation — '+row.location)+'&body='+encodeURIComponent(body);
  }
  el('port').addEventListener('input',updateEmail);
  render();
})();
