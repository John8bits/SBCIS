<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use Throwable;

final class AdminNotificationService
{
    public const EVENTS = [
        'import_success' => ['Database', 'info', false, 'Successful data imports'],
        'import_failure' => ['Database', 'critical', true, 'Failed data imports'],
        'data_validation' => ['Database', 'warning', false, 'Data validation issues'],
        'database_failure' => ['Database', 'critical', true, 'Database connection failures'],
        'gis_success' => ['GIS', 'info', false, 'Successful interpolation processing'],
        'gis_failure' => ['GIS', 'critical', true, 'Failed interpolation processing'],
        'gis_error' => ['GIS', 'critical', true, 'GIS processing errors'],
        'gis_update' => ['GIS', 'info', false, 'Important GIS data updates'],
        'login_repeated' => ['Security', 'warning', true, 'Repeated unsuccessful sign-ins'],
        'security_event' => ['Security', 'critical', true, 'Suspicious access activity'],
        'admin_created' => ['Administrator', 'info', false, 'Administrator account creation'],
        'admin_removed' => ['Administrator', 'warning', false, 'Administrator account removal'],
        'admin_changed' => ['Administrator', 'info', false, 'Administrator account changes'],
    ];

    public function __construct(private PDO $db)
    {
    }

    public static function emit(?PDO $db, string $type, string $eventId, string $title,
        string $description, ?string $relatedEvent = null, ?string $occurredAt = null): bool
    {
        if (!$db || !isset(self::EVENTS[$type])) return false;
        try {
            [$category, $priority, $mandatory] = self::EVENTS[$type];
            $recipients = $db->prepare('SELECT a.admin_id, COALESCE(p.enabled, 1) AS enabled
                FROM admins a LEFT JOIN admin_notification_preferences p
                ON p.admin_id=a.admin_id AND p.event_type=:event_type WHERE a.role=\'super_admin\'');
            $recipients->execute([':event_type' => $type]);
            $insert = $db->prepare('INSERT IGNORE INTO admin_notifications
                (recipient_admin_id,event_key,event_type,category,priority,title,description,related_event,occurred_at)
                VALUES (?,?,?,?,?,?,?,?,?)');
            $key = hash('sha256', $type . '|' . $eventId);
            foreach ($recipients as $recipient) {
                if (!$mandatory && !(bool)$recipient['enabled']) continue;
                $insert->execute([(int)$recipient['admin_id'], $key, $type, $category, $priority,
                    mb_substr($title, 0, 180), $description, $relatedEvent === null ? null : mb_substr($relatedEvent, 0, 255),
                    $occurredAt ?? gmdate('Y-m-d H:i:s')]);
            }
            return true;
        } catch (Throwable $error) {
            // Notification availability must never roll back a completed domain action.
            error_log('Admin notification delivery failed: ' . $error->getMessage());
            return false;
        }
    }

    private static function outagePath(): string
    {
        return sys_get_temp_dir() . '/sbcis-admin-notification-' .
            substr(hash('sha256', dirname(__DIR__, 2)), 0, 16) . '.json';
    }

    public static function queueDatabaseFailure(): void
    {
        try {
            $path = self::outagePath();
            if (!is_dir(dirname($path))) mkdir(dirname($path), 0700, true);
            $handle = @fopen($path, 'x');
            if (!$handle) return; // One event per unresolved outage.
            try {
                fwrite($handle, json_encode(['id' => bin2hex(random_bytes(16)),
                    'at' => gmdate('Y-m-d H:i:s')], JSON_THROW_ON_ERROR));
            } finally {
                fclose($handle);
            }
        } catch (Throwable $error) {
            error_log('Database outage notification queue failed: ' . $error->getMessage());
        }
    }

    public static function flushDatabaseFailure(PDO $db): void
    {
        $path = self::outagePath();
        if (!is_file($path)) return;
        $queued = json_decode((string) @file_get_contents($path), true);
        if (!is_array($queued) || !is_string($queued['id'] ?? null) || !is_string($queued['at'] ?? null)) return;
        if (self::emit($db, 'database_failure', 'database-outage-' . $queued['id'],
            'Database connection failure', 'The application could not connect to the database. Connectivity has since returned.',
            'Database connection', $queued['at'])) {
            @unlink($path);
        }
    }

    public function preferences(int $adminId): array
    {
        $values = array_fill_keys(array_keys(self::EVENTS), true);
        $query = $this->db->prepare('SELECT event_type,enabled FROM admin_notification_preferences WHERE admin_id=?');
        $query->execute([$adminId]);
        foreach ($query as $row) {
            $type = (string)$row['event_type'];
            if (isset(self::EVENTS[$type]) && !self::EVENTS[$type][2]) $values[$type] = (bool)$row['enabled'];
        }
        return $values;
    }

    public function savePreferences(int $adminId, array $enabled): void
    {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) $this->db->beginTransaction();
        try {
            $save = $this->db->prepare('INSERT INTO admin_notification_preferences (admin_id,event_type,enabled)
                VALUES (?,?,?) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled)');
            foreach (self::EVENTS as $type => [, , $mandatory]) {
                if ($mandatory) continue;
                $save->execute([$adminId, $type, isset($enabled[$type]) ? 1 : 0]);
            }
            if ($ownsTransaction) $this->db->commit();
        } catch (Throwable $error) {
            if ($ownsTransaction && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function summary(int $adminId): array
    {
        $query = $this->db->prepare('SELECT COUNT(*) AS total,
            SUM(read_at IS NULL) AS unread, SUM(priority=\'critical\') AS critical
            FROM admin_notifications WHERE recipient_admin_id=?');
        $query->execute([$adminId]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        return ['total' => (int)$row['total'], 'unread' => (int)$row['unread'],
            'critical' => (int)$row['critical']];
    }

    public function history(int $adminId, array $filters): array
    {
        $where = ['recipient_admin_id=:admin_id'];
        $params = [':admin_id' => $adminId];
        foreach (['category' => ['Database','GIS','Security','Administrator'],
            'priority' => ['info','warning','critical']] as $field => $allowed) {
            if (in_array($filters[$field] ?? '', $allowed, true)) {
                $where[] = "$field=:$field";
                $params[":$field"] = $filters[$field];
            }
        }
        if (($filters['status'] ?? '') === 'read') $where[] = 'read_at IS NOT NULL';
        if (($filters['status'] ?? '') === 'unread') $where[] = 'read_at IS NULL';
        if (($filters['search'] ?? '') !== '') {
            $where[] = '(title LIKE :search OR description LIKE :search_body)';
            $term = '%' . str_replace(['\\','%','_'], ['\\\\','\\%','\\_'], mb_substr($filters['search'], 0, 100)) . '%';
            $params[':search'] = $params[':search_body'] = $term;
        }
        $condition = implode(' AND ', $where);
        $count = $this->db->prepare("SELECT COUNT(*) FROM admin_notifications WHERE $condition");
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $page = max(1, (int)($filters['page'] ?? 1));
        $perPage = 10;
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $pages);
        $direction = ($filters['sort'] ?? '') === 'oldest' ? 'ASC' : 'DESC';
        $query = $this->db->prepare("SELECT notification_id,event_type,category,priority,title,description,
            related_event,occurred_at,read_at FROM admin_notifications WHERE $condition
            ORDER BY occurred_at $direction,notification_id $direction LIMIT :limit OFFSET :offset");
        foreach ($params as $name => $value) $query->bindValue($name, $value);
        $query->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $query->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $query->execute();
        return ['rows' => $query->fetchAll(PDO::FETCH_ASSOC), 'total' => $total,
            'page' => $page, 'pages' => $pages];
    }

    public function markRead(int $adminId, int $notificationId): bool
    {
        $query = $this->db->prepare('UPDATE admin_notifications SET read_at=COALESCE(read_at,UTC_TIMESTAMP())
            WHERE notification_id=? AND recipient_admin_id=?');
        $query->execute([$notificationId, $adminId]);
        if ($query->rowCount() > 0) return true;
        $exists = $this->db->prepare('SELECT 1 FROM admin_notifications WHERE notification_id=? AND recipient_admin_id=?');
        $exists->execute([$notificationId, $adminId]);
        return (bool) $exists->fetchColumn();
    }

    public function markAllRead(int $adminId): void
    {
        $query = $this->db->prepare('UPDATE admin_notifications SET read_at=UTC_TIMESTAMP()
            WHERE recipient_admin_id=? AND read_at IS NULL');
        $query->execute([$adminId]);
    }
}
