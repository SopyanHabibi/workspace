<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use SimpleXMLElement;
use Throwable;
use ZipArchive;

class DocumentPreviewer
{
    private const MAX_SHEETS = 5;
    private const MAX_ROWS = 200;
    private const MAX_COLS = 30;
    private const MAX_SLIDES = 80;
    private const MAX_LINES_PER_SLIDE = 60;
    private const MAX_XML_BYTES = 5 * 1024 * 1024;
    private const MAX_TEXT_LENGTH = 500;

    private const NS_A = 'http://schemas.openxmlformats.org/drawingml/2006/main';
    private const NS_P = 'http://schemas.openxmlformats.org/presentationml/2006/main';
    private const NS_R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    // ---------------------------------------------------------------- Spreadsheet

    public function spreadsheet(string $path, string $ext): array
    {
        if (strtolower($ext) === 'csv') {
            return $this->csv($path);
        }

        $reader = IOFactory::createReaderForFile($path);

        // Baca +1 baris/kolom untuk mendeteksi apakah data terpotong.
        $reader->setReadFilter(new class (self::MAX_ROWS + 1, self::MAX_COLS + 1) implements IReadFilter {
            public function __construct(
                private int $maxRow,
                private int $maxCol,
            ) {}

            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                return $row <= $this->maxRow
                    && Coordinate::columnIndexFromString($columnAddress) <= $this->maxCol;
            }
        });

        $book = $reader->load($path);
        $sheets = [];
        $visible = 0;

        foreach ($book->getAllSheets() as $sheet) {
            if ($sheet->getSheetState() !== Worksheet::SHEETSTATE_VISIBLE) {
                continue;
            }

            $visible++;

            if (count($sheets) < self::MAX_SHEETS) {
                $sheets[] = $this->readSheet($sheet);
            }
        }

        $book->disconnectWorksheets();

