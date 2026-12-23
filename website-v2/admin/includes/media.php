<?php

require_once __DIR__ . '/workflow.php';

function cms_media_upload(array $file, array $user): int
{
    $temporary = $file['tmp_name'] ?? '';
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($temporary)) {
        throw new DomainException('The upload did not finish. Check the file and server upload limits.');
    }
    $size = filesize($temporary);
    if (!$size || $size > cms_upload_limit()) throw new DomainException('The image exceeds the upload size limit.');
    $name = mb_substr(basename(str_replace('\\', '/', (string) $file['name'])), 0, 255);
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $types = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporary);
    $info = @getimagesize($temporary);
    if (!isset($types[$ext]) || $mime !== $types[$ext] || !$info || $info['mime'] !== $mime) {
        throw new DomainException('Choose a valid JPG, PNG or WebP image.');
    }
    [$width, $height] = $info;
    if ($width > 8000 || $height > 8000 || $width * $height > 16000000) {
        throw new DomainException('Images must fit within 8,000 pixels per side and 16 megapixels.');
    }
    $image = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($temporary), 'image/png' => @imagecreatefrompng($temporary),
        'image/webp' => @imagecreatefromwebp($temporary),
    };
    if (!$image) throw new DomainException('PHP could not decode this image.');
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $orientation = (int) ((@exif_read_data($temporary)['Orientation'] ?? 1));
        if (in_array($orientation, [2, 4, 5, 7], true)) imageflip($image, IMG_FLIP_HORIZONTAL);
        $angle = match ($orientation) {3, 4 => 180, 5, 6 => -90, 7, 8 => 90, default => 0};
        if ($angle && ($rotated = imagerotate($image, $angle, 0))) $image = $rotated;
    }
    $width = imagesx($image);
    $height = imagesy($image);
    $base = bin2hex(random_bytes(16));
    $ext = $ext === 'jpeg' ? 'jpg' : $ext;
    $directory = 'assets/uploads/news/';
    $root = __DIR__ . '/../../';
    $original = $directory . $base . '.' . $ext;
    $paths = [];
    $variants = [];
    $entries = ['original' => max($width, $height), 'thumb'=>320, 'listing'=>800, 'hero'=>1600, 'slideshow'=>1920];
    try {
        foreach ($entries as $type => $target) {
            if ($type !== 'original' && max($width, $height) <= $target) {
                $variants[$type] = $original;
                continue;
            }
            if ($type === 'original') {
                $out = $image;
                $path = $original;
            } else {
                $scale = $target / max($width, $height);
                $w = max(1, (int) round($width * $scale));
                $h = max(1, (int) round($height * $scale));
                $out = imagecreatetruecolor($w, $h);
                if (!$out) throw new RuntimeException('Could not allocate an image variant.');
                imagealphablending($out, false);
                imagesavealpha($out, true);
                imagecopyresampled($out, $image, 0, 0, 0, 0, $w, $h, $width, $height);
                $path = $directory . $base . '-' . $type . '.' . $ext;
                $variants[$type] = $path;
            }
            if ($mime !== 'image/jpeg') imagesavealpha($out, true);
            $paths[] = $root . $path;
            $saved = match ($mime) {
                'image/jpeg' => @imagejpeg($out, $root . $path, $type === 'original' ? 96 : 87),
                'image/png' => @imagepng($out, $root . $path, 6),
                'image/webp' => @imagewebp($out, $root . $path, $type === 'original' ? 95 : 88),
            };
            if (!$saved || !is_file($root . $path) || !filesize($root . $path)) throw new RuntimeException('Could not write an image.');
            unset($out);
        }
        return cms_transaction(function (PDO $db) use ($name, $original, $root, $mime, $width, $height, $variants, $user): int {
            $db->prepare('INSERT INTO cms_media (original_filename, stored_filename, file_path, mime_type, file_size, width, height, variants)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([$name, basename($original), $original, $mime, filesize($root . $original), $width, $height, json_encode($variants, JSON_THROW_ON_ERROR)]);
            $id = (int) $db->lastInsertId();
            adm_log($db, (int) $user['id'], 'media_uploaded', 'media', $id);
            return $id;
        });
    } catch (Throwable $error) {
        foreach ($paths as $path) if (is_file($path)) unlink($path);
        throw $error;
    }
}

function cms_media_variant(array $media, string $type): string
{
    $variants = json_decode($media['variants'] ?? '', true);
    return cms_image_path($variants[$type] ?? '') ?? cms_image_path($media['file_path'] ?? '') ?? CMS_IMAGE_FALLBACK;
}

function cms_media_usage(PDO $db, array $media): array
{
    $paths = array_values(array_unique([$media['file_path'], ...array_values(json_decode($media['variants'] ?? '', true) ?: [])]));
    $matches = static function (?int $id, string $content) use ($media, $paths): bool {
        if ($id === (int) $media['id']) return true;
        $body = json_decode($content, true);
        if (!is_array($body) || ($body['format'] ?? '') !== 'html') return false;
        foreach ($paths as $path) {
            if (str_contains($body['html'], '"' . $path . '"')) return true;
        }
        return false;
    };
    $articles = [];
    foreach ($db->query('SELECT id,title,owner_id,status,content,featured_image_id FROM cms_articles') as $row) {
        if ($matches($row['featured_image_id'] ? (int) $row['featured_image_id'] : null, $row['content'])) $articles[] = $row;
    }
    $history = 0;
    foreach (['cms_article_revisions','cms_article_autosaves'] as $table) {
        foreach ($db->query("SELECT snapshot FROM $table") as $row) {
            $data = json_decode($row['snapshot'], true);
            if (is_array($data) && $matches(empty($data['featured_image_id']) ? null : (int) $data['featured_image_id'], $data['content'] ?? '')) $history++;
        }
    }
    return [$articles, $history];
}

function cms_media_remove(array $ids, array $user): void
{
    if (!adm_can($user, 'publish')) throw new DomainException('Media removal requires administrator permission.');
    sort($ids);
    cms_transaction(function (PDO $db) use ($ids, $user): void {
        $query = $db->prepare('SELECT * FROM cms_media WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
        foreach ($ids as $id) {
            $query->execute([$id]);
            $media = $query->fetch();
            if (!$media) throw new DomainException('A selected image is unavailable.');
            if (!str_starts_with($media['file_path'], 'assets/uploads/news/')) throw new DomainException('Site-supplied images are protected.');
            [$articles, $history] = cms_media_usage($db, $media);
            if ($articles || $history) throw new DomainException('A selected image is referenced by an article or a saved version.');
            $db->prepare('UPDATE cms_media SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$id]);
            adm_log($db, (int) $user['id'], 'media_removed', 'media', $id);
        }
    });
}
