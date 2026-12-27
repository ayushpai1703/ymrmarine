<?php
require_once __DIR__.'/includes/ymr-site.php';
$yaTeam = [];
try {
    $yaTeam = getDB()->query('SELECT name, role, bio, photo, avatar_initials FROM team WHERE is_active=1 ORDER BY sort_order,id')->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    error_log('Team unavailable: '.$ex->getCode());
}
$yaPhotoPath = static function (?string $photo): string {
    $path = ltrim(trim((string)$photo),'/');
    if (preg_match('~\Aassets/(?:images|uploads)/(?:[a-zA-Z0-9_ -]+/)*[a-zA-Z0-9_. -]+\.(?:png|jpe?g|webp|gif|avif)\z~i',$path) && is_file(__DIR__.'/'.$path)) return $path;
    if (str_starts_with($path,'https://') && filter_var($path,FILTER_VALIDATE_URL)) return $path;
    return '';
};
$baseUrl = './';
$pageTitle = 'About YMR | YMR Marine Solutions LLP';
$services = [
 ['Bunker Survey','bunkersurvey.jpg','Marine fuel quantities','bunker-survey'],
 ['Pre-Purchase Inspection','prepurchase.jpg','Vessel condition','pre-purchase-inspection'],
 ['Cargo Survey','cargosurvey.jpg','Cargo quantity and condition','cargo-survey']
];
require __DIR__.'/includes/header.php';
require __DIR__.'/includes/navigation.php';
?>
<style>
@font-face{font-family:YDisplay;src:url(assets/fonts/ymr/anton.ttf) format("truetype");font-display:swap}
@font-face{font-family:YBody;src:url(assets/fonts/ymr/space.ttf) format("truetype");font-weight:300 700;font-display:swap}
#discover{--ink:#061f34;--cyan:#56e0ff;--sea:#00678e;--pad:max(5.5vw,(100% - 1550px)/2);--display:YDisplay,Impact,sans-serif;background:#f7f9f7;color:var(--ink);font:500 clamp(16px,1.27vw,21px)/1.5 YBody,Arial,sans-serif;overflow:clip}
#discover *{box-sizing:border-box}
#discover :is(h1,h2,h3,p,figure,blockquote){margin:0}
#discover :is(h1,h2,.year){font:400 clamp(56px,7vw,124px)/1 var(--display);letter-spacing:-.025em;text-transform:uppercase}
#discover h3{line-height:1.15;letter-spacing:-.045em}
#discover a{color:inherit;text-decoration:none}
#discover button{color:inherit;font:inherit;cursor:pointer;background:none;border:0;padding:0}
#discover :focus-visible{outline:3px solid #ff9b53;outline-offset:4px}
#discover .inset{padding-inline:var(--pad)}
#discover .space{padding-block:clamp(56px,6vw,112px)}
#discover .light{color:white;background:var(--ink)}
#discover .kicker{display:flex;align-items:center;gap:13px;text-transform:uppercase;font:700 13px/1.3 YBody,sans-serif;letter-spacing:.15em;margin-bottom:26px}
#discover .kicker:before{content:"";width:31px;height:13px;transform:skew(-24deg);background:repeating-linear-gradient(90deg,currentColor 0 6px,transparent 6px 10px)}
#discover .light .kicker{color:var(--cyan)}
#discover .opening{position:relative;isolation:isolate;overflow:hidden;background:#051e2c;min-height:clamp(670px,82svh,1020px);display:flex;align-items:center;padding-block:clamp(70px,6vw,118px)}
#discover .sea{position:absolute;inset:0 0 0 40%;z-index:-2;container-type:size}
#discover .sea img{position:absolute;left:50%;top:50%;width:100cqh;max-width:none;height:100cqw;transform:translate(-50%,-50%) rotate(90deg);object-fit:cover;object-position:16% center;animation:ya-ship 1.65s cubic-bezier(.23,.69,.2,1) both}
@keyframes ya-ship{from{transform:translate(-50%,-44%) rotate(90deg) scale(1.15)}}
#discover .opening:before{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(90deg,#051e2c 12%,#051e2c 40%,#051e2cd1 46%,transparent 66%),linear-gradient(0deg,#001c2c66,transparent 34%)}
#discover .intro{position:relative;z-index:2}
#discover h1{font-size:clamp(95px,12.45vw,220px);line-height:1;letter-spacing:-.018em}
#discover h1 span{display:block;color:var(--cyan)}
#discover .intro p:not(.kicker){max-width: min(39vw,510px);margin:24px 0 30px;font-size:clamp(17px,1.35vw,23px);color:#e2f2fa}
#discover .down{display:inline-flex;align-items:center;gap:16px;font-size:16px}
#discover .circle{display:inline-grid;place-items:center;width:54px;aspect-ratio:1;border-radius:50%;border:1px solid currentColor;font:26px Arial;transition:.25s}
#discover .down:hover .circle,#discover button.circle:hover{background:var(--cyan);color:var(--ink);border-color:var(--cyan)}
#discover .compass{position:absolute;top:50%;left:50%;width:min(82cqw,74cqh);aspect-ratio:1;transform:translate(-50%,-50%);border:1px solid #ffffff66;border-radius:50%;color:white;font:600 13px YBody}
#discover .compass:before,#discover .compass:after{content:"";position:absolute;border-radius:50%;inset:1.2%;background:repeating-conic-gradient(#fff9 0 .24deg,transparent .24deg 3deg);mask:radial-gradient(closest-side,transparent 97%,#000 97%);animation:ya-spin 110s linear infinite}
#discover .compass:after{inset:10%;background:none;mask:none;border:1px dashed #ffffff60;animation-direction:reverse}
@keyframes ya-spin{to{transform:rotate(360deg)}}
#discover .compass span{position:absolute;transform:translate(-50%,-50%)}
#discover .compass span:nth-child(1){top:-5%;left:50%}
#discover .compass span:nth-child(2){top:50%;left:105%}
#discover .compass span:nth-child(3){top:105%;left:50%}
#discover .compass span:nth-child(4){top:50%;left:-5%}
#discover .bar{display:flex;justify-content:space-between;gap:30px;background:var(--cyan);overflow:auto;scrollbar-width:thin}
#discover .bar a{padding:21px 0;font-weight:700;letter-spacing:-.02em;font-size:clamp(15px,1.22vw,20px);white-space:nowrap}
#discover .bar a:hover{text-decoration:underline;text-underline-offset:6px}
#discover .pair{display:grid;grid-template-columns:1fr 1fr;gap:7%;align-items:center}
#discover .story h2{font-size:clamp(50px,5.9vw,108px)}
#discover .body{margin-top:24px;max-width:49ch;color:#364e5c}
#discover .year{font-size:min(23.7vw,410px);line-height:1.12;letter-spacing:-.04em;background:linear-gradient(#00335b30,#00335b30),url(assets/images/about/harbour.jpg) center 57%/cover;color:transparent;background-clip:text;padding-right:.03em}
#discover .yearnote{font-weight:700;line-height:1.35;margin-top:8px;max-width:none}
#discover .team{background:#e3eef2}
#discover .row{display:flex;align-items:end;justify-content:space-between;gap:20px}
#discover .controls{display:flex;gap:12px;margin-bottom:4px}
#discover .controls button:disabled{opacity:.3;cursor:default}
#discover .deck{--gap:clamp(15px,1.6vw,28px);display:flex;gap:var(--gap);padding:40px var(--pad) 18px;scroll-padding-inline:var(--pad);overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:thin;scrollbar-color:#81a8bb transparent}
#discover .ya-person{position:relative;flex:none;width:calc((100% - 3 * var(--gap))/3.7);scroll-snap-align:start;isolation:isolate;overflow:hidden;background:var(--ink);color:white;aspect-ratio:.76}
#discover .ya-face{display:grid;place-items:center;width:100%;height:100%;object-fit:cover;object-position:center 20%;font:88px var(--display);color:var(--cyan);background:#003a56;transition:transform .6s ease}
#discover .ya-person>div{position:absolute;inset:auto 0 0;min-height:48%;padding:25% 7% 8%;background:linear-gradient(transparent,#031928ba 48%,#031928f5);display:flex;flex-direction:column;justify-content:end}
#discover .ya-person h3{font-size:clamp(22px,2vw,36px);margin-bottom:6px}
#discover .ya-person b{font:500 clamp(13px,1.02vw,17px)/1.3 YBody;color:#a7eefc}
#discover .ya-person p{font-size:clamp(15px,1.1vw,19px);margin-top:20px;line-height:1.45}
#discover .ya-person button{position:absolute;inset:0;width:100%;height:100%;outline-offset:-4px}
#discover .ya-person button:after{content:"+";position:absolute;right:16px;top:16px;background:var(--cyan);color:var(--ink);border-radius:50%;width:38px;font:26px/38px Arial;transition:.35s}
#discover .ya-person:not(.is-open):hover img{transform:scale(1.045)}
#discover .ya-person.is-open button:after{transform:rotate(45deg)}
#discover .ya-person.is-open>div{height:100%;background:#041e34ee;padding-top:60px;animation:ya-rise .32s ease}
#discover .ya-person.is-open{overflow-y:auto}
#discover .ya-person.is-open .ya-face{transform:none;transition:none}
#discover .ya-person.is-open>div{min-height:100%;height:auto;top:0;bottom:auto}
#discover .why{position:relative;isolation:isolate;background:#051c31}
#discover .why img{width:58%;height:100%;position:absolute;right:0;top:0;object-fit:cover;z-index:-2;transition:opacity .48s}
#discover .why:before{position:absolute;inset:0;content:"";background:linear-gradient(90deg,#051c31 42%,#051c3190 61%,transparent 90%);z-index:-1}
#discover .why h2{font-size:clamp(50px,5vw,90px);max-width:15ch;margin-bottom:36px}
#discover .cases{max-width:47%}
#discover details{border-top:1px solid #ffffff4d}
#discover summary{font-size:clamp(19px,1.75vw,32px);cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:25px;padding-block:20px;font-weight:700;letter-spacing:-.035em;line-height:1.2}
#discover summary::-webkit-details-marker{display:none}
#discover summary:after{content:'+';font:30px Arial;color:var(--cyan)}
#discover details[open] summary:after{content:'−'}
#discover details[open] summary{color:var(--cyan)}
#discover details p{color:#e0e9f3;max-width:49ch;font-size:clamp(16px,1.16vw,19px)}
#discover details[open] p{animation:ya-rise .4s ease}
#discover .jump{display:inline-flex;align-items:center;gap:26px;border-bottom:1px solid;padding-bottom:6px;margin:22px 0 28px;font-weight:700;font-size:16px}
#discover .jump span{transition:transform .25s;font-size:22px}
#discover .jump:hover span{transform:translateX(6px)}
#discover .quality h2{font-size:clamp(52px,5.7vw,106px)}
#discover .frame{position:relative;isolation:isolate;aspect-ratio:1.08}
#discover .frame:before{content:'';position:absolute;inset:6% -3% -3% 8%;background:var(--cyan);z-index:-1}
#discover .frame img{height:100%;width:100%;object-fit:cover;object-position:50% center;clip-path:polygon(0 0,100% 0,100% 80%,80% 100%,0 100%)}
#discover .frame:after{content:'';position:absolute;right:0;bottom:0;width:16%;aspect-ratio:1;background:repeating-linear-gradient(135deg,transparent 0 9%,#06263e 9% 12%);clip-path:polygon(100% 0,100% 100%,0 100%)}
#discover .quality strong{display:block;margin-top:22px;font-size:1.12em}
#discover .quality p:not(.kicker){color:#38505d;max-width:48ch}
#discover .lab{background:#0053cd;color:white}
#discover .lab h2{font-size:clamp(54px,6vw,112px)}
#discover .lab p.body{color:white;max-width:42ch}
#discover .lab .jump{margin-bottom:0}
#discover .instrument{padding-left:9%;border-left:1px solid #ffffff69}
#discover .instrument label{display:flex;gap:12px;align-items:baseline;justify-content:space-between}
#discover .reading{font:400 clamp(64px,8vw,148px)/1.18 var(--display);display:block;color:#a5f3ff;letter-spacing:-.02em}
#discover .instrument input{display:block;appearance:none;cursor:ew-resize;width:100%;height:56px;background:linear-gradient(90deg,#ffffff33,#ffffff33) top/100% 2px no-repeat,repeating-linear-gradient(90deg,#fff 0 2px,transparent 2px 10%) top/100% 32px no-repeat,repeating-linear-gradient(90deg,#fff9 0 1px,transparent 1px 2%) top/100% 15px no-repeat;margin:24px 0 14px}
#discover input::-webkit-slider-thumb{appearance:none;background:var(--cyan);width:18px;height:50px;border:2px solid var(--ink)}
#discover input::-moz-range-thumb{background:var(--cyan);width:16px;height:48px;border:2px solid var(--ink)}
#discover .instrument small{display:block;font-size:14px;max-width:52ch;margin-top:15px}
@keyframes ya-rise{from{opacity:0;transform:translateY(14px)}}
#discover .rise{animation:ya-rise .65s ease backwards}
@media(max-width:1100px){
#discover .ya-person{width:calc((100% - 2 * var(--gap))/2.65)}
#discover .cases{max-width:56%}
#discover .why:before{background:linear-gradient(90deg,#051c31 42%,#051c31da 58%,transparent)}
#discover .ya-person p{font-size:15px;margin-top:12px}
#discover .quality .frame{aspect-ratio:.8}
#discover .lab .reading{font-size:8vw}
}
@media(max-width:760px){
#discover{--pad:6vw}
#discover .opening{min-height:0;padding-block:70px 40px}
#discover .opening:before{background:linear-gradient(90deg,#051e2c 12%,#051e2cbb 39%,transparent 74%),linear-gradient(0deg,#051e2c 18%,#051e2cf2 36%,transparent 59%)}
#discover .sea{inset:0 -11% 14% 39%}
#discover .sea img{width:103cqh;height:100cqw}
#discover .compass{width:81cqw;top:48%;font-size:10px}
#discover h1{font-size:13.8vw}
#discover .intro .kicker{font-size:10px;letter-spacing:.09em;max-width:52vw}
#discover .intro p:not(.kicker){max-width:34ch;font-size:16px;margin:clamp(84px,23vw,134px) 0 20px}
#discover .down .circle{width:45px}
#discover .bar{gap:24px}
#discover .bar a{font-size:14px;padding-block:16px}
#discover .pair{grid-template-columns:100%;gap:32px}
#discover .year{font-size:47vw}
#discover .yearnote{margin-top:0}
#discover .row{align-items:center}
#discover .controls{gap:7px}
#discover .controls button{width:42px;font-size:22px}
#discover .deck{padding-top:24px}
#discover .ya-person{width:min(85%,310px);min-height:350px}
#discover .ya-person .ya-face{position:absolute;inset:0}
#discover .team h2{font-size:clamp(43px,10vw,62px)}
#discover .why{padding-top:53vw}
#discover .why img{width:100%;height:60vw}
#discover .why:before{background:linear-gradient(0deg,#051c31 0%,#051c31 8%,transparent 68%) top/100% 61vw no-repeat}
#discover .cases{max-width:none}
#discover .quality .frame{aspect-ratio:1.35;order:2;width:97%}
#discover .instrument{border:0;padding:26px 0 0;border-top:1px solid #ffffff57}
#discover .lab .reading{font-size:clamp(56px,17vw,100px)}
}
@media(max-width:390px){#discover .controls{flex-direction:column}#discover .ya-person{min-height:365px}}
#discover .controls[hidden],#discover .ya-no-bio button:after{display:none}
#discover .ya-person>div{overflow-wrap:anywhere}

#discover .deck{scrollbar-width:none}
#discover .deck::-webkit-scrollbar,#discover .ya-person::-webkit-scrollbar{display:none}
#discover .spotlight{
    --card:clamp(276px,22vw,476px);
    display:grid;grid-template-columns:var(--card);justify-content:center;
    gap:0;padding:clamp(28px,3.2vw,58px) 0 6px;
    overflow:clip;touch-action:pan-y pinch-zoom;user-select:none;
}
#discover .spotlight .ya-person{
    grid-area:1 / 1;width:100%;min-height:365px;aspect-ratio:.76;
    transform:translateX(var(--x)) scale(var(--s));opacity:var(--fade);
    transition:transform .86s cubic-bezier(.22,.68,.19,1),opacity .55s ease;
    scrollbar-width:none;scroll-snap-align:none;
}
#discover .spotlight .ya-person[data-away]{pointer-events:none}
#discover .spotlight .ya-person[data-far]{transition:none}
#discover .spotlight .ya-person:not(.is-current) button:after{opacity:0}
#discover .spotlight .ya-person:not(.is-current):hover button:after{opacity:1}
#discover .spotlight .ya-person:not(.is-current):hover{opacity:1}
#discover .spotlight .ya-person:not(.is-current) img{transform:none}
#discover .spotlight .ya-person.is-open>div{animation:none}
#discover .spotlight .ya-person.is-open p{animation:ya-rise .35s ease}
#discover .spotlight .ya-person h3{font-size:clamp(22px,1.84vw,38px)}
#discover .spotlight .ya-person b{font-size:clamp(15px,1vw,19px)}
#discover .spotlight .ya-person img{-webkit-user-drag:none}
#discover .controls .play-toggle{position:relative}
#discover .play-toggle:before{content:'';width:6px;height:16px;border-inline:3px solid;box-sizing:content-box}
#discover .play-toggle[data-paused]:before{width:0;height:0;border:8px solid transparent;border-left:13px solid currentColor;margin-left:10px}
@media(max-width:1200px){
 #discover .spotlight{--card:min(34vw,370px)}
}
@media(max-width:760px){
 #discover .spotlight{--card:min(73vw,345px)}
 #discover .team .row{flex-wrap:wrap;gap:14px}
 #discover .team .controls{flex-direction:row;gap:8px;margin:0}
 #discover .team .controls button{width:44px}
 #discover .spotlight .ya-person{min-height:370px}
 #discover .spotlight .ya-person p{font-size:15px;line-height:1.4}
}
@media(max-width:370px){
 #discover .spotlight{--card:78vw}
}
@media print{
 #discover .spotlight{grid-template-columns:1fr 1fr}
 #discover .spotlight .ya-person{grid-area:auto;transform:none;opacity:1}
}

