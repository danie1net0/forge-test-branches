---
title: Commands
description: Every Artisan command of the package, its options and its exit codes.
---

# Commands

| Command | What it does |
| --- | --- |
| [`install`](#install) | Publishes the configuration and asks for the values |
| [`test-connection`](#test-connection) | Checks the token, the organization and the server |
| [`create`](#create) | Creates the environment of a branch |
| [`deploy`](#deploy) | Deploys it |
| [`update-script`](#update-script) | Sends the deploy script again |
| [`list`](#list) | Lists the environments and finds the orphans |
| [`destroy`](#destroy) | Removes the environment |
| [`create-auth-json`](#create-auth-json) | Creates `auth.json` during the deploy |

All of them start with `forge-test-branches:`. They end with `0` on success and `1` on failure.

## Which branch

`create`, `deploy`, `update-script` and `destroy` take `--branch`. Without it, they use the `CI_COMMIT_REF_NAME` variable, which GitLab CI sets by itself. Without either, they fail.

## install

```bash
php artisan forge-test-branches:install
```

Publishes `config/forge-test-branches.php` and then asks, separately, whether to fill in the `.env` and whether to add the jobs to `.gitlab-ci.yml`. Variables that the `.env` already has are left alone, and so is a pipeline that already has the jobs.

## test-connection

```bash
php artisan forge-test-branches:test-connection
```

Lists the sites, databases and database users of the server. It changes nothing.

## create

```bash
php artisan forge-test-branches:create --branch=feat/login
```

Creates the environment and starts the first deploy. Two cases end with `0` without creating anything: the environment already exists, or the branch doesn't match [`branch.patterns`](./configuration.md#branches).

If a step fails, the command removes what it had created and ends with `1`.

## deploy

```bash
php artisan forge-test-branches:deploy --branch=feat/login
```

Starts a deploy and returns without waiting for it to finish. Fails if the environment doesn't exist.

## update-script

```bash
php artisan forge-test-branches:update-script --branch=feat/login
```

Writes the current deploy script to an environment that already exists. It doesn't deploy, and it doesn't touch the `.env`.

## list

```bash
php artisan forge-test-branches:list
```

| Option | Effect |
| --- | --- |
| `--orphans` | Shows only the environments whose branch no longer exists |
| `--destroy-orphans` | Removes them, after a confirmation |
| `--force` | Skips the confirmation |

See [Orphans](../guides/cleanup.md#orphans).

## destroy

```bash
php artisan forge-test-branches:destroy --branch=feat/login
```

Removes the site, the database user and the database, **without asking for confirmation**. If the environment doesn't exist, it warns and ends with `0`, so the job of the pipeline can run more than once.

If one of the three can't be removed, it still tries the others and ends with `1`, naming what was left.

## create-auth-json

```bash
php artisan forge-test-branches:create-auth-json
php artisan forge-test-branches:create-auth-json --cleanup
```

Used by the default deploy script, on the server. The first creates `auth.json` from [`composer_auth`](../guides/private-packages.md); the second deletes it. You don't need to run them.
