<?php

namespace App\Http\Controllers;

use App\Models\Notice;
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
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string'],
            'audience' => ['required', 'in:all,teachers,students,parents,staff'],
            'expires_at' => ['nullable', 'date'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        Notice::query()->create([
            'title' => $data['title'],
            'body' => $data['body'],
            'audience' => $data['audience'],
            'expires_at' => $data['expires_at'] ?? null,
            'is_published' => $request->boolean('is_published'),
            'published_at' => $request->boolean('is_published') ? now() : null,
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Notice saved.');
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
}
