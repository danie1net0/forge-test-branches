---
title: GitHub Actions
description: A workflow that creates the environment with the pull request and removes it at the end.
---

# GitHub Actions

```yaml title=".github/workflows/review.yml"
name: Review environment

on:
  pull_request:
    types: [opened, reopened, synchronize, closed]

concurrency:
  group: review-${{ github.head_ref }}

jobs:
  review:
    if: github.event.pull_request.head.repo.full_name == github.repository
    runs-on: ubuntu-latest
    env:
      BRANCH: ${{ github.head_ref }}
      FORGE_API_TOKEN: ${{ secrets.FORGE_API_TOKEN }}
      FORGE_ORGANIZATION: ${{ vars.FORGE_ORGANIZATION }}
      FORGE_SERVER_ID: ${{ vars.FORGE_SERVER_ID }}
      FORGE_REVIEW_DOMAIN: ${{ vars.FORGE_REVIEW_DOMAIN }}
      FORGE_GIT_PROVIDER: github
      FORGE_GIT_REPOSITORY: ${{ github.repository }}
    steps:
      - uses: actions/checkout@v6

      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.4'

      - run: composer install --no-interaction --prefer-dist

      - name: Create
        if: github.event.action != 'closed'
        run: php artisan forge-test-branches:create --branch="$BRANCH"

      - name: Destroy
        if: github.event.action == 'closed'
        run: php artisan forge-test-branches:destroy --branch="$BRANCH"
```

`create` starts the first deploy. From then on, Forge deploys on each push, so the workflow has no deploy step. If you turned `quick_deploy` off, add one after `create`:

```yaml
      - name: Deploy
        if: github.event.action != 'closed'
        run: php artisan forge-test-branches:deploy --branch="$BRANCH"
```

## Secrets and variables

In **Settings > Secrets and variables > Actions**, add `FORGE_API_TOKEN` as a secret. `FORGE_ORGANIZATION`, `FORGE_SERVER_ID` and `FORGE_REVIEW_DOMAIN` can be plain variables.

`FORGE_GIT_PROVIDER: github` is required, because the default is GitLab.

## Two details that protect you

- **The `if` of the job** leaves out pull requests from forks. They don't receive the secrets, and their branch doesn't exist in your repository.
- **The `BRANCH` variable** keeps the branch name out of the script. Written straight into `run`, a name with shell commands would be executed.
