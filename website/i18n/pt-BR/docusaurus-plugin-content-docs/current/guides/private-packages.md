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

Use `env()` no `composer_auth`, como acima, e não o marcador `{env:NOME}`. O script de deploy roda `config:cache` no fim: o `env()` é guardado já com o valor, enquanto o marcador só seria lido no deploy seguinte, quando o Laravel não carrega mais o `.env`, e ficaria vazio.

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
