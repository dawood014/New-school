<?php

namespace App\Exports;

use App\Models\ImportBatch;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ErrorReportExport implements Export, FromArray, WithHeadings
{
    public function __construct(private ImportBatch $batch)
    {
    }

    public function headings(): array
    {
        return ['Excel Row', 'Field', 'Error', 'Record'];
    }

    public function array(): array
    {
        $rows = [];

        foreach ($this->batch->rows()->whereIn('status', ['invalid', 'failed', 'duplicate'])->orderBy('row_number')->get() as $row) {
            $errors = $row->errors ?: [['field' => 'row', 'message' => ucfirst($row->status)]];
            foreach ($errors as $error) {
                $rows[] = [
                    $row->row_number,
                    $error['field'] ?? 'row',
                    $error['message'] ?? 'Invalid row',
                    json_encode($row->payload),
                ];
            }
        }

        return $rows;
    }
}
