<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\DisciplineCategory;
use App\Models\DisciplineIncident;
use App\Models\DisciplineReward;
use App\Models\Student;
use App\Services\StudentAccess;
use App\Support\SchoolUnique;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DisciplineController extends Controller
{
    public function __construct(private StudentAccess $access)
    {
    }

    public function index(Request $request): View
    {
        $studentIds = $this->access->studentsFor($request->user())->pluck('id');
        $incidents = DisciplineIncident::query()
            ->with(['student', 'category'])
            ->whereIn('student_id', $studentIds)
            ->when($request->search, fn ($q, $s) => $q->where('title', 'like', "%{$s}%"))
            ->latest('incident_date')
            ->paginate(15)
            ->withQueryString();

        return view('discipline.index', [
            'incidents' => $incidents,
            'categories' => DisciplineCategory::query()->orderBy('name')->get(),
            'students' => $this->access->studentsFor($request->user()),
            'rewards' => DisciplineReward::query()->with('student')->whereIn('student_id', $studentIds)->latest('awarded_on')->paginate(15, ['*'], 'rewards_page')->withQueryString(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('discipline.manage'), 403);
        DisciplineCategory::query()->create($request->validate([
            'name' => ['required', 'string', 'max:100', SchoolUnique::rule('discipline_categories', 'name')],
            'severity' => ['required', 'in:low,medium,high'],
        ]));

        return back()->with('success', 'Category saved.');
    }

    public function updateCategory(Request $request, DisciplineCategory $category): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('discipline.manage'), 403);
        $category->update($request->validate([
            'name' => ['required', 'string', 'max:100', SchoolUnique::rule('discipline_categories', 'name', $category->id)],
            'severity' => ['required', 'in:low,medium,high'],
        ]));

        return back()->with('success', 'Category updated.');
    }

    public function destroyCategory(DisciplineCategory $category): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('discipline.manage'), 403);
        if (DisciplineIncident::query()->where('discipline_category_id', $category->id)->exists()) {
            return back()->with('error', 'This category is used by incidents and cannot be deleted.');
        }

        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    public function storeIncident(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('discipline.manage') || $request->user()->hasRole('teacher'), 403);
        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'discipline_category_id' => ['nullable', 'exists:discipline_categories,id'],
            'incident_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'action_taken' => ['nullable', 'string', 'max:180'],
            'follow_up_on' => ['nullable', 'date'],
            'parent_notified' => ['nullable', 'boolean'],
        ]);
        $student = Student::query()->findOrFail($data['student_id']);
        abort_unless($this->access->canAccess($request->user(), $student), 403);

        $incident = DisciplineIncident::query()->create($data + [
            'parent_notified' => $request->boolean('parent_notified'),
            'recorded_by' => $request->user()->id,
        ]);
        ActivityLog::record('discipline.incident', 'Recorded incident '.$incident->id.' for student '.$student->id);

        return back()->with('success', 'Incident recorded.');
    }

    public function storeReward(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('discipline.manage') || $request->user()->hasRole('teacher'), 403);
        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'awarded_on' => ['required', 'date'],
        ]);
        $student = Student::query()->findOrFail($data['student_id']);
        abort_unless($this->access->canAccess($request->user(), $student), 403);
        DisciplineReward::query()->create($data + ['recorded_by' => $request->user()->id]);

        return back()->with('success', 'Reward recorded.');
    }

    public function report(Request $request): View
    {
        abort_unless($request->user()->hasPermission('discipline.manage'), 403);

        return view('discipline.report', [
            'incidents' => DisciplineIncident::query()->count(),
            'rewards' => DisciplineReward::query()->count(),
            'notified' => DisciplineIncident::query()->where('parent_notified', true)->count(),
            'rows' => DisciplineIncident::query()->with(['student', 'category'])->latest('incident_date')->paginate(20),
            'rewardRows' => DisciplineReward::query()->with('student')->latest('awarded_on')->paginate(20, ['*'], 'rewards_page'),
        ]);
    }
}
