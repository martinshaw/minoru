# Minoru

Minoru is a Laravel CMS package with a Filament panel, code-defined forms, articles, and generated TypeScript hooks.

Current package version: `0.2.0`. Pushing a `v*` tag that matches `packages/minoru/composer.json` publishes a GitHub release with the package archive.

This repository is a monorepo:

- `packages/minoru` — the Composer package `martinshaw/minoru`
- `apps/example` — a Northline studio site that uses the package
- `docs` — documentation source
- `pages` — the GitHub Pages site

## Package tests

```bash
composer install --working-dir=packages/minoru
composer test
```

## Example application

```bash
cd apps/example
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan filament:assets
npm install
npm run build
php artisan serve
```

Panel: `/client`  
Editor: `editor@northline.studio` / `password`  
Client: `client@northline.studio` / `password`

## Docs

```bash
npm install --prefix pages
npm run docs:build
```
