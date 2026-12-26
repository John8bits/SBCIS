<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOException;

final class MunicipalityPictureSchema
{
    public static function prepare(PDO $database): ?string
    {
        try {
            $required = ['municipality_dataset_rows.source_no', 'municipality_workbook_images.image_bytes',
                'municipality_workbook_images.related_groups'];
            $columns = $database->query("SELECT CONCAT(TABLE_NAME, '.', COLUMN_NAME)
                FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME IN ('municipality_dataset_rows', 'municipality_workbook_images')")
                ->fetchAll(PDO::FETCH_COLUMN);
            if (!array_diff($required, $columns)) {
                return null;
            }
            if ($database->inTransaction()) {
                return 'Preview the workbook again to prepare picture storage before applying the import.';
            }

            $database->exec("CREATE TABLE IF NOT EXISTS municipality_workbook_images (
                image_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                import_id BIGINT UNSIGNED NOT NULL,
                group_key CHAR(64) NOT NULL,
                source_row INT UNSIGNED NOT NULL,
                mime ENUM('image/png','image/jpeg') NOT NULL,
                image_bytes MEDIUMBLOB NOT NULL,
                related_groups JSON NULL,
                KEY idx_municipality_workbook_image_group (import_id, group_key),
                CONSTRAINT fk_municipality_workbook_image_import FOREIGN KEY (import_id)
                    REFERENCES municipality_dataset_imports(import_id),
                CHECK (OCTET_LENGTH(image_bytes) BETWEEN 1 AND 5242880)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            self::addColumn($database, 'municipality_dataset_rows', 'source_no', "VARCHAR(64) NOT NULL DEFAULT ''");
            self::addColumn($database, 'municipality_workbook_images', 'related_groups', 'JSON NULL');
            return null;
        } catch (PDOException $exception) {
            error_log('Municipality picture schema: ' . $exception->getMessage());
            return 'Apply database/municipality_workbook_images.sql and, if needed, database/municipality_workbook_picture_scope.sql before importing pictures.';
        }
    }

    private static function addColumn(PDO $database, string $table, string $column, string $definition): void
    {
        $query = $database->prepare('SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $query->execute([$table, $column]);
        if ($query->fetchColumn() !== false) {
            return;
        }
        try {
            $database->exec("ALTER TABLE $table ADD COLUMN $column $definition");
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1060) {
                throw $exception;
            }
        }
    }
}
