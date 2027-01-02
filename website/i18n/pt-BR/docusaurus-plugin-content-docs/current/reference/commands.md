---
title: Comandos
description: Todos os comandos Artisan do pacote, com as opções e os códigos de saída.
---

# Comandos

| Comando | O que faz |
| --- | --- |
| [`install`](#install) | Publica a configuração e pede os valores |
| [`test-connection`](#test-connection) | Confere o token, a organização e o servidor |
| [`create`](#create) | Cria o ambiente de um branch |
| [`deploy`](#deploy) | Faz o deploy dele |
| [`update-script`](#update-script) | Envia de novo o script de deploy |
| [`list`](#list) | Lista os ambientes e encontra os órfãos |
| [`destroy`](#destroy) | Remove o ambiente |
| [`create-auth-json`](#create-auth-json) | Cria o `auth.json` durante o deploy |

Todos começam com `forge-test-branches:`. Terminam com `0` em caso de sucesso e `1` em caso de falha.

## Qual branch {/* #which-branch */}

`create`, `deploy`, `update-script` e `destroy` recebem `--branch`. Sem essa opção, usam a variável `CI_COMMIT_REF_NAME`, que o GitLab CI define sozinho. Sem nenhuma das duas, falham.

## install

```bash
php artisan forge-test-branches:install
```

Publica o `config/forge-test-branches.php` e depois pergunta, separadamente, se deve preencher o `.env` e se deve acrescentar os jobs ao `.gitlab-ci.yml`. Variáveis que o `.env` já tem não são alteradas, nem um pipeline que já tem os jobs.

## test-connection

```bash
php artisan forge-test-branches:test-connection
```

Lista os sites, os bancos e os usuários de banco do servidor. Não altera nada.

## create

```bash
php artisan forge-test-branches:create --branch=feat/login
```

Cria o ambiente e inicia o primeiro deploy. Dois casos terminam com `0` sem criar nada: o ambiente já existe, ou o branch não corresponde a [`branch.patterns`](./configuration.md#branches).

Se uma etapa falha, o comando remove o que tinha criado e termina com `1`.

## deploy

```bash
php artisan forge-test-branches:deploy --branch=feat/login
```

Inicia um deploy e termina sem esperar por ele. Falha se o ambiente não existe.

## update-script

```bash
php artisan forge-test-branches:update-script --branch=feat/login
```

Grava o script de deploy atual em um ambiente que já existe. Não faz o deploy nem mexe no `.env`.

## list

```bash
php artisan forge-test-branches:list
```

| Opção | Efeito |
| --- | --- |
| `--orphans` | Mostra só os ambientes cujo branch não existe mais |
| `--destroy-orphans` | Remove esses ambientes, depois de uma confirmação |
| `--force` | Dispensa a confirmação |

Veja [Órfãos](../guides/cleanup.md#orphans).

## destroy

```bash
php artisan forge-test-branches:destroy --branch=feat/login
```

Remove o site, o usuário do banco e o banco, **sem pedir confirmação**. Se o ambiente não existe, avisa e termina com `0`; assim o job do pipeline pode rodar mais de uma vez.

Se um dos três não puder ser removido, ele ainda tenta os outros e termina com `1`, dizendo o que sobrou.

## create-auth-json

```bash
php artisan forge-test-branches:create-auth-json
php artisan forge-test-branches:create-auth-json --cleanup
```

Usado pelo script de deploy padrão, no servidor. O primeiro cria o `auth.json` a partir do [`composer_auth`](../guides/private-packages.md); o segundo o apaga. Você não precisa rodá-los.
