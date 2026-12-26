<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;
use ZipArchive;

/** Adds the drawing parts OpenSpout does not write for the municipal Image column. */
final class MunicipalityExcelImages
{
    public const ROW_HEIGHT = 72;
    private const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public function __construct(private PDO $database) {}

    public function embed(string $path, array $drawings, array $pictureColumns = []): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new RuntimeException('Unable to open the Excel export for pictures.');
        try {
            $types = '<Default Extension="png" ContentType="image/png"/><Default Extension="jpeg" ContentType="image/jpeg"/>';
            $query = $this->database->prepare('SELECT image_bytes FROM municipality_workbook_images WHERE image_id=?');
            $media = [];
            foreach ($drawings as $sheet => $rows) {
                $anchors = $relationships = '';
                $position = 0;
                foreach ($rows as $row => $images) {
                    $columns = min(count($images), 3);
                    $width = intdiv(216, $columns);
                    $height = intdiv(90, (int) ceil(count($images) / $columns));
                    foreach ($images as $index => $image) {
                        $imageId = (int) $image['image_id'];
                        if (!isset($media[$imageId])) {
                            $query->execute([$imageId]);
                            $bytes = $query->fetchColumn();
                            $size = $bytes === false ? false : @getimagesizefromstring($bytes);
                            if (!$size) continue;
                            $extension = $image['mime'] === 'image/png' ? 'png' : 'jpeg';
                            $filename = "municipality-$imageId.$extension";
                            $this->put($zip, "xl/media/$filename", $bytes);
                            $media[$imageId] = [$filename, $size];
                        }
                        [$filename, $size] = $media[$imageId];
                        $id = ++$position;
                        $relationships .= $this->relationship($id, 'image', "../media/$filename");
                        $scale = min(max(1, $width - 4) / $size[0], max(1, $height - 4) / $size[1], 1);
                        $anchors .= $this->anchor($id, $row - 1, $pictureColumns[$sheet] ?? 12,
                            2 + $index % $columns * $width,
                            2 + intdiv($index, $columns) * $height, $size[0] * $scale, $size[1] * $scale);
                    }
                }
                if ($anchors === '') continue;
                $this->put($zip, "xl/drawings/drawing$sheet.xml",
                    '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing"'
                    . ' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="' . self::REL . '">'
                    . $anchors . '</xdr:wsDr>');
                $this->put($zip, "xl/drawings/_rels/drawing$sheet.xml.rels", $this->rels($relationships));
                $this->put($zip, "xl/worksheets/_rels/sheet$sheet.xml.rels",
                    $this->rels($this->relationship(1, 'drawing', "../drawings/drawing$sheet.xml")));
                $this->append($zip, "xl/worksheets/sheet$sheet.xml", '</worksheet>',
                    '<drawing xmlns:r="' . self::REL . '" r:id="rId1"/>');
                $types .= '<Override PartName="/xl/drawings/drawing' . $sheet . '.xml"'
                    . ' ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
            }
            $this->append($zip, '[Content_Types].xml', '</Types>', $types);
        } finally {
            if (!$zip->close()) throw new RuntimeException('Unable to save Excel pictures.');
        }
    }

    private function anchor(int $id, int $row, int $column, int $x, int $y, float $width, float $height): string
    {
        $x *= 9525;
        $y *= 9525;
        $cx = max(1, (int) round($width * 9525));
        $cy = max(1, (int) round($height * 9525));
        return '<xdr:oneCellAnchor><xdr:from><xdr:col>' . $column . '</xdr:col><xdr:colOff>' . $x . '</xdr:colOff>'
            . '<xdr:row>' . $row . '</xdr:row><xdr:rowOff>' . $y . '</xdr:rowOff></xdr:from>'
            . '<xdr:ext cx="' . $cx . '" cy="' . $cy . '"/><xdr:pic><xdr:nvPicPr><xdr:cNvPr id="' . $id
            . '" name="Borehole image ' . $id . '"/><xdr:cNvPicPr/></xdr:nvPicPr><xdr:blipFill><a:blip r:embed="rId'
            . $id . '"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill><xdr:spPr>'
            . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:oneCellAnchor>';
    }

    private function relationship(int $id, string $type, string $target): string
    {
        return '<Relationship Id="rId' . $id . '" Type="' . self::REL . '/' . $type . '" Target="' . $target . '"/>';
    }

    private function rels(string $relationships): string
    {
        return '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $relationships . '</Relationships>';
    }

    private function append(ZipArchive $zip, string $name, string $end, string $content): void
    {
        $xml = $zip->getFromName($name);
        if ($xml === false || !str_contains($xml, $end)) throw new RuntimeException("Invalid Excel part $name.");
        $this->put($zip, $name, str_replace($end, $content . $end, $xml));
    }

    private function put(ZipArchive $zip, string $name, string $contents): void
    {
        if (!$zip->addFromString($name, $contents)) throw new RuntimeException("Unable to write Excel part $name.");
    }
}
