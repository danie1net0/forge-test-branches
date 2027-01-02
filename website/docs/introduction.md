---
title: Introduction
description: What Forge Test Branches creates for each git branch, what it removes, and what it expects from you.
---

# Introduction

Forge Test Branches is a Laravel package that creates a review environment on [Laravel Forge](https://forge.laravel.com) for a git branch. Someone who needs to see a feature before the merge gets an address to open, and you don't have to prepare a server for it.

## What it creates

One command, `forge-test-branches:create`, asks Forge for everything the branch needs:

| Resource | Example for `feat/new-checkout` |
| --- | --- |
| Database | `review_feat_new_checkout` |
| Database user, with access to that database only | `review_feat_new_checkout` |
| Site, connected to the branch | `feat-new-checkout.review.example.com` |
| Environment file, with the credentials and your own variables | `APP_ENV=staging`, `DB_DATABASE=…` |
| Deploy script | Composer, migrations and caches |
| Let's Encrypt certificate | `https://` ready to share |

If any step fails, what had already been created is removed.

## What it removes

When the branch is no longer needed, the site, the database and the user are deleted. You choose what triggers it: a [webhook](./guides/cleanup.md#webhook) when the branch is deleted, a job in the [pipeline](./ci/gitlab.md), or a [scheduled sweep](./guides/cleanup.md#orphans) of environments whose branch no longer exists.

## When it helps

- **Approval before the merge.** Product and clients open a link instead of waiting for a shared staging server.
- **Migrations.** Each environment runs them on a database of its own, so a failed migration affects nobody else.
- **External services.** Each branch can have its own sandbox credentials and callback addresses.

## What you need

- PHP 8.4 or later
- Laravel 12.21 or later
- A server on Laravel Forge, with MySQL or PostgreSQL
- A domain with a wildcard DNS record pointing to that server

The package keeps no data of its own: it has no migrations, and it finds each environment on Forge by name. You can run it from your machine, from a pipeline or from the application, always with the same result.

Next: [create the first environment](./getting-started.md).
