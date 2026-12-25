<?php // Original schematic, with a highlight and a leader for each interactive area. ?>
<svg viewBox="0 0 1000 440" role="img" aria-label="Bulk carrier in profile, with the bridge and engine aft, three deck cranes and a cutaway of the cargo holds.">
<defs>
 <linearGradient id="pi-steel" x2="0" y2="1"><stop stop-color="#477a96"/><stop offset="1" stop-color="#16354c"/></linearGradient>
 <linearGradient id="pi-deck-gradient" x2="0" y2="1"><stop stop-color="#f9fdff"/><stop offset="1" stop-color="#94b8c9"/></linearGradient>
 <pattern id="pi-rail" width="12" height="9" patternUnits="userSpaceOnUse"><path d="M0 0V9M0 2H12M0 5H12" fill="none" stroke="#aac7d7" stroke-width="1"/></pattern>
 <pattern id="pi-rib" width="8" height="10" patternUnits="userSpaceOnUse"><path d="M2 0V10" stroke="#afdeee" opacity=".3" stroke-width="1"/></pattern>
 <pattern id="pi-window" width="15" height="13" patternUnits="userSpaceOnUse"><rect x="2" y="3" width="7" height="6" rx="1" fill="#12364b"/></pattern>
 <g id="pi-crane" stroke-linejoin="round">
  <path d="M-10 229V179H10V229" fill="#90b9ca" stroke="#cce0ec"/>
  <path d="M-13 206H13M-11 217H9M-7 201V228" stroke="#244858"/>
  <path d="M-14 187L-18 165L0 135L12 181ZM0 135L112 151M0 140L112 157" stroke="#b3d6e7" stroke-width="1.4" fill="none"/>
  <path d="M-10 182L-4 140H3L6 181L112 151L115 157L9 192H-14Z" fill="#ecb85f" stroke="#ffe2ad" stroke-width="1.5"/>
  <path d="M-15 183H12V194H-15Z" fill="#97622b"/>
  <path d="M111 155V201M114 156V201" stroke="#c2d7df"/>
  <path d="M108 199H117L114 206H111Z" fill="#ffd779"/>
  <rect x="-21" y="165" width="21" height="19" fill="#d99a45"/><rect x="1" y="166" width="12" height="14" fill="#132f42" stroke="#f5cc74" stroke-width="3"/>
  <path d="M12 188L110 156" stroke="#aa7940" stroke-width="2"/>
 </g>
 <g id="pi-bay">
  <path d="M0 244H131L127 301L108 322H22L3 301Z" fill="#09273f" stroke="#76a1b8" stroke-width="2"/>
  <path d="M5 249H126L122 298L106 318H24L8 298Z" fill="url(#pi-rib)"/>
  <path d="M7 295L26 315H104L123 295" fill="none" stroke="#96bece"/>
 </g>
</defs>
<!-- Waterline and reflection -->
<path d="M10 305H990" stroke="#65def6" stroke-width="1.3" stroke-dasharray="8 6" opacity=".65"/>
<path d="M92 346H925M146 352H778M815 352H870M336 358H650" stroke="#67d8f5" opacity=".25"/>
<!-- Propeller, rudder and plating -->
<path d="M99 288L118 292V337H98ZM116 318H191" stroke="#6894a8" stroke-width="6" fill="#1b394c"/>
<path d="M134 318Q109 283 140 301L134 318Q161 356 128 335Z" fill="#eabc75"/>
<path d="M32 226H857L884 207H971L948 254Q923 297 941 309Q954 330 922 336H179L149 301L82 290L45 266Z" fill="url(#pi-steel)" stroke="#a7d4e7" stroke-width="2"/>
<path d="M151 304H937Q932 309 943 318Q950 332 922 335H179Z" fill="#cc5738"/>
<path d="M47 264H939M86 287H926M158 308H935M181 327H935M78 236H861L891 216H966" stroke="#d0ecfa" fill="none" opacity=".32"/>
<path d="M35 225H858L884 206H972" stroke="#e7f7ff" fill="none" stroke-width="4"/>
<path d="M40 215H855V224H40ZM885 197H968V205H885Z" fill="url(#pi-rail)"/>
<g fill="#092338" stroke="#89adbf">
<?php for($x=58;$x<274;$x+=21): ?><rect x="<?= $x ?>" y="236" width="13" height="6" rx="2"/><?php endfor; ?>
<ellipse cx="928" cy="234" rx="10" ry="6"/><circle cx="888" cy="239" r="5"/>
</g>
<path d="M928 240V254M920 247Q928 263 936 247M924 244H932" stroke="#061e2e" stroke-width="4" fill="none"/>
<text x="871" y="271" fill="#dfebef" font-size="14" font-weight="bold" letter-spacing="2">YMR</text>
<path d="M907 206V151M895 168H920M909 164L948 203M904 168L878 207M37 217V174M36 183L59 214" fill="none" stroke="#d7ecfa" stroke-width="2"/>
<path d="M893 203H938V192H917V184H907V194H893Z" fill="#97b8ca"/>
<!-- Hatch coamings and a section through the holds -->
<?php foreach([278,417,556,695] as $x): ?>
 <use href="#pi-bay" x="<?= $x ?>"/>
 <path transform="translate(<?= $x ?> 0)" d="M0 224V214H130V224Z" fill="#94adbe" stroke="#b9d8e9"/>
 <path transform="translate(<?= $x ?> 0)" d="M5 216H126M10 221H119" stroke="#284a5d" stroke-width="2"/>
