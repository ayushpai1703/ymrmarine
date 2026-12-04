(()=>{
const root=document.getElementById('yg-market'); if(!root)return;
const el=id=>document.getElementById(id), jobs=JSON.parse(el('yg-data').textContent), world=root.querySelector('svg'), groups=new Map();
const filter=el('yg-type-filter'), reset=el('yg-filter-reset'), countryNodes=[...world.querySelectorAll('.yg-country')];
let singaporeDot=null;
let region=null; const view=id=>{for(const v of ['yg-map','yg-list','yg-detail'])el(v).hidden=v!==id;root.scrollIntoView({block:'start'});};
function text(tag,val,parent,cls){const node=document.createElement(tag);node.textContent=val;if(cls)node.className=cls;parent.append(node);return node;}
function button(label,parent,fn){const b=text('button',label,parent,'btn btn-outline-primary');b.type='button';b.addEventListener('click',fn);return b;}
function showList(code, name) {
    region = {code, name};
    const matches = groups.get(code) || [];
    const count = matches.length;
    el('yg-region').textContent = name + ' · ' + count + (count === 1 ? ' open opportunity' : ' open opportunities');
    const box = el('yg-jobs');
    box.replaceChildren();

    for (const job of matches) {
        const card = document.createElement('article');
        card.className = 'yg-card yg-job-card';
        box.append(card);

        const {
            'Assignment reference': reference,
            'Survey type': surveyType,
            Status: status,
            ...details
        } = job.fields;
        const header = text('div', '', card, 'yg-job-meta');
        text('span', reference, header, 'yg-job-reference');
        text('span', status, header, 'yg-job-status');
        text('h3', surveyType, card);

        const fields = text('dl', '', card, 'yg-job-fields');
        for (const [label, value] of Object.entries(details)) {
            const field = text('div', '', fields);
            text('dt', label, field);
            text('dd', value, field);
        }
        button('View assignment', card, () => detail(job)).classList.add('yg-primary');
    }

    if (!count) {
        text('p', 'No available assignments in this country match the current survey type.', box, 'yg-card');
    }
    view('yg-list');
}
const money=v=>Number(v).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
function detail(j){
region={code:j.code,name:j.fields.Country};
const f=j.fields;
el('yg-ref').textContent=f['Assignment reference'];el('yg-status').textContent=f.Status;el('yg-survey-title').textContent=f['Survey type'];el('yg-location').textContent=f.Port+' · '+f.Country;
const dl=el('yg-fields');dl.replaceChildren();
for(const label of ['Country','Port','Expected attendance','Bidding deadline']){const group=document.createElement('div');group.className='yg-info-item'+(label==='Bidding deadline'?' yg-deadline':'');dl.append(group);text('dt',label,group);text('dd',f[label],group);}
const b=el('yg-bids');b.replaceChildren();
if(j.visibility==='anonymous_open'){
    const top=text('div','',b,'yg-bid-count');text('strong',String(j.bids.length),top);text('span','Active quotations · Anonymous',top);
    if(!j.bids.length)text('p','No bids yet. Be the first to submit a quotation.',b,'yg-activity-note');
    else {const table=document.createElement('table');table.className='yg-quote-table';b.append(table);const head=table.createTHead().insertRow();for(const label of ['Bidder','Quotation'])text('th',label,head).scope='col';const body=table.createTBody();for(const x of j.bids){const row=body.insertRow();text('td',x.label,row);text('td',j.currency+' '+money(x.amount),row);}}
}else if(j.visibility==='semi_transparent'){
    const top=text('div','',b,'yg-bid-count');text('strong',String(j.count),top);text('span','Active quotations',top);text('p','Individual quotations are private.',b,'yg-activity-note');
}else{const note=text('div','',b,'yg-private');text('strong','Confidential bidding',note);text('p','Competing quotations are visible only to YMR.',note);}
el('yg-job-id').value=j.id;el('yg-amount-label').textContent='Total bid ('+j.currency+')';el('yg-input-currency').textContent=j.currency;
const own=j.own, active=own&&own.status==='active', withdrawn=own&&own.status==='withdrawn';
el('yg-bid-title').textContent=active?'Your current bid':withdrawn?'Your withdrawn bid':'Place a bid';
const time=v=>v?new Date(v).toLocaleString(undefined,{year:'numeric',month:'short',day:'numeric',hour:'2-digit',minute:'2-digit'}):'—';
el('yg-own').hidden=!own;
el('yg-own').classList.toggle('is-withdrawn',!!withdrawn);
if(own){el('yg-own-label').textContent=active?'Current quotation':'Last quotation';el('yg-own-status').textContent=active?'Active':'Withdrawn';el('yg-own-currency').textContent=j.currency;el('yg-own-amount').textContent=money(own.amount);el('yg-own-submitted').textContent=time(own.at);el('yg-own-updated').textContent=time(own.updated_at);}
el('yg-version').value=own?own.version:0;el('yg-action').value=withdrawn?'resubmit':active?'revise':'bid';
el('yg-withdraw-job').value=j.id;el('yg-withdraw-version').value=own?own.version:0;
el('yg-bid-actions').hidden=!active;el('yg-bid-form').hidden=!!active;el('yg-cancel-edit').hidden=true;
el('yg-amount').value=own?own.amount:'';el('yg-submit').textContent=withdrawn?'Resubmit bid':active?'Save revised bid':'Submit demo bid';
el('yg-edit').onclick=()=>{el('yg-bid-form').hidden=false;el('yg-cancel-edit').hidden=false;el('yg-amount').focus();};
el('yg-cancel-edit').onclick=()=>{el('yg-bid-form').hidden=true;el('yg-cancel-edit').hidden=true;el('yg-amount').value=own.amount;};
view('yg-detail');}
function count(code){return (groups.get(code)||[]).length;}
function bind(node,code,name){
    node.setAttribute('role','button');node.setAttribute('tabindex','0');
    const label=()=>{el('yg-map-status').textContent=name+' — '+count(code)+' matching open '+(count(code)===1?'opportunity':'opportunities');countryNodes.forEach(p=>p.classList.toggle('hot',p.dataset.code===code));};
    node.addEventListener('pointerenter',label);node.addEventListener('focus',label);
    const clear=()=>{countryNodes.forEach(p=>p.classList.remove('hot'));};
    node.addEventListener('pointerleave',clear);node.addEventListener('blur',clear);
    node.addEventListener('click',()=>showList(code,name));node.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();showList(code,name);}});
}
for(const p of countryNodes)bind(p,p.dataset.code,p.dataset.name);
function updateMap(){
    const selected=filter.value;
    const matching=selected?jobs.filter(j=>Array.isArray(j.type_ids)&&j.type_ids.some(id=>String(id)===selected)):jobs;
    groups.clear();
    for(const j of matching){if(!groups.has(j.code))groups.set(j.code,[]);groups.get(j.code).push(j);}
    for(const p of countryNodes){const n=count(p.dataset.code);p.classList.toggle('active',n>0);p.classList.remove('hot');p.setAttribute('aria-label',p.dataset.name+': '+n+' matching opportunities');}
    // Singapore is too small in the low-resolution map; keep its marker in sync with the filter.
    if(groups.has('SG')){
        if(!singaporeDot){singaporeDot=document.createElementNS('http://www.w3.org/2000/svg','circle');singaporeDot.setAttribute('cx','777.9');singaporeDot.setAttribute('cy','245.9');singaporeDot.setAttribute('r','7');singaporeDot.setAttribute('class','yg-dot');world.append(singaporeDot);bind(singaporeDot,'SG','Singapore');}
        singaporeDot.setAttribute('aria-label','Singapore: '+count('SG')+' matching opportunities');
    }else if(singaporeDot){singaporeDot.remove();singaporeDot=null;}
    const quick=el('yg-quick');quick.replaceChildren();
    for(const [code,rows] of [...groups].sort((a,b)=>a[1][0].fields.Country.localeCompare(b[1][0].fields.Country)))button(rows[0].fields.Country+' · '+rows.length,quick,()=>showList(code,rows[0].fields.Country));
    if(!matching.length)text('p',jobs.length?'No open assignments match this survey type. Try another type or clear the filter.':'No open jobs yet. Publish a fictional opportunity in the admin module and refresh.',quick,'yg-filter-empty');
    el('yg-filter-summary').textContent=matching.length+' open '+(matching.length===1?'assignment':'assignments')+' across '+groups.size+' '+(groups.size===1?'country':'countries');
    el('yg-map-status').textContent=matching.length?'Select a country to view matching assignments.':'No matching opportunities.';
    reset.disabled=!selected;
}
function changeFilter(){
    updateMap();
    const url=new URL(location.href);url.searchParams.delete('job');
    if(filter.value)url.searchParams.set('type',filter.value);else url.searchParams.delete('type');
    try{history.replaceState(null,'',url);}catch(e){/* filtering still works if history is unavailable */}
}
filter.addEventListener('change',changeFilter);reset.addEventListener('click',()=>{filter.value='';changeFilter();filter.focus();});
el('yg-back-map').onclick=()=>view('yg-map');el('yg-back-list').onclick=()=>showList(region.code,region.name);
const params=new URLSearchParams(location.search),id=params.get('job')||root.dataset.job,target=jobs.find(j=>String(j.id)===id),initial=params.get('type');
if(initial&&[...filter.options].some(o=>o.value===initial))filter.value=initial;
if(target&&filter.value&&!target.type_ids?.some(id=>String(id)===filter.value))filter.value='';
updateMap();if(target)detail(target);
})();
