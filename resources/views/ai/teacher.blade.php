@extends('layouts.app')
@section('title', 'Teacher Assistant')
@section('content')
    @unless ($configured)
        <p class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">The assistant service is not configured. Add the API key to the environment file before generating lesson plans or questions. Manual questions can still be saved.</p>
    @endunless

    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('ai.teacher.lesson') }}" class="erp-card space-y-3 p-5">
            @csrf
            <h3 class="font-semibold">Lesson plan generator</h3>
            <select class="erp-input" name="school_class_id">@foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select>
            <select class="erp-input" name="subject_id">@foreach ($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select>
            <input class="erp-input" name="topic" placeholder="Topic" required>
            <input class="erp-input" type="number" name="duration_minutes" value="40" min="10">
            <button class="erp-btn">Generate draft lesson plan</button>
        </form>

        <form method="POST" action="{{ route('ai.teacher.questions') }}" class="erp-card space-y-3 p-5">
            @csrf
            <h3 class="font-semibold">Quiz, homework, MCQ, and exam paper generator</h3>
            <select class="erp-input" name="purpose">
                <option value="quiz">Quiz</option>
                <option value="homework">Homework</option>
                <option value="mcq">MCQs</option>
                <option value="exam_paper">Examination paper</option>
            </select>
            <select class="erp-input" name="school_class_id">@foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select>
            <select class="erp-input" name="subject_id">@foreach ($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select>
            <input class="erp-input" name="chapter" placeholder="Chapter">
            <input class="erp-input" name="topic" placeholder="Topic" required>
            <select class="erp-input" name="type">
                <option value="mcq">MCQ</option>
                <option value="true_false">True / False</option>
                <option value="short">Short answer</option>
                <option value="long">Long answer</option>
                <option value="fill_blank">Fill in the blank</option>
            </select>
            <select class="erp-input" name="difficulty"><option>easy</option><option selected>medium</option><option>hard</option></select>
            <input class="erp-input" type="number" name="count" value="5" min="1" max="20">
            <button class="erp-btn">Generate draft questions</button>
        </form>
    </div>

    <form method="POST" action="{{ route('ai.teacher.questions.manual') }}" class="erp-card mt-6 grid gap-3 p-5 md:grid-cols-3">
        @csrf
        <h3 class="font-semibold md:col-span-3">Add a question manually</h3>
        <select class="erp-input" name="school_class_id">@foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select>
        <select class="erp-input" name="subject_id">@foreach ($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select>
        <select class="erp-input" name="type" data-question-type><option value="mcq">MCQ</option><option value="true_false">True / False</option><option value="short">Short</option><option value="long">Long</option><option value="fill_blank">Fill blank</option></select>
        <input class="erp-input" name="chapter" placeholder="Chapter">
        <input class="erp-input" name="topic" placeholder="Topic">
        <select class="erp-input" name="difficulty"><option>easy</option><option selected>medium</option><option>hard</option></select>
        <input class="erp-input md:col-span-3" name="question_text" placeholder="Question text" required>
        <input class="erp-input" name="marks" type="number" step="0.5" value="1">
        <div data-type-fields="mcq" class="contents">
            <select class="erp-input" name="correct_option"><option value="">Correct MCQ option</option><option>A</option><option>B</option><option>C</option><option>D</option></select>
            <input class="erp-input" name="option_a" placeholder="Option A">
            <input class="erp-input" name="option_b" placeholder="Option B">
            <input class="erp-input" name="option_c" placeholder="Option C">
            <input class="erp-input" name="option_d" placeholder="Option D">
        </div>
        <select class="erp-input" name="true_false_answer" data-type-fields="true_false"><option value="true">True</option><option value="false">False</option></select>
        <input class="erp-input md:col-span-3" name="correct_answer" data-type-fields="short long fill_blank" placeholder="Expected answer">
        <input class="erp-input md:col-span-3" name="explanation" placeholder="Explanation">
        <input class="erp-input md:col-span-3" name="marking_criteria" data-type-fields="short long fill_blank" placeholder="Marking criteria / rubric">
        <button class="erp-btn md:col-span-3">Save draft question</button>
    </form>

    <div class="erp-card mt-6 p-5">
        <h3 class="font-semibold">Lesson plans</h3>
        <div class="mt-4 space-y-3">
            @forelse ($plans as $plan)
                <div class="rounded-xl bg-slate-50 p-4">
                    <div class="flex items-center justify-between">
                        <p class="font-medium">{{ $plan->topic }} · {{ $plan->schoolClass?->name }} · {{ $plan->subject?->name }}</p>
                        <span class="text-xs uppercase text-slate-500">{{ $plan->status }}</span>
                    </div>
                    @php $planContent = json_decode($plan->content, true); @endphp
                    @if (is_array($planContent))
                        <div class="mt-3 grid gap-3 md:grid-cols-3 text-sm text-slate-700">
                            <div>
                                <p class="font-medium">Objectives</p>
                                <ul class="mt-1 list-disc pl-5">
                                    @foreach (($planContent['objectives'] ?? []) as $item)<li>{{ $item }}</li>@endforeach
                                </ul>
                            </div>
                            <div>
                                <p class="font-medium">Activities</p>
                                <ul class="mt-1 list-disc pl-5">
                                    @foreach (($planContent['activities'] ?? []) as $item)<li>{{ $item }}</li>@endforeach
                                </ul>
                            </div>
                            <div>
                                <p class="font-medium">Assessment</p>
                                <ul class="mt-1 list-disc pl-5">
                                    @foreach (($planContent['assessment'] ?? []) as $item)<li>{{ $item }}</li>@endforeach
                                </ul>
                            </div>
                        </div>
                    @else
                        <p class="mt-2 whitespace-pre-wrap text-sm text-slate-700">{{ $plan->content }}</p>
                    @endif
                    @if ($plan->status !== 'approved')
                        <form method="POST" action="{{ route('ai.teacher.lesson.approve', $plan) }}" class="mt-2">@csrf<button class="text-blue-600">Approve plan</button></form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">No lesson plans yet.</p>
            @endforelse
        </div>
    </div>

    <div class="mt-6 mb-3 flex flex-wrap items-center justify-between gap-3">
        @if ($canReview)
            <a class="erp-btn-secondary" href="{{ route('question-bank.reviews') }}">Open Examination Controller review</a>
        @else
            <p class="text-sm text-slate-500">Create questions, then submit the question bank to the Examination Controller. Approval and rejection status appears below.</p>
        @endif
        <x-import-toolbar module="question_bank" />
    </div>
    <form id="submit-bank" method="POST" action="{{ route('ai.teacher.questions.submit') }}">
        @csrf
    </form>
    <div class="erp-card overflow-hidden">
            <div class="flex items-center justify-between border-b px-4 py-3">
                <span class="font-semibold">Question bank</span>
                <button class="erp-btn" type="submit" form="submit-bank">Submit selected to Examination Controller</button>
            </div>
            <table class="erp-table">
                <thead><tr><th></th><th>Question</th><th>Options</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @foreach ($questions as $question)
                    <tr>
                        <td>
                            @if (in_array($question->status, ['draft', 'rejected'], true))
                                <input type="checkbox" form="submit-bank" name="question_ids[]" value="{{ $question->id }}">
                            @endif
                        </td>
                        <td>
                            {{ \Illuminate\Support\Str::limit($question->question_text, 80) }}
                            @if ($question->status === 'rejected' && $question->review_remarks)
                                <p class="mt-1 text-xs text-red-600">Rejected: {{ $question->review_remarks }}</p>
                            @endif
                        </td>
                        <td class="text-sm text-slate-600">
                            @forelse ($question->options as $option)
                                <div>{{ $option->label }}. {{ $option->option_text }}</div>
                            @empty
                                {{ $question->type === 'mcq' ? 'Options missing' : '—' }}
                            @endforelse
                        </td>
                        <td>{{ $question->type }}</td>
                        <td>{{ ucfirst($question->status) }}</td>
                        <td class="text-right">
                            <x-action-menu :actions="[
                                ['label' => 'View / Edit', 'url' => route('ai.teacher').'#question-'.$question->id, 'icon' => '👁'],
                                ['label' => 'Approve', 'url' => route('ai.teacher.questions.approve', $question), 'method' => 'POST', 'icon' => '✔', 'show' => $canReview && $question->status !== 'approved', 'confirm' => 'Approve this question for official examinations?'],
                                ['label' => 'Delete', 'url' => route('ai.teacher.questions.destroy', $question), 'method' => 'DELETE', 'icon' => '🗑', 'danger' => true, 'confirm' => 'Delete this question from the bank?'],
                            ]" />
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
    </div>
    <div class="erp-card mt-4 overflow-hidden">
            <div class="divide-y">
                @forelse ($questions as $question)
                    <div class="p-4" id="question-{{ $question->id }}">
                        <form method="POST" action="{{ route('ai.teacher.questions.update', $question) }}" class="space-y-2">
                            @csrf
                            @method('PUT')
                            <p class="text-xs uppercase text-slate-500">{{ $question->type }} · {{ $question->difficulty }} · {{ $question->status }} · {{ $question->subject?->name }} · {{ $question->schoolClass?->name }}</p>
                            <textarea class="erp-input" name="question_text">{{ $question->question_text }}</textarea>
                            <input class="erp-input" name="correct_answer" value="{{ $question->correct_answer }}" placeholder="Correct answer">
                            <input class="erp-input" name="explanation" value="{{ $question->explanation }}" placeholder="Explanation">
                            @if ($question->options->isNotEmpty())
                                <ul class="text-sm text-slate-600">
                                    @foreach ($question->options as $option)
                                        <li>{{ $option->label }}. {{ $option->option_text }} @if($option->is_correct) (correct) @endif</li>
                                    @endforeach
                                </ul>
                            @elseif ($question->type === 'mcq')
                                <p class="text-sm text-red-600">Options A, B, C, and D are missing for this MCQ.</p>
                            @endif
                            @if ($question->reviews->isNotEmpty())
                                <div class="rounded-xl bg-slate-50 p-3 text-sm text-slate-600">
                                    <p class="font-medium">Approval history</p>
                                    @foreach ($question->reviews as $review)
                                        <p>{{ optional($review->submitted_at)->format('d M Y H:i') }} · {{ ucfirst($review->status) }} · {{ $review->reviewer?->name ?? 'Pending review' }} · {{ $review->remarks ?: 'No remarks' }}</p>
                                    @endforeach
                                </div>
                            @endif
                            <div class="flex gap-3">
                                <button class="erp-btn-secondary">Save edits</button>
                            </div>
                        </form>
                    </div>
                @empty
                    <p class="p-6 text-sm text-slate-500">No questions in the bank yet.</p>
                @endforelse
            </div>
            <div class="px-4 py-3">{{ $questions->links() }}</div>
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
