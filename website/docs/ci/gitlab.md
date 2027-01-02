---
title: GitLab CI
description: Jobs that create, deploy and remove the environment of each merge request.
---

# GitLab CI

The installer can write these jobs for you, keeping what your `.gitlab-ci.yml` already has:

```bash
php artisan forge-test-branches:install
```

## The jobs

```yaml title=".gitlab-ci.yml"
stages:
  - review

review_app:
  stage: review
  image: php:8.4-cli
  before_script:
    - apt-get update && apt-get install -y git unzip
    - curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
    - composer install --no-interaction --prefer-dist
  script:
    - php artisan forge-test-branches:create --branch=$CI_COMMIT_REF_NAME
    - php artisan forge-test-branches:deploy --branch=$CI_COMMIT_REF_NAME
  environment:
    name: review/$CI_COMMIT_REF_SLUG
    url: https://$CI_COMMIT_REF_SLUG.review.example.com
    on_stop: stop_review
  rules:
    - if: $CI_MERGE_REQUEST_ID
      when: manual
      allow_failure: true

stop_review:
  stage: review
  image: php:8.4-cli
  before_script:
    - apt-get update && apt-get install -y git unzip
    - curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
    - composer install --no-interaction --prefer-dist
  script:
    - php artisan forge-test-branches:destroy --branch=$CI_COMMIT_REF_NAME
  environment:
    name: review/$CI_COMMIT_REF_SLUG
    action: stop
  rules:
    - if: $CI_MERGE_REQUEST_ID
      when: manual
      allow_failure: true
```

`review_app` is manual: whoever wants the environment starts it from the merge request. It can run again without harm, because `create` finds the environment and only `deploy` acts.

`on_stop` tells GitLab to run `stop_review` when the merge request is merged or closed. The [webhook](../guides/cleanup.md#webhook) covers the cases in which that job doesn't run.

## Variables

In **Settings > CI/CD > Variables**, add:

| Variable | Notes |
| --- | --- |
| `FORGE_API_TOKEN` | Masked |
| `FORGE_ORGANIZATION` | |
| `FORGE_SERVER_ID` | |
| `FORGE_REVIEW_DOMAIN` | The same domain used in `url` |

The repository comes from the pipeline itself, and the provider is GitLab by default.

:::warning
Leave the **Protect variable** option off. Protected variables don't reach the pipelines of ordinary branches, and the command fails with `Forge API token not configured`.
:::

## Every merge request, without a click

Remove `when: manual` and `allow_failure` from `review_app` only. To limit it to some branches, use the [`branch.patterns`](../reference/configuration.md#branches) setting: for the others, `create` warns and ends without an error. In that case, remove the `deploy` line too, since it fails when there is no environment; `create` already starts the first deploy, and Forge deploys on each push.

## The address in the merge request

GitLab and the package shorten the branch name in almost the same way. They differ when the name has two symbols in a row: for `feat/_login`, GitLab links to `feat--login` and the site is `feat-login`. Avoid those names, or open the address that `create` prints.
