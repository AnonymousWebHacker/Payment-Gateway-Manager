# Contributing

Use PHP 8.4+, Composer, Node.js 24, and pnpm 11. Rebuild the frontend and commit the updated `dist/` when changing the dashboard.

```bash
composer install
pnpm install --frozen-lockfile
pnpm run lint
pnpm exec tsc --noEmit
pnpm run build
vendor/bin/invoiceshelf-module validate-package .
```
