<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function ymr_enquiry_reply(int $code, string $message): never {
    http_response_code($code);
    echo json_encode(['message'=>$message]);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    ymr_enquiry_reply(405,'Use the enquiry form.');
}
if (($_SERVER['HTTP_X_YMR_ENQUIRY'] ?? '') !== '1' || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
    ymr_enquiry_reply(403,'Please submit from our contact page.');
}
if (!empty($_POST['website']) || !empty($_FILES)) ymr_enquiry_reply(400,'Please check your submission.');
require_once __DIR__ . '/config/database.php';
$types = ['survey'=>'Survey request / quotation','commercial'=>'Commercial rates','network'=>'Surveyor network / partnership','general'=>'General enquiry'];
$choices = ['','Bunker Survey / BQS','ROB Survey','Pre-Purchase Inspection','Cargo Survey','Draft Survey','On-Hire / Off-Hire','Vessel Condition / Technical Inspection','Damage / P&I Survey','Port Captaincy','Other / not sure'];
$data = [];
foreach (['name'=>100,'company'=>120,'email'=>150,'phone'=>40,'type'=>20,'service'=>100,'vessel'=>100,'port'=>100,'date'=>10,'message'=>1200] as $key=>$limit) {
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || !mb_check_encoding($value,'UTF-8') || mb_strlen($value,'UTF-8') > $limit || str_contains($value,"\0")
        || ($key !== 'message' && preg_match('/[\r\n]/',$value))) ymr_enquiry_reply(422,'Please check the '.$key.' field.');
    $data[$key] = trim($value);
}
if ($data['name']==='' || $data['message']==='' || !filter_var($data['email'],FILTER_VALIDATE_EMAIL) || !isset($types[$data['type']])) {
    ymr_enquiry_reply(422,'Enter your name, a valid email, enquiry type and message.');
}
if (!in_array($data['type'],['survey','commercial'],true)) {
    foreach (['service','vessel','port','date'] as $key) $data[$key]='';
}
if (!in_array($data['service'],$choices,true)) ymr_enquiry_reply(422,'Choose a listed service.');
if ($data['date'] !== '') {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d',$data['date']);
    if (!$date || $date->format('Y-m-d') !== $data['date']) ymr_enquiry_reply(422,'Check the attendance date.');
}
$type = $types[$data['type']];
$lines = ['Enquiry: '.$type];
if ($data['vessel'] !== '') $lines[]='Vessel / IMO: '.$data['vessel'];
if ($data['date'] !== '') $lines[]='Expected attendance: '.$data['date'];
$body = implode("\n",$lines)."\n\n".$data['message'];
try {
    $stmt = getDB()->prepare('INSERT INTO contact_submissions (name,company,email,phone,service,port,message,is_read) VALUES (?,?,?,?,?,?,?,0)');
    $stmt->execute([$data['name'],$data['company'],$data['email'],$data['phone'],$data['service'] ?: $type,$data['port'],$body]);
} catch (Throwable $ex) {
    error_log('Contact enquiry save failed: '.$ex->getCode());
    ymr_enquiry_reply(503,'We could not save your enquiry. Try again or contact operations by email.');
}
ymr_enquiry_reply(201,'Thank you. Your enquiry has been received.');
