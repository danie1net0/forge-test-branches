<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Services;

use Illuminate\Container\Attributes\Singleton;

#[Singleton]
class EnvironmentVariablesBuilder
{
    /**
     * @return array<string, string>
     */
    public function build(string $slug): array
    {
        $customVariables = config('forge-test-branches.env_variables', []);

        if (! is_array($customVariables)) {
            return [];
        }

        $variables = [];

        foreach ($customVariables as $key => $value) {
            $processed = str($value)->replace('{slug}', $slug)->toString();
            $processed = $this->replaceEnvPlaceholders($processed);
            $variables[$key] = $processed;
        }

        return $variables;
    }

    private function replaceEnvPlaceholders(string $value): string
    {
        return str($value)
            ->replaceMatches('/\{env:([A-Z_]+)\}/', fn (array $matches): string => (string) env($matches[1]))
            ->toString();
    }
}
