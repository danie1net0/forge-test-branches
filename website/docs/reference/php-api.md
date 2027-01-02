---
title: PHP API
description: Create, find, deploy and destroy environments from your own code.
---

# PHP API

The facade does the same as the commands, for when you need to call it from a controller, a job or a command of yours:

```php
use Ddr\ForgeTestBranches\Facades\ForgeTestBranches;

$environment = ForgeTestBranches::create('feat/login');

$environment->domain; // feat-login.review.example.com
```

:::tip
`create` waits for Forge and can take several minutes. Inside the application, call it from a queued job with a long `timeout`, never during a request.
:::

## Methods

| Method | Returns | When there is no environment |
| --- | --- | --- |
| `create(string $branch)` | `EnvironmentData` | Creates it |
| `find(string $branch)` | `?EnvironmentData` | `null` |
| `exists(string $branch)` | `bool` | `false` |
| `listAll()` | `array<EnvironmentData>` | `[]` |
| `deploy(string $branch)` | `void` | Throws `RuntimeException` |
| `destroy(string $branch)` | `void` | Throws `RuntimeException` |

Unlike the command, `create` doesn't check whether the environment already exists, nor the `branch.patterns` setting. Check first:

```php
$environment = ForgeTestBranches::find($branch) ?? ForgeTestBranches::create($branch);
```

## EnvironmentData

| Property | Type | Notes |
| --- | --- | --- |
| `branch` | `string` | `feat/login` |
| `slug` | `string` | `feat-login` |
| `domain` | `string` | `feat-login.review.example.com` |
| `serverId` | `int` | |
| `siteId` | `int` | |
| `databaseId` | `?int` | Always `null` in `listAll()` |
| `databaseUserId` | `?int` | Always `null` in `listAll()` |

`listAll()` doesn't look up the databases. To get the IDs, call `find()` with the branch.

## Exceptions

They are in `Ddr\ForgeTestBranches\Exceptions`, and all extend `ForgeTestBranchesException`, which extends `RuntimeException`:

| Exception | Thrown when |
| --- | --- |
| `ConfigurationException` | A required setting is missing or invalid |
| `ResourceFailedException` | Forge reports that a resource failed |
| `ResourceTimeoutException` | A resource took too long to be ready |
| `DomainNotFoundException` | The site has no record of its own domain |
| `InvalidApiResponseException` | Forge answered in an unexpected format |

HTTP errors of the Forge API come as exceptions of [Saloon](https://docs.saloon.dev), such as `Saloon\Exceptions\Request\RequestException`.
