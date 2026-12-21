(() => {
 'use strict';
 const $=id=>document.getElementById('pd-'+id), root=document.getElementById('ymr-directory');
 if (!root) return;
 let ports=[], profiles={};
 try { ports=JSON.parse(document.getElementById('yc-ports').textContent); profiles=JSON.parse($('profile-data').textContent)||{}; } catch(e){}
 if(!Array.isArray(ports))ports=[];
 const facts=p=>profiles[String(p?.wpi)]||{};
 const norm=v=>String(v??'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,' ').trim();
 const el=(tag,t,cls)=>{const node=document.createElement(tag);if(t!==undefined)node.textContent=t;if(cls)node.className=cls;return node;};
 const tokens=p=>norm([p.port,p.country,p.region,...(p.aliases||[]),facts(p).authority,...(facts(p).cargo||[])].join(' '));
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
  }else if(type==='Liquid bulk'){
    for(let x of [12,35,58]){c.fillRect(x-2,11,14,17);rect(x-2,11,14,17);oval(x+5,11,7,3,true);oval(x+5,28,7,3,true);path([[x+5,8],[x+5,4]])}
  }else if(type==='Vehicles'){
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
 const params=new URLSearchParams(location.search);
 let scope='all', globeRegion='', page=1, selected=ports.find(p=>String(p.wpi)===params.get('port'))||ports.find(p=>Number(p.wpi)===48845)||ports[0], filtered=[], perPage=5;
 function detail(){
  const p=selected,f=facts(p);
  $('country').textContent=p?p.country+' / '+p.region:'PORT INFORMATION';
  $('name').textContent=p?.port||'No port selected';
  $('location').textContent=p?Math.abs(p.lat).toFixed(2)+'° '+(p.lat>=0?'N':'S')+'  ·  '+Math.abs(p.lng).toFixed(2)+'° '+(p.lng>=0?'E':'W'):'';
  $('authority').textContent=f.authority||'Not listed in this directory';
  $('kind').textContent=f.kind||'Profile pending';
  $('description').textContent=f.description||(p?'This is a geographic reference location. A full port profile has not yet been added.':'Choose a matching port or enquire about another location.');
  const kinds=f.cargo||[]; $('tags').replaceChildren(...(kinds.length?kinds.map(cargoTile):[el('p','Cargo profile pending verification.','pd-no-cargo')]));
  const source=$('source');
  source.hidden=!f.source;
  if(f.source&&/^https:\/\//i.test(f.source)){source.href=f.source;}else{source.hidden=true;source.removeAttribute('href');}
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
  const q=norm($('search').value),c=$('cargo').value;
  filtered=ports.filter(p=>{
    const kw=tokens(p);
    return (!globeRegion||p.region===globeRegion)&&(scope==='all'||(scope==='india'?p.country==='India':p.country!=='India'))&&(!c||(facts(p).cargo||[]).includes(c))&&(!q||q.split(' ').every(t=>kw.includes(t)));
  }).sort((a,b)=>a.country===b.country?(a.country==='India'?ports.indexOf(a)-ports.indexOf(b):a.port.localeCompare(b.port)):a.country==='India'?-1:b.country==='India'?1:a.country.localeCompare(b.country));
  if(!filtered.includes(selected))selected=filtered[0]||null;
  if(!preservePage){page=selected?Math.floor(filtered.indexOf(selected)/perPage)+1:1;}
  draw();
 }
 function draw(){
  const pages=Math.max(1,Math.ceil(filtered.length/perPage));
  page=Math.max(1,Math.min(page,pages));
  $('region-filter').hidden=!globeRegion;$('region-name').textContent=globeRegion;
  $('count').textContent=filtered.length+' reference '+(filtered.length===1?'port':'ports')+' · '+filtered.filter(p=>facts(p).source).length+' sourced profiles';
  $('page').textContent='Page '+page+' / '+pages;$('prev').disabled=page===1;$('next').disabled=page===pages;
  const list=$('list');list.replaceChildren();
  if(!filtered.length)list.append(el('p','No matching ports. Clear your filters or enquire about another location.','pd-empty'));
  filtered.slice((page-1)*perPage,page*perPage).forEach(p=>{
   const f=facts(p),b=el('button',undefined,'pd-row');b.type='button';b.setAttribute('aria-pressed',String(selected===p));
   const names=el('div');names.append(el('strong',p.port),el('small',p.country));
   b.append(names,el('i','↗'));
   b.onclick=()=>{selected=p;draw();document.dispatchEvent(new CustomEvent('ymr:directory-port',{detail:{wpi:p.wpi}}));if(matchMedia('(max-width:850px)').matches)$('detail').scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});else list.querySelector('[aria-pressed="true"]')?.focus({preventScroll:true});};
   list.append(b);
  });
  root.querySelectorAll('[data-scope]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.scope===scope)));
  detail();
 }
 root.querySelectorAll('[data-scope]').forEach(b=>b.onclick=()=>{scope=b.dataset.scope;clearRegion();selected=null;update();});
 $('search').addEventListener('input',()=>{selected=null;update();});
 $('cargo').addEventListener('change',()=>{selected=null;update();});
 $('survey').addEventListener('change',mail);
 $('clear').onclick=()=>{scope='all';clearRegion();$('search').value='';$('cargo').value='';selected=ports.find(p=>Number(p.wpi)===48845)||ports[0];update();};
 function clearRegion(){
   globeRegion='';
   document.dispatchEvent(new CustomEvent('ymr:directory-clear-region'));
 }
 $('region-clear').onclick=()=>{clearRegion();selected=null;update();};
 document.addEventListener('ymr:globe-region',e=>{
   globeRegion=e.detail?.region||'';scope='all';$('search').value='';$('cargo').value='';
   selected=null;update();
 });
 document.addEventListener('ymr:globe-port',e=>{
   const p=ports.find(p=>String(p.wpi)===String(e.detail?.wpi));
   if(!p)return;
   globeRegion=p.region;scope='all';$('search').value='';$('cargo').value='';selected=p;update();
 });
 $('prev').onclick=()=>{page--;draw()};
 $('next').onclick=()=>{page++;draw()};
 update();
})();
