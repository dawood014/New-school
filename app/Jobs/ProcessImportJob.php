<?php

namespace App\Jobs;

use App\Models\ImportBatch;
use App\Services\Import\ImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessImportJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $batchId)
    {
    }

    public function handle(ImportService $imports): void
    {
        $batch = ImportBatch::query()->find($this->batchId);
        if (! $batch || $batch->status === 'completed') {
            return;
        }

        try {
            $imports->process($batch);
        } catch (\Throwable $e) {
            $batch->update([
                'status' => 'failed',
                'notes' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
