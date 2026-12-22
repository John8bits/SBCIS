<?php
declare(strict_types=1);

namespace App\Services;

/** Source transcription only. Preserve the original note, including any unitless dimensions. */
final class WorkbookSbc
{
    public static function dimensions(string $note): array
    {
        $text = strtolower(trim(preg_replace('/\s+/', ' ', $note)));
        $depth = $width = null;
        $limit = false;
        // Never use sample depth as embedment or turn inequalities into fixed dimensions.
        if (preg_match('/(?:^|[,\s-])(\d+(?:\.\d+)?)\s*m\s*(?:embedment(?: depth)?|embeded)$/D', $text, $match)
            || preg_match('/^footing depth:\s*(\d+(?:\.\d+)?)\s*m below ground level$/D', $text, $match)) {
            $depth = $match[1];
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*m footing\b/', $text, $match)) {
            $width = $match[1];
        } elseif (preg_match('/(?:not more than|less than or equal to)\s*(\d+(?:\.\d+)?)\s*m(?:eters)?\b/', $text, $match)
            || preg_match('/^applicable only to a width of (\d+(?:\.\d+)?)\s*m equal or less$/D', $text, $match)) {
            $width = $match[1];
            $limit = true;
        }
        return [$depth, $width, (int)$limit];
    }
}
