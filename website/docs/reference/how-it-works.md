---
title: How it works
description: The order of the steps, how names are formed, how long each wait lasts and what happens on failure.
---

# How it works

## Creation

`create` checks the configuration and then follows this order. Each step waits for the previous one to be ready on Forge:

1. Creates the database.
2. Creates the user, with a random password of 32 characters and access to that database only.
3. Creates the site, connected to the branch, and waits for Forge to clone it.
4. Updates the [environment file](../guides/environment-variables.md) and waits until Forge has written it.
5. Writes the [deploy script](../guides/deploy-script.md).
6. Requests the certificate and waits for it to become active.
7. Turns on deploy by push.
8. Starts the first deploy.

Steps 6 and 7 depend on the configuration.

## Names

Everything comes from the name of the branch:

| | Rule | `feat/HU-482_login` |
| --- | --- | --- |
| Slug | Each group of symbols becomes one hyphen, in lowercase, up to 63 characters | `feat-hu-482-login` |
| Domain | `{branch}.{base}` | `feat-hu-482-login.review.example.com` |
| Database and user | Prefix and slug, with underscores, up to 32 characters | `review_feat_hu_482_login` |

MySQL limits the name of a user to 32 characters. A longer name is cut and receives a short code calculated from the slug, so that two long branches don't share a database: `feat/abcdefghijklmnopqrstu` uses `review_feat_abcdefghijklm_779e39`.

:::warning
Branches that differ only in symbols or in letter case have the same slug. `feat/login` and `feat-login` point to the same environment.
:::

## Failures

When a step fails, the site, the user and the database that had been created are deleted, and the original error is shown. If one of the deletions also fails, the others still happen, and the failure goes to the log.

`destroy` works the same way: it tries to remove all three, then reports what was left. A resource that no longer exists counts as removed.

## Waits

Forge answers before finishing the work, so the package asks again until the resource is ready:

| Resource | Limit |
| --- | --- |
| Database and user | 2.5 minutes each |
| Site | 5 minutes |
| Environment file | 20 seconds |
| Domain | 5 minutes |
| Certificate | 5 minutes |

After the limit, the creation fails and is undone. Set the timeout of the pipeline job above that; 20 minutes is enough.

## Errors of the API

Calls refused for excess of requests (429) are repeated, up to three attempts. Server errors are repeated too, except when creating something, since the request may have worked and repeating it could create a duplicate.

## Logs

Each operation is recorded in `storage/logs/forge-test-branches-YYYY-MM-DD.log`, with the branch, the domain and the IDs. Files are kept for 14 days.
