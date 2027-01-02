---
title: Pacotes privados do Composer
description: Dê ao servidor acesso a pacotes privados durante o deploy.
---

# Pacotes privados do Composer

Quando a aplicação depende de um repositório privado, o `composer install` precisa de uma credencial no servidor. O script de deploy padrão cria o `auth.json` logo antes da instalação e o apaga logo depois.

Isso acontece **no servidor**, e não no pipeline. Por isso a credencial faz duas paradas: o pipeline a grava no `.env` do site, e a configuração a lê de lá.

```php title="config/forge-test-branches.php"
'env_variables' => [
    'GITLAB_TOKEN' => '{env:GITLAB_TOKEN}',
],

'composer_auth' => [
    'gitlab-token' => [
        'gitlab.com' => env('GITLAB_TOKEN'),
    ],
],
```

Tanto o `env()`, como acima, quanto o marcador `{env:NOME}` leem o `.env` do site. Prefira o `env()`, que funciona em todas as versões.

:::warning[Atenção]
Até a versão 2.2.3, o marcador ficava vazio do segundo deploy em diante, e a instalação dos pacotes privados falhava. Depois de atualizar o pacote, envie o script corrigido aos ambientes que já existem:

```bash
php artisan forge-test-branches:update-script --branch=feat/new-checkout
```
:::

O `composer_auth` tem a mesma estrutura do [`auth.json` do Composer](https://getcomposer.org/doc/articles/authentication-for-private-packages.md):

| Provedor | Chave | Valor |
| --- | --- | --- |
| GitLab | `gitlab-token` | `['gitlab.com' => env('GITLAB_TOKEN')]` |
| GitHub | `github-oauth` | `['github.com' => env('GITHUB_TOKEN')]` |
| Qualquer outro | `http-basic` | `['repo.example.com' => ['username' => env('REPO_USER'), 'password' => env('REPO_PASSWORD')]]` |

Use um token que só possa ler pacotes.

:::note[Nota]
O Forge também instala as dependências enquanto cria o site, antes de o arquivo de ambiente ser gravado. Se essa primeira instalação não conseguir acessar o repositório privado, cadastre a credencial também no servidor, pelo Forge.
:::
