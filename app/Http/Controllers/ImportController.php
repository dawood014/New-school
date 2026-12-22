<?php

namespace App\Http\Controllers;

use App\Exports\ErrorReportExport;
use App\Exports\TemplateExport;
use App\Jobs\ProcessImportJob;
use App\Models\ImportBatch;
use App\Services\Import\ImportService;
use App\Services\Import\ModuleCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function history(Request $request): View
    {
        abort_unless($request->user()->hasPermission('imports.history'), 403);

        $batches = ImportBatch::query()
            ->with('uploader')
            ->when(! $request->user()->hasRole(['super_admin', 'school_admin']), fn ($q) => $q->where('uploaded_by', $request->user()->id))
            ->latest()
            ->paginate(20);

        return view('imports.history', compact('batches'));
    }

    public function create(Request $request, string $module): View
    {
        ModuleCatalog::authorize($request->user(), $module);

        return view('imports.create', [
            'module' => $module,
            'definition' => ModuleCatalog::get($module),
        ]);
    }

    public function template(Request $request, string $module, string $format): BinaryFileResponse|StreamedResponse|Response
    {
        ModuleCatalog::authorize($request->user(), $module);
        $definition = ModuleCatalog::get($module);
        $filename = $module.'-template.'.$format;

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($definition) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, $definition['headings']);
                foreach ($definition['examples'] as $example) {
                    fputcsv($handle, $example);
                }
                fclose($handle);
            }, $filename, ['Content-Type' => 'text/csv']);
        }

        abort_unless($format === 'xlsx', 404);

        return Excel::download(new TemplateExport($module), $filename);
    }

    public function store(Request $request, string $module, ImportService $imports): RedirectResponse
    {
        ModuleCatalog::authorize($request->user(), $module);

        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:xlsx,xls,csv,txt', 'mimetypes:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,application/zip,text/csv,text/plain,application/csv,application/octet-stream'],
            'duplicate_strategy' => ['required', 'in:skip,update,stop'],
        ]);

        $extension = strtolower($request->file('file')->getClientOriginalExtension());
        abort_unless(in_array($extension, ['xlsx', 'xls', 'csv', 'txt'], true), 422);

        $batch = $imports->createPreview($module, $data['file'], $request->user(), $data['duplicate_strategy']);

        return redirect()->route('imports.preview', $batch);
    }

    public function preview(Request $request, ImportBatch $batch): View
    {
        $this->authorizeBatch($request, $batch);

        return view('imports.preview', [
            'batch' => $batch->load('uploader'),
            'rows' => $batch->rows()->orderBy('row_number')->paginate(50),
            'definition' => ModuleCatalog::get($batch->module),
        ]);
    }

    public function confirm(Request $request, ImportBatch $batch, ImportService $imports): RedirectResponse
    {
        $this->authorizeBatch($request, $batch);
        $data = $request->validate([
            'duplicate_strategy' => ['required', 'in:skip,update,stop'],
            'confirm_token' => ['required', 'string'],
        ]);

        $batch = $imports->confirm($batch, $data['duplicate_strategy'], $data['confirm_token']);

        if ($batch->status === 'preview' && $batch->notes) {
            return redirect()->route('imports.preview', $batch)->with('error', $batch->notes);
        }

        if ($batch->status === 'queued') {
            ProcessImportJob::dispatch($batch->id);

            return redirect()->route('imports.show', $batch)->with('success', 'Import queued. Progress will update as records are processed.');
        }

        $imports->process($batch);

        return redirect()->route('imports.show', $batch)->with('success', 'Import completed.');
    }

    public function show(Request $request, ImportBatch $batch): View
    {
        $this->authorizeBatch($request, $batch, history: true);

        return view('imports.show', [
            'batch' => $batch->load('uploader'),
            'rows' => $batch->rows()->orderBy('row_number')->paginate(50),
        ]);
    }

    public function status(Request $request, ImportBatch $batch): JsonResponse
    {
        $this->authorizeBatch($request, $batch, history: true);

        return response()->json([
            'status' => $batch->status,
            'processed_rows' => $batch->processed_rows,
            'successful_rows' => $batch->successful_rows,
            'failed_rows' => $batch->failed_rows,
            'progress' => $batch->progressPercent(),
        ]);
    }

    public function errors(Request $request, ImportBatch $batch): BinaryFileResponse
    {
        $this->authorizeBatch($request, $batch, history: true);

        return Excel::download(new ErrorReportExport($batch), 'import-'.$batch->id.'-errors.xlsx');
    }

    private function authorizeBatch(Request $request, ImportBatch $batch, bool $history = false): void
    {
        $user = $request->user();
        if ($history && $user->hasPermission('imports.history') && ($user->hasRole(['super_admin', 'school_admin']) || $batch->uploaded_by === $user->id)) {
            return;
        }

        ModuleCatalog::authorize($user, $batch->module);
        abort_unless($user->hasRole(['super_admin', 'school_admin']) || $batch->uploaded_by === $user->id, 403);
    }
}
