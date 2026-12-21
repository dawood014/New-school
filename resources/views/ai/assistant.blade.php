@extends('layouts.app')
@section('title', 'AI Software Assistant')
@section('eyebrow', 'Admin help')
@section('content')
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="erp-card p-5 xl:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="font-semibold">Ask how to use the School ERP</h3>
                <span class="rounded-full px-3 py-1 text-xs {{ $configured ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                    {{ $configured ? 'OpenAI connected' : 'Knowledge base mode' }}
                </span>
            </div>
            @unless ($configured)
                <p class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">OpenAI is not configured. Add OPENAI_API_KEY to the environment file. Until then, answers come from the approved software guide and do not invent features.</p>
            @endunless
            <div class="mb-4 max-h-[28rem] space-y-3 overflow-y-auto rounded-xl bg-slate-50 p-4">
                @forelse ($conversation?->messages ?? [] as $message)
                    <div class="rounded-xl px-4 py-3 {{ $message->role === 'user' ? 'ml-8 bg-blue-600 text-white' : 'mr-8 bg-white text-slate-700' }}">
                        <p class="text-xs uppercase tracking-wide opacity-70">{{ $message->role }}</p>
                        <p class="mt-1 whitespace-pre-line text-sm">{{ $message->content }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Ask a question such as “How can I register a new student?”</p>
                @endforelse
            </div>
            <form method="POST" action="{{ route('ai.assistant.store') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="module" value="{{ $module }}">
                <textarea class="erp-input min-h-24" name="question" required placeholder="Ask about students, attendance, exams, fees, reports, or permissions"></textarea>
                <button class="erp-btn" type="submit">Send</button>
            </form>
        </div>
        <div class="erp-card p-5">
            <h3 class="font-semibold">What this assistant can explain</h3>
            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-600">
                <li>Registering students, teachers, and parents</li>
                <li>Creating classes, sections, and subjects</li>
                <li>Attendance, examinations, and results</li>
                <li>Fees, reports, users, and permissions</li>
                <li>Online examinations and WhatsApp notifications</li>
            </ul>
            <p class="mt-4 text-sm text-slate-500">The assistant explains software use. It does not display private student, parent, or fee records.</p>
        </div>
    </div>
@endsection
