---
title: API em PHP
description: Crie, encontre, publique e destrua ambientes a partir do seu código.
---

# API em PHP

A facade faz o mesmo que os comandos, para quando você precisa chamar o pacote de um controller, de um job ou de um comando seu:

```php
use Ddr\ForgeTestBranches\Facades\ForgeTestBranches;

$environment = ForgeTestBranches::create('feat/login');

$environment->domain; // feat-login.review.example.com
```

:::tip[Dica]
O `create` espera pelo Forge e pode levar vários minutos. Dentro da aplicação, chame-o de um job na fila com um `timeout` longo, nunca durante uma requisição.
:::

## Métodos {/* #methods */}

| Método | Devolve | Quando não há ambiente |
| --- | --- | --- |
| `create(string $branch)` | `EnvironmentData` | Cria |
| `find(string $branch)` | `?EnvironmentData` | `null` |
| `exists(string $branch)` | `bool` | `false` |
| `listAll()` | `array<EnvironmentData>` | `[]` |
| `deploy(string $branch)` | `void` | Lança `RuntimeException` |
| `destroy(string $branch)` | `void` | Lança `RuntimeException` |

Diferente do comando, o `create` não confere se o ambiente já existe nem a opção `branch.patterns`. Confira antes:

```php
$environment = ForgeTestBranches::find($branch) ?? ForgeTestBranches::create($branch);
```

## EnvironmentData

| Propriedade | Tipo | Observação |
| --- | --- | --- |
| `branch` | `string` | `feat/login` |
| `slug` | `string` | `feat-login` |
| `domain` | `string` | `feat-login.review.example.com` |
| `serverId` | `int` | |
| `siteId` | `int` | |
| `databaseId` | `?int` | Sempre `null` no `listAll()` |
| `databaseUserId` | `?int` | Sempre `null` no `listAll()` |

O `listAll()` não consulta os bancos. Para obter os IDs, chame `find()` com o branch.

## Exceções {/* #exceptions */}

Ficam em `Ddr\ForgeTestBranches\Exceptions`, e todas estendem `ForgeTestBranchesException`, que estende `RuntimeException`:

| Exceção | Lançada quando |
| --- | --- |
| `ConfigurationException` | Uma configuração obrigatória falta ou é inválida |
| `ResourceFailedException` | O Forge informa que um recurso falhou |
| `ResourceTimeoutException` | Um recurso demorou demais para ficar pronto |
| `DomainNotFoundException` | O site não tem registro do próprio domínio |
| `InvalidApiResponseException` | O Forge respondeu em um formato inesperado |

Erros HTTP da API do Forge chegam como exceções do [Saloon](https://docs.saloon.dev), como `Saloon\Exceptions\Request\RequestException`.
