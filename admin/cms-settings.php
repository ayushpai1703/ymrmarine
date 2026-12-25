<?php
require_once __DIR__ . '/includes/workflow.php';
adm_start_session();
$user = adm_require('settings');
$db = cms_db();
$categories = $db->query('SELECT id,name FROM cms_categories WHERE is_active=1 ORDER BY display_order,id')->fetchAll(PDO::FETCH_KEY_PAIR);
$settings = cms_settings();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_check_csrf();
    try {
        $values = [];
        foreach (['display_name','default_author','default_category','articles_per_page','upload_mb','timezone','autosave_seconds'] as $key) {
            $values[$key] = cms_input($key,$_POST);
        }
        $size = cms_id($values['articles_per_page']);
        $upload = cms_id($values['upload_mb']);
        $seconds = cms_id($values['autosave_seconds']);
        if ($values['display_name'] === '' || mb_strlen($values['display_name']) > 80 || mb_strlen($values['default_author']) > 191
            || ($values['default_category'] !== '' && !isset($categories[$values['default_category']]))
            || !in_array($size,CMS_PAGE_SIZES,true) || $upload < 1 || $upload * 1048576 > cms_server_upload_limit()
            || $seconds < 5 || $seconds > 300 || !in_array($values['timezone'],DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC),true)) {
            throw new DomainException('Enter valid settings within the indicated limits.');
        }
        cms_transaction(function (PDO $db) use ($values,$user): void {
            $statement = $db->prepare('INSERT INTO cms_settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
            foreach ($values as $key=>$value) $statement->execute([$key,$value]);
            adm_log($db,(int) $user['id'],'settings_updated','settings');
        });
        cms_flash('CMS settings saved.');
    } catch (DomainException $error) {
        cms_flash($error->getMessage(),true);
    } catch (RuntimeException) {
        cms_flash('Settings could not be saved.',true);
    }
    adm_redirect('cms-settings.php');
}
cms_begin_page('CMS Settings',$user);
?>
<header class="work-title"><div><h1>CMS Settings</h1><p>Defaults for the website CMS.</p></div></header>
<form method="post" class="cms-panel work-stack work-settings">
 <?php cms_csrf_field(); ?>
 <label>CMS display name (browser tab)<input name="display_name" maxlength="80" required value="<?= cms_e($settings['display_name']) ?>"></label>
 <label>Default article author<input name="default_author" maxlength="191" value="<?= cms_e($settings['default_author']) ?>"></label>
 <label>Default article category<select name="default_category"><option value="">Select when editing</option><?php foreach ($categories as $key=>$label): ?><option value="<?= $key ?>" <?= (int) $settings['default_category'] === (int) $key ? 'selected' : '' ?>><?= cms_e($label) ?></option><?php endforeach; ?></select></label>
 <label>Articles per page<select name="articles_per_page"><?php foreach (CMS_PAGE_SIZES as $size): ?><option <?= (int) $settings['articles_per_page'] === $size ? 'selected' : '' ?>><?= $size ?></option><?php endforeach; ?></select></label>
 <label>Maximum upload size (MB)<input name="upload_mb" type="number" min="1" max="<?= (int) (cms_server_upload_limit()/1048576) ?>" required value="<?= min((int) $settings['upload_mb'], (int) (cms_server_upload_limit()/1048576)) ?>"></label>
 <label>Default timezone<select name="timezone"><?php foreach (DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC) as $zone): ?><option <?= $zone === $settings['timezone'] ? 'selected' : '' ?>><?= cms_e($zone) ?></option><?php endforeach; ?></select></label>
 <label>Draft autosave interval (seconds)<input name="autosave_seconds" type="number" min="5" max="300" required value="<?= cms_e($settings['autosave_seconds']) ?>"></label>
 <div><button class="work-btn work-primary">Save settings</button></div>
</form>
<?php cms_end_page(); ?>