        return [
            'type' => 'spreadsheet',
            'sheets' => $sheets,
            'more_sheets' => $visible > self::MAX_SHEETS,
        ];
    }

    private function readSheet(Worksheet $sheet): array
    {
        $highestRow = $sheet->getHighestDataRow();
        $highestCol = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        $rowLimit = min($highestRow, self::MAX_ROWS);
        $colLimit = min($highestCol, self::MAX_COLS);

        $rows = [];

        for ($r = 1; $r <= $rowLimit; $r++) {
            $line = [];

            for ($c = 1; $c <= $colLimit; $c++) {
                $line[] = $this->cellText($sheet->getCell([$c, $r]));
            }

            $rows[] = $line;
        }

        while ($rows && ! array_filter($rows[array_key_last($rows)], static fn ($v) => $v !== '')) {
            array_pop($rows);
        }

        return [
            'name' => $this->clean($sheet->getTitle()),
            'rows' => $rows,
            'truncated_rows' => $highestRow > self::MAX_ROWS,
            'truncated_cols' => $highestCol > self::MAX_COLS,
        ];
    }

    private function cellText(Cell $cell): string
    {
        try {
            if ($cell->isFormula()) {
                // Pakai nilai tersimpan terakhir agar tidak menghitung ulang rumus berat.
                $value = $cell->getOldCalculatedValue();

                if (is_bool($value)) {
                    return $value ? 'TRUE' : 'FALSE';
                }

                return is_scalar($value) ? $this->clean((string) $value) : '';
            }

            return $this->clean((string) $cell->getFormattedValue());
        } catch (Throwable) {
            return '';
        }
    }

    private function csv(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('File CSV tidak bisa dibuka.');
        }

        try {
            $first = fgets($handle);

            if ($first === false) {
                return ['type' => 'spreadsheet', 'sheets' => [], 'more_sheets' => false];
            }

            rewind($handle);

            $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            $rows = [];
            $truncatedRows = false;
            $widest = 0;

            while (($line = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
                if (count($rows) >= self::MAX_ROWS) {
                    $truncatedRows = true;
                    break;
                }

                $widest = max($widest, count($line));
                $rows[] = array_map(
                    fn ($v) => $this->clean((string) $v),
                    array_slice($line, 0, self::MAX_COLS),
                );
            }
        } finally {
            fclose($handle);
        }

        if (isset($rows[0][0])) {
            $rows[0][0] = trim(ltrim($rows[0][0], "\xEF\xBB\xBF"));
        }

        $width = min($widest, self::MAX_COLS);
        $rows = array_map(static fn ($row) => array_pad($row, $width, ''), $rows);

        return [
            'type' => 'spreadsheet',
            'sheets' => [[
                'name' => 'CSV',
                'rows' => $rows,
                'truncated_rows' => $truncatedRows,
                'truncated_cols' => $widest > self::MAX_COLS,
            ]],
            'more_sheets' => false,
        ];
    }

    // --------------------------------------------------------------- Presentation

    public function presentation(string $path): array
    {
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new RuntimeException('File PPTX tidak valid.');
        }

        try {
            $files = $this->slideFiles($zip);
            $slides = [];

            foreach (array_slice($files, 0, self::MAX_SLIDES) as $i => $file) {
                $slides[] = $this->parseSlide($zip, $file, $i + 1);
            }

            return [
                'type' => 'presentation',
                'slides' => $slides,
                'total' => count($files),
                'truncated' => count($files) > self::MAX_SLIDES,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array<int, string>
     */
    private function slideFiles(ZipArchive $zip): array
    {
        $files = [];

        try {
            $map = [];

            foreach ($this->xp($this->xml($zip, 'ppt/_rels/presentation.xml.rels'), '//*[local-name()="Relationship"]') as $rel) {
                $map[(string) $rel['Id']] = (string) $rel['Target'];
            }

            foreach ($this->xp($this->xml($zip, 'ppt/presentation.xml'), '//p:sldId') as $id) {
                $rid = (string) $id->attributes(self::NS_R)['id'];

                if (isset($map[$rid])) {
                    $files[] = $this->resolve('ppt', $map[$rid]);
                }
            }
        } catch (Throwable) {
            $files = [];
        }

        if ($files !== []) {
            return $files;
        }

        $fallback = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);

            if (preg_match('#^ppt/slides/slide(\d+)\.xml$#', $name, $m)) {
                $fallback[(int) $m[1]] = $name;
            }
        }

        ksort($fallback);

        return array_values($fallback);
    }

    private function parseSlide(ZipArchive $zip, string $file, int $number): array
    {
        $title = null;
        $paragraphs = [];

        try {
            $xml = $this->xml($zip, $file);

            foreach ($this->xp($xml, '//p:sp') as $sp) {
                $ph = $this->xp($sp, './p:nvSpPr/p:nvPr/p:ph')[0] ?? null;
                $type = $ph ? (string) $ph['type'] : '';
                $lines = $this->paragraphs($sp);

                if ($lines === []) {
                    continue;
                }

                if ($title === null && in_array($type, ['title', 'ctrTitle'], true)) {
                    $title = implode(' ', $lines);
                } elseif (! in_array($type, ['sldNum', 'dt', 'ftr'], true)) {
                    array_push($paragraphs, ...$lines);
                }
            }

            foreach ($this->xp($xml, '//a:tbl/a:tr') as $tr) {
                $cells = [];

                foreach ($this->xp($tr, './a:tc') as $tc) {
                    $cells[] = trim(implode(' ', array_map('strval', $this->xp($tc, './/a:t'))));
                }

                if (array_filter($cells, static fn ($c) => $c !== '')) {
                    $paragraphs[] = implode(' | ', $cells);
                }
            }
        } catch (Throwable) {
            // Slide tidak terbaca: dikembalikan sebagai slide kosong.
        }

        return [
            'number' => $number,
            'title' => $title !== null ? $this->clean($title) : null,
            'paragraphs' => array_map(
                fn ($p) => $this->clean($p),
                array_slice($paragraphs, 0, self::MAX_LINES_PER_SLIDE),
            ),
            'notes' => $this->notes($zip, $file),
        ];
    }

    private function notes(ZipArchive $zip, string $slideFile): ?string
    {
        try {
            $relsFile = dirname($slideFile) . '/_rels/' . basename($slideFile) . '.rels';

            foreach ($this->xp($this->xml($zip, $relsFile), '//*[local-name()="Relationship"]') as $rel) {
                if (! str_ends_with((string) $rel['Type'], '/notesSlide')) {
                    continue;
                }

                $notes = $this->xml($zip, $this->resolve(dirname($slideFile), (string) $rel['Target']));
                $lines = [];

                foreach ($this->xp($notes, '//p:sp[./p:nvSpPr/p:nvPr/p:ph[@type="body"]]') as $sp) {
                    array_push($lines, ...$this->paragraphs($sp));
                }

                return $lines ? $this->clean(implode("\n", $lines)) : null;
            }
        } catch (Throwable) {
            // Slide tidak memiliki catatan pembicara.
        }

        return null;
    }

    // -------------------------------------------------------------------- Helper

    /**
     * @return array<int, string>
     */
    private function paragraphs(SimpleXMLElement $node): array
    {
        $lines = [];

        foreach ($this->xp($node, './/a:p') as $p) {
            $text = trim(implode('', array_map('strval', $this->xp($p, './/a:t'))));

            if ($text !== '') {
                $lines[] = $text;
            }
        }

        return $lines;
    }

    private function xml(ZipArchive $zip, string $name): SimpleXMLElement
    {
        $stat = $zip->statName($name);

        if ($stat === false || $stat['size'] > self::MAX_XML_BYTES) {
            throw new RuntimeException("Bagian {$name} tidak ada atau terlalu besar.");
        }

        $content = $zip->getFromName($name);

        if ($content === false) {
            throw new RuntimeException("Gagal membaca {$name}.");
        }

        $xml = simplexml_load_string(
            $content,
            SimpleXMLElement::class,
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING,
        );

        if ($xml === false) {
            throw new RuntimeException("Gagal mem-parsing XML {$name}.");
        }

        return $xml;
    }

    /**
     * @return array<int, SimpleXMLElement>
     */
    private function xp(SimpleXMLElement $node, string $expr): array
    {
        $node->registerXPathNamespace('a', self::NS_A);
        $node->registerXPathNamespace('p', self::NS_P);
        $node->registerXPathNamespace('r', self::NS_R);

        return $node->xpath($expr) ?: [];
    }

    private function resolve(string $baseDir, string $target): string
    {
        if (str_starts_with($target, '/')) {
            return ltrim($target, '/');
        }

        $parts = explode('/', $baseDir);

        foreach (explode('/', $target) as $segment) {
            if ($segment === '..') {
                array_pop($parts);
            } elseif ($segment !== '.' && $segment !== '') {
                $parts[] = $segment;
            }
        }

        return implode('/', $parts);
    }

    private function clean(string $value): string
    {
        $value = trim($value);

        if (! mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', 'ISO-8859-1');
        }

        return mb_substr($value, 0, self::MAX_TEXT_LENGTH);
    }
}