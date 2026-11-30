<?php

declare(strict_types=1);

namespace App\Actions;

final readonly class ReplaceRangesWithSpaces
{
    /** @param list<array{start: int, end: int}> $ranges */
    public function handle(string $content, array $ranges): string
    {
        foreach ($ranges as $range) {
            $length = $range['end'] - $range['start'];
            $content = substr_replace($content, str_repeat(' ', $length), $range['start'], $length);
        }

        return $content;
    }
}
