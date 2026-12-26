<?php
if (($_SESSION['admin_logged_in'] ?? false) !== true) { http_response_code(404); exit; }
$sidebarPage = $sidebarPage ?? basename($_SERVER['SCRIPT_NAME'] ?? '');
$settingsOpen = $sidebarPage === 'settings.php';
$settingsSection = $settingsOpen ? ($section ?? 'account') : '';
(static function () use ($escape, $sidebarPage, $settingsOpen, $settingsSection) {
    $navGroups = [
        'Overview' => [
            'admin_dashboard.php' => ['Dashboard', 'fa-table-cells-large'],
            'admin_gis.php' => ['GIS Map', 'fa-map', 'locations spatial interpolation'],
        ],
        'Soil data' => [
            'soil_records.php' => ['Soil Records', 'fa-database', 'edit archive restore manage'],
            'boreholes.php' => ['Boreholes', 'fa-location-dot', 'drilling depth'],
            'soil_layers.php' => ['Soil Layers', 'fa-layer-group', 'SPT classification'],
            'municipality_data.php' => ['Municipality Data', 'fa-table-list', 'workbook imports Excel validation history'],
        ],
        'Reports & files' => [
            'bearing_capacity.php' => ['Bearing Capacity', 'fa-chart-column', 'SBC recommendations projects images'],
            'soil_reports.php' => ['Soil Reports', 'fa-file-lines', 'summary'],
            'data_export.php' => ['Export & Backup', 'fa-download', 'CSV SQL download'],
        ],
        'Locations' => [
            'municipalities.php' => ['Municipalities', 'fa-city', 'directory'],
            'barangays.php' => ['Barangays', 'fa-map-pin', 'directory'],
        ],
    ];
    $settingsLinks = ['account' => 'Account & Security'];
    if (App\Support\AdminSession::isSuperAdmin()) {
        $settingsLinks += ['accounts' => 'Administrator Accounts', 'audit' => 'Admin Audit History', 'system' => 'System Settings'];
    }
    $settingsLinks['notifications'] = 'Notifications & Alerts';
    $navEmail = (string) ($_SESSION['admin_email'] ?? 'Administrator');
    $navUser = explode('@', $navEmail)[0];
?>
<a href="#adminContent" class="skip-admin">Skip to content</a>
<aside class="sidebar admin-sidebar" id="sidebar" aria-label="Admin menu">
    <div class="sidebar-brand">
        <a href="admin_dashboard.php"><img src="../../src/images/logo.png" alt="">
            <div class="brand-text"><strong>SBCIS</strong><span>Southern Leyte</span></div>
        </a>
        <button type="button" id="closeAdminMenu" aria-label="Close menu">&times;</button>
    </div>
    <button class="find-page" type="button" aria-haspopup="dialog" aria-controls="pageFinder" aria-keyshortcuts="Control+k Meta+k">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>Find a page<kbd aria-hidden="true">Ctrl K</kbd>
    </button>
    <nav class="sidebar-nav" aria-label="Administration">
        <?php foreach ($navGroups as $group => $links): ?>
            <div class="nav-section-title"><?= $escape($group) ?></div>
            <?php foreach ($links as $file => $link): ?>
                <a href="<?= $file ?>" data-keywords="<?= $escape($link[2] ?? '') ?>"
                    class="nav-item<?= $sidebarPage === $file ? ' active' : '' ?>"<?= $sidebarPage === $file ? ' aria-current="page"' : '' ?>>
                    <i class="fa-solid <?= $link[1] ?>" aria-hidden="true"></i><span><?= $escape($link[0]) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <button type="button" class="nav-item nav-item-toggle<?= $settingsOpen ? ' active' : '' ?>" data-settings-toggle
            aria-expanded="<?= $settingsOpen ? 'true' : 'false' ?>" aria-controls="settingsSubmenu">
            <i class="fa-solid fa-gear" aria-hidden="true"></i><span>Settings</span><i class="fa-solid fa-chevron-down nav-chevron" aria-hidden="true"></i>
        </button>
        <div class="nav-submenu<?= $settingsOpen ? ' open' : '' ?>" id="settingsSubmenu">
            <?php foreach ($settingsLinks as $key => $label): ?>
                <a href="settings.php?section=<?= $key ?>" data-keywords="settings" class="nav-subitem<?= $settingsSection === $key ? ' active' : '' ?>"<?= $settingsSection === $key ? ' aria-current="page"' : '' ?>><?= $escape($label) ?></a>
            <?php endforeach; ?>
        </div>
    </nav>
    <div class="sidebar-footer">
        <a class="nav-account" href="settings.php?section=account" aria-label="Account settings for <?= $escape($navUser) ?>">
            <span class="nav-avatar"><?= $escape(mb_strtoupper(mb_substr($navUser, 0, 1))) ?></span>
            <span><strong><?= $escape($navUser) ?></strong><small><?= App\Support\AdminSession::isSuperAdmin() ? 'Super admin' : 'Administrator' ?></small></span>
        </a>
        <form method="post" action="../../app/Controllers/logout.php" class="logout-form" id="logoutForm">
            <input type="hidden" name="csrf" value="<?= $escape((string) ($_SESSION['logout_csrf'] ?? '')) ?>">
            <button type="submit" class="logout-link" id="logoutButton" title="Sign out" aria-label="Sign out"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i></button>
        </form>
    </div>
</aside>
<div class="nav-shade" hidden></div>
<dialog id="pageFinder" aria-label="Find a page">
    <div class="finder-head">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" placeholder="Search pages and actions" aria-label="Search pages and actions" autofocus>
        <button type="button" aria-label="Close search">&times;</button>
    </div>
    <nav aria-label="Pages and actions">
        <a href="soil_records.php?new=1" data-keywords="create new soil record"><i class="fa-solid fa-plus" aria-hidden="true"></i>Add borehole</a>
        <a href="municipality_data.php?upload=1" data-keywords="xlsx excel upload"><i class="fa-solid fa-upload" aria-hidden="true"></i>Import workbook</a>
    </nav>
    <p role="status" hidden>No matching pages. Try “map” or “records”.</p>
</dialog>
<?php })(); ?>
