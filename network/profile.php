<?php
require __DIR__.'/bootstrap.php';
checkAuth();
$user=ygsnCurrentUser(); $error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_require();
    try {
        $contact=ygmContact($_POST);
        $upload=$_FILES['picture'] ?? [];
        $photo=null;
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {
            if ($upload['error']!==UPLOAD_ERR_OK || $upload['size']>2097152) throw new InvalidArgumentException('Choose a JPEG or PNG under 2 MB.');
            $info=getimagesize($upload['tmp_name']);
            if (!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG],true) || $info[0]*$info[1]>12000000) throw new InvalidArgumentException('Choose a JPEG or PNG up to 12 megapixels.');
            $image=imagecreatefromstring(file_get_contents($upload['tmp_name']));
            if (!$image) throw new InvalidArgumentException('Unable to read this photo.');
            $size=min(imagesx($image),imagesy($image));
            $avatar=imagecreatetruecolor(128,128);
            imagecopyresampled($avatar,$image,0,0,(int)((imagesx($image)-$size)/2),(int)((imagesy($image)-$size)/2),128,128,$size,$size);
            ob_start(); imagejpeg($avatar,null,85); $photo=base64_encode(ob_get_clean());
        }
        ygsnDemoAccess(function (&$state) use ($contact,$user,$photo) {
            foreach ($state['market_accounts'] as $account) {
                if ((string)$account['id']===(string)$user['id']) continue;
                if (strcasecmp($contact['email'],$account['email'])===0 || $contact['phone']===$account['phone']) throw new InvalidArgumentException('Another account already uses this email or phone.');
            }
            $account=&$state['market_accounts'][$user['id']];
            $account=array_replace($account,$contact);
            if ($photo!==null) $account['picture']=$photo;
        });
        header('Location: profile.php?saved=1',true,303);exit;
    } catch (InvalidArgumentException $e) { $error=$e->getMessage(); }
}
memberHeader('My details'); ?>
<main class="member-card"><a href="../ygsn.html">← Surveyor Network</a><h1>My details</h1>
<?php if ($error): ?><p role="alert"><?=sanitize($error)?></p><?php elseif(isset($_GET['saved'])): ?><p role="status">Profile saved.</p><?php endif;?>
<form method="post" enctype="multipart/form-data"><?=csrf_field()?>
<label>Full name<input name="name" value="<?=sanitize($user['name'])?>" required></label>
<label>Email address<input type="email" name="email" value="<?=sanitize($user['email'])?>" required></label>
<label>International phone<input type="tel" name="phone" value="<?=sanitize($user['phone'])?>" required></label>
<label>Profile photo · JPEG or PNG, up to 2 MB<input type="file" name="picture" accept="image/jpeg,image/png"></label>
<button>Save changes</button></form></main><?php memberFooter(); ?>
