<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

use function Laravel\Prompts\{confirm, password, select, text};

class InstallCommand extends Command
{
    protected $signature = 'forge-test-branches:install';

    protected $description = 'Installs and configures the Forge Test Branches package';

    public function handle(): int
    {
        $this->components->info('Installing Forge Test Branches...');

        $this->publishConfig();

        if (confirm('Would you like to configure environment variables now?', true)) {
            $this->configureEnv();
        }

        if (confirm('Would you like to add GitLab CI/CD configuration?', true)) {
            $this->configureGitlabCi();
        }

        $this->components->info('Installation completed!');
        $this->newLine();
        $this->components->bulletList([
            'Configure the GitLab webhook as described in the README',
        ]);

        return self::SUCCESS;
    }

    protected function publishConfig(): void
    {
        $this->call('vendor:publish', [
            '--tag' => 'forge-test-branches-config',
        ]);
    }

    protected function configureEnv(): void
    {
        $envPath = base_path('.env');

        if (! File::exists($envPath)) {
            $this->components->error('.env file not found.');

            return;
        }

        $variables = $this->collectEnvVariables();

        $envContent = File::get($envPath);
        $additions = [];
        $skipped = [];

        foreach ($variables as $key => $value) {
            if (str($envContent)->contains("{$key}=")) {
                $skipped[] = $key;

                continue;
            }

            $additions[] = "{$key}={$value}";
        }

        if ($skipped !== []) {
            $this->components->warn('Already set in .env, skipping: ' . implode(', ', $skipped));
        }

        if ($additions === []) {
            $this->components->info('All variables already exist in .env.');

            return;
        }

        $envContent .= "\n# Forge Test Branches\n" . implode("\n", $additions) . "\n";
        File::put($envPath, $envContent);

        $this->components->info('Variables added to .env.');
    }

    /** @return array<string, int|string> */
    protected function collectEnvVariables(): array
    {
        $token = password(
            label: 'FORGE_API_TOKEN (Forge API Token)',
            required: true,
        );

        $organization = text(
            label: 'FORGE_ORGANIZATION (Organization slug on Forge)',
            placeholder: 'my-organization',
            required: true,
        );

        $serverId = text(
            label: 'FORGE_SERVER_ID (Server ID on Forge)',
            required: true,
            validate: fn (string $value): ?string => is_numeric($value) ? null : 'ID must be numeric.',
        );

        $domain = text(
            label: 'FORGE_REVIEW_DOMAIN (Base domain for review apps)',
            placeholder: 'review.mysite.com',
            required: true,
        );

        $provider = select(
            label: 'FORGE_GIT_PROVIDER (Git Provider)',
            options: [
                'gitlab' => 'GitLab',
                'github' => 'GitHub',
                'bitbucket' => 'Bitbucket',
            ],
            default: 'gitlab',
        );

        $repository = text(
            label: 'FORGE_GIT_REPOSITORY (Repository in user/repo format)',
            placeholder: 'my-user/my-repo',
            required: true,
        );

        $webhookSecret = text(
            label: 'FORGE_WEBHOOK_SECRET (Secret to validate webhooks - optional)',
            placeholder: 'Leave empty to auto-generate',
        );

        if ($webhookSecret === '' || $webhookSecret === '0') {
            $webhookSecret = bin2hex(random_bytes(16));
            $this->components->info("Generated secret: {$webhookSecret}");
        }

        $variables = [];
        $variables['FORGE_API_TOKEN'] = $token;
        $variables['FORGE_ORGANIZATION'] = $organization;
        $variables['FORGE_SERVER_ID'] = $serverId;
        $variables['FORGE_REVIEW_DOMAIN'] = $domain;
        $variables['FORGE_GIT_PROVIDER'] = $provider;
        $variables['FORGE_GIT_REPOSITORY'] = $repository;
        $variables['FORGE_WEBHOOK_SECRET'] = $webhookSecret;

        return $variables;
    }

    protected function configureGitlabCi(): void
    {
        $ciPath = base_path('.gitlab-ci.yml');
        $stubPath = __DIR__ . '/../../stubs/.gitlab-ci.review.yml';

        if (! File::exists($stubPath)) {
            $this->components->error('GitLab CI stub file not found.');

            return;
        }

        $defaultDomain = config('forge-test-branches.domain.base') ?? 'review.example.com';

        $domain = text(
            label: 'Domain for review apps in CI',
            placeholder: 'review.mysite.com',
            default: $defaultDomain,
            required: true,
        );

        $stubContent = File::get($stubPath);
        $stubContent = str($stubContent)->replace('review.example.com', $domain)->toString();

        if (! File::exists($ciPath)) {
            File::put($ciPath, $stubContent);
            $this->components->info('.gitlab-ci.yml file created.');

            return;
        }

        $existingContent = File::get($ciPath);

        if (str($existingContent)->contains('forge-test-branches')) {
            $this->components->warn('Forge Test Branches configuration already exists in .gitlab-ci.yml.');

            return;
        }

        File::put($ciPath, $this->addReviewStage($existingContent) . "\n" . $this->extractReviewJobContent($stubContent));

        $this->components->info('Review apps configuration added to .gitlab-ci.yml.');
    }

    protected function addReviewStage(string $content): string
    {
        if (! str($content)->contains('stages:')) {
            return "stages:\n  - review\n\n" . $content;
        }

        if (str($content)->contains('review')) {
            return $content;
        }

        return str($content)->replace("stages:\n", "stages:\n  - review\n")->toString();
    }

    /**
     * The jobs start at the first top-level key after `stages`; everything
     * above it is the header of the stub.
     */
    protected function extractReviewJobContent(string $content): string
    {
        return str($content)->match('/^(?!stages:)[a-z_]+:.*/ms')->toString();
    }
}
