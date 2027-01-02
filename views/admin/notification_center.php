<?php
declare(strict_types=1);

use App\Database\Connection;
use App\Services\AdminNotificationService;
use App\Support\AdminSession;
use App\Support\View;

require_once __DIR__ . '/../../config/bootstrap.php';
AdminSession::requireSuperAdmin();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$adminId = (int) $_SESSION['admin_id'];
$_SESSION['notifications_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['notifications_csrf'];
$escape = [View::class, 'escape'];
$error = null;
$notice = $_SESSION['notifications_notice'] ?? null;
unset($_SESSION['notifications_notice']);
$filters = [
    'search' => is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '',
    'category' => is_string($_GET['category'] ?? null) ? $_GET['category'] : '',
    'priority' => is_string($_GET['priority'] ?? null) ? $_GET['priority'] : '',
    'status' => is_string($_GET['status'] ?? null) ? $_GET['status'] : '',
    'sort' => is_string($_GET['sort'] ?? null) ? $_GET['sort'] : '',
    'page' => filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]) ?: 1,
];
$summary = ['total' => 0, 'unread' => 0, 'critical' => 0];
$history = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
$preferences = array_fill_keys(array_keys(AdminNotificationService::EVENTS), true);
$isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

try {
    $service = new AdminNotificationService(Connection::get());
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
            throw new InvalidArgumentException('The form expired. Reload this page and try again.');
        }
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        if ($action === 'save_preferences') {
            $enabled = is_array($_POST['enabled'] ?? null) ? $_POST['enabled'] : [];
            $service->savePreferences($adminId, $enabled);
            $_SESSION['notifications_notice'] = 'Notification preferences saved.';
            header('Location: settings.php?section=notifications', true, 303);
            exit;
        }
        if ($action === 'mark_read') {
            $id = filter_var($_POST['notification_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$id || !$service->markRead($adminId, (int) $id)) {
                throw new InvalidArgumentException('This notification is unavailable.');
            }
        } elseif ($action === 'mark_all_read') {
            $service->markAllRead($adminId);
        } else {
            throw new InvalidArgumentException('Choose an available notification action.');
        }
        if ($isAjax) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['ok' => true, 'summary' => $service->summary($adminId)], JSON_THROW_ON_ERROR);
            exit;
        }
        $_SESSION['notifications_notice'] = 'Notification status updated.';
        header('Location: settings.php?section=notifications', true, 303);
        exit;
    }
    $summary = $service->summary($adminId);
    $preferences = $service->preferences($adminId);
    $history = $service->history($adminId, $filters);
} catch (Throwable $failure) {
    error_log('Notification center: ' . $failure->getMessage());
    $error = $failure instanceof InvalidArgumentException ? $failure->getMessage()
        : 'Notifications could not be loaded or updated. Apply database/admin_notifications_migration.sql if this is a new installation, then retry.';
    if ($isAjax) {
        http_response_code($failure instanceof InvalidArgumentException ? 400 : 503);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'error' => $error], JSON_THROW_ON_ERROR);
        exit;
    }
}

$title = 'Notifications & Alerts';
$subtitle = 'Monitor system events and notification preferences';
$activePage = 'settings.php';
$section = 'notifications';
$bodyClass = 'notification-center-page';
$extraHead = '<link rel="stylesheet" href="../../src/css/admin-notifications.css?v=' . filemtime(__DIR__ . '/../../src/css/admin-notifications.css') . '">' .
    '<script src="../../src/js/admin-notifications.js?v=' . filemtime(__DIR__ . '/../../src/js/admin-notifications.js') . '" defer></script>';
