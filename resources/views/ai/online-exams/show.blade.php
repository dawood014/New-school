@extends('layouts.app')
@section('title', $exam->title)
@section('content')
    <div class="mb-4 flex flex-wrap gap-3">
        @if ($exam->status === 'draft')
            <form method="POST" action="{{ route('online-exams.publish', $exam) }}">@csrf<button class="erp-btn">Publish examination</button></form>
        @endif
        <form method="POST" action="{{ route('online-exams.results.publish', $exam) }}">@csrf<button class="erp-btn-secondary">Publish results</button></form>
        <a class="erp-btn-secondary" href="{{ route('online-exams.pdf', $exam) }}">Download report</a>
    </div>

    <div class="grid gap-4 md:grid-cols-4">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Class</p><p class="mt-2 font-semibold">{{ $exam->schoolClass?->name }} {{ $exam->section?->name }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Duration</p><p class="mt-2 font-semibold">{{ $exam->duration_minutes }} minutes</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Total marks</p><p class="mt-2 font-semibold">{{ $exam->total_marks }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Status</p><p class="mt-2 font-semibold">{{ ucfirst($exam->status) }}</p></div>
    </div>

    @if ($exam->status === 'draft')
        <form method="POST" action="{{ route('online-exams.questions.store', $exam) }}" class="erp-card mt-6 grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="font-semibold md:col-span-2">Add question manually</h3>
            <select class="erp-input" name="type"><option value="mcq">MCQ</option><option value="true_false">True / False</option><option value="short">Short</option><option value="long">Long</option><option value="fill_blank">Fill blank</option></select>
            <input class="erp-input" type="number" step="0.5" name="marks" value="1">
            <textarea class="erp-input md:col-span-2" name="question_text" required placeholder="Question"></textarea>
            <input class="erp-input" name="correct_answer" placeholder="Correct answer">
            <input class="erp-input" name="marking_criteria" placeholder="Marking criteria">
            <input class="erp-input" name="options[A][text]" placeholder="Option A">
            <input class="erp-input" name="options[B][text]" placeholder="Option B">
            <input class="erp-input" name="options[C][text]" placeholder="Option C">
            <input class="erp-input" name="options[D][text]" placeholder="Option D">
            <select class="erp-input" name="correct_option"><option value="">Correct option</option><option>A</option><option>B</option><option>C</option><option>D</option></select>
            <button class="erp-btn">Add question</button>
        </form>

        <form method="POST" action="{{ route('online-exams.generate', $exam) }}" class="erp-card mt-6 grid gap-3 p-5 md:grid-cols-4">
            @csrf
            <h3 class="font-semibold md:col-span-4">Generate AI questions into the bank</h3>
            @unless ($configured)
                <p class="md:col-span-4 text-sm text-sky-700">Draft questions can be generated now for teacher approval. OpenAI is used automatically when an API key is configured.</p>
            @endunless
            <input class="erp-input" name="topic" value="{{ $exam->topics }}" placeholder="Topic" required>
            <select class="erp-input" name="type"><option value="mcq">MCQ</option><option value="true_false">True / False</option><option value="short">Short</option><option value="long">Long</option><option value="fill_blank">Fill blank</option></select>
            <select class="erp-input" name="difficulty"><option>easy</option><option selected>medium</option><option>hard</option></select>
            <input class="erp-input" type="number" name="count" value="5">
            <button class="erp-btn md:col-span-4">Generate drafts for teacher approval</button>
        </form>

        <form method="POST" action="{{ route('online-exams.import', $exam) }}" class="erp-card mt-6 p-5">
            @csrf
            <h3 class="font-semibold">Import approved question bank items</h3>
            <div class="mt-3 space-y-2">
                @forelse ($bank as $question)
                    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="question_ids[]" value="{{ $question->id }}"> {{ $question->question_text }}</label>
                @empty
                    <p class="text-sm text-slate-500">No approved questions for this class and subject.</p>
                @endforelse
            </div>
            <button class="erp-btn mt-3">Import selected</button>
        </form>
    @endif

    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Questions</div>
        <table class="erp-table">
            <thead><tr><th>#</th><th>Type</th><th>Question</th><th>Marks</th></tr></thead>
            <tbody>
            @forelse ($exam->questions as $question)
                <tr>
                    <td>{{ $question->sort_order }}</td>
                    <td>{{ $question->type }}</td>
                    <td>{{ $question->question_text }}</td>
                    <td>{{ $question->marks }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-slate-500">No questions added.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Attempts and results</div>
        <table class="erp-table">
            <thead><tr><th>Student</th><th>Attempt</th><th>Marks</th><th>Result status</th><th></th></tr></thead>
            <tbody>
            @forelse ($exam->attempts as $attempt)
                @php $result = $exam->results->firstWhere('student_id', $attempt->student_id); @endphp
                <tr>
                    <td>{{ $attempt->student?->fullName() }}</td>
                    <td>{{ $attempt->status }}</td>
                    <td>{{ $result?->obtained_marks }} / {{ $result?->total_marks }}</td>
                    <td>{{ $result?->status ?? '—' }}</td>
                    <td><a class="text-blue-600" href="{{ route('online-exams.review', [$exam, $attempt]) }}">Review</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-slate-500">No attempts yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
