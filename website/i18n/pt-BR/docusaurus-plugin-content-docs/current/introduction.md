---
title: Introdução
description: O que o Forge Test Branches cria para cada branch do git, o que ele remove e o que espera de você.
---

# Introdução

O Forge Test Branches é um pacote Laravel que cria um ambiente de revisão no [Laravel Forge](https://forge.laravel.com) para um branch do git. Quem precisa ver uma funcionalidade antes do merge recebe um endereço para abrir, e você não precisa preparar um servidor para isso.

## O que ele cria {/* #what-it-creates */}

Um único comando, `forge-test-branches:create`, pede ao Forge tudo de que o branch precisa:

| Recurso | Exemplo para `feat/new-checkout` |
| --- | --- |
| Banco de dados | `review_feat_new_checkout` |
| Usuário do banco, com acesso só a esse banco | `review_feat_new_checkout` |
| Site, ligado ao branch | `feat-new-checkout.review.example.com` |
| Arquivo de ambiente, com as credenciais e as suas variáveis | `APP_ENV=staging`, `DB_DATABASE=…` |
| Script de deploy | Composer, migrations e caches |
| Certificado do Let's Encrypt | `https://` pronto para compartilhar |

Se alguma etapa falha, o que já tinha sido criado é removido.

## O que ele remove {/* #what-it-removes */}

Quando o branch deixa de ser necessário, o site, o banco e o usuário são apagados. Você escolhe o que dispara a remoção: um [webhook](./guides/cleanup.md#webhook) quando o branch é apagado, um job no [pipeline](./ci/gitlab.md) ou uma [varredura agendada](./guides/cleanup.md#orphans) dos ambientes cujo branch não existe mais.

## Quando ele ajuda {/* #when-it-helps */}

- **Aprovação antes do merge.** Produto e cliente abrem um link, em vez de esperar por um servidor de homologação compartilhado.
- **Migrations.** Cada ambiente roda as suas em um banco próprio; uma migration que falha não atrapalha mais ninguém.
- **Serviços externos.** Cada branch pode ter as próprias credenciais de teste e endereços de retorno.

## Do que você precisa {/* #what-you-need */}

- PHP 8.4 ou mais novo
- Laravel 12.21 ou mais novo
- Um servidor no Laravel Forge, com MySQL ou PostgreSQL
- Um domínio com um registro DNS curinga que aponte para esse servidor

O pacote não guarda dados próprios: não tem migrations e encontra cada ambiente no Forge pelo nome. Você pode rodá-lo da sua máquina, de um pipeline ou da aplicação, sempre com o mesmo resultado.

A seguir: [crie o primeiro ambiente](./getting-started.md).
