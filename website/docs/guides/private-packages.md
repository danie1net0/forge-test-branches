---
title: Private Composer packages
description: Give the server access to private packages during the deploy.
---

# Private Composer packages

When the application depends on a private repository, `composer install` needs a credential on the server. The default deploy script creates `auth.json` right before the installation and deletes it right after.

That happens **on the server**, not in the pipeline. So the credential makes two stops: the pipeline writes it to the `.env` of the site, and the configuration reads it from there.

```php title="config/forge-test-branches.php"
'env_variables' => [
    'GITLAB_TOKEN' => '{env:GITLAB_TOKEN}',
],

'composer_auth' => [
    'gitlab-token' => [
        'gitlab.com' => env('GITLAB_TOKEN'),
    ],
],
```

Both `env()`, as above, and the `{env:NAME}` placeholder read the `.env` of the site. Prefer `env()`, which works in every version.

:::warning
Up to version 2.2.3, the placeholder became empty from the second deploy on, and the installation of the private packages failed. After updating the package, send the corrected script to the environments that already exist:

```bash
php artisan forge-test-branches:update-script --branch=feat/new-checkout
```
:::

`composer_auth` has the same structure as [Composer's `auth.json`](https://getcomposer.org/doc/articles/authentication-for-private-packages.md):

| Provider | Key | Value |
| --- | --- | --- |
| GitLab | `gitlab-token` | `['gitlab.com' => env('GITLAB_TOKEN')]` |
| GitHub | `github-oauth` | `['github.com' => env('GITHUB_TOKEN')]` |
| Any other | `http-basic` | `['repo.example.com' => ['username' => env('REPO_USER'), 'password' => env('REPO_PASSWORD')]]` |

Use a token that can only read packages.

:::note
Forge also installs the dependencies while it creates the site, before the environment file is written. If that first installation can't reach the private repository, add the credential to the server on Forge as well.
:::
