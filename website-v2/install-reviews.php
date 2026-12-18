<?php
if (PHP_SAPI !== 'cli') exit;
chdir(__DIR__);
function stopInstall($reason) {fwrite(STDERR,$reason.PHP_EOL); exit(1);}
foreach (['service.php','includes/service-insight.php','includes/client-reviews.php'] as $path)
    if(!is_file($path)) stopInstall("Missing $path. Extract into website-v2 first.");
$main=file_get_contents('service.php');
$detail=file_get_contents('includes/service-insight.php');
if(strpos($main,'includes/client-reviews.php')!==false) exit("Already installed.\n");
$detail=preg_replace('~<section\s+id="survey-deliverables"[^>]*>.*?</section>~s','',$detail,-1,$count);
if($count!==1) stopInstall('Cannot identify the deliverables block. No changes made.');
$link='<a href="#client-reviews">Client reviews</a>';
$detail=preg_replace('~<a href="#survey-deliverables">[^<]*</a>~',$link,$detail);
$main=str_replace('<a href="#survey-process">Methodology</a>','<a href="#survey-process">Methodology</a>'.$link,$main);
$anchor='<?php if (!$insight && $group && count($group[\'items\']) > 1): ?>';
$main=str_replace($anchor,"<?php require __DIR__ . '/includes/client-reviews.php'; ?>\n    ".$anchor,$main,$count);
if($count!==1) stopInstall('Service template differs. No changes made.');
$data='config/client-reviews.json';
if(file_exists($data)) stopInstall("Existing $data found. Preserving your edits.");
$html=stream_get_contents(STDIN);
preg_match_all('~<p class="testi-quote">(.*?)</p>.*?<div class="testi-name">(.*?)</div>.*?<div class="testi-role">(.*?)</div>~s',$html,$matches,PREG_SET_ORDER);
$logos=['Opulence Voyage'=>'opulence-voyage','Aequor Shipping'=>'aequor-shipping','Sunrise Maritime'=>'sunrise-maritime','Indo Bulk Carriers'=>'indo-bulk-carriers'];
$reviews=[];
function reviewText($value){return trim(html_entity_decode(strip_tags($value),ENT_QUOTES|ENT_HTML5,'UTF-8'));}
foreach($matches as $m){
    $role=reviewText($m[3]);
    $company=trim(substr($role,strrpos($role,',')+1));
    if(!isset($logos[$company]))continue;
    $reviews[$company]=['name'=>reviewText($m[2]),'role'=>$role,'quote'=>trim(reviewText($m[1]),'"'),'logo'=>$logos[$company]];
}
if(count($reviews)!==4)stopInstall('Could not match all four reviews from ymrmarine.com. Check your connection and homepage. No changes made.');
$json=json_encode(array_values($reviews),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
$backup=sys_get_temp_dir().'/ymr-reviews-'.bin2hex(random_bytes(5));
if(!mkdir($backup)||!copy('service.php',$backup.'/service.php')||!copy('includes/service-insight.php',$backup.'/service-insight.php'))stopInstall('Cannot create backup.');
echo "Original files saved in $backup\n";
if(file_put_contents($data,$json)!==strlen($json)||file_put_contents('includes/service-insight.php',$detail)!==strlen($detail)||file_put_contents('service.php',$main)!==strlen($main)){
 copy($backup.'/service.php','service.php');copy($backup.'/service-insight.php','includes/service-insight.php');stopInstall('Write failed. Check backup.');
}
echo "Installed four shared reviews.\n";
