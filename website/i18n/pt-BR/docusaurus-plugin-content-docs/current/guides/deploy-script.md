---
title: Script de deploy e seeders
description: O que o script padrão executa, como trocá-lo e como preencher o banco.
---

# Script de deploy e seeders

## Script padrão {/* #default-script */}

Sem nenhuma configuração, cada ambiente recebe este script, com o nome do branch dele:

```bash
cd $FORGE_SITE_PATH
git fetch origin feat/new-checkout
git reset --hard origin/feat/new-checkout
git clean -fd

$FORGE_PHP artisan config:clear
# cria o auth.json, quando há composer_auth
$FORGE_COMPOSER install --no-dev --no-interaction --prefer-dist --optimize-autoloader
# remove o auth.json

# recarrega o PHP-FPM

$FORGE_PHP artisan migrate --force
$FORGE_PHP artisan config:cache
$FORGE_PHP artisan route:cache
$FORGE_PHP artisan view:cache
```

Como ele usa `git reset --hard`, um push forçado no branch não quebra o deploy.

## O seu próprio script {/* #your-own-script */}

O script padrão não compila o front-end. Para compilar, ou para mudar qualquer etapa, escreva o script inteiro. `{branch}` é substituído pelo nome do branch:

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

O seu script substitui o padrão por completo. As configurações de seeder abaixo e o `composer_auth` só valem para o script padrão.

Para enviar uma versão nova do script a um ambiente que já existe:

```bash
php artisan forge-test-branches:update-script --branch=feat/new-checkout
```

## Seeders {/* #seeders */}

```ini title=".env"
FORGE_SEED=true
FORGE_SEED_CLASS=ReviewSeeder
```

O `db:seed` passa a rodar depois das migrations, em **todo** deploy. Sem `FORGE_SEED_CLASS`, ele roda o `DatabaseSeeder`.

Escreva o seeder de modo que ele possa rodar mais de uma vez:

```php title="database/seeders/ReviewSeeder.php"
public function run(): void
{
    User::query()->updateOrCreate(
        ['email' => 'review@example.com'],
        ['name' => 'Reviewer', 'password' => Hash::make('password')],
    );
}
```

:::tip[Dica]
O script padrão instala as dependências com `--no-dev`, o que deixa o Faker de fora. Um seeder que usa factories precisa do Faker em `require`, ou de um script seu.
:::

## Deploy a cada push {/* #deploy-on-each-push */}

Com `quick_deploy` em `true`, o padrão, o Forge faz o deploy do ambiente sempre que o branch recebe um push. Use `false` se só o pipeline deve fazer o deploy.
