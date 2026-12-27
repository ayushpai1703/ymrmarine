(() => {
 'use strict';
 const $=id=>document.getElementById('pd-'+id), root=document.getElementById('ymr-directory');
 if (!root) return;
 let ports=[], profiles={};
 try { ports=JSON.parse(document.getElementById('yc-ports').textContent); profiles=JSON.parse($('profile-data').textContent)||{}; } catch(e){}
 if(!Array.isArray(ports))ports=[];
 const facts=p=>p?(profiles[String(p.wpi??p.id??'')]||{}):{};
 const portKey=p=>p?.wpi!=null?String(p.wpi):String(p?.id||'');
 const mapped=p=>!!p&&Number.isFinite(p.lat)&&Number.isFinite(p.lng)&&!!portKey(p);
 const norm=v=>String(v??'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,' ').trim();
 const el=(tag,t,cls)=>{const node=document.createElement(tag);if(t!==undefined)node.textContent=t;if(cls)node.className=cls;return node;};

 // Directory-only layout overrides. Keep the site's other styles intact.
 const style=el('style');
 style.textContent=`
 #ymr-directory .pd-cargo-label{display:grid;grid-template-columns:minmax(78px,32%) minmax(0,1fr);align-items:center;gap:12px;margin-top:8px}
 #ymr-directory .pd-cargo-label select{display:block;width:100%;min-width:0;max-width:none;height:43px;min-height:43px;box-sizing:border-box;padding:8px 12px;margin:0;background:#0b2638;color:#c7eaf4;border:1px solid #577889;border-radius:0;font:inherit;cursor:pointer;color-scheme:dark;justify-self:stretch}
 #ymr-directory .pd-cargo-label select:focus-visible{outline:2px solid #78dfef;outline-offset:2px}
 #ymr-directory .pd-cargo-label select option{background:#0b2638;color:#c7eaf4}
 #ymr-directory .pd-cargo-evidence{margin:14px 0 0;font-size:12px;line-height:1.5;color:#365769}
 #ymr-directory .pd-contact-link{color:#087994;text-decoration:underline;text-underline-offset:3px;font-weight:600}
 #ymr-directory .pd-cargo-evidence a{color:#087994;text-decoration:underline;text-underline-offset:3px}
 `;
 document.head.append(style);
 const photoIndex=new Map(Object.entries({"Sri Lanka": "sri-lanka.jpg", "Italy": "italy.jpg", "Canada": "canada.jpg", "Kenya": "kenya.jpg"}));
 const photoBase=new URL('open-photos/',document.currentScript?.src||new URL('assets/port-directory/directory.js',document.baseURI));
 const photoHeader=root.querySelector('.pd-port-header');
 let photoCountry=null, photoToken=0;
 function link(url,label){const a=el('a',label);a.href=url;a.target='_blank';a.rel='noopener noreferrer';return a;}
 function showPhoto(country){
   if(!photoHeader||photoCountry===country)return;
   photoCountry=country;
   const token=++photoToken;
   const local=photoIndex.has(country);
   const fallback=()=>{photoHeader.style.backgroundImage='linear-gradient(112deg,#061b30,#0d5271)';};
   fallback();
   if(!country)return;
   const url=new URL(photoIndex.get(country)||'sri-lanka.jpg',photoBase).href;
   const img=new Image();
   img.onload=()=>{
     if(token!==photoToken)return;
     const shade=local?'linear-gradient(90deg,rgba(7,28,46,.98),rgba(7,28,46,.85) 32%,rgba(7,28,46,.18))':'linear-gradient(95deg,#061d32 0%,rgba(7,36,59,.91) 36%,rgba(4,74,105,.55))';
     photoHeader.style.backgroundImage=shade+', url("'+url+'")';
     photoHeader.style.backgroundSize=local?'cover':'cover, 230% auto';
     photoHeader.style.backgroundPosition=local?'center':'center, 0% 55%';
     photoHeader.style.backgroundRepeat='no-repeat';
   };
   img.onerror=()=>{if(token===photoToken)fallback();};
   img.src=url;
 }
 const manifest=root.querySelector('.pd-cargo-manifest');
 const cargoHeading=manifest?.querySelector('.pd-label');
 const cargoEvidence=el('p',undefined,'pd-cargo-evidence');
 if(manifest)manifest.append(cargoEvidence);
 function showCargoEvidence(f){
   const facilities=f.cargoBasis==='WPI cargo facilities';
   if(cargoHeading)cargoHeading.textContent=facilities?'CARGO FACILITIES (WPI)':'CARGO HANDLED';
   cargoEvidence.replaceChildren();
   if(f.cargoNote)cargoEvidence.append(document.createTextNode(f.cargoNote+' '));
   if(f.cargoSource&&/^https?:\/\//i.test(f.cargoSource))cargoEvidence.append(link(f.cargoSource,facilities?'WPI facility reference ↗':'Cargo information source ↗'));
   cargoEvidence.hidden=!cargoEvidence.hasChildNodes();
 }

 const tokens=p=>norm([p.port,p.country,p.region,...(p.aliases||[]),...(p.attendanceTypes||[]),facts(p).authority,...(facts(p).cargo||[])].join(' '));
 // Small, schematic cargo silhouettes represent categories, never volumes.
 function cargoTile(type,i){
  const tile=el('div',undefined,'pd-cargo-box');tile.style.animationDelay=(i*35)+'ms';
  const canvas=el('canvas');canvas.width=160;canvas.height=76;canvas.style.width='80px';canvas.setAttribute('aria-hidden','true');
  tile.append(canvas,el('strong',type));
  const c=canvas.getContext('2d');if(!c)return tile;
  c.scale(2,2);c.strokeStyle='#163f55';c.fillStyle='#a2d9e5';c.lineWidth=1.25;c.lineCap='round';c.lineJoin='round';
  function path(points,fill=false){c.beginPath();points.forEach(([x,y],j)=>j?c.lineTo(x,y):c.moveTo(x,y));if(fill){c.closePath();c.fill()}c.stroke()}
  function rect(x,y,w,h,fill=false){if(fill)c.fillRect(x,y,w,h);c.strokeRect(x,y,w,h)}
  function oval(x,y,rx,ry,fill=false){c.beginPath();c.ellipse(x,y,rx,ry,0,0,Math.PI*2);if(fill)c.fill();c.stroke()}
  const ground=()=>{c.strokeStyle='#93b8c7';path([[8,34],[72,34]])};
  if(type==='Containers'){
    rect(10,13,55,17,true);path([[10,13],[19,7],[72,7],[65,13]] ,true);path([[65,13],[72,7],[72,24],[65,30]],true);
    for(let x=15;x<64;x+=6)path([[x,15],[x,28]]);
  }else if(type==='Dry bulk'){
    path([[8,30],[16,21],[24,24],[35,10],[43,18],[52,14],[67,30]],true);
    c.strokeStyle='#417c93';for(const [x,y] of [[26,26],[34,19],[43,25],[52,21],[58,27]])oval(x,y,1.1,1.1,true);
  }else if(['Liquid bulk','LNG','LPG','Gas / LNG'].includes(type)){
    for(let x of [12,35,58]){c.fillRect(x-2,11,14,17);rect(x-2,11,14,17);oval(x+5,11,7,3,true);oval(x+5,28,7,3,true);path([[x+5,8],[x+5,4]])}
  }else if(type==='Vehicles'||type==='Ro-Ro'){
    path([[9,26],[11,18],[20,17],[28,9],[48,9],[59,18],[68,20],[71,26],[9,26]],true);
    path([[26,18],[31,12],[45,12],[52,18],[26,18]]);
    c.fillStyle='#163f55';oval(23,27,5,5,true);oval(57,27,5,5,true);
  }else if(type==='Project cargo'){
    rect(10,29,58,3,true);rect(19,13,42,16,true);path([[19,13],[30,5],[67,5],[61,13]],true);path([[61,13],[67,5],[67,22],[61,29]],true);
    path([[36,5],[36,2],[56,2],[56,5]]);
  }else{
    for(let [x,y,w,h] of [[11,13,22,17],[35,9,31,21]]){rect(x,y,w,h,true);path([[x+2,y+2],[x+w-2,y+h-2]]);path([[x+w-2,y+2],[x+2,y+h-2]])}
  }
  ground();return tile;
 }
 const cargo=[...new Set(ports.flatMap(p=>facts(p).cargo||[]))].sort();
 cargo.forEach(c=> $('cargo').add(new Option(c,c)));
 const countryFilter=el('select');countryFilter.id='pd-country-filter';countryFilter.setAttribute('aria-label','Filter by country');
 countryFilter.add(new Option('All countries',''));
 [...new Set(ports.map(p=>p.country))].sort().forEach(c=>countryFilter.add(new Option(c,c)));
 const countryLabel=el('label',undefined,'pd-cargo-label');countryLabel.append(el('span','Country'),countryFilter);
 const cargoLabel=$('cargo').closest('label');cargoLabel.before(countryLabel);
 const params=new URLSearchParams(location.search);
 let scope='all', globeRegion='', page=1, selected=ports.find(p=>portKey(p)===params.get('port'))||ports.find(p=>Number(p.wpi)===48845)||ports[0], filtered=[], perPage=5;
 function contactLink(p,topic,label='Contact our operations team ↗'){
  const a=el('a',label,'pd-contact-link');
  const where=p?p.port+', '+p.country:'Port enquiry';
  a.href='mailto:ops@ymrmarine.com?subject='+encodeURIComponent(topic+' — '+where)+'&body='+encodeURIComponent('Hello YMR,\r\n\r\nPlease share '+topic.toLowerCase()+' for '+where+'.\r\n\r\nThank you.');
  return a;
 }
 function detail(){
  const p=selected,f=facts(p);
  showPhoto(p?.country||'');
  $('country').textContent=p?p.country+' / '+p.region:'PORT INFORMATION';
  $('name').textContent=p?.port||'No port selected';
  $('location').textContent=mapped(p)?Math.abs(p.lat).toFixed(2)+'° '+(p.lat>=0?'N':'S')+'  ·  '+Math.abs(p.lng).toFixed(2)+'° '+(p.lng>=0?'E':'W')+(p.coordinateStatus==='online-reference'?' · Approx. reference':p.wpiName&&norm(p.wpiName)!==norm(p.port)?' · WPI: '+p.wpiName:''):(p?'Contact us for precise location details':'');
  $('authority').textContent=f.authority||(p?'Contact YMR for port details':'Select a port');
  const authorityLabel=$('authority').parentElement.querySelector('.pd-label');
  if(authorityLabel)authorityLabel.textContent=f.authorityRole||'PORT AUTHORITY / OPERATOR';
  $('kind').textContent=f.kind||'Port information';
  $('description').textContent=f.description||(p?'Please contact us for further information about this port.':'Choose a matching port or enquire about another location.');
  $('description').hidden=false;
  if(p&&!f.authority)$('description').append(document.createTextNode(' '),contactLink(p,'Port information','Enquire with YMR ↗'));
  const kinds=f.cargo||[];
  if(kinds.length)$('tags').replaceChildren(...kinds.map(cargoTile));
  else{
    const prompt=el('p',undefined,'pd-no-cargo');
    prompt.append(document.createTextNode(p?'Please contact our operations team for cargo handling capabilities and terminal-specific information. ':'Choose a port to view cargo details. '));
    if(p)prompt.append(contactLink(p,'Cargo handling information','Enquire with YMR ↗'));
    $('tags').replaceChildren(prompt);
  }
  showCargoEvidence(f);
  const source=$('source');
  const sourceUrl=f.source||p?.coordinateSourceUrl;
  source.textContent=f.source?'Port information source ↗':'Coordinate source ↗';
  if(sourceUrl&&/^https:\/\//i.test(sourceUrl)){source.hidden=false;source.href=sourceUrl;}else{source.hidden=true;source.removeAttribute('href');}
  $('availability').textContent=(f.ymrServices||[]).length?'Services listed by YMR: '+f.ymrServices.join(', ')+'. Confirm attendance with operations.':'Port-specific services are subject to confirmation by YMR Operations.';
  mail();
  const dossier=$('detail');dossier.classList.remove('is-changing');void dossier.offsetWidth;dossier.classList.add('is-changing');
 }
 function mail(){
  const p=selected,where=p?p.port+', '+p.country:'',survey=$('survey').value;
  const subject=(survey||'Survey attendance')+(where?' — '+where:' enquiry');
  const body=['Hello YMR,','','Please confirm survey attendance for the following vessel call.','','Port: '+where,'Survey: '+survey,'Vessel: ','ETA and time zone: ','Terminal or anchorage: ','Cargo: ','','Thank you.'].join('\r\n');
  $('enquire').href='mailto:ops@ymrmarine.com?subject='+encodeURIComponent(subject)+'&body='+encodeURIComponent(body);
 }
 function update({preservePage=false}={}){
  const q=norm($('search').value),c=$('cargo').value, country=countryFilter.value;
  filtered=ports.filter(p=>{
    const kw=tokens(p);
    return (!country||p.country===country)&&(!globeRegion||p.region===globeRegion)&&(scope==='all'||(scope==='india'?p.country==='India':p.country!=='India'))&&(!c||(facts(p).cargo||[]).includes(c))&&(!q||q.split(' ').every(t=>kw.includes(t)));
  }).sort((a,b)=>a.country===b.country?(a.country==='India'?ports.indexOf(a)-ports.indexOf(b):a.port.localeCompare(b.port)):a.country==='India'?-1:b.country==='India'?1:a.country.localeCompare(b.country));
  if(!filtered.includes(selected))selected=filtered[0]||null;
  if(!preservePage){page=selected?Math.floor(filtered.indexOf(selected)/perPage)+1:1;}
  draw();
 }
 function draw(){
  const pages=Math.max(1,Math.ceil(filtered.length/perPage));
  page=Math.max(1,Math.min(page,pages));
  $('region-filter').hidden=!globeRegion;$('region-name').textContent=globeRegion;
  $('count').textContent=filtered.length+' '+(filtered.length===1?'port':'ports')+' · '+filtered.filter(mapped).length+' on globe';
  $('page').textContent='Page '+page+' / '+pages;$('prev').disabled=page===1;$('next').disabled=page===pages;
  const list=$('list');list.replaceChildren();
  if(!filtered.length)list.append(el('p','No matching ports. Clear your filters or enquire about another location.','pd-empty'));
  filtered.slice((page-1)*perPage,page*perPage).forEach(p=>{
   const f=facts(p),b=el('button',undefined,'pd-row');b.type='button';b.setAttribute('aria-pressed',String(selected===p));
   const names=el('div');names.append(el('strong',p.port),el('small',p.country+(mapped(p)?'':' · Location pending')));
   b.append(names,el('i','↗'));
   b.onclick=()=>{selected=p;draw();if(mapped(p))document.dispatchEvent(new CustomEvent('ymr:directory-port',{detail:{wpi:p.wpi,portId:portKey(p)}}));else{globeRegion='';document.dispatchEvent(new CustomEvent('ymr:directory-country',{detail:{country:countryFilter.value}}));update();}if(matchMedia('(max-width:850px)').matches)$('detail').scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});else list.querySelector('[aria-pressed="true"]')?.focus({preventScroll:true});};
   list.append(b);
  });
  root.querySelectorAll('[data-scope]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.scope===scope)));
  detail();
 }
 root.querySelectorAll('[data-scope]').forEach(b=>b.onclick=()=>{scope=b.dataset.scope;countryFilter.value='';clearRegion();selected=null;update();});
 $('search').addEventListener('input',()=>{selected=null;update();});
 $('cargo').addEventListener('change',()=>{selected=null;update();});
 countryFilter.addEventListener('change',()=>{globeRegion='';scope='all';selected=null;update();document.dispatchEvent(new CustomEvent('ymr:directory-country',{detail:{country:countryFilter.value}}));});
 $('survey').addEventListener('change',mail);
 $('clear').onclick=()=>{scope='all';clearRegion();$('search').value='';$('cargo').value='';countryFilter.value='';selected=ports.find(p=>Number(p.wpi)===48845)||ports[0];update();};
 function clearRegion(){
   globeRegion='';
   document.dispatchEvent(new CustomEvent('ymr:directory-clear-region'));
 }
 $('region-clear').onclick=()=>{clearRegion();selected=null;update();};
 document.addEventListener('ymr:globe-region',e=>{
   globeRegion=e.detail?.region||'';scope='all';$('search').value='';$('cargo').value='';countryFilter.value='';
   selected=null;update();
 });
 document.addEventListener('ymr:globe-port',e=>{
   const key=e.detail?.portId??e.detail?.wpi;
   const p=key==null?null:ports.find(p=>mapped(p)&&portKey(p)===String(key));
   if(!p)return;
   globeRegion=p.region;scope='all';$('search').value='';$('cargo').value='';countryFilter.value='';selected=p;update();
 });
 $('prev').onclick=()=>{page--;draw()};
 $('next').onclick=()=>{page++;draw()};
 update();
})();