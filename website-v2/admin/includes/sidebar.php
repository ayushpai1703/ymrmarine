<?php if (!isset($user)) { http_response_code(404); exit; } ?>
<aside class="cms-sidebar" id="cms-sidebar">
    <a href="dashboard.php" class="cms-brand"><img src="../assets/images/logo.png" alt="" width="36" height="36"><span>YMR Marine<br><small>Website CMS</small></span></a>
    <nav aria-label="CMS navigation">
        <a class="cms-side-link" href="dashboard.php" <?= basename($_SERVER['SCRIPT_NAME']) === 'dashboard.php' ? 'aria-current="page"' : '' ?>>Dashboard</a>
        <div class="cms-side-group">
            <p>News &amp; Insights</p>
            <a href="articles.php">All Articles</a>
            <a href="article-edit.php">Create Article</a>
            <a href="articles.php?status=draft">Drafts</a>
            <?php if (adm_can($user, 'publish')): ?>
                <a href="articles.php?status=scheduled">Scheduled</a>
                <a href="articles.php?status=archived">Archived</a>
            <?php endif; ?>
        </div>
        <div class="cms-side-group">
            <p>Management</p>
            <?php if (adm_can($user, 'media')): ?><a href="media.php">Media Library</a><?php endif; ?>
            <?php if (adm_can($user, 'publish')): ?>
                <a href="homepage.php"<?= basename($_SERVER['SCRIPT_NAME']) === 'homepage.php' ? ' aria-current="page"' : '' ?>>Homepage Management</a>
                <a href="regulatory.php"<?= basename($_SERVER['SCRIPT_NAME']) === 'regulatory.php' ? ' aria-current="page"' : '' ?>>Regulatory Management</a>
                <a href="industry-news.php"<?= basename($_SERVER['SCRIPT_NAME']) === 'industry-news.php' ? ' aria-current="page"' : '' ?>>Maritime Industry News</a>
            <?php endif; ?>
            <a href="profile.php">My Profile</a>
            <?php if (adm_can($user, 'users')): ?><a href="users.php">User Management</a><a href="activity.php">Activity Logs</a><?php endif; ?>
            <?php if (adm_can($user, 'settings')): ?><a href="settings.php">Settings</a><?php endif; ?>
        </div>
        <form class="cms-sidebar-exit" method="post" action="logout.php">
            <input type="hidden" name="csrf" value="<?= adm_escape(adm_token()) ?>">
            <button type="submit">Logout <span aria-hidden="true">↗</span></button>
        </form>
    </nav>
</aside>
