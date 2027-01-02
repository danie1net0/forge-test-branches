---
title: Upgrading
description: What changes between versions and what you need to do.
---

# Upgrading

Every version is described in the [releases](https://github.com/danie1net0/forge-test-branches/releases). This page has only what needs your attention.

## Within 2.x

```bash
composer update ddr/forge-test-branches
```

Compare your `config/forge-test-branches.php` with the [configuration reference](./reference/configuration.md) to find new keys. The published file is not updated by Composer.

### Long database prefix

Version 2.2.1 changed the name of the database when the prefix has 25 characters or more, and stopped finding the databases created before it. Version 2.2.3 finds both names. If you use a prefix of that length, go straight to 2.2.3 or later.

### Classes that extend `EnvironmentBuilder`

In 2.2.3, the constructor of `EnvironmentBuilder` takes more services, and some of its protected methods went to classes of their own. Nothing changes for those who use the commands, the facade or the container.

## From 1.x to 2.x

Forge turned off the first version of its API, so 1.x no longer works.

1. Create a [new token](./forge-setup.md#api-token), with the listed scopes.
2. Set `FORGE_ORGANIZATION` in the `.env` and in the pipeline.
3. Add the key to the published configuration:

   ```php title="config/forge-test-branches.php"
   'organization' => env('FORGE_ORGANIZATION'),
   ```

4. Check `FORGE_PROJECT_TYPE` against the [accepted values](./reference/configuration.md#site).
5. Run `php artisan forge-test-branches:test-connection`.

### If you use the Forge client directly

- The repository is now defined when the site is created; `InstallGitRepositoryData` was removed.
- Certificates moved to `ForgeClient::domains()`.
- `SiteResource::findByDomain()` is now `findByName()`.
- `getEnvironment()` and `updateEnvironment()` are now `getEnvironmentFile()` and `updateEnvironmentFile()`.
- `CertificateData::isActive()` is now `isReady()`.
- The data classes follow the field names of the new API.
