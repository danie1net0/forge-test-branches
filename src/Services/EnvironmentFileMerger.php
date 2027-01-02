<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Services;

use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Stringable;

#[Singleton]
class EnvironmentFileMerger
{
    /**
     * A variable and its value, which takes more than one line when a quote
     * is still open at the end of the first. The indentation and `export`
     * before it, and a comment after it, stay out of the match, so they are
     * kept.
     */
    private const string VARIABLE = '/^[^\S\r\n]*(?:export[^\S\r\n]+)?\K([\w.]+)[^\S\r\n]*=(?:[^\S\r\n]*(?:"[^"\\\\]*+(?:\\\\.[^"\\\\]*+)*+"|\'[^\']*+\'))?[^\r\n]*?(?=[^\S\r\n]+#|[\r\n]|\z)/ms';

    /** @param array<string, string> $newVariables */
    public function merge(string $currentFile, array $newVariables): string
    {
        $lines = [];

        foreach ($newVariables as $name => $value) {
            $lines[$name] = "{$name}={$this->formatEnvironmentValue($value)}";
        }

        $mergedFile = str($currentFile)
            ->replaceMatches(self::VARIABLE, fn (array $variable): string => $lines[$variable[1]] ?? $variable[0]);

        $missingLines = array_diff_key($lines, str($currentFile)->matchAll(self::VARIABLE)->flip()->all());

        if ($missingLines === []) {
            return $mergedFile->toString();
        }

        return $mergedFile
            ->whenNotEmpty(fn (Stringable $file): Stringable => $file->finish("\n"))
            ->append(implode("\n", $missingLines))
            ->toString();
    }

    /**
     * Forge validates the file it receives with phpdotenv, which rejects
     * unquoted values containing whitespace, quotes, a backslash or `#`,
     * and interpolates `$` in both unquoted and double-quoted values. A
     * value needing quotes is therefore single-quoted to stay literal;
     * double quotes are used only when the value itself contains a single
     * quote, escaping what phpdotenv still treats specially inside them.
     *
     * A line break becomes a space, so that each variable written here stays
     * on a line of its own.
     */
    private function formatEnvironmentValue(string $value): string
    {
        $value = str($value)->replace(["\r\n", "\r", "\n"], ' ')->toString();

        if (! str($value)->isMatch('/[\s#\'"\\\\$]/')) {
            return $value;
        }

        if (! str($value)->contains("'")) {
            return "'{$value}'";
        }

        return '"' . addcslashes($value, '"\\$') . '"';
    }
}
