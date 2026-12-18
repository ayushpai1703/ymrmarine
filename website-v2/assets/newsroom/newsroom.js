(() => {
 'use strict';
 const el=id=>document.getElementById('nr-'+id);
 const make=(tag,cls,text)=>{const n=document.createElement(tag); if(cls)n.className=cls; if(text!==undefined)n.textContent=text; return n;};
 const data=JSON.parse(el('data').textContent);
 if(data.unavailable) return;
 const articles=Array.isArray(data.articles)?data.articles:[];
 const categories=data.categories||{};
 let category=Object.hasOwn(categories,data.initialCategory)?data.initialCategory:'all';
 let search='';
 const list=el('stories-list');
 const img=a=>{const n=make('img');n.src=a.image;n.alt=a.alt||'';n.loading='lazy';return n;};
 const label=a=>make('span','nr-meta',categories[a.category]);
 function story(a,i){
  const x=make('a','nr-article-row');
  x.href=a.url;
  const photo=make('div','nr-row-photo'), pic=img(a);
  if(!i) pic.loading='eager';
  photo.append(pic);
  const copy=make('div','nr-row-copy');
  const meta=label(a);meta.textContent+=' · '+a.date_label;
  copy.append(meta,make('h2','',a.title),make('p','nr-summary',a.summary),make('span','nr-read','Read story   ↗'));
  x.append(photo,copy);return x;
 }
 const buttons={};
 for(const [id,name] of [['all','All stories'],...Object.entries(categories)]){
  const b=make('button','nr-filter',name);b.type='button';b.dataset.category=id;b.addEventListener('click',()=>{category=id;update(true);});buttons[id]=b;el('filters').append(b);
 }
 function update(changeUrl=false){
  for(const [id,b] of Object.entries(buttons))b.setAttribute('aria-pressed',String(id===category));
  const words=search.toLowerCase().trim();
  const selected=articles.filter(a=>(category==='all'||a.category===category)&&(!words||[a.title,a.summary,categories[a.category]].join(' ').toLowerCase().includes(words)));
  const lead=selected.findIndex(a=>a.featured);
  if(lead>0) selected.unshift(selected.splice(lead,1)[0]);
  el('demo').hidden=!selected.some(a=>a.is_preview);
  list.replaceChildren(...selected.map(story));
  const title=category==='all'?'YMR Newsroom':categories[category];
  const parts=title.split(' ');
  el('title').replaceChildren(parts.shift()+' ',make('b','',parts.join(' ')+'.'));
  el('count').textContent=selected.length+' '+(selected.length===1?'story':'stories');
  el('empty').hidden=selected.length>0;
  el('empty-message').textContent=articles.length?'Try another category or search term.':'Company updates will appear here once published.';
  el('reset').hidden=!articles.length;
  if(changeUrl){const url=new URL(location.href);if(category==='all')url.searchParams.delete('category');else url.searchParams.set('category',category);history.replaceState(null,'',url);}
 }
 el('search').addEventListener('input',e=>{search=e.target.value;update();});
 el('reset').addEventListener('click',()=>{category='all';search='';el('search').value='';update(true);});
 update();
 if(category!=='all') requestAnimationFrame(()=>el('stories').scrollIntoView({block:'start'}));
})();
