<?php

namespace App\Services\Students;

use DOMDocument;
use DOMElement;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use ZipArchive;

final class StudentWorkbookTemplate
{
    public const HEADERS = [
        'branch_id' => 'Filial *',
        'first_name' => 'Ismi *',
        'last_name' => 'Familiyasi *',
        'region_id' => 'Viloyat',
        'locality_id' => 'Shahar yoki tuman',
    ];

    private const LIST_SHEET = 'Tanlovlar';

    public function write(Writer $writer, array $options, Style $header): array
    {
        $regions = $options['regions']->whereNull('region_id')->values();
        $children = $options['regions']->whereNotNull('region_id')->groupBy('region_id');
        $branches = $options['branches']->values()->map(self::label(...));
        $provinces = $regions->map(self::label(...));
        $localities = [];
        $ranges = [
            'LidProBranches' => $this->range('A', 2, max(2, $branches->count() + 1)),
            'LidProRegions' => $this->range('B', 2, max(2, $provinces->count() + 1)),
            'LidProDistricts0' => $this->range('D', 2, 2),
        ];
        $sampleLocality = '';
        foreach ($regions as $index => $region) {
            $direct = $children->get($region->id, collect());
            $districts = $direct->concat($direct->flatMap(fn ($item) => $children->get($item->id, collect())))->map(self::label(...));
            if ($index === 0) {
                $sampleLocality = $districts->first() ?? '';
            }
            $start = count($localities) + 2;
            array_push($localities, ...$districts);
            $ranges['LidProDistricts'.($index + 1)] = $districts->isEmpty()
                ? $ranges['LidProDistricts0']
                : $this->range('C', $start, count($localities) + 1);
        }

        $writer->getCurrentSheet()->setColumnWidthForRange(30, 1, count(self::HEADERS));
        $writer->addRow(Row::fromValues(array_values(self::HEADERS), $header));

        $writer->addNewSheetAndMakeItCurrent()->setName('Namuna')->setColumnWidthForRange(30, 1, count(self::HEADERS));
        $writer->addRow(Row::fromValues(array_values(self::HEADERS), $header));
        $writer->addRow($this->textRow([
            $branches->first() ?? 'Filialni tanlang', 'Madina', 'Rahimova', $provinces->first() ?? '',
            $sampleLocality,
        ]));
        $writer->addRow(Row::fromValues(['Import uchun O‘quvchilar varag‘ini to‘ldiring. Namuna avtomatik yuklanmaydi.']));
        $writer->addRow(Row::fromValues(['Viloyat ixtiyoriy. Uni o‘zgartirsangiz, tuman yoki shaharni qayta tanlang.']));

        $writer->addNewSheetAndMakeItCurrent()->setName(self::LIST_SHEET)->setIsVisible(false);
        $writer->addRow(Row::fromValues(['Filial', 'Viloyat', 'Shahar yoki tuman', '']));
        $rowCount = max($branches->count(), $provinces->count(), count($localities), 1);
        for ($index = 0; $index < $rowCount; $index++) {
            $writer->addRow($this->textRow([$branches[$index] ?? '', $provinces[$index] ?? '', $localities[$index] ?? '', '']));
        }

        return $ranges;
    }

    public function addDropdowns(string $path, array $ranges, int $maxRows): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Excel shablonini ochib bo‘lmadi.');
        }

        try {
            $workbook = $this->xml($zip, 'xl/workbook.xml');
            $root = $workbook->documentElement;
            $names = $workbook->createElementNS($root->namespaceURI, 'definedNames');
            $root->appendChild($names);
            foreach ($ranges as $name => $range) {
                $element = $this->append($names, 'definedName', $range);
                $element->setAttribute('name', $name);
            }

            $worksheet = $this->xml($zip, 'xl/worksheets/sheet1.xml');
            $validations = $this->append($worksheet->documentElement, 'dataValidations');
            $sheetData = $worksheet->getElementsByTagName('sheetData')->item(0);
            $worksheet->documentElement->insertBefore($validations, $sheetData->nextSibling);
            $validations->setAttribute('count', '3');
            $lastRow = $maxRows + 1;
            $rules = [
                "A2:A$lastRow" => ['LidProBranches', 'Ro‘yxatdan filialni tanlang.'],
                "D2:D$lastRow" => ['LidProRegions', 'Ro‘yxatdan viloyatni tanlang.'],
                "E2:E$lastRow" => ['INDIRECT("LidProDistricts"&IFERROR(MATCH($D2,LidProRegions,0),0))', 'Avval viloyatni tanlang.'],
            ];
            foreach ($rules as $cells => [$formula, $message]) {
                $rule = $this->append($validations, 'dataValidation');
                foreach (['type' => 'list', 'sqref' => $cells, 'allowBlank' => '1', 'errorStyle' => 'stop', 'showErrorMessage' => '1', 'error' => $message] as $attribute => $value) {
                    $rule->setAttribute($attribute, $value);
                }
                $this->append($rule, 'formula1', $formula);
            }

            if (! $zip->addFromString('xl/workbook.xml', $workbook->saveXML()) ||
                ! $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet->saveXML())) {
                throw new RuntimeException('Excel ro‘yxatlarini saqlab bo‘lmadi.');
            }
        } finally {
            if (! $zip->close()) {
                throw new RuntimeException('Excel shablonini saqlab bo‘lmadi.');
            }
        }
    }

    private function xml(ZipArchive $zip, string $path): DOMDocument
    {
        $document = new DOMDocument;
        $xml = $zip->getFromName($path);
        if ($xml === false || ! $document->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('Excel shabloni tuzilmasi yaroqsiz.');
        }

        return $document;
    }

    private function append(DOMElement $parent, string $tag, string $text = ''): DOMElement
    {
        $document = $parent->ownerDocument;
        $element = $document->createElementNS($parent->namespaceURI, $tag);
        $element->textContent = $text;
        $parent->appendChild($element);

        return $element;
    }

    private function range(string $column, int $from, int $to): string
    {
        return sprintf("'%s'!\$%s\$%d:\$%s\$%d", self::LIST_SHEET, $column, $from, $column, $to);
    }

    private static function label(object $record): string
    {
        return $record->name.' ['.$record->id.']';
    }

    private function textRow(array $values): Row
    {
        return new Row(array_map(fn (string $value) => new StringCell($value, null), $values));
    }
}
