---
title: Atualização
description: O que muda entre as versões e o que você precisa fazer.
---

# Atualização

Cada versão está descrita nas [releases](https://github.com/danie1net0/forge-test-branches/releases). Esta página tem só o que exige a sua atenção.

## Dentro da 2.x {/* #within-2x */}

```bash
composer update ddr/forge-test-branches
```

Compare o seu `config/forge-test-branches.php` com a [referência da configuração](./reference/configuration.md) para achar chaves novas. O Composer não atualiza o arquivo publicado.

### Prefixo de banco longo {/* #long-database-prefix */}

A versão 2.2.1 mudou o nome do banco quando o prefixo tem 25 caracteres ou mais, e deixou de encontrar os bancos criados antes dela. A 2.2.3 encontra os dois nomes. Se você usa um prefixo desse tamanho, vá direto para a 2.2.3 ou mais nova.

### Classes que estendem o `EnvironmentBuilder` {/* #classes-that-extend-environmentbuilder */}

Na 2.2.3, o construtor do `EnvironmentBuilder` recebe mais serviços, e alguns métodos protegidos dele foram para classes próprias. Nada muda para quem usa os comandos, a facade ou o container.

## Da 1.x para a 2.x {/* #from-1x-to-2x */}

O Forge desligou a primeira versão da API, então a 1.x não funciona mais.

1. Crie um [token novo](./forge-setup.md#api-token), com os escopos listados.
2. Defina `FORGE_ORGANIZATION` no `.env` e no pipeline.
3. Acrescente a chave à configuração publicada:

   ```php title="config/forge-test-branches.php"
   'organization' => env('FORGE_ORGANIZATION'),
   ```

4. Confira `FORGE_PROJECT_TYPE` com os [valores aceitos](./reference/configuration.md#site).
5. Rode `php artisan forge-test-branches:test-connection`.

### Se você usa o cliente do Forge diretamente {/* #if-you-use-the-forge-client-directly */}

- O repositório agora é definido na criação do site; `InstallGitRepositoryData` foi removida.
- Os certificados foram para `ForgeClient::domains()`.
- `SiteResource::findByDomain()` agora é `findByName()`.
- `getEnvironment()` e `updateEnvironment()` agora são `getEnvironmentFile()` e `updateEnvironmentFile()`.
- `CertificateData::isActive()` agora é `isReady()`.
- As classes de dados seguem os nomes de campos da API nova.
