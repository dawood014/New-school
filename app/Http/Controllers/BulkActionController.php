<?php

namespace App\Http\Controllers;

use App\Services\BulkActionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BulkActionController extends Controller
{
    public function store(Request $request, string $module, BulkActionService $bulk): RedirectResponse|StreamedResponse|View
    {
        $data = $request->validate([
            'action' => ['required', 'in:activate,deactivate,export,print,notify,delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->authorizeModule($request, $module, $data['action']);

        if (in_array($module, ['students', 'parents'], true) && $data['action'] === 'delete') {
            abort(403, ucfirst($module).' records cannot be deleted in bulk.');
        }

        if ($data['action'] === 'export') {
            $headings = $bulk->exportHeadings($module);
            $rows = $bulk->exportRows($module, $data['ids']);

            return response()->streamDownload(function () use ($headings, $rows) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, $headings);
                foreach ($rows as $row) {
                    fputcsv($handle, $row);
                }
                fclose($handle);
            }, $module.'-export.csv', ['Content-Type' => 'text/csv']);
        }

        if ($data['action'] === 'print') {
            return view('print.records', [
                'title' => ucfirst($module).' printout',
                'headings' => $bulk->exportHeadings($module),
                'rows' => $bulk->exportRows($module, $data['ids']),
            ]);
        }

        $message = $bulk->handle($module, $data['action'], $data['ids'], $request->user(), $data['message'] ?? null);

        return back()->with('success', $message);
    }

    private function authorizeModule(Request $request, string $module, string $action): void
    {
        $user = $request->user();
        $permission = match ($module) {
            'students' => $action === 'export' || $action === 'print' ? 'students.view' : 'students.manage',
            'parents' => $action === 'export' || $action === 'print' ? 'parents.view' : 'parents.manage',
            'teachers' => $action === 'export' || $action === 'print' ? 'teachers.view' : 'teachers.manage',
            'classes' => 'classes.manage',
            'subjects' => 'subjects.manage',
            'users' => 'users.manage',
            default => abort(404),
        };

        abort_unless($user->hasPermission($permission), 403);
        if ($action === 'notify') {
            abort_unless($user->hasPermission('notices.manage'), 403);
        }
    }
}
