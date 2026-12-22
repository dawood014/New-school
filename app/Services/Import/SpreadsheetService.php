<?php

namespace App\Services\Import;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

class SpreadsheetService
{
    public function read(UploadedFile|string $file): array
    {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($extension, ['csv', 'txt'], true)) {
            return $this->readCsv($path);
        }

        return $this->readSpreadsheet($path);
    }

    public function writeCsv(string $path, array $headings, array $examples): void
    {
        $handle = fopen($path, 'w');
        fputcsv($handle, $headings);
        foreach ($examples as $example) {
            fputcsv($handle, $example);
        }
        fclose($handle);
    }

    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return [];
        }

        $headings = [];
        $rows = [];
        $rowNumber = 0;

        while (($values = fgetcsv($handle)) !== false) {
            $rowNumber++;
            $values = array_map(fn ($value) => $this->normalizeCell($value), $values);

            if ($rowNumber === 1) {
                $headings = array_map(fn ($heading) => $this->normalizeHeading((string) $heading), $values);
                continue;
            }

            if ($this->rowIsEmpty($values)) {
                continue;
            }

            $rows[] = [
                'row_number' => $rowNumber,
                'payload' => $this->payloadFrom($headings, $values),
            ];
        }

        fclose($handle);

        return $rows;
    }

    private function readSpreadsheet(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);

        $info = $reader->listWorksheetInfo($path);
        $sheetName = collect($info)->firstWhere('worksheetName', 'Data')['worksheetName'] ?? ($info[0]['worksheetName'] ?? null);
        $totalRows = (int) (collect($info)->firstWhere('worksheetName', $sheetName)['totalRows'] ?? ($info[0]['totalRows'] ?? 0));

        if ($sheetName) {
            $reader->setLoadSheetsOnly([$sheetName]);
        }

        $headings = [];
        $rows = [];
        $chunkSize = 250;

        for ($start = 1; $start <= max($totalRows, 1); $start += $chunkSize) {
            $end = min($totalRows, $start + $chunkSize - 1);
            $reader->setReadFilter(new class($start, $end) implements IReadFilter {
                public function __construct(private int $start, private int $end)
                {
                }

                public function readCell($columnAddress, $row, $worksheetName = ''): bool
                {
                    return $row === 1 || ($row >= $this->start && $row <= $this->end);
                }
            });

            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getSheetByName('Data') ?: $spreadsheet->getActiveSheet();
            $highestColumn = $sheet->getHighestDataColumn();
            $highestColumnIndex = Coordinate::columnIndexFromString($highestColumn);

            $from = $start === 1 ? 1 : $start;
            for ($rowNumber = $from; $rowNumber <= $end; $rowNumber++) {
                $values = [];
                for ($column = 1; $column <= $highestColumnIndex; $column++) {
                    $values[] = $this->normalizeCell($sheet->getCell([$column, $rowNumber])->getValue());
                }

                if ($rowNumber === 1) {
                    $headings = array_map(fn ($heading) => $this->normalizeHeading((string) $heading), $values);
                    continue;
                }

                if ($this->rowIsEmpty($values)) {
                    continue;
                }

                $rows[] = [
                    'row_number' => $rowNumber,
                    'payload' => $this->payloadFrom($headings, $values),
                ];
            }

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }

        return $rows;
    }

    private function payloadFrom(array $headings, array $values): array
    {
        $payload = [];
        foreach ($headings as $index => $heading) {
            if ($heading === '') {
                continue;
            }
            $payload[$heading] = $values[$index] ?? '';
        }

        return $payload;
    }

    private function normalizeHeading(string $heading): string
    {
        $heading = strtolower(trim($heading));
        $heading = str_replace([' ', '-'], '_', $heading);

        return match ($heading) {
            'admission_no', 'admission_number', 'admission' => 'admission_no',
            'student_name' => 'student_name',
            'dob', 'date_of_birth' => 'date_of_birth',
            'class_name' => 'class',
            'section_name' => 'section',
            default => $heading,
        };
    }

    private function normalizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return trim((string) $value);
    }

    private function rowIsEmpty(array $values): bool
    {
        foreach ($values as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
