---
title: Environment variables
description: Set the variables of each review environment, with values taken from the branch or from the pipeline.
---

# Environment variables

While creating the environment, the package reads the `.env` that Forge generated for the site, changes only the variables it needs and writes it back. Comments, blank lines and the other variables stay as they are.

## What is always set

| Variable | Value |
| --- | --- |
| `APP_ENV` | `staging` |
| `APP_DEBUG` | `true` |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Credentials of the new database |

## Your own variables

List them in `env_variables`. They are applied last, so they also replace the ones above:

```php title="config/forge-test-branches.php"
'env_variables' => [
    'APP_URL' => 'https://{slug}.review.example.com',
    'APP_DEBUG' => 'false',
    'CACHE_PREFIX' => '{slug}_cache',
    'PAYMENT_KEY' => '{env:PAYMENT_SANDBOX_KEY}',
],
```

| Placeholder | Replaced with |
| --- | --- |
| `{slug}` | The branch as it appears in the domain: `feat/login` becomes `feat-login` |
| `{env:NAME}` | The variable `NAME` of the process that runs the command, such as a variable of the pipeline |

A variable that doesn't exist becomes an empty value, with no error.

:::warning
Never write a secret in this file, which goes to the repository. Save it as a variable of the pipeline and refer to it with `{env:NAME}`.
:::

## Values with special characters

Write the value as it is, without extra quotes. Spaces, `#`, `$` and quotes are escaped for you, and a line break becomes a space.

## Changing them later

The variables are written when the environment is created. A deploy doesn't write them again. To apply a change to an environment that already exists, edit its `.env` on Forge, or destroy it and create it again.
