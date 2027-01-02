<?php
declare(strict_types=1);

namespace App\Support;

final class SiteWorkbookUpload
{
    public const MAX_BYTES = 4 * 1024 * 1024;

    public static function requestProblem(int $contentLength, string $postLimit): ?string
    {
        $limit = ini_parse_quantity($postLimit);
        if ($limit > 0 && $contentLength > $limit) {
            return self::sizeMessage();
        }
        return null;
    }

    public static function fileProblem(array $file): ?string
    {
        switch ($file['error'] ?? UPLOAD_ERR_NO_FILE) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return self::sizeMessage();
            case UPLOAD_ERR_NO_FILE:
                return 'Choose an Excel workbook (.xlsx) before previewing the import.';
            case UPLOAD_ERR_PARTIAL:
                return 'The upload was interrupted. Choose the file and try again.';
            default:
                return 'The server could not receive the file. Please try again or contact your system administrator.';
        }

        $name = (string) ($file['name'] ?? '');
        if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'xlsx') {
            return 'Choose an Excel workbook ending in .xlsx. Download the SBC Interpolation template if you need the correct format.';
        }
        if (!is_numeric($file['size'] ?? null) || (int) $file['size'] < 1) {
            return 'The selected workbook is empty. Choose a file that contains project measurements.';
        }
        if ((int) $file['size'] > self::MAX_BYTES) {
            return self::sizeMessage();
        }
        return null;
    }

    private static function sizeMessage(): string
    {
        return 'This file is too large for SBC Interpolation (4 MB maximum). Use the project measurement template or split the measurements into smaller files. To import municipality borehole and soil data, open Municipality Data instead.';
    }
}
