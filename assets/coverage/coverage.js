(() => {
  'use strict';
  const $=id=>document.getElementById('yc-'+id), root=document.querySelector('#coverage-map');
  if(!root) return;
  const portKey=p=>p?.wpi!=null?String(p.wpi):String(p?.id||'');
  let ports=[], listings=[];
  try{listings=JSON.parse($('ports').textContent)||[];ports=listings.filter(p=>p && p.port && p.country && p.region && Number.isFinite(p.lat)&&Number.isFinite(p.lng)&&!!portKey(p));}catch(e){}
  const cfg={
    'Asia':{lat:17,lng:103,sub:'South, East & Southeast Asia'},
    'Middle East':{lat:25,lng:54,sub:'Arabian Gulf · Middle East'},
    'Africa':{lat:0,lng:24,sub:'African ports'},
    'Europe':{lat:48,lng:10,sub:'European ports'},
    'Americas':{lat:9,lng:-83,sub:'North, Central & South America'},
    'Oceania':{lat:-25,lng:145,sub:'Australia · New Zealand'}
  };
  const listedRegions=new Set(listings.map(p=>p.region));
  const regions=['Asia','Middle East','Africa','Oceania','Americas','Europe'].filter(name=>listedRegions.delete(name)).concat([...listedRegions]);
  const rad=Math.PI/180, clamp=(x,a,b)=>Math.min(b,Math.max(a,x)), delta=(a,b)=>((a-b+540)%360+360)%360-180;
  const vector=(lat,lng)=>{const a=lat*rad,b=lng*rad,c=Math.cos(a);return [c*Math.cos(b),c*Math.sin(b),Math.sin(a)]};
  const land=[];
  const data=window.ymrLandPoints||[];
  for(let i=0;i<data.length;i+=2)land.push(vector(data[i],data[i+1]));
  const nodes=ports.map(p=>({p,v:vector(p.lat,p.lng)}));
  const graticules=[];
  for(let lat=-75;lat<=75;lat+=15)graticules.push(Array.from({length:181},(_,i)=>vector(lat,-180+i*2)));
  for(let lng=-180;lng<180;lng+=15)graticules.push(Array.from({length:91},(_,i)=>vector(-90+i*2,lng)));
  const canvas=$('globe'),ctx=canvas.getContext('2d'),label=$('map-label');
  const motion=matchMedia('(prefers-reduced-motion: reduce)');
  let region='',country='',selected=null,view={lat:14,lng:61,zoom:1},W=0,H=0,baseR=0,R=0,CX=0,CY=0,frameId=0,transition=null,spinning=false,drag=null,hits=[],last=0,shown=ports;
  const elem=(tag,text,cls)=>{const e=document.createElement(tag);if(text!==undefined)e.textContent=text;if(cls)e.className=cls;return e;};
  const notify=(name,detail)=>document.dispatchEvent(new CustomEvent(name,{detail}));
  function paintSpin(on){
    $('spin').setAttribute('aria-pressed',String(on));$('spin').setAttribute('aria-label',on?'Pause automatic globe rotation':'Start automatic globe rotation');
    $('spin').innerHTML=on?'Ⅱ <span>Pause</span>':'▷ <span>Rotate</span>';
  }
  function setSpin(on){
    spinning=on;paintSpin(on);
    if(on){transition=null;last=0;requestDraw()}
  }
  function fly(lat,lng,zoom=view.zoom,resume=false){
    setSpin(false);lat=clamp(lat,-78,78);
    zoom=clamp(zoom,1,9);
    if(motion.matches){transition=null;view={lat,lng,zoom};if(resume)setSpin(true);requestDraw();return;}
    transition={at:performance.now(),from:{...view},lat,lng:view.lng+delta(lng,view.lng),zoom,resume};
    paintSpin(resume);requestDraw();
  }
  // Fit every matching marker inside the view, with padding, using the same
  // orthographic projection as render(). Spherical mean avoids dateline jumps.
  function focus(matches,fallback={lat:14,lng:61}){
    if(!matches.length){fly(fallback.lat,fallback.lng,1);return;}
    const vs=matches.map(p=>vector(p.lat,p.lng)),v=vs.reduce((a,b)=>a.map((x,i)=>x+b[i]),[0,0,0]);
    const norm=Math.hypot(...v);
    const lat=norm>1e-8?Math.atan2(v[2],Math.hypot(v[0],v[1]))/rad:fallback.lat;
    const lng=norm>1e-8?Math.atan2(v[1],v[0])/rad:fallback.lng;
    const a=clamp(lat,-78,78)*rad,b=lng*rad,ca=Math.cos(a),sa=Math.sin(a),cb=Math.cos(b),sb=Math.sin(b);
    let maxX=0,maxY=0,back=false;
    for(const p of vs){
      const h=cb*p[0]+sb*p[1],x=-sb*p[0]+cb*p[1],y=ca*p[2]-sa*h,z=ca*h+sa*p[2];
      maxX=Math.max(maxX,Math.abs(x));maxY=Math.max(maxY,Math.abs(y));if(z<=0)back=true;
    }
    const r=baseR||Math.min((W||600)*.425,((H||600)-78)*.465);
    const zoom=back?1:clamp(Math.min((W||600)*.39/(r*Math.max(maxX,.02)),(H||600)*.35/(r*Math.max(maxY,.02))),1,5);
    fly(lat,lng,zoom);
  }
  function stepZoom(dir){
    const current=transition?.zoom??view.zoom;
    // Finish neither the old zoom nor the old pan; zoom about the current center.
    fly(view.lat,view.lng,clamp(current*Math.pow(1.38,dir),1,9),!selected&&!region&&!country&&(spinning||!!transition?.resume));
  }
  const tools=$('spin').parentElement;
  function zoomButton(id,mark,description,dir){
    const button=elem('button',mark);button.type='button';button.id='yc-'+id;
    button.title=description;button.setAttribute('aria-label',description);
    button.addEventListener('click',()=>stepZoom(dir));tools.insertBefore(button,$('reset'));
    return button;
  }
  const zoomOut=zoomButton('zoom-out','−','Zoom out',-1),zoomIn=zoomButton('zoom-in','+','Zoom in',1);
  const zoomLevel=elem('span','1×','yc-zoom-value');zoomLevel.setAttribute('aria-hidden','true');
  zoomLevel.style.cssText='color:#b1e1e7;font-size:12px;align-self:center;white-space:nowrap';
  tools.insertBefore(zoomLevel,$('reset'));
  const hint=root.querySelector('.yc-hint');
  if(hint)hint.textContent='↔ Drag to explore · + / − to zoom · Select again to clear';
  function readout(){
    $('region-label').textContent=selected?selected.port:country||region||'Explore the world';
    $('region-desc').textContent=selected?selected.country+' · Reference port':country?(shown.length?shown.length+' mapped reference '+(shown.length===1?'port':'ports'):'No mapped reference ports yet'):region?shown.length+' mapped reference ports · '+((cfg[region]||{}).sub||'Explore reference ports'):'Choose a region below to turn the globe.';
    const linkText=selected?'View port profile':country?'Explore country ports':region?'Explore regional ports':'Explore all ports';
    $('explore-text').textContent=linkText;$('mobile-explore').textContent=linkText;
    for(const b of $('regions').querySelectorAll('button'))b.setAttribute('aria-pressed',String(b.dataset.region===region));
  }
  for(const name of regions){
    const b=elem('button',undefined,'yc-region');b.type='button';b.dataset.region=name;b.setAttribute('aria-pressed','false');
    b.append(elem('strong',name),elem('small',(cfg[name]||{}).sub||'Explore ports'));
    b.addEventListener('click',()=>setRegion(region===name?'':name));
    $('regions').append(b);
  }
  function update(){shown=country?ports.filter(p=>p.country===country):region?ports.filter(p=>p.region===region):ports;readout();requestDraw()}
  function setRegion(name,emit=true,resume=!motion.matches){
    region=name;country='';selected=null;
    const p=ports.find(x=>x.region===name),dest=cfg[name]||p||{lat:14,lng:61};
    if(name)focus(ports.filter(p=>p.region===name),dest);else fly(dest.lat,dest.lng,1,resume);update();
    if(emit)notify('ymr:globe-region',{region:name});
  }
  function pick(port,emit=true){
    if(emit&&selected&&portKey(selected)===portKey(port)){setRegion('');return;}
    selected=port;region=port.region;if(emit||country!==port.country)country='';
    fly(port.lat,port.lng,Math.max(4,transition?.zoom??view.zoom));update();
    if(emit)notify('ymr:globe-port',{wpi:port.wpi,portId:portKey(port),region:port.region});
  }
  document.addEventListener('ymr:directory-port',e=>{
    const key=e.detail?.portId??e.detail?.wpi;
    const port=key==null?null:ports.find(p=>portKey(p)===String(key));
    if(port)pick(port,false);
  });
  document.addEventListener('ymr:directory-clear-region',()=>setRegion('',false));
  document.addEventListener('ymr:directory-country',e=>{
    country=String(e.detail?.country||'');region='';selected=null;
    if(!country){setRegion('',false);return;}
    const matches=ports.filter(p=>p.country===country);
    if(matches.length)focus(matches);else setSpin(false);
    update();
  });
  $('reset').onclick=()=>setRegion('');
  $('spin').onclick=()=>{
    if(spinning){setSpin(false);return;}
    if(transition?.resume){transition.resume=false;paintSpin(false);return;}
    if(region||country||selected){setRegion('',true,true);return;}
    setSpin(true);
  };
  // Respect a change to the user's motion preference.
  motion.addEventListener?.('change',e=>{
    if(e.matches){if(transition)transition.resume=false;setSpin(false);}
    else if(!region&&!country&&!selected&&!drag){if(transition){transition.resume=true;paintSpin(true);}else setSpin(true);}
  });
  function size(){
    if(!ctx)return;
    const box=canvas.getBoundingClientRect();W=box.width;H=box.height;if(W<1||H<1)return;
    const dpr=Math.min(devicePixelRatio||1,2);canvas.width=Math.round(W*dpr);canvas.height=Math.round(H*dpr);ctx.setTransform(dpr,0,0,dpr,0,0);
    baseR=Math.max(20,Math.min(W*.425,(H-78)*.465));R=baseR*view.zoom;CX=W*.5;CY=H*.5-2;requestDraw();
  }
  function requestDraw(){if(ctx&&!frameId)frameId=requestAnimationFrame(render)}
  function render(now){
    frameId=0;if(!W||!H)return;
    if(transition){
      const t=clamp((now-transition.at)/940,0,1),e=1-Math.pow(1-t,3);
      view.lat=transition.from.lat+(transition.lat-transition.from.lat)*e;
      view.lng=transition.from.lng+(transition.lng-transition.from.lng)*e;
      view.zoom=transition.from.zoom+(transition.zoom-transition.from.zoom)*e;
      if(t===1){const resume=transition.resume;transition=null;if(resume)setSpin(true);}
    }else if(spinning){if(last)view.lng+=Math.min(now-last,50)*.009;last=now;}
    R=baseR*view.zoom;
    zoomLevel.textContent=view.zoom.toFixed(1).replace(/\.0$/,'')+'×';
    zoomOut.disabled=view.zoom<=1.001&&!transition;zoomIn.disabled=view.zoom>=8.999&&!transition;
    const a=view.lat*rad,b=view.lng*rad,ca=Math.cos(a),sa=Math.sin(a),cb=Math.cos(b),sb=Math.sin(b);
    function project(v){
      const h=cb*v[0]+sb*v[1],x=-sb*v[0]+cb*v[1],y=ca*v[2]-sa*h,z=ca*h+sa*v[2];
      return {x:CX+R*x,y:CY-R*y,z};
    }
    const circle=(x,y,r)=>{ctx.beginPath();ctx.arc(x,y,r,0,Math.PI*2)};
    ctx.clearRect(0,0,W,H);
    // An outer navigation dial frames the exact orthographic projection.
    ctx.save();ctx.translate(CX,CY);
    const dial=R+Math.min(18,R*.08);
    ctx.strokeStyle='#81c3d82b';ctx.lineWidth=1;
    circle(0,0,dial);ctx.stroke();circle(0,0,dial+8);ctx.stroke();
    ctx.beginPath();
    for(let i=0;i<120;i++){
      const t=i*Math.PI/60,rr=dial+(i%10===0?14:7);
      ctx.moveTo(Math.sin(t)*dial,Math.cos(t)*dial);ctx.lineTo(Math.sin(t)*rr,Math.cos(t)*rr);
    }
    ctx.strokeStyle='#79c6da66';ctx.stroke();
    ctx.fillStyle='#9cd8e7';ctx.font='10px YCBody, sans-serif';ctx.textAlign='center';ctx.restore();
    let g=ctx.createRadialGradient(CX-R*.15,CY-R*.17,R*.3,CX,CY,R*1.15);
    g.addColorStop(0,'#1a7eaa18');g.addColorStop(.83,'#34b9e913');g.addColorStop(1,'#3ccbea00');circle(CX,CY,R*1.10);ctx.fillStyle=g;ctx.fill();
    circle(CX,CY,R);
    g=ctx.createRadialGradient(CX-R*.35,CY-R*.4,R*.05,CX+R*.18,CY+R*.26,R*1.38);g.addColorStop(0,'#174963');g.addColorStop(.55,'#0b2e46');g.addColorStop(1,'#051c2e');ctx.fillStyle=g;ctx.fill();
    ctx.save();circle(CX,CY,R);ctx.clip();
    ctx.strokeStyle='#9ce2ef1f';ctx.lineWidth=.7;ctx.beginPath();
    for(const line of graticules){let prev=false;for(const v of line){const o=project(v);if(o.z<0){prev=false;continue}if(prev)ctx.lineTo(o.x,o.y);else ctx.moveTo(o.x,o.y);prev=true}}
    ctx.stroke();
    const bucket=[[],[],[],[],[]];
    for(const v of land){const o=project(v);if(o.z<=0||o.x< -3||o.x>W+3||o.y< -3||o.y>H+3)continue;bucket[Math.min(4,Math.floor(o.z*5))].push(o);}
    const colors=['#347286','#4d91a4','#65a8bb','#83c8d6','#b1e1e7'];
    for(let i=0;i<bucket.length;i++){ctx.fillStyle=colors[i];ctx.beginPath();for(const o of bucket[i]){const s=clamp(baseR*.0041,.8,1.65)*(.65+.35*o.z);ctx.moveTo(o.x+s,o.y);ctx.arc(o.x,o.y,s,0,Math.PI*2)}ctx.fill()}
    hits=[];
    const filtered=new Set(shown), dense=shown.length>100;
    for(const n of nodes){
      const o=project(n.v);if(o.z<.025||o.x< -15||o.x>W+15||o.y< -15||o.y>H+15)continue;
      const active=filtered.has(n.p),chosen=selected===n.p;
      if(!active&&view.zoom>1.35)continue;
      circle(o.x,o.y,active?(dense||view.zoom>1.5?2.35:3.1):1.6);ctx.fillStyle=active?'#77eeff':'#81b5c94a';ctx.fill();
      if(active){circle(o.x,o.y,dense||view.zoom>1.5?4.1:6);ctx.strokeStyle='#69e5ff60';ctx.lineWidth=1;ctx.stroke();hits.push({...o,p:n.p});}
      if(chosen){circle(o.x,o.y,10);ctx.strokeStyle='#e2ffff';ctx.stroke();circle(o.x,o.y,15);ctx.strokeStyle='#6ee6ff50';ctx.stroke();}
    }
    ctx.restore();
    circle(CX,CY,R);ctx.strokeStyle='#87dff288';ctx.lineWidth=1.2;ctx.stroke();
    if(selected){
      const pos=project(vector(selected.lat,selected.lng));label.textContent=selected.port+' · '+selected.country;
      label.hidden=pos.z<=.05||pos.x<0||pos.x>W||pos.y<0||pos.y>H;
      if(!label.hidden){
        const left=clamp(pos.x+15,5,W-label.offsetWidth-5),top=clamp(pos.y-36,54,H-label.offsetHeight-34);
        label.style.left=left+'px';label.style.top=top+'px';
      }
    }else label.hidden=true;
    if(transition||spinning)requestDraw();
  }
  canvas.tabIndex=0;
  canvas.addEventListener('keydown',e=>{
    if(e.key==='Escape'){e.preventDefault();setRegion('');return;}
    if(e.key==='+'||e.key==='='||e.key==='-'){e.preventDefault();stepZoom(e.key==='-'?-1:1);}
  });
  canvas.addEventListener('wheel',e=>{
    if(!e.ctrlKey&&!e.altKey)return;
    e.preventDefault();stepZoom(e.deltaY<0?1:-1);
  },{passive:false});
  canvas.addEventListener('pointerdown',e=>{
    if(e.button!==0)return;const resume=spinning||!!transition?.resume;setSpin(false);transition=null;drag={x:e.clientX,y:e.clientY,lat:view.lat,lng:view.lng,id:e.pointerId,moved:false,resume};canvas.setPointerCapture(e.pointerId);
  });
  canvas.addEventListener('pointermove',e=>{
    if(!drag||drag.id!==e.pointerId)return;
    const dx=e.clientX-drag.x,dy=e.clientY-drag.y;
    if(Math.hypot(dx,dy)>4)drag.moved=true;
    if(drag.moved){canvas.classList.add('dragging');view.lng=drag.lng-dx*80/Math.max(50,R);view.lat=clamp(drag.lat+dy*80/Math.max(50,R),-78,78);requestDraw();}
  });
  canvas.addEventListener('pointerup',e=>{
    if(!drag||drag.id!==e.pointerId)return;const click=!drag.moved,resume=drag.resume;drag=null;canvas.classList.remove('dragging');
    if(click){
      const r=canvas.getBoundingClientRect(),x=e.clientX-r.left,y=e.clientY-r.top;
      const nearest=hits.map(h=>({...h,d:Math.hypot(x-h.x,y-h.y)})).sort((a,b)=>a.d-b.d)[0];
      if(nearest&&nearest.d<13){pick(nearest.p,true);return;}
      if(selected||region||country){setRegion('');return;}
    }
    if(resume&&!selected&&!region&&!country&&!motion.matches)setSpin(true);
  });
  canvas.addEventListener('pointercancel',()=>{const resume=drag?.resume;drag=null;canvas.classList.remove('dragging');if(resume&&!selected&&!region&&!country&&!motion.matches)setSpin(true);});
  if(ctx){if('ResizeObserver' in window)new ResizeObserver(size).observe(canvas);else addEventListener('resize',size);size();}
  const queryPort=new URLSearchParams(location.search).get('port');
  const initial=queryPort&&ports.find(p=>portKey(p)===queryPort);
  if(initial)pick(initial,false);else{update();setSpin(!motion.matches);}
})();
