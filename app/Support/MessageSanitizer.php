<?php

namespace App\Support;

class MessageSanitizer
{
    public const MAX_LENGTH = 32000;

    /**
     * Sanitise user-supplied content before interpolating into AI prompts.
     * Strips control characters and enforces length limit to reduce prompt injection risk.
     */
    public static function sanitize(string $content): string
    {
        $content = (string) $content;

        $content = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $content) ?? $content;

        if (mb_strlen($content) > self::MAX_LENGTH) {
            $content = mb_substr($content, 0, self::MAX_LENGTH);
        }

        return trim($content);
    }
}
