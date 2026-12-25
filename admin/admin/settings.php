<?php
require_once __DIR__ . '/includes/admin_header.php';
require_once __DIR__ . '/../includes/ymr-site.php';
$pdo = getDB();
$ymrError = '';
$values = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        foreach (['site_name','site_tagline','phone','email','address','map_embed','employee_login_url','linkedin_url','footer_text','copyright','primary_color'] as $key) {
            if (!is_string($_POST[$key] ?? null)) throw new DomainException('Incomplete form. Reload the page and try again.');
            $values[$key] = trim($_POST[$key]);
        }
        if ($values['site_name'] === '') throw new DomainException('Enter a site name.');
        if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter a valid email address.');
        if (!ymr_site_url($values['employee_login_url'])) throw new DomainException('Use HTTPS for the employee login URL or HTTP for localhost.');
        if (!ymr_site_url($values['linkedin_url'],true)) throw new DomainException('Enter an HTTPS LinkedIn URL or leave it blank.');
        if (!preg_match('/^#[0-9a-f]{6}$/iD', $values['primary_color'])) throw new DomainException('Enter a six-digit hex colour such as #02bbff.');
        $logo = $_FILES['logo'] ?? null;
        if ($logo && ($logo['error'] ?? null) !== UPLOAD_ERR_NO_FILE) {
            if (($logo['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($logo['name']) || !is_uploaded_file($logo['tmp_name'])) {
                throw new DomainException('Logo upload failed. Check the file size and try again.');
            }
            $ext = strtolower(pathinfo($logo['name'], PATHINFO_EXTENSION));
            $allowed = ['png'=>IMAGETYPE_PNG,'jpg'=>IMAGETYPE_JPEG,'jpeg'=>IMAGETYPE_JPEG,'webp'=>IMAGETYPE_WEBP];
            $info = @getimagesize($logo['tmp_name']);
            if (!$info || !isset($allowed[$ext]) || $info[2] !== $allowed[$ext]) throw new DomainException('Choose a PNG, JPEG or WebP logo.');
            $path = uploadImage($logo, 'logos');
            if (!$path) throw new DomainException('Could not store the logo. Check image validation and folder permissions.');
            $values['logo'] = $path;
        }
        $pdo->beginTransaction();
        foreach ($values as $key=>$value) setSetting($key,$value);
        $pdo->commit();
        flash('success','Settings saved successfully');
        redirect('settings.php');
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $ymrError = $error instanceof DomainException ? $error->getMessage() : 'Could not save site settings. Check database and upload configuration.';
    }
}
$s = $values + $pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
$previewLogo = ymr_site_logo((string) ($s['logo'] ?? ''));
?>
<?php if ($ymrError !== ''): ?><div class="alert alert-error" role="alert"><?= e($ymrError) ?></div><?php endif; ?>
<div class="card">
  <div class="card-title">General Site Settings</div>
  <form method="POST" enctype="multipart/form-data"><?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group">
        <label>Site Name</label>
        <input type="text" name="site_name" required value="<?= e($s['site_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Tagline</label>
        <input type="text" name="site_tagline" value="<?= e($s['site_tagline'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Phone</label>
        <input type="text" name="phone" value="<?= e($s['phone'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" value="<?= e($s['email'] ?? '') ?>">
      </div>
      <div class="form-group full">
        <label>Address</label>
        <input type="text" name="address" value="<?= e($s['address'] ?? '') ?>">
      </div>
      <div class="form-group full">
        <label>Google Maps Embed URL</label>
        <input type="url" name="map_embed" value="<?= e($s['map_embed'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Employee Login URL</label>
        <input type="url" name="employee_login_url" value="<?= e($s['employee_login_url'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>LinkedIn URL</label>
        <input type="url" name="linkedin_url" value="<?= e($s['linkedin_url'] ?? YMR_LINKEDIN_DEFAULT) ?>" placeholder="https://www.linkedin.com/company/...">
        <small>Leave blank to hide LinkedIn in the footer.</small>
      </div>
      <div class="form-group">
        <label>Primary Accent Color (navigation and footer)</label>
        <input type="text" name="primary_color" required pattern="#[0-9a-fA-F]{6}" value="<?= e($s['primary_color'] ?? '#02bbff') ?>" placeholder="#02bbff">
      </div>
      <div class="form-group full">
        <label>Footer Text</label>
        <textarea name="footer_text"><?= e($s['footer_text'] ?? '') ?></textarea>
      </div>
      <div class="form-group full">
        <label>Copyright Text</label>
        <input type="text" name="copyright" value="<?= e($s['copyright'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Logo Image</label>
        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp">
        <?php if ($previewLogo !== ''): ?>
          <img src="../<?= e($previewLogo) ?>" class="img-preview" alt="Logo">
        <?php endif; ?>
      </div>
    </div>
    <button type="submit" class="btn"><i class="fas fa-save"></i> Save Settings</button>
  </form>
</div>
<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
