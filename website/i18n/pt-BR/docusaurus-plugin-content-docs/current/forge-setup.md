---
title: Configuração do Forge
description: O token da API e os escopos dele, a organização, o servidor e o registro DNS.
---

# Configuração do Forge

## Token da API {/* #api-token */}

Crie um token em [forge.laravel.com/profile/api](https://forge.laravel.com/profile/api) com estes escopos:

| Escopo | Usado para |
| --- | --- |
| `server:view` | Listar sites, bancos e usuários de banco |
| `site:create` | Criar o site |
| `site:delete` | Apagar o site |
| `site:manage-deploys` | Fazer deploy, gravar o script e ligar o deploy por push |
| `site:manage-environment` | Gravar o `.env` do site |
| `site:meta` | Ler os domínios do site |
| `site:manage-ssl` | Pedir o certificado |
| `server:create-databases` | Criar o banco e o usuário dele |
| `server:delete-databases` | Apagar o banco e o usuário dele |

Guarde o valor em `FORGE_API_TOKEN`. Tokens da primeira versão da API do Forge não funcionam.

## Organização {/* #organization */}

`FORGE_ORGANIZATION` é o slug que aparece no endereço quando você está conectado ao Forge: `forge.laravel.com/{organization}/…`.

A API também mostra esse valor, se o token tiver o escopo `organization:view`:

```bash
curl -H "Authorization: Bearer $FORGE_API_TOKEN" -H "Accept: application/json" https://forge.laravel.com/api/orgs
```

## Servidor {/* #server */}

`FORGE_SERVER_ID` é o ID numérico do servidor que vai receber os ambientes. Ele está na página do servidor, no Forge.

O servidor precisa ter:

- um banco de dados, MySQL ou PostgreSQL
- a versão do PHP definida em `FORGE_PHP_VERSION` (`php84` por padrão)
- acesso ao seu provedor de git, conectado no Forge

:::tip[Dica]
Use um servidor só para os ambientes de revisão. Eles rodam código que ninguém aprovou ainda, com `APP_DEBUG=true`, e não devem dividir a máquina com a produção.
:::

## DNS {/* #dns */}

Cada ambiente é um subdomínio; basta criar um registro curinga para o domínio base:

| Tipo | Nome | Valor |
| --- | --- | --- |
| `A` | `*.review.example.com` | Endereço IP do servidor |

Depois defina o domínio base, sem o asterisco:

```ini title=".env"
FORGE_REVIEW_DOMAIN=review.example.com
```

O registro precisa funcionar antes do primeiro ambiente: o Let's Encrypt abre o endereço para emitir o certificado.

## Confira tudo {/* #check-everything */}

```bash
php artisan forge-test-branches:test-connection
```

O comando confere o token, a organização e o servidor. Ele não confere o registro DNS; para isso, use `dig qualquer.review.example.com`.
