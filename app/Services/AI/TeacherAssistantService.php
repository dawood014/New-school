<?php

namespace App\Services\AI;

use App\Models\LessonPlan;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;

class TeacherAssistantService
{
    public function __construct(private OpenAIService $openai)
    {
    }

    public function generateLessonPlan(array $input): LessonPlan
    {
        $content = $this->lessonPlanContent($input);

        return LessonPlan::query()->create([
            'teacher_id' => auth()->user()->teacher?->id,
            'created_by' => auth()->id(),
            'school_class_id' => $input['school_class_id'],
            'subject_id' => $input['subject_id'],
            'topic' => $input['topic'],
            'duration_minutes' => $input['duration_minutes'],
            'content' => json_encode($content, JSON_PRETTY_PRINT),
            'status' => 'draft',
        ]);
    }

    public function generateQuestions(array $input): array
    {
        $payload = $this->questionPayload($input);
        $saved = [];

        DB::transaction(function () use ($payload, $input, &$saved) {
            foreach ($payload['questions'] ?? [] as $item) {
                $type = $item['type'] ?? $input['type'];
                $question = QuestionBank::query()->create([
                    'created_by' => auth()->id(),
                    'school_class_id' => $input['school_class_id'],
                    'subject_id' => $input['subject_id'],
                    'chapter' => $input['chapter'] ?? null,
                    'topic' => $input['topic'],
                    'type' => $type,
                    'difficulty' => $input['difficulty'],
                    'marks' => $item['marks'] ?? 1,
                    'question_text' => $item['question_text'] ?? '',
                    'correct_answer' => $item['correct_answer'] ?? null,
                    'explanation' => $item['explanation'] ?? null,
                    'marking_criteria' => $item['marking_criteria'] ?? null,
                    'status' => 'draft',
                    'source' => $this->openai->isConfigured() ? 'ai' : 'generated',
                ]);

                $options = $item['options'] ?? [];
                if ($type === 'true_false' && $options === []) {
                    $correct = strtolower((string) ($item['correct_answer'] ?? 'true'));
                    $options = [
                        ['label' => 'True', 'option_text' => 'True', 'is_correct' => $correct === 'true'],
                        ['label' => 'False', 'option_text' => 'False', 'is_correct' => $correct === 'false'],
                    ];
                }

                foreach ($options as $option) {
                    $question->options()->create([
                        'label' => $option['label'] ?? 'A',
                        'option_text' => $option['option_text'] ?? '',
                        'is_correct' => (bool) ($option['is_correct'] ?? false),
                    ]);
                }

                $saved[] = $question->load('options');
            }
        });

        if ($saved === []) {
            throw new \RuntimeException('No questions were generated. Please try again.');
        }

        return $saved;
    }

    private function lessonPlanContent(array $input): array
    {
        if ($this->openai->isConfigured()) {
            try {
                $content = $this->requireAiJson(
                    'Create a lesson plan as JSON with keys objectives, activities, assessment. Topic: '.$input['topic'],
                    'lesson_plan'
                );
                if ($content !== []) {
                    return $content;
                }
            } catch (\Throwable) {
                // Fall back to a structured draft the teacher can edit.
            }
        }

        $class = SchoolClass::query()->find($input['school_class_id'])?->name ?? 'the class';
        $subject = Subject::query()->find($input['subject_id'])?->name ?? 'the subject';
        $topic = $input['topic'];
        $minutes = (int) $input['duration_minutes'];

        return [
            'objectives' => [
                'Students can explain the key idea of '.$topic.'.',
                'Students can complete a short practice task on '.$topic.' in '.$subject.'.',
                'Students can check their own work against the success criteria.',
            ],
            'activities' => [
                'Starter ('.max(5, (int) round($minutes * 0.15)).' min): recap prior knowledge for '.$class.'.',
                'Teach ('.max(10, (int) round($minutes * 0.4)).' min): introduce '.$topic.' with a worked example.',
                'Practice ('.max(10, (int) round($minutes * 0.3)).' min): paired questions on '.$topic.'.',
                'Plenary ('.max(5, (int) round($minutes * 0.15)).' min): review answers and note misconceptions.',
            ],
            'assessment' => [
                'Exit question on '.$topic.'.',
                'Teacher observation during practice.',
                'Homework: three revision questions on '.$topic.'.',
            ],
            'note' => 'This draft was generated for teacher review. Edit it before classroom use.',
        ];
    }

