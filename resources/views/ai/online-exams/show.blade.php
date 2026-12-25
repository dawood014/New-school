@extends('layouts.app')
@section('title', $exam->title)
@section('content')
    <div class="mb-4 flex flex-wrap gap-3">
        @if ($exam->status === 'draft')
            <form method="POST" action="{{ route('online-exams.publish', $exam) }}">@csrf<button class="erp-btn">Publish examination</button></form>
        @endif
        @if (! auth()->user()->hasRole('teacher') || $exam->type === 'quiz')
            <form method="POST" action="{{ route('online-exams.results.publish', $exam) }}">@csrf<button class="erp-btn-secondary">Publish results</button></form>
        @endif
        <a class="erp-btn-secondary" href="{{ route('online-exams.pdf', $exam) }}">Download report</a>
    </div>

    <div class="grid gap-4 md:grid-cols-4">
        @php
            $className = $exam->schoolClass?->name ?: '';
            $sectionName = $exam->section?->name ?: '';
            $classLabel = $className;
            if ($sectionName !== '' && ($className === '' || (! str_ends_with($className, $sectionName) && ! str_contains($className, ' - '.$sectionName)))) {
                $classLabel = trim($className.' '.$sectionName);
            }
        @endphp
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Class</p><p class="mt-2 font-semibold">{{ $classLabel ?: '—' }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Duration</p><p class="mt-2 font-semibold">{{ $exam->duration_minutes }} minutes</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Total marks</p><p class="mt-2 font-semibold">{{ $exam->total_marks }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Status</p><p class="mt-2 font-semibold">{{ ucfirst($exam->status) }}</p></div>
    </div>

    @if ($exam->status === 'draft')
        <form method="POST" action="{{ route('online-exams.questions.store', $exam) }}" class="erp-card mt-6 grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="font-semibold md:col-span-2">Add question manually</h3>
            <select class="erp-input" name="type" data-question-type><option value="mcq">MCQ</option><option value="true_false">True / False</option><option value="short">Short</option><option value="long">Long</option><option value="fill_blank">Fill blank</option></select>
            <input class="erp-input" type="number" step="0.5" name="marks" value="1">
            <textarea class="erp-input md:col-span-2" name="question_text" required placeholder="Question"></textarea>
            <div data-type-fields="mcq" class="contents">
                <input class="erp-input" name="options[A][text]" placeholder="Option A">
                <input class="erp-input" name="options[B][text]" placeholder="Option B">
                <input class="erp-input" name="options[C][text]" placeholder="Option C">
                <input class="erp-input" name="options[D][text]" placeholder="Option D">
                <select class="erp-input" name="correct_option"><option value="">Correct option</option><option>A</option><option>B</option><option>C</option><option>D</option></select>
            </div>
            <select class="erp-input" name="true_false_answer" data-type-fields="true_false"><option value="true">True</option><option value="false">False</option></select>
            <input class="erp-input" name="correct_answer" data-type-fields="short long fill_blank" placeholder="Expected answer">
            <input class="erp-input" name="marking_criteria" data-type-fields="short long fill_blank" placeholder="Marking criteria / rubric">
            <button class="erp-btn">Add question</button>
        </form>

        <form method="POST" action="{{ route('online-exams.generate', $exam) }}" class="erp-card mt-6 grid gap-3 p-5 md:grid-cols-4">
            @csrf
            <h3 class="font-semibold md:col-span-4">Generate draft questions into the bank</h3>
            @unless ($configured)
                <p class="md:col-span-4 text-sm text-amber-800">The assistant service is not configured. Add the API key to the environment file before generating questions. You can still add questions manually or import a CSV template.</p>
            @endunless
            <input class="erp-input" name="topic" value="{{ $exam->topics }}" placeholder="Topic" required>
            <select class="erp-input" name="type"><option value="mcq">MCQ</option><option value="true_false">True / False</option><option value="short">Short</option><option value="long">Long</option><option value="fill_blank">Fill blank</option></select>
            <select class="erp-input" name="difficulty"><option>easy</option><option selected>medium</option><option>hard</option></select>
            <input class="erp-input" type="number" name="count" value="5">
            <button class="erp-btn md:col-span-4">Generate drafts for teacher approval</button>
        </form>

        <form method="POST" action="{{ route('online-exams.import-csv', $exam) }}" enctype="multipart/form-data" class="erp-card mt-6 grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="md:col-span-2 font-semibold">Upload MCQ / question CSV template</h3>
            <a class="erp-btn-secondary" href="{{ route('online-exams.csv-template') }}">Download CSV template</a>
            <input class="erp-input" type="file" name="file" accept=".csv,.txt,.xlsx,.xls,text/csv" required>
            <button class="erp-btn md:col-span-2">Import CSV questions</button>
        </form>

        <form method="POST" action="{{ route('online-exams.import', $exam) }}" class="erp-card mt-6 p-5">
            @csrf
            <h3 class="font-semibold">Import approved question bank items</h3>
            <div class="mt-3 space-y-2">
                @forelse ($bank as $question)
                    <label class="flex items-start gap-2 text-sm">
                        <input type="checkbox" name="question_ids[]" value="{{ $question->id }}">
                        <span>
                            {{ $question->question_text }}
                            @if ($question->options->isNotEmpty())
                                <span class="mt-1 block text-slate-500">
                                    @foreach ($question->options as $option)
                                        {{ $option->label }}. {{ $option->option_text }}@if (! $loop->last); @endif
                                    @endforeach
                                </span>
                            @endif
                        </span>
                    </label>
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
            <thead><tr><th>#</th><th>Type</th><th>Question</th><th>Options</th><th>Marks</th></tr></thead>
            <tbody>
            @forelse ($exam->questions as $question)
                <tr>
                    <td>{{ $question->sort_order }}</td>
                    <td>{{ $question->type }}</td>
                    <td>{{ $question->question_text }}</td>
                    <td>
                        @forelse ($question->options as $option)
                            <div>{{ $option->label }}. {{ $option->option_text }} @if ($option->is_correct) (correct) @endif</div>
                        @empty
                            <span class="text-slate-500">{{ $question->type === 'mcq' ? 'Options missing' : '—' }}</span>
                        @endforelse
                    </td>
                    <td>{{ $question->marks }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-slate-500">No questions added.</td></tr>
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

@push('scripts')
<script>
    document.querySelectorAll('[data-question-type]').forEach(function (select) {
        const form = select.closest('form');
        const sync = function () {
            form.querySelectorAll('[data-type-fields]').forEach(function (field) {
                const types = field.getAttribute('data-type-fields').split(' ');
                const show = types.includes(select.value);
                field.hidden = !show;
                field.querySelectorAll('input, select, textarea').forEach(function (input) { input.disabled = !show; });
                if (field.matches('input, select, textarea')) field.disabled = !show;
            });
        };
        select.addEventListener('change', sync);
        sync();
    });
</script>
@endpush
