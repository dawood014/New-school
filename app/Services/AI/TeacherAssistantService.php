<?php

namespace App\Services\AI;

use App\Models\LessonPlan;
use App\Models\QuestionBank;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TeacherAssistantService
{
    public function __construct(private OpenAIService $openai)
    {
    }

    public function generateLessonPlan(array $input): LessonPlan
    {
        $content = $this->requireAiJson(
            'Create a lesson plan as JSON with keys objectives, activities, assessment. Topic: '.$input['topic'],
            'lesson_plan'
        );

        if ($content === []) {
            throw new RuntimeException('The assistant did not return a usable lesson plan. Please retry.');
        }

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
                    'source' => 'ai',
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
            throw new RuntimeException('No questions were generated. Please try again.');
        }

        return $saved;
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

        $payload = $this->requireAiJson($prompt, 'question_generation');
        if (empty($payload['questions'])) {
            throw new RuntimeException('The assistant did not return usable questions. Please retry.');
        }

        return $payload;
    }

    private function requireAiJson(string $prompt, string $feature): array
    {
        if (! $this->openai->isConfigured()) {
            throw new RuntimeException($this->openai->configurationMessage());
        }

        $result = $this->openai->chat([
            ['role' => 'system', 'content' => 'You create educational content for teacher review. Return valid JSON only. Teachers must approve content before publication.'],
            ['role' => 'user', 'content' => $prompt],
        ], $feature, auth()->id(), true);

        return $result['json'] ?? [];
    }
}
