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
 #ymr-directory .pd-cargo-evidence a{color:#087994;text-decoration:underline;text-underline-offset:3px}
 #ymr-directory .pd-photo-note{max-width:calc(100% - 24px);white-space:normal;text-align:right;line-height:1.45;pointer-events:auto}
 #ymr-directory .pd-photo-note a{color:inherit;text-decoration:underline;pointer-events:auto}
 `;
 document.head.append(style);
 const photoIndex={"Argentina":{"file":"argentina.jpg","title":"Puerto de Buenos Aires, Argentina.jpg","author":"Unknown author Unknown author","license":"CC BY 2.5 ar","licenseUrl":"https://creativecommons.org/licenses/by/2.5/ar/deed.en","source":"https://commons.wikimedia.org/wiki/File:Puerto_de_Buenos_Aires,_Argentina.jpg"},"Australia":{"file":"australia.jpg","title":"Melbourne--swanston-dock-container-crane.jpg","author":"Marcus Wong Wongm","license":"CC BY-SA 3.0","licenseUrl":"http://creativecommons.org/licenses/by-sa/3.0/","source":"https://commons.wikimedia.org/wiki/File:Melbourne--swanston-dock-container-crane.jpg"},"Bahrain":{"file":"bahrain.jpg","title":"Bahrainharbor.jpg","author":"Unknown author Unknown author","license":"Public domain","licenseUrl":"","source":"https://commons.wikimedia.org/wiki/File:Bahrainharbor.jpg"},"Bangladesh":{"file":"bangladesh.jpg","title":"Stacking Intermodal container in Port of Chittagong (08).jpg","author":"Moheen Reeyad","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:Stacking_Intermodal_container_in_Port_of_Chittagong_(08).jpg"},"Belgium":{"file":"belgium.jpg","title":"Zicht op het Delwaidedok.jpg","author":"Arminius at Dutch Wikipedia","license":"CC BY-SA 3.0","licenseUrl":"http://creativecommons.org/licenses/by-sa/3.0/","source":"https://commons.wikimedia.org/wiki/File:Zicht_op_het_Delwaidedok.jpg"},"Brazil":{"file":"brazil.jpg","title":"Santos Aérea (cropped).jpg","author":"Agência CNT","license":"CC BY 2.0","licenseUrl":"https://creativecommons.org/licenses/by/2.0","source":"https://commons.wikimedia.org/wiki/File:Santos_A%C3%A9rea_(cropped).jpg"},"Canada":{"file":"canada.jpg","title":"PortOVan.jpg","author":"No machine-readable author provided. Bobanny assumed (based on copyright claims).","license":"Public domain","licenseUrl":"","source":"https://commons.wikimedia.org/wiki/File:PortOVan.jpg"},"Chile":{"file":"chile.jpg","title":"Historic Quarter of the Seaport City of Valparaíso 04.jpg","author":"Julia Sumangil","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:Historic_Quarter_of_the_Seaport_City_of_Valpara%C3%ADso_04.jpg"},"China":{"file":"china.jpg","title":"Shanghai-Yangshan-Port-Containers2013-01.JPG","author":"Bruno Corpet ( Quoique )","license":"CC BY-SA 3.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/3.0","source":"https://commons.wikimedia.org/wiki/File:Shanghai-Yangshan-Port-Containers2013-01.JPG"},"Cote d'Ivoire":{"file":"cote-d-ivoire.jpg","title":"2009 Abidjan port 3841939455.jpeg","author":"RomainSeaf from Madrid, Espagne","license":"CC BY-SA 2.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/2.0","source":"https://commons.wikimedia.org/wiki/File:2009_Abidjan_port_3841939455.jpeg"},"Djibouti":{"file":"djibouti.jpg","title":"The container terminal at the Port of Djibouti.jpg","author":"Skilla1st","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:The_container_terminal_at_the_Port_of_Djibouti.jpg"},"Egypt":{"file":"egypt.jpg","title":"Alexandria Port.jpg","author":"Abdelrhman 1990","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:Alexandria_Port.jpg"},"France":{"file":"france.jpg","title":"Sémaphore et grues sur le port du Havre.jpg","author":"Philippe Alès","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:S%C3%A9maphore_et_grues_sur_le_port_du_Havre.jpg"},"Germany":{"file":"germany.jpg","title":"Burchardkai-Nacht-(Hamburg)-msu-2021-4873-.jpg","author":"Matthias Süßen","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:Burchardkai-Nacht-(Hamburg)-msu-2021-4873-.jpg"},"Ghana":{"file":"ghana.jpg","title":"Containerterminal in Tema, Ghana.jpg","author":"SteKrueBe","license":"CC BY-SA 3.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/3.0","source":"https://commons.wikimedia.org/wiki/File:Containerterminal_in_Tema,_Ghana.jpg"},"Gibraltar":{"file":"gibraltar.jpg","title":"PortofGibraltar2.jpg","author":"Adam Cli","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:PortofGibraltar2.jpg"},"Greece":{"file":"greece.jpg","title":"Λιμάνι του Πειραιά.jpg","author":"Apaleutos25 (Giorgos Voudouris)","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:%CE%9B%CE%B9%CE%BC%CE%AC%CE%BD%CE%B9_%CF%84%CE%BF%CF%85_%CE%A0%CE%B5%CE%B9%CF%81%CE%B1%CE%B9%CE%AC.jpg"},"Guinea":{"file":"guinea.jpg","title":"Over conakry (3326330162).jpg","author":"Jeff Attaway from Abuja, Nigeria","license":"CC BY 2.0","licenseUrl":"https://creativecommons.org/licenses/by/2.0","source":"https://commons.wikimedia.org/wiki/File:Over_conakry_(3326330162).jpg"},"India":{"file":"india.jpg","title":"Jawaharlal Nehru Port (JNPT).jpg","author":"Event Horizon 299792","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:Jawaharlal_Nehru_Port_(JNPT).jpg"},"Indonesia":{"file":"indonesia.jpg","title":"Tanjung priok2.jpg","author":"Hullie","license":"CC BY-SA 3.0","licenseUrl":"http://creativecommons.org/licenses/by-sa/3.0/","source":"https://commons.wikimedia.org/wiki/File:Tanjung_priok2.jpg"},"Iran":{"file":"iran.jpg","title":"Shahid Rajaee Port 2020-01-28 35.jpg","author":"Emad Yeganehdoost","license":"CC BY 4.0","licenseUrl":"https://creativecommons.org/licenses/by/4.0","source":"https://commons.wikimedia.org/wiki/File:Shahid_Rajaee_Port_2020-01-28_35.jpg"},"Italy":{"file":"italy.jpg","title":"Aerial view - Harbour of Genoa, Italy - DSC01156.JPG","author":"Daderot","license":"CC0","licenseUrl":"http://creativecommons.org/publicdomain/zero/1.0/deed.en","source":"https://commons.wikimedia.org/wiki/File:Aerial_view_-_Harbour_of_Genoa,_Italy_-_DSC01156.JPG"},"Japan":{"file":"japan.jpg","title":"Airborne imagery Yokohama City (4274354758).jpg","author":"Kentaro Iemoto from Tokyo, Japan","license":"CC BY-SA 2.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/2.0","source":"https://commons.wikimedia.org/wiki/File:Airborne_imagery_Yokohama_City_(4274354758).jpg"},"Jordan":{"file":"jordan.jpg","title":"CSCL Rotterdam in Aqaba, Jordan.jpg","author":"Xavi Talleda","license":"CC BY 2.0","licenseUrl":"https://creativecommons.org/licenses/by/2.0","source":"https://commons.wikimedia.org/wiki/File:CSCL_Rotterdam_in_Aqaba,_Jordan.jpg"},"Kenya":{"file":"kenya.jpg","title":"2015 07 31 Mombasa Port JPEG RESIZED 0006.jpg","author":"Ministry of East African Affairs, Commerce & Touri","license":"Public domain","licenseUrl":"","source":"https://commons.wikimedia.org/wiki/File:2015_07_31_Mombasa_Port_JPEG_RESIZED_0006.jpg"},"Kuwait":{"file":"kuwait.jpg","title":"Kuwait City Souq Sharq Marina 09.jpg","author":"Zairon","license":"CC BY 4.0","licenseUrl":"https://creativecommons.org/licenses/by/4.0","source":"https://commons.wikimedia.org/wiki/File:Kuwait_City_Souq_Sharq_Marina_09.jpg"},"Lithuania":{"file":"lithuania.jpg","title":"The port of Klaipėda.jpg","author":"Lettered","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:The_port_of_Klaip%C4%97da.jpg"},"Madagascar":{"file":"madagascar.jpg","title":"Port Toamasina Madagascar.jpg","author":"JialiangGao www.peace-on-earth.org","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:Port_Toamasina_Madagascar.jpg"},"Malaysia":{"file":"malaysia.jpg","title":"Northport Malaysia Wharve.JPG","author":"Hafiz343","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:Northport_Malaysia_Wharve.JPG"},"Mexico":{"file":"mexico.jpg","title":"Puerto de Manzanillo .jpg","author":"Puerto de Manzanillo","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:Puerto_de_Manzanillo_.jpg"},"Morocco":{"file":"morocco.jpg","title":"Casablanca container port 2023.jpg","author":"Niels Johannes","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:Casablanca_container_port_2023.jpg"},"Mozambique":{"file":"mozambique.jpg","title":"Maputo seen from southeast - October 2006 (cropped).jpg","author":"AmigoDia","license":"CC BY-SA 3.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/3.0","source":"https://commons.wikimedia.org/wiki/File:Maputo_seen_from_southeast_-_October_2006_(cropped).jpg"},"Namibia":{"file":"namibia.jpg","title":"Walvis Bay aerial.jpg","author":"Brian McMorrow","license":"CC BY-SA 2.5","licenseUrl":"https://creativecommons.org/licenses/by-sa/2.5","source":"https://commons.wikimedia.org/wiki/File:Walvis_Bay_aerial.jpg"},"Netherlands":{"file":"netherlands.jpg","title":"Maasvlakte-europort.jpg","author":"Nitot","license":"CC BY-SA 3.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/3.0","source":"https://commons.wikimedia.org/wiki/File:Maasvlakte-europort.jpg"},"New Zealand":{"file":"new-zealand.jpg","title":"Abaconda Port of Tauranga.jpg","author":"QFSE Media","license":"CC BY 3.0 nz","licenseUrl":"https://creativecommons.org/licenses/by/3.0/nz/deed.en","source":"https://commons.wikimedia.org/wiki/File:Abaconda_Port_of_Tauranga.jpg"},"Nigeria":{"file":"nigeria.jpg","title":"Apapa port.lagos.jpg","author":"Quadrex24","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:Apapa_port.lagos.jpg"},"Oman":{"file":"oman.jpg","title":"OM-Salalah-hafen-zementwerk.jpg","author":"Balou46","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:OM-Salalah-hafen-zementwerk.jpg"},"Pakistan":{"file":"pakistan.jpg","title":"Karachi Seaport.jpg","author":"King Eliot","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:Karachi_Seaport.jpg"},"Panama":{"file":"panama.jpg","title":"Colon - Container Port (3169906461).jpg","author":"Roger W from Sarasota, Florida, U.S.A.","license":"CC BY-SA 2.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/2.0","source":"https://commons.wikimedia.org/wiki/File:Colon_-_Container_Port_(3169906461).jpg"},"Philippines":{"file":"philippines.jpg","title":"Manila South Harbor view from MH sunset (Port Area, Manila; 07-20-2024).jpg","author":"Patrickroque01","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:Manila_South_Harbor_view_from_MH_sunset_(Port_Area,_Manila;_07-20-2024).jpg"},"Portugal":{"file":"portugal.jpg","title":"Lisbon, Portugal (53975802274).jpg","author":"flowcomm","license":"CC BY 2.0","licenseUrl":"https://creativecommons.org/licenses/by/2.0","source":"https://commons.wikimedia.org/wiki/File:Lisbon,_Portugal_(53975802274).jpg"},"Qatar":{"file":"qatar.png","title":"Overhead view of Hamad Port.png","author":"Ministry of Transport (MOT) Qatar @ YouTube","license":"CC BY 3.0","licenseUrl":"https://creativecommons.org/licenses/by/3.0","source":"https://commons.wikimedia.org/wiki/File:Overhead_view_of_Hamad_Port.png"},"Russia":{"file":"russia.jpg","title":"Novo-2010-08-27-043.jpg","author":"Arthur Vanzetti","license":"CC BY 3.0","licenseUrl":"https://creativecommons.org/licenses/by/3.0","source":"https://commons.wikimedia.org/wiki/File:Novo-2010-08-27-043.jpg"},"Saudi Arabia":{"file":"saudi-arabia.png","title":"Jeddah-seaport-saudiarabia.PNG","author":"Original uploader was Ammar shaker at en.Wikipedia","license":"CC BY-SA 3.0","licenseUrl":"http://creativecommons.org/licenses/by-sa/3.0/","source":"https://commons.wikimedia.org/wiki/File:Jeddah-seaport-saudiarabia.PNG"},"Singapore":{"file":"singapore.jpg","title":"Port of Singapore.jpg","author":"Aaaatu","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:Port_of_Singapore.jpg"},"South Africa":{"file":"south-africa.jpg","title":"Durban harbor.jpg","author":"User:PhilippN","license":"CC BY-SA 3.0","licenseUrl":"http://creativecommons.org/licenses/by-sa/3.0/","source":"https://commons.wikimedia.org/wiki/File:Durban_harbor.jpg"},"South Korea":{"file":"south-korea.jpg","title":"Busan-port-from-Busan-tower-2.jpg","author":"Bergmann from jawp","license":"CC BY-SA 3.0","licenseUrl":"http://creativecommons.org/licenses/by-sa/3.0/","source":"https://commons.wikimedia.org/wiki/File:Busan-port-from-Busan-tower-2.jpg"},"Spain":{"file":"spain.jpg","title":"Barcelona, port d'hidrocarburs i el delta del Llobregat al fons - panoramio.jpg","author":"jordi domènech","license":"CC BY-SA 3.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/3.0","source":"https://commons.wikimedia.org/wiki/File:Barcelona,_port_d%27hidrocarburs_i_el_delta_del_Llobregat_al_fons_-_panoramio.jpg"},"Sri Lanka":{"file":"sri-lanka.jpg","title":"An ariel view of the Port of Colombo from the Lotus Tower.jpg","author":"Mohamed Ansaf","license":"CC0","licenseUrl":"http://creativecommons.org/publicdomain/zero/1.0/deed.en","source":"https://commons.wikimedia.org/wiki/File:An_ariel_view_of_the_Port_of_Colombo_from_the_Lotus_Tower.jpg"},"Tanzania":{"file":"tanzania.jpg","title":"The bird's view of the harbour in Dar es Salaam.jpg","author":"Prof.Chen Hualin","license":"CC BY-SA 3.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/3.0","source":"https://commons.wikimedia.org/wiki/File:The_bird%27s_view_of_the_harbour_in_Dar_es_Salaam.jpg"},"Thailand":{"file":"thailand.jpg","title":"Laem Chabang.jpg","author":"Lokomotive74","license":"CC BY 2.5","licenseUrl":"https://creativecommons.org/licenses/by/2.5","source":"https://commons.wikimedia.org/wiki/File:Laem_Chabang.jpg"},"Tunisia":{"file":"tunisia.jpg","title":"Sfax.jpg","author":"The original uploader was Moumou82 at French Wikipedia .","license":"CC BY-SA 3.0","licenseUrl":"http://creativecommons.org/licenses/by-sa/3.0/","source":"https://commons.wikimedia.org/wiki/File:Sfax.jpg"},"Turkey":{"file":"turkey.jpg","title":"Mersin port June 2006.jpg","author":"Niels Johannes","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:Mersin_port_June_2006.jpg"},"United Arab Emirates":{"file":"united-arab-emirates.jpg","title":"Jebel Ali Port 2 Imresolt.jpg","author":"Imre Solt","license":"CC BY-SA 3.0","licenseUrl":"http://creativecommons.org/licenses/by-sa/3.0/","source":"https://commons.wikimedia.org/wiki/File:Jebel_Ali_Port_2_Imresolt.jpg"},"United Kingdom":{"file":"united-kingdom.jpg","title":"Aerial view of the Port of Felixstowe.jpg","author":"John Fielding","license":"CC BY-SA 2.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/2.0","source":"https://commons.wikimedia.org/wiki/File:Aerial_view_of_the_Port_of_Felixstowe.jpg"},"United States":{"file":"united-states.jpg","title":"Port of Los Angeles (2501768235).jpg","author":"Rennett Stowe from USA","license":"CC BY 2.0","licenseUrl":"https://creativecommons.org/licenses/by/2.0","source":"https://commons.wikimedia.org/wiki/File:Port_of_Los_Angeles_(2501768235).jpg"},"Vietnam":{"file":"vietnam.jpg","title":"Sông Cấm Hải Phòng Về Đêm năm 2025.jpg","author":"HP1992","license":"CC BY-SA 4.0","licenseUrl":"https://creativecommons.org/licenses/by-sa/4.0","source":"https://commons.wikimedia.org/wiki/File:S%C3%B4ng_C%E1%BA%A5m_H%E1%BA%A3i_Ph%C3%B2ng_V%E1%BB%81_%C4%90%C3%AAm_n%C4%83m_2025.jpg"}};
 const photoBase=new URL('country-photos/',document.currentScript?.src||new URL('assets/port-directory/directory.js',document.baseURI));
 const photoHeader=root.querySelector('.pd-port-header');
 const photoNote=root.querySelector('.pd-photo-note');
 let photoCountry=null, photoToken=0;
 function link(url,label){const a=el('a',label);a.href=url;a.target='_blank';a.rel='noopener noreferrer';return a;}
 function showPhoto(country){
   if(!photoHeader||!photoNote||photoCountry===country)return;
   photoCountry=country;
   const token=++photoToken,meta=photoIndex[country];
   const fallback=()=>{photoHeader.style.removeProperty('background-image');photoHeader.style.removeProperty('background-size');photoHeader.style.removeProperty('background-position');photoNote.textContent='Illustrative harbour image';};
   fallback();
   if(!meta)return;
   const url=new URL(encodeURIComponent(meta.file),photoBase).href;
   const img=new Image();
   img.onload=()=>{
     if(token!==photoToken)return;
     photoHeader.style.backgroundImage='linear-gradient(90deg,rgba(7,28,46,.98) 0%,rgba(7,28,46,.91) 28%,rgba(7,28,46,.43) 62%,rgba(7,28,46,.12) 100%), url("'+url+'")';
     photoHeader.style.backgroundSize='cover';photoHeader.style.backgroundPosition='center';
     const credit=link(meta.source,meta.author||'Photo source');
     credit.title=meta.title;
     photoNote.replaceChildren(document.createTextNode('Representative image: '+country+' · '),credit,document.createTextNode(' · '));
     if(meta.licenseUrl)photoNote.append(link(meta.licenseUrl,meta.license));else photoNote.append(document.createTextNode(meta.license));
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
 function detail(){
  const p=selected,f=facts(p);
  showPhoto(p?.country||'');
  $('country').textContent=p?p.country+' / '+p.region:'PORT INFORMATION';
  $('name').textContent=p?.port||'No port selected';
  $('location').textContent=mapped(p)?Math.abs(p.lat).toFixed(2)+'° '+(p.lat>=0?'N':'S')+'  ·  '+Math.abs(p.lng).toFixed(2)+'° '+(p.lng>=0?'E':'W')+(p.coordinateStatus==='online-reference'?' · Approx. reference':p.wpiName&&norm(p.wpiName)!==norm(p.port)?' · WPI: '+p.wpiName:''):(p?'Coordinates pending — not shown on globe':'');
  $('authority').textContent=f.authority||'Not confirmed yet';
  const authorityLabel=$('authority').parentElement.querySelector('.pd-label');
  if(authorityLabel)authorityLabel.textContent=f.authorityRole||'PORT AUTHORITY / OPERATOR';
  $('kind').textContent=f.kind||(f.authority?'Port information':'Profile pending');
  $('description').textContent=f.description||(f.authority?'':p?'Authority or operator information has not yet been confirmed.':'Choose a matching port or enquire about another location.');
  $('description').hidden=!!f.authority&&!f.description;
  const kinds=f.cargo||[]; $('tags').replaceChildren(...(kinds.length?kinds.map(cargoTile):[el('p','Cargo profile pending verification.','pd-no-cargo')]));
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
