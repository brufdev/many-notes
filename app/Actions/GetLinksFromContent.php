<?php

declare(strict_types=1);

namespace App\Actions;

final readonly class GetLinksFromContent
{
    /** @return list<array{position: int, path: string, path_position: int}> */
    public function handle(string $content): array
    {
        $pattern = <<<'REGEX'
            /
            !?                                 # Optional: Match "!" at the beginning of the link to process images too
            \[.*?\]                            # Match a markdown-style link text [any text]
            \(                                 # Match opening parenthesis "("
                ((?:[^()\n]|\([^()\n]*\))*?)   # Capture group 1: Match the path, allowing balanced parentheses
                (?:\s".*?")?                   # Optional: Match a title in quotes after the path
            \)                                 # Match closing parenthesis ")"
            /xi
        REGEX;

        $codeRanges = app(GetCodeRangesFromContent::class)->handle($content);
        $masked = app(ReplaceRangesWithSpaces::class)->handle($content, $codeRanges);

        preg_match_all($pattern, $masked, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $links = [];

        foreach ($matches as $match) {
            $links[] = [
                'position' => $match[0][1],
                'path' => mb_substr($content, $match[1][1], mb_strlen($match[1][0], '8bit'), '8bit'),
                'path_position' => $match[1][1],
            ];
        }

        return $links;
    }
}
