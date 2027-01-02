---
title: Troubleshooting
description: What each error means and how to solve it, from the connection to the webhook.
---

# Troubleshooting

Start with these two:

```bash
php artisan forge-test-branches:test-connection
tail -f storage/logs/forge-test-branches-*.log
```

## Connection

### `Forge API token not configured`

The command didn't receive `FORGE_API_TOKEN`.

- On your machine, check the `.env` and run `php artisan config:clear`.
- On GitLab CI, check whether the variable is marked as **protected**: those don't reach ordinary branches.
- On GitHub Actions, check whether the pull request comes from a fork, which doesn't receive secrets.

### 401 or 403

The token is invalid, has expired, or lacks one of the [scopes](./forge-setup.md#api-token). Tokens of the first version of the Forge API are also refused.

### 404

The organization or the server is wrong, or the server belongs to another organization. `FORGE_ORGANIZATION` is the slug in the address, not the name on the screen.

## Creation

### `Invalid git provider` or the site can't clone the repository

Check `FORGE_GIT_PROVIDER`, whose default is `gitlab`, and whether that provider is connected on Forge. The branch must already be on the remote repository.

### `The name has already been taken`

There is a database or a user with that name on the server, without a matching site. This happens when a site is deleted by hand on Forge. Delete the database and the user there as well, and create the environment again.

### `Timeout waiting for…`

Forge took longer than the [limit](./reference/how-it-works.md#waits). What had been created was removed, so you can run the command again. If it repeats, look at the load of the server and at the events on Forge.

### The certificate fails

Let's Encrypt has to open the address. Check that the wildcard record points to the server:

```bash
dig +short anything.review.example.com
```

To go on without HTTPS while you solve it, set `FORGE_SSL_ENABLED=false`.

### `Branch name contains invalid characters`

The deploy script accepts letters, numbers, `/`, `_`, `-` and `.`. Rename the branch.

## The environment is up, but something is wrong

### The site shows an error right after the creation

The first deploy is probably still running, or it failed. Follow it on the page of the site, on Forge.

### The page opens without styles

The [default script](./guides/deploy-script.md#your-own-script) doesn't build the front end. Add `npm ci` and `npm run build` in a script of your own.

### A variable is empty

`{env:NAME}` reads the process that runs `create`. Check whether `NAME` exists in the pipeline, with exactly that name.

### A change in the configuration had no effect

The environment file is written only on creation, and the deploy script only on creation and with `update-script`. See [Changing them later](./guides/environment-variables.md#changing-them-later).

## Webhook

| Answer | Meaning | What to do |
| --- | --- | --- |
| 200, `Event ignored` | It isn't a push or a deletion | Nothing, unless the wrong event is selected |
| 200, `Not a branch deletion` | A regular push, or the test button of GitLab | Nothing |
| 200, `Environment not found` | The branch had no environment | Nothing |
| 401 | The secret differs, or the signature is missing | Use the same value on both sides |
| 403 | `FORGE_WEBHOOK_SECRET` is empty in the application | Set it and clear the configuration cache |
| 404 | The route doesn't exist | See below |
| 500 | The package isn't configured, or Forge refused the removal | Read the log of the package |

For a 404, check that `FORGE_WEBHOOK_ENABLED` isn't `false` and rebuild the caches:

```bash
php artisan config:clear
php artisan route:clear
php artisan route:list --path=forge-test-branches
```

## Orphans

### `Could not fetch remote branches`

`git ls-remote` failed. The machine needs git and permission to read the repository, by HTTPS or SSH. Nothing is removed in this case.

### An environment isn't in the list

The list shows the sites whose address matches the current domain and pattern. If you changed `FORGE_REVIEW_DOMAIN`, the older ones are left out: set the previous value to see them again.

## Still stuck

Open an [issue](https://github.com/danie1net0/forge-test-branches/issues) with the version of the package, the command and the excerpt of the log, without tokens or passwords.
