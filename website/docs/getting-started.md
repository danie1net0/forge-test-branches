---
title: Getting started
description: Install the package, connect it to Forge and create the first review environment.
---

# Getting started

At the end of this page you will have one branch of your application running on its own address.

## 1. Prepare Forge

You need four values. [Forge setup](./forge-setup.md) shows where each one comes from:

- an API token, with the right scopes
- the slug of the organization
- the ID of the server
- a base domain, such as `review.example.com`, with a wildcard DNS record pointing to the server

## 2. Install the package

```bash
composer require ddr/forge-test-branches
php artisan forge-test-branches:install
```

:::note
Install it as a regular dependency, not with `--dev`. The deploy script runs `composer install --no-dev` and then calls a command of the package on the server.
:::

The installer publishes `config/forge-test-branches.php`, asks for the values above and writes them to your `.env`. If you use GitLab, it can also [add the jobs](./ci/gitlab.md) to `.gitlab-ci.yml`.

To configure it by hand, publish the file with `php artisan vendor:publish --tag=forge-test-branches-config` and fill in the `.env`:

```ini title=".env"
FORGE_API_TOKEN=your-forge-token
FORGE_ORGANIZATION=your-organization
FORGE_SERVER_ID=123456
FORGE_REVIEW_DOMAIN=review.example.com
FORGE_GIT_PROVIDER=gitlab
FORGE_GIT_REPOSITORY=user/repository
FORGE_WEBHOOK_SECRET=a-long-random-value
```

## 3. Check the connection

```bash
php artisan forge-test-branches:test-connection
```

It lists the sites, the databases and the database users of the server. When something fails, it shows the likely causes for that error.

## 4. Create the environment

The branch has to be on the remote repository, because Forge clones it from there.

```bash
git push origin feat/new-checkout
php artisan forge-test-branches:create --branch=feat/new-checkout
```

```text
Creating environment for branch: feat/new-checkout
Environment created successfully!
URL: https://feat-new-checkout.review.example.com
```

The command waits for each resource to be ready, so it can take a few minutes. The first deploy starts at the end: when the address answers with an error right after the creation, follow the deploy on Forge.

## 5. Remove it

```bash
php artisan forge-test-branches:destroy --branch=feat/new-checkout
```

## What to do next

- Run it from the pipeline, on [GitLab CI](./ci/gitlab.md) or [GitHub Actions](./ci/github-actions.md).
- Set the [variables of each environment](./guides/environment-variables.md).
- Turn on the [automatic cleanup](./guides/cleanup.md).
