<?php
if (($_SESSION['admin_logged_in'] ?? false) !== true) { http_response_code(404); exit; }
$sidebarPage = $sidebarPage ?? basename($_SERVER['SCRIPT_NAME'] ?? '');
$settingsOpen = in_array($sidebarPage, ['settings.php', 'legal.php'], true);
$settingsSection = $settingsOpen ? ($section ?? 'account') : '';
(static function () use ($escape, $sidebarPage, $settingsOpen, $settingsSection) {
    $navGroups = [
        'Overview' => [
            'admin_dashboard.php' => ['Dashboard', 'fa-table-cells-large', '', 'pop'],
            'admin_gis.php' => ['GIS Map', 'fa-map', 'locations spatial interpolation', 'map'],
        ],
        'Soil data' => [
            'soil_records.php' => ['Soil Records', 'fa-database', 'edit archive restore manage', 'bounce'],
            'boreholes.php' => ['Boreholes', 'fa-location-dot', 'drilling depth', 'pin'],
            'soil_layers.php' => ['Soil Layers', 'fa-layer-group', 'SPT classification', 'layers'],
            'municipality_data.php' => ['Municipality Data', 'fa-table-list', 'workbook imports Excel validation history', 'slide'],
        ],
        'Reports & files' => [
            'bearing_capacity.php' => ['Bearing Capacity', 'fa-chart-column', 'SBC recommendations projects images', 'chart'],
            'sbc_interpolation_inputs.php' => ['SBC Interpolation', 'fa-layer-group', 'project sites Excel IDW footing', 'chart'],
            'soil_reports.php' => ['Soil Reports', 'fa-file-lines', 'summary', 'doc'],
            'data_export.php' => ['Export & Backup', 'fa-download', 'CSV SQL download', 'download'],
        ],
        'Locations' => [
            'municipalities.php' => ['Municipalities', 'fa-city', 'directory', 'rise'],
            'barangays.php' => ['Barangays', 'fa-map-pin', 'directory', 'pin'],
        ],
    ];
    $isSuperAdmin = App\Support\AdminSession::isSuperAdmin();
    $settingsLinks = ['account' => ['Account & Security', 'fa-shield-halved']];
    if ($isSuperAdmin) {
        $settingsLinks += [
            'accounts' => ['Administrator Accounts', 'fa-users-gear'],
            'audit' => ['Admin Audit History', 'fa-clock-rotate-left'],
        ];
    }
    if ($isSuperAdmin) $settingsLinks['notifications'] = ['Notifications & Alerts', 'fa-bell'];
    $settingsLinks['legal_terms'] = ['Terms of Use', 'fa-file-contract'];
    $settingsLinks['legal_privacy'] = ['Privacy Policy', 'fa-user-shield'];
    $navEmail = (string) ($_SESSION['admin_email'] ?? 'Administrator');
    $navUser = explode('@', $navEmail)[0];
?>
<a href="#adminContent" class="skip-admin">Skip to content</a>
<aside class="sidebar admin-sidebar" id="sidebar" aria-label="Admin menu">
    <div class="sidebar-brand">
        <a href="admin_dashboard.php" class="sidebar-brand-link">
            <span class="brand-logo-wrap"><img src="../../src/images/logo.png" alt=""></span>
            <div class="brand-text">
                <strong>SBCIS</strong>
                <span>Southern Leyte</span>
            </div>
        </a>
        <button type="button" id="closeAdminMenu" aria-label="Close menu"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
    <div class="sidebar-search-wrap">
        <button class="find-page" type="button" aria-haspopup="dialog" aria-controls="pageFinder" aria-keyshortcuts="Control+k Meta+k">
            <i class="fa-solid fa-magnifying-glass find-page-icon" aria-hidden="true"></i>
            <span>Find a page</span>
            <kbd aria-hidden="true">Ctrl K</kbd>
        </button>
    </div>
    <nav class="sidebar-nav" aria-label="Administration">
        <?php foreach ($navGroups as $group => $links): ?>
            <div class="nav-group">
                <div class="nav-section-title"><?= $escape($group) ?></div>
                <?php foreach ($links as $file => $link): ?>
                    <a href="<?= $file ?>" data-keywords="<?= $escape($link[2] ?? '') ?>" data-nav-anim="<?= $escape($link[3] ?? 'pop') ?>"
                        class="nav-item<?= $sidebarPage === $file ? ' active' : '' ?>"<?= $sidebarPage === $file ? ' aria-current="page"' : '' ?>>
                        <span class="nav-icon" aria-hidden="true"><i class="fa-solid <?= $link[1] ?>"></i></span>
                        <span class="nav-label"><?= $escape($link[0]) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        <div class="nav-group nav-group-system">
            <div class="nav-section-title">System</div>
            <button type="button" class="nav-item nav-item-toggle<?= $settingsOpen ? ' active' : '' ?>" data-settings-toggle data-nav-anim="gear"
                aria-expanded="<?= $settingsOpen ? 'true' : 'false' ?>" aria-controls="settingsSubmenu">
                <span class="nav-icon" aria-hidden="true"><i class="fa-solid fa-gear"></i></span>
                <span class="nav-label">Settings</span>
                <i class="fa-solid fa-chevron-down nav-chevron" aria-hidden="true"></i>
            </button>
            <div class="nav-submenu<?= $settingsOpen ? ' open' : '' ?>" id="settingsSubmenu"<?= $settingsOpen ? '' : ' inert' ?>>
                <div class="nav-submenu-inner">
                    <?php foreach ($settingsLinks as $key => $item): ?>
                        <a href="<?= str_starts_with($key, 'legal_') ? 'legal.php?document=' . substr($key, 6) : 'settings.php?section=' . $key ?>" data-keywords="settings <?= $escape(strtolower($item[0])) ?>"
                            class="nav-subitem<?= $settingsSection === $key ? ' active' : '' ?>"<?= $settingsSection === $key ? ' aria-current="page"' : '' ?>>
                            <i class="fa-solid <?= $item[1] ?> nav-subicon" aria-hidden="true"></i>
                            <span><?= $escape($item[0]) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </nav>
    <div class="sidebar-footer">
        <a class="nav-account" href="settings.php?section=account" aria-label="Account settings for <?= $escape($navUser) ?>">
            <span class="nav-avatar" aria-hidden="true"><?= $escape(mb_strtoupper(mb_substr($navUser, 0, 1))) ?></span>
            <span class="nav-account-meta">
                <strong><?= $escape($navUser) ?></strong>
                <small class="nav-role<?= $isSuperAdmin ? ' is-super' : '' ?>"><?= $isSuperAdmin ? 'Super admin' : 'Administrator' ?></small>
            </span>
        </a>
        <form method="post" action="../../app/Controllers/logout.php" class="logout-form" id="logoutForm">
            <input type="hidden" name="csrf" value="<?= $escape((string) ($_SESSION['logout_csrf'] ?? '')) ?>">
            <button type="submit" class="logout-link" id="logoutButton" title="Sign out" aria-label="Sign out">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
            </button>
        </form>
    </div>
</aside>
<div class="nav-shade" hidden></div>
<dialog id="pageFinder" aria-label="Find a page">
    <div class="finder-head">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" placeholder="Search pages and actions" aria-label="Search pages and actions" autofocus>
        <button type="button" aria-label="Close search"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
    <nav aria-label="Pages and actions">
        <a href="soil_records.php?new=1" data-keywords="create new soil record"><i class="fa-solid fa-plus" aria-hidden="true"></i>Add borehole</a>
        <a href="municipality_data.php?upload=1" data-keywords="xlsx excel upload"><i class="fa-solid fa-upload" aria-hidden="true"></i>Import workbook</a>
    </nav>
    <p role="status" hidden>No matching pages. Try “map” or “records”.</p>
</dialog>
<?php })(); ?>
