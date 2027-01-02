---
title: Deploy script and seeders
description: What the default script runs, how to replace it and how to fill the database.
---

# Deploy script and seeders

## Default script

Without any setting, each environment gets this script, with the name of its branch:

```bash
cd $FORGE_SITE_PATH
git fetch origin feat/new-checkout
git reset --hard origin/feat/new-checkout
git clean -fd

$FORGE_PHP artisan config:clear
# creates auth.json, when composer_auth is set
$FORGE_COMPOSER install --no-dev --no-interaction --prefer-dist --optimize-autoloader
# removes auth.json

# reloads PHP-FPM

$FORGE_PHP artisan migrate --force
$FORGE_PHP artisan config:cache
$FORGE_PHP artisan route:cache
$FORGE_PHP artisan view:cache
```

It uses `git reset --hard`, so a force push on the branch doesn't break the deploy.

## Your own script

The default script doesn't build the front end. To do it, or to change any step, write the whole script. `{branch}` is replaced with the name of the branch:

```php title="config/forge-test-branches.php"
'deploy' => [
    'script' => <<<'BASH'
        cd $FORGE_SITE_PATH
        git fetch origin {branch}
        git reset --hard origin/{branch}

        $FORGE_COMPOSER install --no-dev --no-interaction --prefer-dist --optimize-autoloader
        npm ci
        npm run build

        $FORGE_PHP artisan migrate --force
        $FORGE_PHP artisan optimize
        BASH,
    'quick_deploy' => true,
],
```

Your script replaces the default one completely. The seeder settings and `composer_auth` below only act on the default script.

To send a new version of the script to an environment that already exists:

```bash
php artisan forge-test-branches:update-script --branch=feat/new-checkout
```

## Seeders

```ini title=".env"
FORGE_SEED=true
FORGE_SEED_CLASS=ReviewSeeder
```

`db:seed` then runs after the migrations, on **every** deploy. Without `FORGE_SEED_CLASS`, it runs `DatabaseSeeder`.

Write the seeder so that it can run more than once:

```php title="database/seeders/ReviewSeeder.php"
public function run(): void
{
    User::query()->updateOrCreate(
        ['email' => 'review@example.com'],
        ['name' => 'Reviewer', 'password' => Hash::make('password')],
    );
}
```

:::tip
The default script installs the dependencies with `--no-dev`, which leaves Faker out. A seeder that uses factories needs Faker in `require`, or a script of your own.
:::

## Deploy on each push

With `quick_deploy` set to `true`, the default, Forge deploys the environment whenever the branch receives a push. Set it to `false` if only the pipeline should deploy.
