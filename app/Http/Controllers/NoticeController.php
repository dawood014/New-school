<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use App\Models\NoticeNotification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoticeController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $query = Notice::query()->with('author')->latest();

        if (! $user->hasPermission('notices.manage')) {
            $audience = match ($user->role?->slug) {
                'teacher' => ['all', 'teachers', 'staff'],
                'student' => ['all', 'students'],
                'parent' => ['all', 'parents'],
                default => ['all'],
            };
            $query->visible()->whereIn('audience', $audience);
        }

        $query->when($request->search, function ($inner, $search) {
            $inner->where(function ($searchQuery) use ($search) {
                $searchQuery->where('title', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%");
            });
        });

        return view('notices.index', [
            'notices' => $query->paginate(15)->withQueryString(),
            'editNotice' => $request->filled('edit') ? Notice::query()->find($request->integer('edit')) : null,
            'notifications' => NoticeNotification::query()
                ->with('notice')
                ->where('user_id', $user->id)
                ->latest()
                ->limit(8)
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $notice = Notice::query()->create([
            'title' => $data['title'],
            'body' => $data['body'],
            'audience' => $data['audience'],
            'expires_at' => $data['expires_at'] ?? null,
            'is_published' => $request->boolean('is_published'),
            'published_at' => $request->boolean('is_published') ? now() : null,
            'created_by' => auth()->id(),
        ]);

        if ($notice->is_published && $request->boolean('notify')) {
            $this->deliver($notice);
        }

        return back()->with('success', 'Notice saved.');
    }

    public function update(Request $request, Notice $notice): RedirectResponse
    {
        $data = $this->validated($request);
        $notice->update([
            'title' => $data['title'],
            'body' => $data['body'],
            'audience' => $data['audience'],
            'expires_at' => $data['expires_at'] ?? null,
            'is_published' => $request->boolean('is_published'),
            'published_at' => $request->boolean('is_published') ? ($notice->published_at ?: now()) : $notice->published_at,
        ]);

        return redirect()->route('notices.index')->with('success', 'Notice updated.');
    }

    public function destroy(Notice $notice): RedirectResponse
    {
        $notice->delete();

        return back()->with('success', 'Notice deleted.');
    }

    public function toggle(Notice $notice): RedirectResponse
    {
        $notice->update([
            'is_published' => ! $notice->is_published,
            'published_at' => ! $notice->is_published ? now() : $notice->published_at,
        ]);

        return back()->with('success', $notice->is_published ? 'Notice published.' : 'Notice unpublished.');
    }

    public function notify(Notice $notice): RedirectResponse
    {
        abort_unless($notice->is_published, 422, 'Publish the notice before sending notifications.');
        $count = $this->deliver($notice);

        return back()->with('success', $count.' notification(s) created for the selected audience.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string'],
            'audience' => ['required', 'in:all,teachers,students,parents,staff'],
            'expires_at' => ['nullable', 'date'],
            'is_published' => ['nullable', 'boolean'],
            'notify' => ['nullable', 'boolean'],
        ]);
    }

    private function deliver(Notice $notice): int
    {
        $roles = match ($notice->audience) {
            'teachers' => ['teacher'],
            'students' => ['student'],
            'parents' => ['parent'],
            'staff' => ['school_admin', 'principal', 'accountant', 'teacher', 'examination_controller'],
            default => ['school_admin', 'principal', 'accountant', 'teacher', 'examination_controller', 'student', 'parent'],
        };

        $users = User::query()
            ->where('status', 'active')
            ->whereHas('role', fn ($query) => $query->whereIn('slug', $roles))
            ->when(auth()->user()?->school_id, fn ($query, $schoolId) => $query->where('school_id', $schoolId))
            ->get();

        $created = 0;
        foreach ($users as $user) {
            $notification = NoticeNotification::query()->firstOrCreate(
                ['notice_id' => $notice->id, 'user_id' => $user->id],
                ['school_id' => $notice->school_id]
            );
            if ($notification->wasRecentlyCreated) {
                $created++;
            }
        }

        return $created;
    }
}
