<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/config/bootstrap.php';

use App\Database\Connection;
use App\Services\AdminNotificationService;
use App\Support\AdminSession;

$db = Connection::get();
$adminId = (int) $db->query("SELECT admin_id FROM admins WHERE role='super_admin' ORDER BY admin_id LIMIT 1")->fetchColumn();
if ($adminId < 1) throw new RuntimeException('A super administrator is needed for this integration check.');
$service = new AdminNotificationService($db);
$before = $service->summary($adminId);
$eventId = 'rollback-check-' . bin2hex(random_bytes(12));
$db->beginTransaction();
try {
    AdminNotificationService::emit($db, 'database_failure', $eventId,
        'Rollback-only notification check', 'This record is rolled back before the test ends.');
    AdminNotificationService::emit($db, 'database_failure', $eventId,
        'Rollback-only notification check', 'This record is rolled back before the test ends.');
    $after = $service->summary($adminId);
    if ($after['total'] !== $before['total'] + 1 || $after['unread'] !== $before['unread'] + 1 ||
        $after['critical'] !== $before['critical'] + 1) throw new RuntimeException('Counts or deduplication failed.');
    $history = $service->history($adminId, ['search' => 'Rollback-only notification check',
        'category' => 'Database', 'priority' => 'critical', 'status' => 'unread']);
    if ($history['total'] !== 1) throw new RuntimeException('History filters failed.');
    $id = (int) $history['rows'][0]['notification_id'];
    if (!$service->markRead($adminId, $id)) throw new RuntimeException('Mark as read failed.');
    if ($service->summary($adminId)['unread'] !== $before['unread']) throw new RuntimeException('Unread count failed.');
    if (!$service->markRead($adminId, $id)) throw new RuntimeException('Repeated mark as read should be safe.');
    AdminNotificationService::emit($db, 'database_failure', $eventId . '-second',
        'Second rollback-only notification', 'This is also rolled back.');
    $service->markAllRead($adminId);
    if ($service->summary($adminId)['unread'] !== 0) throw new RuntimeException('Mark all as read failed.');
    $service->savePreferences($adminId, ['import_success' => 1]);
    $preferences = $service->preferences($adminId);
    if (!$preferences['import_success'] || $preferences['gis_success'] || !$preferences['database_failure']) {
        throw new RuntimeException('Preferences did not persist or mandatory alerts were disabled.');
    }
} finally {
    $db->rollBack();
}
if ($service->summary($adminId) !== $before) throw new RuntimeException('The integration check changed active notifications.');
$admin = $db->query("SELECT admin_id,email,password,role FROM admins WHERE admin_id=$adminId")->fetch(PDO::FETCH_ASSOC);
ini_set('session.save_path', sys_get_temp_dir());
AdminSession::establish($admin);
$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
require dirname(__DIR__) . '/views/admin/notification_center.php';
$page = ob_get_clean();
if (!str_contains($page, 'Notification history') || !str_contains($page, 'Notification preferences') ||
    !str_contains($page, 'Total Notifications')) throw new RuntimeException('Notification page did not render.');
AdminSession::invalidate();
echo "Notification storage, counts, filters, preferences, read status, deduplication, and page render passed.\n";
