<?php

namespace App\Exports;

use App\Services\Import\ModuleCatalog;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class TemplateExport implements Export, WithMultipleSheets
{
    public function __construct(private string $module)
    {
    }

    public function sheets(): array
    {
        $definition = ModuleCatalog::get($this->module);

        return [
            new class($definition) implements FromArray, WithTitle {
                public function __construct(private array $definition)
                {
                }

                public function array(): array
                {
                    return array_merge([$this->definition['headings']], $this->definition['examples']);
                }

                public function title(): string
                {
                    return 'Data';
                }
            },
            new class($definition) implements FromArray, WithTitle {
                public function __construct(private array $definition)
                {
                }

                public function array(): array
                {
                    $rows = [
                        ['Instructions'],
                        ['Fill the Data sheet only. Keep the heading row unchanged.'],
                        ['Required fields: '.implode(', ', $this->definition['required'])],
                        ['Accepted file formats: .xlsx, .xls, .csv'],
                    ];

                    foreach ($this->definition['instructions'] as $instruction) {
                        $rows[] = [$instruction];
                    }

                    return $rows;
                }

                public function title(): string
                {
                    return 'Instructions';
                }
            },
        ];
    }
}