<?php endforeach; ?>
<?php foreach([413,552,691] as $x): ?><use href="#pi-crane" x="<?= $x ?>"/><?php endforeach; ?>
<!-- Accommodation, exhaust, bridge and aerials -->
<path d="M85 215L93 133H124V215Z" fill="#385e72" stroke="#94b0be"/>
<path d="M91 149H124V166H90Z" fill="#e26b3f"/><path d="M93 134H124V143H92Z" fill="#0c1e29"/>
<path d="M100 133V121M111 133V120M118 133V125" stroke="#b5cfdb" stroke-width="5"/>
<path d="M110 224V198H128V151H146V130H215V170H228V224Z" fill="url(#pi-deck-gradient)"/>
<?php foreach([144,162,180,198] as $y): ?>
 <rect x="140" y="<?= $y ?>" width="72" height="10" fill="url(#pi-window)"/>
 <path transform="translate(0 <?= $y ?>)" d="M121 10H225M128 12L115 27" stroke="#e1eff6" stroke-width="2"/>
<?php endforeach; ?>
<path d="M133 117H229L224 139H134Z" fill="#dbebf0"/>
<path d="M141 120H224L221 131H141Z" fill="#0a354b"/>
<path d="M126 116H236M132 138H235M170 116V74M155 88H188M148 100H196M170 88L144 115M170 88L201 115M201 113V93M215 114V104" stroke="#deebf2" stroke-width="2.5" fill="none"/>
<?php for($x=148;$x<=218;$x+=11): ?><path d="M<?= $x ?> 119v13" stroke="#d2edf9" stroke-width="2"/><?php endfor; ?>
<circle cx="201" cy="95" r="6" fill="#daeaf2"/><path d="M206 102H225" stroke="#dce9f1" stroke-width="3"/>
<!-- Enclosed lifeboat and davits -->
<path d="M58 221V185L79 174M102 220V184L91 174" stroke="#e7f4fb" stroke-width="4" fill="none"/>
<path d="M50 190L62 180H91L107 190L97 199H58Z" fill="#ff733a" stroke="#ffb058" stroke-width="2"/>
<path d="M48 191H107M67 185H83" stroke="#492f2b" stroke-width="2"/>
<!-- Engine and shaft cutaway -->
<path d="M146 252H254V322H181L145 293Z" fill="#09263c" stroke="#a6c9d8"/>
<path d="M156 293H243V309H166ZM165 265H231V295H165Z" fill="#516f82" stroke="#b9dfec" stroke-width="2"/>
<?php for($x=168;$x<=226;$x+=11): ?><rect x="<?= $x ?>" y="260" width="6" height="27" fill="#9dbccc"/><?php endfor; ?>
<path d="M158 288V265H171M231 272H241V302M181 299H233" fill="none" stroke="#edbd6a" stroke-width="3"/>
<!-- Selected areas and touchscreen leaders -->
<g class="pi-regions">
<path data-part="safety" d="M45 174H110V205H45Z"/>
<path data-part="bridge" d="M126 110H236V143H126Z"/>
<path data-part="engine" d="M146 252H254V322H181L145 293Z"/>
<path data-part="deck" d="M666 162L690 129L707 158L799 142L815 158L708 197V223H673Z"/>
<path data-part="holds" d="M278 244H826V301L806 322H298L278 301Z"/>
<path data-part="hull" d="M834 226H858L884 207H971L948 254Q923 297 941 309Q954 330 922 336H834Z"/>
</g>
<?php foreach(['safety'=>[70,190,62],'bridge'=>[220,126,62],'deck'=>[700,174,62],'engine'=>[190,282,378],'holds'=>[520,280,378],'hull'=>[850,275,378]] as $id=>[$x,$y,$end]): ?>
<g class="pi-leader" data-part="<?= $id ?>">
<path d="M<?= $x ?> <?= $y ?>L<?= $id==="bridge"?270:$x ?> <?= $end ?>"/>
<circle cx="<?= $x ?>" cy="<?= $y ?>" r="12"/><circle cx="<?= $x ?>" cy="<?= $y ?>" r="5"/>
</g>
<?php endforeach; ?>
</svg>