    private function questionPayload(array $input): array
    {
        $count = (int) $input['count'];
        $type = $input['type'];
        $purpose = $input['purpose'] ?? 'question';
        $prompt = "Generate {$count} {$type} {$purpose} items as JSON with key questions. Each item must include type, question_text, marks, correct_answer, explanation, marking_criteria, and options (array of {label, option_text, is_correct}) when type is mcq or true_false. Use four MCQ options by default. Difficulty: {$input['difficulty']}. Topic: {$input['topic']}.";

        if (($input['purpose'] ?? '') === 'exam_paper') {
            $prompt = "Create an examination paper as JSON with key questions. Mix mcq, true_false, short, long, and fill_blank items. Total items: {$count}. Each item must include type, question_text, marks, correct_answer, explanation, marking_criteria, and options when objective. Topics: {$input['topic']}. Difficulty: {$input['difficulty']}.";
        }

        if ($this->openai->isConfigured()) {
            try {
                $payload = $this->requireAiJson($prompt, 'question_generation');
                if (! empty($payload['questions'])) {
                    return $payload;
                }
            } catch (\Throwable) {
                // Fall back to editable draft questions.
            }
        }

        return ['questions' => $this->localQuestions($input)];
    }

    private function localQuestions(array $input): array
    {
        $count = (int) $input['count'];
        $topic = $input['topic'];
        $purpose = $input['purpose'] ?? 'question';
        $types = ($purpose === 'exam_paper')
            ? ['mcq', 'true_false', 'short', 'long', 'fill_blank']
            : [$input['type']];
        $questions = [];

        for ($i = 1; $i <= $count; $i++) {
            $type = $types[($i - 1) % count($types)];
            $questions[] = match ($type) {
                'true_false' => [
                    'type' => 'true_false',
                    'question_text' => $topic.' is part of the current '.$this->subjectName($input).' unit for this class.',
                    'marks' => 1,
                    'correct_answer' => 'true',
                    'explanation' => 'Confirm this statement against the taught '.$topic.' content before approval.',
                    'options' => [
                        ['label' => 'True', 'option_text' => 'True', 'is_correct' => true],
                        ['label' => 'False', 'option_text' => 'False', 'is_correct' => false],
                    ],
                ],
                'fill_blank' => [
                    'type' => 'fill_blank',
                    'question_text' => 'The main idea of this lesson is ________.',
                    'marks' => 1,
                    'correct_answer' => $topic,
                    'explanation' => 'Accept equivalent wording after teacher review.',
                    'marking_criteria' => 'Award full marks for '.$topic.' or a correct equivalent.',
                ],
                'short' => [
                    'type' => 'short',
                    'question_text' => 'Write two key points about '.$topic.'.',
                    'marks' => 2,
                    'correct_answer' => 'Any two accurate points about '.$topic.'.',
                    'explanation' => 'Teacher should confirm the expected points from the lesson.',
                    'marking_criteria' => '1 mark for each accurate point about '.$topic.'.',
                ],
                'long' => [
                    'type' => 'long',
                    'question_text' => 'Explain '.$topic.' in your own words and give one classroom example.',
                    'marks' => 5,
                    'correct_answer' => 'A clear explanation of '.$topic.' with a relevant example.',
                    'explanation' => 'Use this as a draft long question and adjust the marking criteria.',
                    'marking_criteria' => '3 marks for explanation, 2 marks for a relevant example.',
                ],
                default => [
                    'type' => 'mcq',
                    'question_text' => 'Which option best matches the lesson focus on '.$topic.'? (Question '.$i.')',
                    'marks' => 1,
                    'correct_answer' => $topic,
                    'explanation' => 'Review and replace the options with subject-specific choices before approval.',
                    'options' => [
                        ['label' => 'A', 'option_text' => $topic, 'is_correct' => true],
                        ['label' => 'B', 'option_text' => 'An unrelated revision topic', 'is_correct' => false],
                        ['label' => 'C', 'option_text' => 'A classroom instruction only', 'is_correct' => false],
                        ['label' => 'D', 'option_text' => 'None of the lesson objectives', 'is_correct' => false],
                    ],
                ],
            };
        }

        return $questions;
    }

    private function subjectName(array $input): string
    {
        return Subject::query()->find($input['subject_id'])?->name ?? 'subject';
    }

    private function requireAiJson(string $prompt, string $feature): array
    {
        $result = $this->openai->chat([
            ['role' => 'system', 'content' => 'You create educational content for teacher review. Return valid JSON only. Teachers must approve content before publication.'],
            ['role' => 'user', 'content' => $prompt],
        ], $feature, auth()->id(), true);

        return $result['json'] ?? [];
    }
}