@media(prefers-reduced-motion:reduce){#discover *,#discover *:after,#discover *:before{animation:none!important;transition:none!important;scroll-behavior:auto!important}}
@media print{#discover .deck{display:grid;grid-template-columns:1fr 1fr}#discover .ya-person{width:auto}#discover .controls{display:none}}

#discover .lab h2{font-size:clamp(44px,5.2vw,94px);margin-bottom:24px}
#discover .lab h2 span{color:#a5f3ff}
#discover .lab .reading{font-size:clamp(60px,7vw,128px)}
#discover .lab .comparison{margin:24px 0 30px;font-size:15px}
#discover .lab .rail{position:relative;height:36px;margin:8px 0;background:#002d78}
#discover .lab .rail i{display:block;height:100%;background:#84efff;width:93.3333%}
#discover .lab .rail b{position:absolute;inset:0 auto 0 93.3333%;width:1px;background:white}
#discover .lab .rail:after{content:"";position:absolute;inset:0;background:repeating-linear-gradient(90deg,transparent 0 calc(100% / 105 - 1px),#0045a3 0 calc(100% / 105))}
#discover .lab .rail b{z-index:1;top:-5px;bottom:-5px;width:2px}
#discover .lab .comparison p{display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap}
#discover .lab .comparison p span{color:#a5f3ff}
#discover .lab .scale{display:flex;justify-content:space-between;font-size:13px;margin:-10px 0 22px}
#discover .lab .choices{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 22px}
#discover .lab .choices button{font-size:14px;font-weight:700;border:1px solid #ffffff80;padding:10px 14px;transition:background .2s}
#discover .lab .choices button:hover{background:#ffffff26}
#discover .lab .choices button[aria-pressed=true]{background:#a5f3ff;color:#06263e}
#discover .lab .instrument{min-width:0}
@media(max-width:760px){#discover .lab h2{font-size:clamp(36px,9vw,64px)}#discover .lab .reading{font-size:17vw}#discover .lab .choices button{padding:10px 8px}}
</style>
<noscript><style>#discover .ya-person{aspect-ratio:auto;overflow:visible}#discover .ya-person>div,#discover .ya-person .ya-face{position:static;padding:16px;height:auto}#discover .ya-person .ya-face{aspect-ratio:1}#discover .controls,#discover .instrument input{display:none}</style></noscript>
<main id="main-content"><div id="discover">
<section id="who-we-are" class="opening light inset">
<div class="sea" aria-hidden="true">
<img src="assets/images/about/wake.jpg" alt="" fetchpriority="high">
<div class="compass"><span>N</span><span>E</span><span>S</span><span>W</span></div></div>
<div class="intro rise"><p class="kicker">YMR Marine Solutions LLP</p>
<h1>Discover<br><span>YMR.</span></h1>
<p>Independent marine surveyors based in Mumbai. We help owners, charterers and cargo teams verify fuel quantities, assess vessels and document cargo condition.</p>
<a href="#our-journey" class="down"><span class="circle" aria-hidden="true">↓</span>Our journey</a></div>
</section>
<nav class="bar inset" aria-label="Discover YMR">
<a href="#who-we-are">Who We Are</a>
<a href="#our-journey">Our Journey</a>
<?php if ($yaTeam): ?><a href="#leadership-team">Leadership &amp; Team</a><?php endif; ?>
<a href="#why-ymr">Why YMR</a>
<a href="#quality-integrity">Quality &amp; Integrity</a>
<a href="#technology-innovation">Technology &amp; Innovation</a>
</nav>
<section id="our-journey" class="story pair inset space">
<div><p class="kicker">Our journey</p>
<h2>From sea<br>to shore.</h2>
<p class="body">Our roots are in the everyday decisions made aboard ships. How much fuel is in the tanks? How has the cargo been stowed? What might affect vessel performance?</p>
<p class="body">Today our Mumbai office coordinates with colleagues across India, Europe and the Middle East, connecting the people on board with the people making decisions ashore.</p></div>
<div><p class="yearnote">Our marine surveying experience dates back to</p><div class="year">2006</div></div>
</section>
<?php if ($yaTeam): ?>
<section id="leadership-team" class="team space">
<div class="inset row"><div><p class="kicker">Leadership &amp; Team</p><h2>Meet the crew.</h2></div>
<div class="controls"<?= count($yaTeam) < 2 ? ' hidden' : '' ?>><button type="button" class="circle" aria-label="Previous team members" aria-controls="crew">←</button><button type="button" class="circle" aria-label="Next team members" aria-controls="crew">→</button></div></div>
<div class="deck" id="crew" role="region" aria-label="YMR team profiles">
<?php foreach ($yaTeam as $yaMember):
    $yaPhoto = $yaPhotoPath($yaMember['photo'] ?? null);
    $yaName = trim((string)$yaMember['name']);
    $yaInitials = trim((string)$yaMember['avatar_initials']) ?: mb_substr($yaName,0,1);
?>
<article class="ya-person">
<?php if ($yaPhoto !== ''): ?><img class="ya-face" loading="lazy" src="<?= e($yaPhoto) ?>" alt="">
<?php else: ?><span class="ya-face" aria-hidden="true"><?= e(mb_substr($yaInitials,0,3)) ?></span><?php endif; ?>
<div><h3><?= e($yaName) ?></h3><b><?= e($yaMember['role']) ?></b><p><?= nl2br(e($yaMember['bio'])) ?></p></div>
</article>
<?php endforeach; ?>
</div></section>
<?php else: ?><div id="leadership-team"></div><?php endif; ?>
<section class="why light inset space" id="why-ymr">
<img loading="lazy" src="assets/images/about/vessel.jpg" alt="">
<img loading="lazy" src="assets/images/about/machinery.jpg" style="opacity:0" alt="">
<img loading="lazy" src="assets/images/about/containers.jpg" style="opacity:0" alt="">
<p class="kicker">Why YMR</p>
<h2>What’s at stake?</h2>
<div class="cases">
<details name="survey-case" open><summary>Did we get the fuel we ordered?</summary>
<p>We compare the delivery paperwork with the quantities measured on board. If the figures differ, you can see which readings and adjustments need a closer look.</p>
<a class="jump" href="service.php?service=bunker-survey">Bunker Survey <span aria-hidden="true">↗</span></a></details>
<details name="survey-case"><summary>What could this vessel cost us in repairs?</summary>
<p>We inspect accessible areas and review maintenance records. The findings help you identify where to seek a repair estimate before committing to a purchase.</p>
<a class="jump" href="service.php?service=pre-purchase-inspection">Pre-Purchase Inspection <span aria-hidden="true">↗</span></a></details>
<details name="survey-case"><summary>When did the damage first appear?</summary>
<p>Photographs and survey notes document the condition of goods at each stage we attend. Comparing those records can help narrow down when the cargo changed.</p>
<a class="jump" href="service.php?service=cargo-survey">Cargo Survey <span aria-hidden="true">↗</span></a></details>
</div></section>
<section id="quality-integrity" class="quality pair inset space">
<div class="frame"><img loading="lazy" alt="Two workers reviewing paperwork beside cargo containers" src="assets/images/about/inspection.jpg"></div>
<div><p class="kicker">Quality &amp; Integrity</p>
<h2>What can we<br>prove?</h2>
<p class="body">Imagine opening a cargo hold and finding a wet patch on the floor. What can a surveyor actually conclude?</p>
<strong>What we can record</strong>
<p>Where the moisture appeared, how far it spread and when the surveyor observed it.</p>
<strong>What still needs checking</strong>
<p>The source of the water. We compare photographs, inspection notes and available records, and flag any areas we couldn’t access.</p></div>
</section>
<section id="technology-innovation" class="lab pair inset space">
<div><p class="kicker">Technology &amp; Innovation</p>
<h2>Would you spot<br><span id="gap">a 2% gap?</span></h2>
<p class="body">You ordered 1,000 tonnes of fuel. The delivery note says you received it all. What do the tank readings show?</p>
<div class="comparison">
<p><span id="received">980 MT measured</span><b>1,000 MT ordered</b></p>
<div class="rail" aria-hidden="true"><i id="level"></i><b></b></div>
</div>
<p class="body">YMR surveyors compare onboard measurements with delivery records so your team knows what to question before signing off.</p>
<a class="jump" href="service.php?service=bunker-survey#service-overview">Explore bunker surveys <span aria-hidden="true">↗</span></a></div>
<div class="instrument">
<label for="delivery">Measured delivery <b id="tonnes">980 MT</b></label>
<input type="range" min="950" max="1050" value="980" id="delivery" aria-valuetext="980 metric tonnes">
<div class="scale" aria-hidden="true"><span>950 MT</span><span>1,000 MT</span><span>1,050 MT</span></div>
<div class="choices" role="group" aria-label="Try a delivery scenario">
<button type="button" data-mt="990">1% short</button>
<button type="button" data-mt="980" aria-pressed="true">2% short</button>
<button type="button" data-mt="1000">Exact match</button></div>
<div aria-live="polite" aria-atomic="true"><p id="difference">2% below the ordered quantity</p>
<output class="reading" for="delivery" aria-label="Quantity difference in metric tonnes">20 MT</output></div>
<small>Move the slider to compare deliveries. MT stands for metric tonnes.</small></div>
</section></div></main>
<script>
(() => {
 const page=document.getElementById('discover');
 const motion=matchMedia('(prefers-reduced-motion: reduce)');
 const deck=page.querySelector('.deck');
 if(deck && deck.children.length){
 const people=[...deck.children];
 const [prev,next]=page.querySelectorAll('.controls button');
 const pause=document.createElement('button');
 pause.type='button';
 pause.className='circle play-toggle';
 pause.setAttribute('aria-controls',deck.id);
 prev.after(pause);
 const interval=4000; // milliseconds between slides
 let index=0,paused=motion.matches,timer,open=false,visible=true;
 let touch=null,blockClick=false;
 const buttons=people.map((person,i)=>{
   const bio=person.querySelector('p');
   bio.id='crew-bio-'+i;
   bio.hidden=true;
   const btn=document.createElement('button');
   btn.type='button';
   btn.setAttribute('aria-controls',bio.id);
   btn.setAttribute('aria-label','Profile of '+person.querySelector('h3').textContent);
   if (!bio.textContent.trim()) {
     person.classList.add('ya-no-bio');
     btn.setAttribute('aria-label','Select '+person.querySelector('h3').textContent);
   }
   person.append(btn);
   btn.addEventListener('click',event=>{
     if(blockClick && event.detail) return;
     if(i!==index) show(i);
     else if(!bio.textContent.trim()) return;
     else {open=!open;render();schedule()}
   });
   return btn;
 });
 function render(){
   people.forEach((person,i)=>{
     // Positive steps move the photographs right. Only invisible cards wrap.
     const n=people.length;
     const offset=(index-i+n+Math.floor(n/2))%n-Math.floor(n/2);
     const d=Math.abs(offset);
     const expanded=d===0 && open;
     const x=[0,96,177,253][d]??330;
     person.style.setProperty('--x',Math.sign(offset)*x+'%');
     person.style.setProperty('--s',[1,.82,.70][d]??.64);
     person.style.setProperty('--fade',[1,.91,.74][d]??0);
     person.style.zIndex=String(7-d);
     person.toggleAttribute('data-far',d>3);
     person.toggleAttribute('data-away',d>2);
     person.classList.toggle('is-current',d===0);
     person.classList.toggle('is-open',expanded);
     person.querySelector('p').hidden=!expanded;
     person.setAttribute('aria-hidden',String(d>2));
     buttons[i].tabIndex=d===0?0:-1;
     buttons[i].setAttribute('aria-expanded',String(expanded));
   });
 }
 function schedule(){
   clearTimeout(timer);
   const label=paused?'Play team slideshow':'Pause team slideshow';
   pause.toggleAttribute('data-paused',paused);
   pause.setAttribute('aria-label',label);
   pause.title=label;
   if(people.length>1 && !paused && !open && visible && !document.hidden && !touch)
     timer=setTimeout(()=>show(index+1),interval);
 }
 function show(i){
   const focused=deck.contains(document.activeElement);
   index=(i+people.length)%people.length;
   open=false;
   if(focused) buttons[index].focus({preventScroll:true});
   render();schedule();
 }
 deck.classList.add('spotlight');
 deck.setAttribute('aria-roledescription','carousel');
 render();schedule();
 prev.addEventListener('click',()=>show(index-1));
 next.addEventListener('click',()=>show(index+1));
 pause.addEventListener('click',()=>{paused=!paused;schedule()});
 deck.addEventListener('focusin',event=>{
    if(event.target.matches(':focus-visible')){paused=true;schedule()}
 });
 deck.addEventListener('keydown',event=>{
    if(event.key==='Escape' && open){open=false;render();schedule()}
    if(['ArrowLeft','ArrowRight'].includes(event.key)){
      event.preventDefault();show(index+(event.key==='ArrowRight'?1:-1));
    }
 });
 deck.addEventListener('touchstart',event=>{
   blockClick=false;
   touch=event.touches.length===1?event.touches[0]:null;
   schedule();
 },{passive:true});
 deck.addEventListener('touchend',event=>{
   if(!touch)return;
   const dx=event.changedTouches[0].clientX-touch.clientX;
   const dy=event.changedTouches[0].clientY-touch.clientY;
   touch=null;
   if(Math.abs(dx)>36 && Math.abs(dx)>1.35*Math.abs(dy)){
     blockClick=true;setTimeout(()=>blockClick=false,400);
     show(index+Math.sign(dx));
   }else schedule();
 },{passive:true});
 deck.addEventListener('touchcancel',()=>{touch=null;schedule()});
 document.addEventListener('visibilitychange',schedule);
 motion.addEventListener('change',()=>{if(motion.matches){paused=true;schedule()}});
 if('IntersectionObserver' in window){
   new IntersectionObserver(([entry])=>{
     visible=entry.isIntersecting;schedule();
   }).observe(deck);
 }
 }
 const scenes=page.querySelectorAll('.why img');
 const cases=page.querySelectorAll('details');
 cases.forEach((item,i)=>item.addEventListener('toggle',()=>{
   if(!item.open)return;
   cases.forEach(other=>{if(other!==item)other.open=false});
   scenes.forEach((img,j)=>img.style.opacity=Number(i===j));
 }));
 const slider=page.querySelector('#delivery');
 const presets=page.querySelectorAll('#technology-innovation [data-mt]');
 function calculate(){
   const q=Number(slider.value), d=q-1000, pct=Math.abs(d)/10;
   const mt=q.toLocaleString('en-US')+' MT';
   page.querySelector('#tonnes').textContent=mt;
   page.querySelector('#received').textContent=mt+' measured';
   page.querySelector('#level').style.width=(100*q/1050)+'%';
   page.querySelector('#gap').textContent=d===0?'a match?':'a '+pct+'% gap?';
   slider.setAttribute('aria-valuetext',q+' metric tonnes');
   page.querySelector('#difference').textContent=d===0?'Order matched':pct+'% '+(d>0?'above':'below')+' the ordered quantity';
   page.querySelector('#technology-innovation output').value=Math.abs(d)+' MT';
   presets.forEach(b=>b.setAttribute('aria-pressed',String(Number(b.dataset.mt)===q)));
 }
 presets.forEach(b=>b.addEventListener('click',()=>{slider.value=b.dataset.mt;calculate()}));
 slider.addEventListener('input',calculate);calculate();
 if('IntersectionObserver' in window&&!motion.matches){
   const enter=new IntersectionObserver(entries=>entries.forEach(item=>{
     if(item.isIntersecting){item.target.classList.add('rise');enter.unobserve(item.target)}
   }),{threshold:.12});
   page.querySelectorAll('.year,.frame,.instrument,.team .row,.why h2').forEach(node=>enter.observe(node));
 }
 const aliases={'team':'leadership-team','leadership-and-team':'leadership-team','journey':'our-journey','quality-and-integrity':'quality-integrity','technology-and-innovation':'technology-innovation','quality':'quality-integrity','technology':'technology-innovation'};
 function jump(){const id=aliases[location.hash.slice(1)];if(typeof id==='string') document.getElementById(id)?.scrollIntoView()}
 window.addEventListener('hashchange',jump);jump();
})();
</script>
<?php require __DIR__.'/includes/footer.php'; ?>
