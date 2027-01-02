---
title: Forge setup
description: The API token and its scopes, the organization, the server and the DNS record.
---

# Forge setup

## API token

Create a token at [forge.laravel.com/profile/api](https://forge.laravel.com/profile/api) with these scopes:

| Scope | Used to |
| --- | --- |
| `server:view` | List sites, databases and database users |
| `site:create` | Create the site |
| `site:delete` | Delete the site |
| `site:manage-deploys` | Deploy, write the deploy script, turn on deploy by push |
| `site:manage-environment` | Write the `.env` of the site |
| `site:meta` | Read the domains of the site |
| `site:manage-ssl` | Request the certificate |
| `server:create-databases` | Create the database and its user |
| `server:delete-databases` | Delete the database and its user |

Save it as `FORGE_API_TOKEN`. Tokens of the first version of the Forge API don't work.

## Organization

`FORGE_ORGANIZATION` is the slug that appears in the address when you are signed in to Forge: `forge.laravel.com/{organization}/…`.

The API also lists it, if the token has the `organization:view` scope:

```bash
curl -H "Authorization: Bearer $FORGE_API_TOKEN" -H "Accept: application/json" https://forge.laravel.com/api/orgs
```

## Server

`FORGE_SERVER_ID` is the numeric ID of the server that will host the environments. It is on the page of the server, on Forge.

The server needs:

- a database, MySQL or PostgreSQL
- the PHP version set in `FORGE_PHP_VERSION` (`php84` by default)
- access to your git provider, connected on Forge

:::tip
Use a server of its own for review environments. They run code that nobody has approved yet, with `APP_DEBUG=true`, and should not share a machine with production.
:::

## DNS

Each environment is a subdomain, so create a single wildcard record for the base domain:

| Type | Name | Value |
| --- | --- | --- |
| `A` | `*.review.example.com` | IP address of the server |

Then set the base domain, without the asterisk:

```ini title=".env"
FORGE_REVIEW_DOMAIN=review.example.com
```

The record has to work before you create the first environment: Let's Encrypt opens the address to issue the certificate.

## Check everything

```bash
php artisan forge-test-branches:test-connection
```

The command checks the token, the organization and the server. It doesn't check the DNS record; for that, use `dig anything.review.example.com`.