$topbarActions = [];
$pageUrl = static fn(int $page): string => 'settings.php?' . http_build_query(array_merge(['section' => 'notifications'], $filters, ['page' => $page]));
require __DIR__ . '/overview_shell.php';
?>
<div class="notifications-center" data-notifications-center data-csrf="<?= $escape($csrf) ?>">
    <?php if ($notice): ?><div class="nc-notice" role="status"><?= $escape($notice) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="nc-error" role="alert"><?= $escape($error) ?></div><?php endif; ?>
    <div class="nc-live-message" role="status" aria-live="polite" hidden></div>
    <section class="nc-stats" aria-label="Notification overview">
        <?php foreach ([['total','Total Notifications','fa-bell'], ['unread','Unread Notifications','fa-envelope'], ['critical','Critical Notifications','fa-triangle-exclamation']] as [$key,$label,$icon]): ?>
        <div class="nc-stat"><span class="nc-stat-icon"><i class="fa-solid <?= $icon ?>" aria-hidden="true"></i></span><div><span><?= $label ?></span><strong data-count="<?= $key ?>"><?= (int) $summary[$key] ?></strong></div></div>
        <?php endforeach; ?>
    </section>

    <section class="nc-section" aria-labelledby="nc-preferences-title">
        <div class="nc-section-heading"><div><h2 id="nc-preferences-title">Notification preferences</h2><p>Choose which activity updates you receive. Critical security and system failures always stay on.</p></div></div>
        <form method="post" action="settings.php?section=notifications" class="nc-preferences-form">
            <input type="hidden" name="action" value="save_preferences"><input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
            <?php foreach (['Database' => ['Database & Data Import','fa-database','Workbook imports, validation, and database availability.'], 'GIS' => ['GIS & Interpolation','fa-map-location-dot','Surface processing and changes to mapped data.'], 'Security' => ['Security Alerts','fa-shield-halved','Sign-in protection and suspicious requests.'], 'Administrator' => ['Administrator Activities','fa-users-gear','Account creation, removal, and changes.']] as $category => [$heading,$icon,$description]): ?>
            <fieldset class="nc-preference-group"><legend><i class="fa-solid <?= $icon ?>" aria-hidden="true"></i> <?= $heading ?><small><?= $description ?></small></legend>
                <div class="nc-preference-items">
                <?php foreach (AdminNotificationService::EVENTS as $eventType => [$eventCategory,$priority,$mandatory,$label]): if ($eventCategory !== $category) continue; ?>
                <label class="nc-preference-row"><span><strong><?= $escape($label) ?></strong><small><?= $mandatory ? 'Required alert' : ucfirst($priority) . ' notification' ?></small></span><span class="nc-switch"><input type="checkbox" name="enabled[<?= $escape($eventType) ?>]" value="1" <?= $preferences[$eventType] ? 'checked' : '' ?> <?= $mandatory ? 'disabled aria-label="Required alert, always enabled"' : '' ?>><span aria-hidden="true"></span></span></label>
                <?php endforeach; ?>
                </div>
            </fieldset>
            <?php endforeach; ?>
            <div class="nc-preference-actions"><button type="submit" class="nc-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> Save preferences</button></div>
        </form>
    </section>

    <section class="nc-section" aria-labelledby="nc-history-title">
        <div class="nc-section-heading nc-history-heading"><div><h2 id="nc-history-title">Notification history</h2><p><?= (int) $history['total'] ?> matching notification<?= $history['total'] === 1 ? '' : 's' ?></p></div><button type="button" class="nc-secondary" data-mark-all <?= $summary['unread'] === 0 ? 'disabled' : '' ?>><i class="fa-solid fa-check-double" aria-hidden="true"></i> Mark all as read</button></div>
        <form method="get" action="settings.php" class="nc-filters"><input type="hidden" name="section" value="notifications">
            <label class="nc-search"><span class="sr-only">Search notifications</span><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input name="search" type="search" value="<?= $escape($filters['search']) ?>" placeholder="Search notifications"></label>
            <?php foreach (['category' => ['All categories','Database','GIS','Security','Administrator'], 'priority' => ['All priorities','info','warning','critical'], 'status' => ['All statuses','unread','read'], 'sort' => ['Newest first','oldest']] as $name => $options): ?>
            <label><span class="sr-only"><?= ucfirst($name) ?></span><select name="<?= $name ?>"><?php foreach ($options as $index => $option): $value = $index === 0 ? '' : $option; ?><option value="<?= $escape($value) ?>" <?= $filters[$name] === $value ? 'selected' : '' ?>><?= $escape($index === 0 ? $option : ucfirst($option)) ?></option><?php endforeach; ?></select></label>
            <?php endforeach; ?>
            <button class="nc-primary" type="submit">Apply</button><a class="nc-reset" href="settings.php?section=notifications">Reset</a>
        </form>
        <div class="nc-table-scroll"><table class="nc-table"><thead><tr><th>Notification</th><th>Category</th><th>Priority</th><th>Date &amp; Time</th><th>Status</th><th>Action</th></tr></thead><tbody>
            <?php foreach ($history['rows'] as $row): ?>
            <tr data-notification-row="<?= (int)$row['notification_id'] ?>" class="<?= $row['read_at'] ? '' : 'nc-unread' ?>"><td><strong><?= $escape($row['title']) ?></strong><span class="nc-description"><?= $escape(mb_strimwidth($row['description'], 0, 130, '…')) ?></span></td><td><?= $escape($row['category']) ?></td><td><span class="nc-priority nc-priority-<?= $escape($row['priority']) ?>"><?= $row['priority'] === 'critical' ? '<i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> ' : '' ?><?= $escape(ucfirst($row['priority'])) ?></span></td><td><time datetime="<?= $escape(str_replace(' ', 'T', $row['occurred_at']) . 'Z') ?>"><?= $escape($row['occurred_at']) ?> UTC</time></td><td><span data-row-status><?= $row['read_at'] ? 'Read' : 'Unread' ?></span></td><td><button type="button" class="nc-link" data-view-notification data-id="<?= (int)$row['notification_id'] ?>" data-title="<?= $escape($row['title']) ?>" data-description="<?= $escape($row['description']) ?>" data-category="<?= $escape($row['category']) ?>" data-priority="<?= $escape($row['priority']) ?>" data-time="<?= $escape($row['occurred_at']) ?> UTC" data-related="<?= $escape($row['related_event'] ?? '') ?>">View details</button></td></tr>
            <?php endforeach; ?>
        </tbody></table>
        <?php if (!$history['rows']): ?><div class="nc-empty"><i class="fa-regular fa-bell-slash" aria-hidden="true"></i><strong>No notifications found</strong><p><?= $history['total'] === 0 && $filters['search'] === '' && $filters['category'] === '' && $filters['priority'] === '' && $filters['status'] === '' ? 'System events will appear here when they occur.' : 'Try changing the search or filters.' ?></p></div><?php endif; ?>
        </div>
        <div class="nc-pagination"><span>Page <?= (int)$history['page'] ?> of <?= (int)$history['pages'] ?></span><div><?php if ($history['page'] > 1): ?><a href="<?= $escape($pageUrl($history['page'] - 1)) ?>">Previous</a><?php endif; ?><?php if ($history['page'] < $history['pages']): ?><a href="<?= $escape($pageUrl($history['page'] + 1)) ?>">Next</a><?php endif; ?></div></div>
    </section>
    <dialog class="nc-dialog" id="notification-details" aria-labelledby="nc-dialog-title"><div class="nc-dialog-heading"><h2 id="nc-dialog-title"></h2><button type="button" data-close-details aria-label="Close details">&times;</button></div><div class="nc-dialog-body"><p data-detail-description></p><dl><div><dt>Category</dt><dd data-detail-category></dd></div><div><dt>Priority</dt><dd data-detail-priority></dd></div><div><dt>Date &amp; time</dt><dd data-detail-time></dd></div><div><dt>Status</dt><dd data-detail-status></dd></div><div data-related-block hidden><dt>Related event</dt><dd data-detail-related></dd></div></dl></div><div class="nc-dialog-footer"><button type="button" class="nc-secondary" data-close-details>Close</button><button type="button" class="nc-primary" data-mark-read>Mark as read</button></div></dialog>
</div>
</main></div></body></html>
