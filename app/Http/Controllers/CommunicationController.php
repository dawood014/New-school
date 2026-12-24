<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CommunicationMessage;
use App\Models\CommunicationThread;
use App\Models\MeetingRequest;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommunicationController extends Controller
{
    public function __construct(private StudentAccess $access)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $studentIds = $this->access->studentsFor($user)->pluck('id');

        $threads = CommunicationThread::query()
            ->with('student')
            ->whereIn('student_id', $studentIds)
            ->when($request->search, fn ($q, $s) => $q->where('subject', 'like', "%{$s}%"))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('communication.index', [
            'threads' => $threads,
            'students' => $this->access->studentsFor($user)->each(fn ($student) => $student->loadMissing('parentGuardian')),
            'teachers' => User::query()->whereHas('role', fn ($q) => $q->where('slug', 'teacher'))->orderBy('name')->get(),
            'meetings' => MeetingRequest::query()->with('student')->whereIn('student_id', $studentIds)->latest()->limit(15)->get(),
        ]);
    }

    public function storeThread(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'teacher_user_id' => ['nullable', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $student = Student::query()->with('parentGuardian')->findOrFail($data['student_id']);
        abort_unless($this->access->canAccess($request->user(), $student), 403);

        $parentUserId = $student->parentGuardian?->user_id;
        if (! $parentUserId && $request->user()->hasRole('parent')) {
            $parentUserId = $request->user()->id;
        }

        $thread = CommunicationThread::query()->create([
            'student_id' => $student->id,
            'parent_user_id' => $parentUserId,
            'teacher_user_id' => $data['teacher_user_id'] ?? ($request->user()->hasRole('teacher') ? $request->user()->id : null),
            'subject' => $data['subject'],
            'status' => 'open',
        ]);
        CommunicationMessage::query()->create([
            'communication_thread_id' => $thread->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        $message = $parentUserId
            ? 'Discussion started.'
            : 'Discussion started. This student does not have a linked parent login, so the parent cannot reply until a parent account is linked.';

        return redirect()->route('communication.show', $thread)->with('success', $message);
    }

    public function show(Request $request, CommunicationThread $thread): View
    {
        $thread->load(['student', 'messages.user']);
        abort_unless($this->access->canAccess($request->user(), $thread->student), 403);

        return view('communication.show', compact('thread'));
    }

    public function reply(Request $request, CommunicationThread $thread): RedirectResponse
    {
        $thread->load('student');
        abort_unless($this->access->canAccess($request->user(), $thread->student), 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        CommunicationMessage::query()->create([
            'communication_thread_id' => $thread->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return back()->with('success', 'Message sent.');
    }

    public function storeMeeting(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'teacher_user_id' => ['nullable', 'exists:users,id'],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'purpose' => ['required', 'string', 'max:180'],
        ]);
        $student = Student::query()->findOrFail($data['student_id']);
        abort_unless($this->access->canAccess($request->user(), $student), 403);

        MeetingRequest::query()->create($data + [
            'requested_by' => $request->user()->id,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Meeting request submitted.');
    }

    public function reviewMeeting(Request $request, MeetingRequest $meeting): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('communication.manage') || $request->user()->id === $meeting->teacher_user_id, 403);
        $data = $request->validate(['status' => ['required', 'in:approved,rejected,completed']]);
        $meeting->update(['status' => $data['status']]);
        ActivityLog::record('communication.meeting', 'Meeting '.$meeting->id.' '.$data['status']);

        return back()->with('success', 'Meeting updated.');
    }
}
