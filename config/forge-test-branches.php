<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Forge API Token
    |--------------------------------------------------------------------------
    |
    | Laravel Forge API (v2) authentication token. Can be generated at:
    | https://forge.laravel.com/profile/api
    |
    | Required scopes: server:view, site:create, site:delete,
    | site:manage-deploys, site:manage-environment, site:meta,
    | site:manage-ssl, server:create-databases, server:delete-databases
    |
    */

    'forge_api_token' => env('FORGE_API_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Organization
    |--------------------------------------------------------------------------
    |
    | The slug of the Forge organization that owns the server.
    | It is returned by GET https://forge.laravel.com/api/orgs (attribute "slug").
    |
    */

    'organization' => env('FORGE_ORGANIZATION'),

    /*
    |--------------------------------------------------------------------------
    | Server ID
    |--------------------------------------------------------------------------
    |
    | The Forge server ID where review environments will be created.
    | It is returned by GET https://forge.laravel.com/api/orgs/{organization}/servers.
    |
    */

    'server_id' => env('FORGE_SERVER_ID'),

    /*
    |--------------------------------------------------------------------------
    | Domain Configuration
    |--------------------------------------------------------------------------
    |
    | Domain configuration for review environments.
    |
    | - base: Base domain (e.g., review.mysite.com)
    | - pattern: Pattern to generate the final domain. Supports:
    |   - {branch}: sanitized branch slug
    |   - {base}: configured base domain
    |
    | Example: feat-login.review.mysite.com
    |
    */

    'domain' => [
        'base' => env('FORGE_REVIEW_DOMAIN'),
        'pattern' => '{branch}.{base}',
    ],

    /*
    |--------------------------------------------------------------------------
    | Git Configuration
    |--------------------------------------------------------------------------
    |
    | Git repository configuration to be cloned in review environments.
    |
    | - provider: Git provider (gitlab, github, bitbucket)
    | - repository: Repository in user/repo format
    |
    | When running in GitLab CI, the repository is automatically detected
    | from CI_PROJECT_PATH if FORGE_GIT_REPOSITORY is not set.
    |
    */

    'git' => [
        'provider' => env('FORGE_GIT_PROVIDER', 'gitlab'),
        'repository' => env('FORGE_GIT_REPOSITORY', env('CI_PROJECT_PATH')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Branch Configuration
    |--------------------------------------------------------------------------
    |
    | Branch filtering configuration for review environments.
    |
    | - patterns: Array of glob patterns to match allowed branches.
    |             Use '*' to allow all branches (default).
    |             Examples: ['feat/*', 'review/*', 'fix/*']
    |
    */

    'branch' => [
        'patterns' => ['*'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Configuration
    |--------------------------------------------------------------------------
    |
    | Database configuration for review environments.
    |
    | - prefix: Prefix for database and user name (e.g., review_feat_login)
    |
    */

    'database' => [
        'prefix' => env('FORGE_DB_PREFIX', 'review_'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Site Configuration
    |--------------------------------------------------------------------------
    |
    | Site configuration to be created on Forge.
    |
    | - php_version: PHP version (php81, php82, php83, php84, php85)
    | - project_type: Site type (laravel, php, symfony, statamic, wordpress,
    |   phpmyadmin, nextjs, nuxtjs, static-html, other, custom)
    | - directory: Site public directory
    | - isolated: Whether the site should run in isolated mode (dedicated user)
    | - zero_downtime_deployments: Whether to enable Forge's zero-downtime
    |   deployments. Forge enables this by default for new sites, but the
    |   generated deploy script does not use the $CREATE_RELEASE() /
    |   $ACTIVATE_RELEASE() macros it requires, so it defaults to false here.
    |
    */

    'site' => [
        'php_version' => env('FORGE_PHP_VERSION', 'php84'),
        'project_type' => env('FORGE_PROJECT_TYPE', 'php'),
        'directory' => env('FORGE_WEB_DIRECTORY', '/public'),
        'isolated' => env('FORGE_ISOLATED', false),
        'zero_downtime_deployments' => env('FORGE_ZERO_DOWNTIME_DEPLOYMENTS', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Deploy Configuration
    |--------------------------------------------------------------------------
    |
    | Deploy configuration for review environments.
    |
    | - script: Custom deploy script. If null, uses the default script below.
    |           Supports {branch} placeholder which is replaced with the branch name.
    | - quick_deploy: Enables automatic deploy via repository push.
    | - seed: Run database seeders after migrations (default: false)
    | - seed_class: Specific seeder class to run (null = DatabaseSeeder)
    |
    | Default script (when script is null):
    |
    |   cd $FORGE_SITE_PATH
    |   git fetch origin {branch}
    |   git reset --hard origin/{branch}
    |   git clean -fd
    |
    |   $FORGE_COMPOSER install --no-dev --no-interaction --prefer-dist --optimize-autoloader
    |
    |   ( flock -w 10 9 || exit 1
    |       echo 'Restarting FPM...'; sudo -S service $FORGE_PHP_FPM reload ) 9>/tmp/fpmlock
    |
    |   if [ -f artisan ]; then
    |       $FORGE_PHP artisan migrate --force
    |       $FORGE_PHP artisan config:cache
    |       $FORGE_PHP artisan route:cache
    |       $FORGE_PHP artisan view:cache
    |   fi
    |
    */

    'deploy' => [
        'script' => null,
        'quick_deploy' => true,
        'seed' => env('FORGE_SEED', false),
        'seed_class' => env('FORGE_SEED_CLASS'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Configuration
    |--------------------------------------------------------------------------
    |
    | Webhook configuration for automatic environment destruction.
    | When a branch is deleted on GitLab, the corresponding environment
    | is automatically destroyed.
    |
    | - enabled: Enables the webhook endpoint
    | - secret: Secret token to validate requests (X-Gitlab-Token header)
    | - path: Webhook endpoint path
    |
    */

    'webhook' => [
        'enabled' => env('FORGE_WEBHOOK_ENABLED', true),
        'secret' => env('FORGE_WEBHOOK_SECRET'),
        'path' => 'forge-test-branches/webhook',
    ],

    /*
    |--------------------------------------------------------------------------
    | SSL Configuration
    |--------------------------------------------------------------------------
    |
    | SSL certificate configuration for review environments.
    |
    | - enabled: Whether to automatically obtain SSL certificates (default: true)
    | - verification_method: Let's Encrypt verification method (http-01 or
    |   dns-01). http-01 works out of the box; dns-01 requires a CNAME
    |   pointing the domain's verify-* subdomain at Forge, which this
    |   package does not create automatically.
    | - key_type: Private key type for the Let's Encrypt certificate (ecdsa
    |   or rsa). ecdsa is the modern default; rsa exists for compatibility
    |   with older clients or servers.
    |
    | When enabled, a Let's Encrypt SSL certificate will be obtained
    | automatically when creating a new review environment.
    |
    */

    'ssl' => [
        'enabled' => env('FORGE_SSL_ENABLED', true),
        'verification_method' => env('FORGE_SSL_VERIFICATION_METHOD', 'http-01'),
        'key_type' => env('FORGE_SSL_KEY_TYPE', 'ecdsa'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Composer Authentication
    |--------------------------------------------------------------------------
    |
    | Composer authentication configuration for private repositories.
    | Automatically creates auth.json during deployment.
    |
    | Supports placeholders:
    | - {env:VAR}: replaced with the variable from the .env of the site, on the
    |   server. Write it there through env_variables, below.
    |
    | Supported auth types:
    | - gitlab-token: GitLab personal/project access tokens
    | - github-oauth: GitHub personal access tokens
    | - bitbucket-oauth: Bitbucket app passwords
    | - http-basic: HTTP basic authentication
    |
    | Example:
    | 'composer_auth' => [
    |     'gitlab-token' => [
    |         'gitlab.com' => '{env:GITLAB_TOKEN}',
    |     ],
    |     'github-oauth' => [
    |         'github.com' => '{env:GITHUB_TOKEN}',
    |     ],
    | ],
    |
    */

    'composer_auth' => [],

    /*
    |--------------------------------------------------------------------------
    | Environment Variables
    |--------------------------------------------------------------------------
    |
    | Additional environment variables to set in review environments.
    |
    | Designed for GitLab CI/CD pipelines where sensitive values are stored
    | as GitLab CI/CD Variables (Settings > CI/CD > Variables).
    |
    | Supported placeholders:
    | - {slug}: replaced with the sanitized branch name
    | - {env:VAR}: replaced with value from GitLab CI environment variable
    |
    | Example:
    | 'env_variables' => [
    |     'APP_URL' => 'https://{slug}.review.mysite.com',
    |     'APP_KEY' => '{env:APP_KEY}',
    |     'AWS_ACCESS_KEY_ID' => '{env:AWS_ACCESS_KEY_ID}',
    |     'CACHE_PREFIX' => '{slug}_cache',
    | ],
    |
    */

    'env_variables' => [],

    /*
    |--------------------------------------------------------------------------
    | Logging Configuration
    |--------------------------------------------------------------------------
    |
    | Logging configuration for the package.
    |
    | - enabled: Whether logging is enabled (default: true)
    | - channel: Log channel name (default: forge-test-branches)
    | - driver: Log driver (default: daily)
    | - path: Log file path (default: storage/logs/forge-test-branches.log)
    | - days: Number of days to retain log files (default: 14)
    | - level: Minimum log level (default: debug)
    |
    */

    'logging' => [
        'enabled' => env('FORGE_LOG_ENABLED', true),
        'channel' => 'forge-test-branches',
        'driver' => 'daily',
        'path' => storage_path('logs/forge-test-branches.log'),
        'days' => 14,
        'level' => env('FORGE_LOG_LEVEL', 'debug'),
    ],
];
