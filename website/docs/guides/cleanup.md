---
title: Automatic cleanup
description: Remove environments by webhook, from the pipeline or with a scheduled sweep of orphans.
---

# Automatic cleanup

Environments left behind take up disk, memory and database connections. There are three ways to remove them, and they work well together: the first two act at the right moment, and the last one catches what they missed.

| Way | Acts when | Needs |
| --- | --- | --- |
| [Webhook](#webhook) | The branch is deleted | An application that is always online |
| [Pipeline](#pipeline) | The merge request or pull request ends | The jobs of the pipeline |
| [Orphans](#orphans) | You schedule it | Read access to the repository |

## Webhook

The package adds the route `POST /forge-test-branches/webhook` to your application. GitLab or GitHub calls it when a branch is deleted, and the environment goes away.

It has to be an application that is always online, such as staging or production, with the package installed and the same `FORGE_*` variables. It can't be the review environment itself.

Set the secret first. Without one, every call is refused with the status 403:

```ini title=".env"
FORGE_WEBHOOK_SECRET=a-long-random-value
```

### GitLab

In the project, open **Settings > Webhooks** and add:

- **URL:** `https://app.example.com/forge-test-branches/webhook`
- **Secret token:** the value of `FORGE_WEBHOOK_SECRET`
- **Trigger:** only **Push events**

### GitHub

In the repository, open **Settings > Webhooks** and add:

- **Payload URL:** `https://app.example.com/forge-test-branches/webhook`
- **Content type:** `application/json`
- **Secret:** the value of `FORGE_WEBHOOK_SECRET`
- **Events:** only **Branch or tag deletion**

### Check it

This call pretends to be GitLab deleting a branch that has no environment:

```bash
curl -X POST https://app.example.com/forge-test-branches/webhook \
  -H "X-Gitlab-Event: Push Hook" \
  -H "X-Gitlab-Token: a-long-random-value" \
  -H "Content-Type: application/json" \
  -d '{"ref": "refs/heads/webhook-check", "after": "0000000000000000000000000000000000000000"}'
```

`{"message":"Environment not found"}` means that the webhook works. For any other answer, see [Troubleshooting](../troubleshooting.md#webhook).

## Pipeline

The job that creates the environment can have a pair that destroys it. See [GitLab CI](../ci/gitlab.md) and [GitHub Actions](../ci/github-actions.md).

## Orphans

An orphan is an environment whose branch no longer exists on the remote repository. To see them:

```bash
php artisan forge-test-branches:list --orphans
```

```text
+---------------------+---------------------------------------+--------+---------+
| Branch              | Domain                                | Status | Site ID |
+---------------------+---------------------------------------+--------+---------+
| feat/deleted-branch | feat-deleted-branch.review.example.com | Orphan | 123457  |
+---------------------+---------------------------------------+--------+---------+
```

Add `--destroy-orphans` to remove them, after a confirmation. To do it every week, without the confirmation:

```php title="routes/console.php"
use Illuminate\Support\Facades\Schedule;

Schedule::command('forge-test-branches:list --destroy-orphans --force')->weekly();
```

The branches are read with `git ls-remote`, from `gitlab.com`, `github.com` or `bitbucket.org`, so the machine needs git and access to the repository. When they can't be read, nothing is destroyed. Self-hosted git servers are not supported here.

:::note
Every site of the server whose address follows the pattern of the review domain counts as an environment. Don't keep other sites under that base domain.
:::
