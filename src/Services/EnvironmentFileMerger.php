<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Services;

use Illuminate\Container\Attributes\Singleton;

#[Singleton]
class EnvironmentFileMerger
{
    /** @param array<string, string> $newVariables */
    public function merge(string $currentEnv, array $newVariables): string
    {
        $existing = [];

        foreach (str($currentEnv)->explode("\n") as $line) {
            if (str($line)->trim()->startsWith('#')) {
                continue;
            }

            $parts = str($line)->explode('=', 2);

            if (count($parts) === 2) {
                $existing[$parts[0]] = $parts[1];
            }
        }

        $formattedVariables = array_map(
            $this->formatEnvironmentValue(...),
            $newVariables,
        );

        $merged = array_merge($existing, $formattedVariables);

        $result = [];

        foreach ($merged as $key => $value) {
            $result[] = "{$key}={$value}";
        }

        return implode("\n", $result);
    }

    /**
     * Forge validates the file it receives with phpdotenv, which rejects
     * unquoted values containing whitespace, quotes, a backslash or `#`,
     * and interpolates `$` in both unquoted and double-quoted values. A
     * value needing quotes is therefore single-quoted to stay literal;
     * double quotes are used only when the value itself contains a single
     * quote, escaping what phpdotenv still treats specially inside them.
     *
     * merge() re-reads the current file split by line, so a
     * literal newline inside a value would corrupt it on the next update
     * even though phpdotenv itself allows a newline inside quotes.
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
