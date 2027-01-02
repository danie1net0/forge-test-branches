# Forge Test Branches

[![Latest Version on Packagist](https://img.shields.io/packagist/v/ddr/forge-test-branches.svg?style=flat-square)](https://packagist.org/packages/ddr/forge-test-branches)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/danie1net0/forge-test-branches/run-tests.yml?branch=master&label=tests&style=flat-square)](https://github.com/ddr/forge-test-branches/actions?query=workflow%3Arun-tests+branch%3Amaster)
[![Total Downloads](https://img.shields.io/packagist/dt/ddr/forge-test-branches.svg?style=flat-square)](https://packagist.org/packages/ddr/forge-test-branches)

**Idiomas:** [English](README.en.md) | [Español](README.es.md) | Português

**Documentação:** [danie1net0.github.io/forge-test-branches/pt-BR](https://danie1net0.github.io/forge-test-branches/pt-BR/)

Crie ambientes de teste efêmeros (review apps) a partir de branches git no Laravel Forge. Ideal para validar features com stakeholders antes do merge.

## Propósito

Este pacote automatiza a criação e gerenciamento de ambientes de teste no Laravel Forge. Ele elimina a configuração manual necessária para criar sites temporários a partir de branches git.

Sem o pacote, criar um ambiente de teste requer:

- Criar site manualmente no Forge
- Configurar repositório git e branch
- Criar banco de dados
- Criar usuário de banco de dados
- Configurar variáveis de ambiente
- Configurar SSL
- Fazer deploy inicial
- Lembrar de deletar tudo depois

Com o pacote, você executa um comando e tudo isso acontece automaticamente. Quando a branch é deletada, um webhook limpa os recursos.

## O que ele faz

O pacote gerencia o ciclo completo de ambientes de review:

**Criação**

1. Cria banco de dados com prefixo configurável
2. Cria usuário de banco com acesso apenas ao banco criado
3. Cria um site no Forge com domínio baseado no nome da branch e o repositório git na branch especificada
4. Configura variáveis de ambiente customizadas
5. Executa script de deploy (composer, migrations e caches)
6. Configura certificado SSL Let's Encrypt
7. Habilita quick deploy (opcional)

**Destruição**

- Webhook detecta quando branch é deletada
- Remove site, banco de dados e usuário do banco

## Casos de uso

### 1. Validação de features com product managers

Você está desenvolvendo uma nova interface de checkout. O PM precisa validar antes do merge para produção.

```bash
git checkout -b feat/new-checkout

# ... desenvolve a feature ...

# Cria ambiente de teste
php artisan forge-test-branches:create --branch=feat/new-checkout
```

Resultado: `https://feat-new-checkout.review.myapp.com` com banco de dados próprio, SSL válido, pronto para validação.

O PM acessa o link, valida a feature. Após o merge, o webhook deleta o ambiente automaticamente.

### 2. Testes com APIs externas

Feature de pagamento integrando com gateway. Cada branch precisa usar credenciais de sandbox.

```php
// config/forge-test-branches.php
'env_variables' => [
    'PAYMENT_GATEWAY_URL' => 'https://sandbox.gateway.com',
    'PAYMENT_GATEWAY_KEY' => 'sandbox_key_{slug}',
],
```

Cada ambiente de review tem suas próprias credenciais, evitando interferência entre testes.

### 3. Demonstrações para clientes

Agência desenvolvendo features customizadas. Cliente quer ver progresso antes da entrega.

```yaml
# .gitlab-ci.yml
review_app:
    stage: review
    script:
        - php artisan forge-test-branches:create
        - php artisan forge-test-branches:deploy
    when: manual
```

Developer cria branch, abre MR e clica em "Deploy Review". Cliente acessa ambiente isolado sem afetar outros ambientes.

### 4. Testes de migração de schema

Nova migration que altera estrutura do banco. Precisa validar em ambiente limpo antes do merge.

```bash
git checkout -b feat/add-user-preferences

# Cria ambiente e roda migrations automaticamente
php artisan forge-test-branches:create
```

O deploy automático roda as migrations. Se falhar, você corrige antes do merge para develop/main.

### 5. Debugging de bugs em produção

Bug reportado em produção. Você precisa investigar com dados similares mas sem risco.

```bash
git checkout -b fix/payment-timeout production
php artisan forge-test-branches:create
```

Ambiente idêntico à produção, com seeders de dados realistas. Você investiga, aplica fix, testa e valida antes de fazer merge.

### 6. Testes de performance com dados reais

Feature de exportação de relatórios. Precisa testar com volume de dados realista.

```php
// config/forge-test-branches.php
'deploy' => [
    'seed' => true,
    'seed_class' => 'PerformanceSeeder',
],
```

Cada deploy executa o seeder que cria 100k+ registros. Você testa performance isoladamente.

## Como funciona

```
CRIAÇÃO:
Branch criada → CI/CD dispara comandos → Site + DB + SSL criados
                                          ↓
                        https://branch-name.review.mysite.com

DESTRUIÇÃO:
Branch deletada → Webhook dispara → Site + DB removidos
```

## Requisitos

- PHP 8.4+
- Laravel 12.21+
- Conta Laravel Forge com um token de API para a [API v2 do Forge](https://forge.laravel.com/docs/api-reference/introduction)

## Instalação

```bash
composer require ddr/forge-test-branches
```

Instalação interativa (recomendado):

```bash
php artisan forge-test-branches:install
```

Este comando:

- Publica configuração
- Configura variáveis de ambiente
- Opcionalmente adiciona job ao GitLab CI

## Configuração

Adicione ao `.env`:

```env
FORGE_API_TOKEN=seu-token-forge
FORGE_ORGANIZATION=slug-da-sua-organizacao
FORGE_SERVER_ID=123456
FORGE_REVIEW_DOMAIN=review.mysite.com
FORGE_GIT_PROVIDER=gitlab
FORGE_GIT_REPOSITORY=usuario/repositorio
```

Configuração completa em `config/forge-test-branches.php`:

```php
return [
    'forge_api_token' => env('FORGE_API_TOKEN'),
    'organization' => env('FORGE_ORGANIZATION'),
    'server_id' => env('FORGE_SERVER_ID'),

    'domain' => [
        'base' => env('FORGE_REVIEW_DOMAIN'),
        'pattern' => '{branch}.{base}',
    ],

    'git' => [
        'provider' => env('FORGE_GIT_PROVIDER', 'gitlab'),
        'repository' => env('FORGE_GIT_REPOSITORY'),
    ],

    'branch' => [
        'patterns' => ['*'], // ou ['feat/*', 'fix/*']
    ],

    'database' => [
        'prefix' => env('FORGE_DB_PREFIX', 'review_'),
    ],

    'site' => [
        'php_version' => env('FORGE_PHP_VERSION', 'php84'),
        'project_type' => env('FORGE_PROJECT_TYPE', 'php'), // laravel, php, symfony, statamic, wordpress, phpmyadmin, nextjs, nuxtjs, static-html, other, custom
        'directory' => env('FORGE_WEB_DIRECTORY', '/public'),
        'isolated' => env('FORGE_ISOLATED', false),
    ],

    'deploy' => [
        'script' => null, // null = script padrão do pacote
        'quick_deploy' => true,
        'seed' => env('FORGE_SEED', false),
        'seed_class' => env('FORGE_SEED_CLASS'),
    ],

    'webhook' => [
        'enabled' => env('FORGE_WEBHOOK_ENABLED', true),
        'secret' => env('FORGE_WEBHOOK_SECRET'),
        'path' => 'forge-test-branches/webhook',
    ],

    'env_variables' => [
        // Variáveis customizadas para o .env do site
        // 'APP_URL' => 'https://{slug}.review.mysite.com',
    ],
];
```

### Token da API do Forge

O pacote usa a API v2 do Forge. Crie um token em [forge.laravel.com/profile/api](https://forge.laravel.com/profile/api) com os seguintes escopos:

| Escopo                    | Usado para                                        |
| ------------------------- | ------------------------------------------------- |
| `server:view`             | Listar sites, bancos de dados e usuários de banco |
| `site:create`             | Criar sites                                       |
| `site:delete`             | Deletar sites                                     |
| `site:manage-deploys`     | Deploy, atualizar script de deploy, quick deploy  |
| `site:manage-environment` | Atualizar o `.env` do site                        |
| `site:meta`               | Listar domínios do site                           |
| `site:manage-ssl`         | Criar certificados Let's Encrypt                  |
| `server:create-databases` | Criar bancos de dados e usuários de banco         |
| `server:delete-databases` | Deletar bancos de dados e usuários de banco       |

Toda requisição é vinculada a uma organização. `FORGE_ORGANIZATION` é o slug da organização, visível na URL quando você está logado no Forge (`forge.laravel.com/{organization}/...`). Também é possível listar via API, mas isso exige o escopo extra `organization:view`:

```bash
curl -H "Authorization: Bearer $FORGE_API_TOKEN" -H "Accept: application/json" https://forge.laravel.com/api/orgs
```

Execute `php artisan forge-test-branches:test-connection` para validar o token, a organização e o servidor.

## Uso

### Comandos

```bash
# Criar ambiente
php artisan forge-test-branches:create --branch=feat/nova-feature

# Deploy de atualizações
php artisan forge-test-branches:deploy --branch=feat/nova-feature

# Destruir ambiente
php artisan forge-test-branches:destroy --branch=feat/nova-feature

# Atualizar script de deploy de um ambiente existente
php artisan forge-test-branches:update-script --branch=feat/nova-feature

# Testar conexão com a API do Forge
php artisan forge-test-branches:test-connection

# Listar ambientes (mostra status Active/Orphan)
php artisan forge-test-branches:list

# Listar apenas ambientes órfãos (branch não existe mais no remoto)
php artisan forge-test-branches:list --orphans

# Destruir todos os ambientes órfãos (com confirmação)
php artisan forge-test-branches:list --destroy-orphans
```

No CI/CD, a variável `CI_COMMIT_REF_NAME` é detectada automaticamente:

```bash
php artisan forge-test-branches:create
```

### Facade

```php
use Ddr\ForgeTestBranches\Facades\ForgeTestBranches;

// Criar
$env = ForgeTestBranches::create('feat/nova-feature');
echo $env->domain; // feat-nova-feature.review.mysite.com

// Verificar existência
if (ForgeTestBranches::exists('feat/nova-feature')) {
    //
}

// Buscar
$env = ForgeTestBranches::find('feat/nova-feature');

// Deploy
ForgeTestBranches::deploy('feat/nova-feature');

// Destruir
ForgeTestBranches::destroy('feat/nova-feature');

// Listar todos os ambientes
$environments = ForgeTestBranches::listAll();
```

## Integração CI/CD

### GitLab

Adicione ao `.gitlab-ci.yml`:

```yaml
stages:
    - review

review_app:
    stage: review
    image: php:8.4-cli
    before_script:
        - apt-get update && apt-get install -y git unzip
        - curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
        - composer install --no-interaction --prefer-dist
    script:
        - php artisan forge-test-branches:create --branch=$CI_COMMIT_REF_NAME
        - php artisan forge-test-branches:deploy --branch=$CI_COMMIT_REF_NAME
    environment:
        name: review/$CI_COMMIT_REF_SLUG
        url: https://$CI_COMMIT_REF_SLUG.review.mysite.com
        on_stop: stop_review
    rules:
        - if: $CI_MERGE_REQUEST_ID
          when: manual

stop_review:
    stage: review
    image: php:8.4-cli
    before_script:
        - apt-get update && apt-get install -y git unzip
        - curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
        - composer install --no-interaction --prefer-dist
    script:
        - php artisan forge-test-branches:destroy --branch=$CI_COMMIT_REF_NAME
    environment:
        name: review/$CI_COMMIT_REF_SLUG
        action: stop
    rules:
        - if: $CI_MERGE_REQUEST_ID
          when: manual
```

O `on_stop: stop_review` garante que o GitLab destrói o ambiente automaticamente quando o merge request é mergeado.

### Webhook para Limpeza Automática

O webhook detecta quando uma branch é deletada e remove automaticamente o ambiente de review.

**Como funciona:**

- GitLab: Envia um Push Hook com `after: "0000000000000000000000000000000000000000"` quando branch é deletada
- GitHub: Envia um evento `delete` quando branch é deletada

**Configuração no GitLab:**

1. Vá em **Settings > Webhooks**
2. URL: `https://sua-app.com/forge-test-branches/webhook`
3. Secret token: **mesmo valor de `FORGE_WEBHOOK_SECRET` do .env**
4. Marque apenas: **Push events**
5. Desmarque "Enable SSL verification" se estiver usando domínio de desenvolvimento
6. Clique em "Add webhook"

**Testar webhook:**
Após configurar, clique em "Test" > "Push events" no GitLab. Você deve ver HTTP 200 e mensagem "Event ignored" ou "Not a branch deletion" (normal, pois o teste não é uma deleção real).

**GitHub**

1. Settings > Webhooks
2. Payload URL: `https://sua-app.com/forge-test-branches/webhook`
3. Secret: valor de `FORGE_WEBHOOK_SECRET`
4. Events: **Branch or tag deletion**

### GitHub Actions

```yaml
name: Review App

on:
    pull_request:
        types: [opened, synchronize]

jobs:
    deploy-review:
        runs-on: ubuntu-latest
        steps:
            - uses: actions/checkout@v4

            - name: Setup PHP
              uses: shivammathur/setup-php@v2
              with:
                  php-version: "8.4"

            - name: Install Dependencies
              run: composer install --no-interaction

            - name: Create Review Environment
              env:
                  FORGE_API_TOKEN: ${{ secrets.FORGE_API_TOKEN }}
                  FORGE_ORGANIZATION: ${{ secrets.FORGE_ORGANIZATION }}
                  FORGE_SERVER_ID: ${{ secrets.FORGE_SERVER_ID }}
                  FORGE_REVIEW_DOMAIN: ${{ secrets.FORGE_REVIEW_DOMAIN }}
                  FORGE_GIT_PROVIDER: github
                  FORGE_GIT_REPOSITORY: ${{ github.repository }}
                  BRANCH: ${{ github.head_ref }}
              run: |
                  php artisan forge-test-branches:create --branch="$BRANCH"
                  php artisan forge-test-branches:deploy --branch="$BRANCH"
```

## Configurações avançadas

### Script de deploy customizado

```php
'deploy' => [
    'script' => <<<'SCRIPT'
cd $FORGE_SITE_PATH
git pull origin $FORGE_SITE_BRANCH

composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache

npm ci
npm run build
SCRIPT,
],
```

### Variáveis de ambiente customizadas

```php
'env_variables' => [
    'APP_ENV' => 'staging',
    'APP_DEBUG' => 'true',
    'APP_URL' => 'https://{slug}.review.mysite.com',
    'CACHE_PREFIX' => '{slug}_cache',
],
```

O placeholder `{slug}` é substituído pelo nome sanitizado da branch.

### Filtros de branch

```php
'branch' => [
    'patterns' => ['feat/*', 'fix/*'],
],
```

Apenas branches que correspondem aos padrões terão ambientes criados.

### Limpeza de órfãos

Ambientes ficam órfãos quando a branch é deletada sem acionar o webhook (ex: deletada via merge request). O comando `list` detecta esses ambientes comparando com as branches remotas via `git ls-remote`. O ambiente é mantido enquanto alguma branch remota corresponder ao domínio dele, mesmo que o Forge não informe a branch do site.

```bash
# Ver todos os ambientes com status
php artisan forge-test-branches:list

# Saída:
# +---------------------+-------------------------------------------+--------+---------+
# | Branch              | Domain                                    | Status | Site ID |
# +---------------------+-------------------------------------------+--------+---------+
# | feat/branch-ativa   | feat-branch-ativa.review.mysite.com       | Active | 123456  |
# | feat/branch-removida| feat-branch-removida.review.mysite.com    | Orphan | 123457  |
# +---------------------+-------------------------------------------+--------+---------+

# Destruir todos os órfãos (pede confirmação)
php artisan forge-test-branches:list --destroy-orphans

# Destruir sem confirmação (para tarefas agendadas)
php artisan forge-test-branches:list --destroy-orphans --force
```

Você também pode agendar a limpeza de órfãos no `routes/console.php`:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('forge-test-branches:list --destroy-orphans --force')
    ->weekly();
```

### Logging

O pacote registra todas as operações em um canal dedicado. Os logs são gravados em `storage/logs/forge-test-branches-YYYY-MM-DD.log` com rotação diária.

Eventos registrados:

- Criação, destruição e deploy de ambientes
- Webhook recebido, processado, ignorado ou rejeitado
- Falhas na validação de assinatura

Configuração em `config/forge-test-branches.php`:

```php
'logging' => [
    'enabled' => env('FORGE_LOG_ENABLED', true),
    'channel' => 'forge-test-branches',
    'driver' => 'daily',
    'path' => storage_path('logs/forge-test-branches.log'),
    'days' => 14,
    'level' => env('FORGE_LOG_LEVEL', 'debug'),
],
```

Defina `FORGE_LOG_ENABLED=false` para silenciar as mensagens `info` e `debug` (erros e avisos são sempre registrados) ou `FORGE_LOG_LEVEL=info` para reduzir a verbosidade.

### Database seeding

```php
'deploy' => [
    'seed' => true,
    'seed_class' => 'ReviewSeeder',
],
```

Ou via `.env`:

```env
FORGE_SEED=true
FORGE_SEED_CLASS=ReviewSeeder
```

## Troubleshooting

### "Site creation failed"

Verifique:

- `FORGE_API_TOKEN` é um token da API v2 do Forge com os [escopos necessários](#token-da-api-do-forge)
- `FORGE_ORGANIZATION` é o slug da organização dona do servidor
- `FORGE_SERVER_ID` existe e é acessível
- Domínio base está configurado no DNS

### "Database creation failed"

Verifique:

- Servidor tem MySQL/PostgreSQL instalado
- Prefixo do banco não conflita com bancos existentes

### Webhook não funciona

**1. Verifique se o webhook está sendo chamado:**

- No GitLab: Settings > Webhooks > clique no webhook > "Recent events"
- Veja se há requests e qual o status code retornado

**2. HTTP 401 - Unauthorized:**

- O `FORGE_WEBHOOK_SECRET` no `.env` deve ser EXATAMENTE igual ao configurado no GitLab
- Verifique espaços em branco ou caracteres extras
- Sem secret, o endpoint recusa toda chamada com HTTP 403: `FORGE_WEBHOOK_SECRET` é obrigatório

**3. HTTP 404 - Not Found:**

- Verifique se `FORGE_WEBHOOK_ENABLED=true` no `.env`
- Execute `php artisan config:clear`
- Execute `php artisan route:list | grep webhook` para ver se a rota existe

**4. HTTP 500 - Server Error:**

- Verifique os logs da aplicação: `tail -f storage/logs/laravel.log`

**5. Webhook não dispara ao deletar branch:**

- Certifique-se de marcar **apenas** "Push events" no GitLab
- Aguarde alguns segundos após deletar a branch
- Verifique em "Recent events" no GitLab se o webhook foi disparado

**6. Teste manual do webhook:**

```bash
# Substitua os valores pelos seus
curl -X POST https://sua-app.com/forge-test-branches/webhook \
  -H "X-Gitlab-Event: Push Hook" \
  -H "X-Gitlab-Token: seu-secret-token" \
  -H "Content-Type: application/json" \
  -d '{
    "ref": "refs/heads/feat/test-branch",
    "after": "0000000000000000000000000000000000000000"
  }'
```

Se retornar `{"message":"Environment not found"}` está funcionando! (o webhook está ativo, apenas não há ambiente para esse branch)

### SSL não é gerado

O certificado é gerado automaticamente após criação do site. Se falhar:

- Verifique se domínio aponta para o servidor
- Aguarde propagação DNS (alguns minutos)

## Atualização a partir da 1.x (API v1 do Forge)

O Forge desativou a API v1, então a versão 2.x deste pacote se comunica com a API v2 do Forge:

1. Crie um novo token de API com os [escopos necessários](#token-da-api-do-forge)
2. Adicione `FORGE_ORGANIZATION` ao seu `.env` (e às variáveis do CI/CD)
3. Adicione `'organization' => env('FORGE_ORGANIZATION')` ao seu `config/forge-test-branches.php` publicado
4. `FORGE_PROJECT_TYPE` agora aceita os tipos de site da v2 (`laravel`, `php`, `symfony`, `statamic`, `wordpress`, `phpmyadmin`, `nextjs`, `nuxtjs`, `static-html`, `other`, `custom`)

Se você usa o client do Forge diretamente: o repositório git agora é definido na criação do site (`InstallGitRepositoryData` foi removido), os certificados são gerenciados via `ForgeClient::domains()`, e `CreateSiteData`, `CreateDatabaseUserData`, `SiteData`, `DatabaseUserData` e `CertificateData` seguem os nomes de campos da v2. `SiteResource::findByDomain()` agora é `findByName()`; `getEnvironment()`/`updateEnvironment()` agora são `getEnvironmentFile()`/`updateEnvironmentFile()`; `CertificateData::isActive()` agora é `isReady()`. As exceções próprias do pacote ficam em `Ddr\ForgeTestBranches\Exceptions` (todas estendem `RuntimeException`, então blocos `catch (RuntimeException)` existentes continuam funcionando).

Novas chaves de config: `FORGE_ZERO_DOWNTIME_DEPLOYMENTS` (padrão `false` — o Forge liga o zero-downtime deploy por padrão em sites novos, mas o script gerado não usa as macros de release exigidas), `FORGE_SSL_VERIFICATION_METHOD` (padrão `http-01`) e `FORGE_SSL_KEY_TYPE` (padrão `ecdsa`, aceita `rsa`).

## Testes

```bash
composer test
composer test:coverage
composer test:mutation
composer analyse
```

## Changelog

Veja [CHANGELOG](CHANGELOG.md) para mudanças recentes.

## Créditos

- [Daniel Neto](https://github.com/danie1net0)
- [Todos os Contribuidores](../../contributors)

## Licença

MIT License. Veja [LICENSE.md](LICENSE.md) para mais informações.
