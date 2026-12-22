<?php

namespace App\Support;

class PublicCopy
{
    public static function clean(?string $text): string
    {
        $text = (string) $text;

        $replacements = [
            'OpenAI is not configured, so this answer comes from the built-in software guide.' => 'This answer comes from the built-in software guide.',
            'OpenAI is not configured' => 'The assistant service is not configured',
            'AI Software Assistant' => 'Software Assistant',
            'AI Assistant' => 'Help Assistant',
            'AI Student Analytics' => 'Student Analytics',
            'AI Report Generator' => 'Report Generation',
            'AI Fee Intelligence' => 'Fee Intelligence',
            'WhatsApp AI Assistant' => 'WhatsApp Assistant',
            'AI Teacher Assistant' => 'Teacher Assistant',
            'AI Settings' => 'Advanced Settings',
        ];

        $text = str_replace(array_keys($replacements), array_values($replacements), $text);
        $text = str_ireplace('OpenAI', 'assistant service', $text);
        $text = str_ireplace('are not AI estimates', 'are calculated from stored school records', $text);

        return preg_replace('/\bAI\b/', 'assistant', $text) ?? $text;
    }
}
