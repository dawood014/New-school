<?php

namespace App\Support;

class QuestionImportMapper
{
    public static function normalize(array $payload): array
    {
        $normalized = [];

        foreach ($payload as $key => $value) {
            $heading = strtolower(trim((string) $key));
            $heading = str_replace([' ', '-'], '_', $heading);
            $heading = self::aliases()[$heading] ?? $heading;
            if ($heading === '') {
                continue;
            }
            if (! array_key_exists($heading, $normalized) || trim((string) $normalized[$heading]) === '') {
                $normalized[$heading] = is_string($value) ? trim($value) : $value;
            }
        }

        return $normalized;
    }

    public static function value(array $payload, string $key): string
    {
        $payload = self::normalize($payload);

        return trim((string) ($payload[$key] ?? ''));
    }

    public static function options(array $payload): array
    {
        $payload = self::normalize($payload);
        $options = [];

        foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $label => $field) {
            $text = trim((string) ($payload[$field] ?? ''));
            if ($text !== '') {
                $options[$label] = $text;
            }
        }

        return $options;
    }

    public static function correctLabel(array $payload, array $options): ?string
    {
        $payload = self::normalize($payload);
        $candidates = [
            strtoupper(trim((string) ($payload['correct_option'] ?? ''))),
            strtoupper(trim((string) ($payload['correct_answer'] ?? ''))),
        ];

        foreach ($candidates as $candidate) {
            if (isset($options[$candidate])) {
                return $candidate;
            }
        }

        $answer = strtolower(trim((string) ($payload['correct_answer'] ?? '')));
        if ($answer === '') {
            return null;
        }

        foreach ($options as $label => $text) {
            if (strtolower($text) === $answer) {
                return $label;
            }
        }

        return null;
    }

    public static function mcqErrors(array $payload): array
    {
        $errors = [];
        $options = self::options($payload);

        foreach (['A', 'B', 'C', 'D'] as $label) {
            if (! isset($options[$label])) {
                $errors[] = [
                    'field' => 'option_'.strtolower($label),
                    'message' => 'MCQ questions require Option '.$label.'.',
                ];
            }
        }

        if ($options !== [] && self::correctLabel($payload, $options) === null) {
            $errors[] = [
                'field' => 'correct_option',
                'message' => 'MCQ questions require a correct option letter or an answer that matches one option.',
            ];
        }

        return $errors;
    }

    private static function aliases(): array
    {
        return [
            'question' => 'question_text',
            'question_title' => 'question_text',
            'questions' => 'question_text',
            'a' => 'option_a',
            'choice_a' => 'option_a',
            'answer_a' => 'option_a',
            'option1' => 'option_a',
            'option_1' => 'option_a',
            'b' => 'option_b',
            'choice_b' => 'option_b',
            'answer_b' => 'option_b',
            'option2' => 'option_b',
            'option_2' => 'option_b',
            'c' => 'option_c',
            'choice_c' => 'option_c',
            'answer_c' => 'option_c',
            'option3' => 'option_c',
            'option_3' => 'option_c',
            'd' => 'option_d',
            'choice_d' => 'option_d',
            'answer_d' => 'option_d',
            'option4' => 'option_d',
            'option_4' => 'option_d',
            'correct' => 'correct_option',
            'answer' => 'correct_answer',
            'right_answer' => 'correct_answer',
            'class_name' => 'class',
            'subject_name' => 'subject',
            'question_type' => 'type',
        ];
    }
}
