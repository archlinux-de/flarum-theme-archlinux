# Theme maintenance

Prefer Flarum's color variables in `less/colors.less` over selectors that
depend on component markup. Keep layout rules scoped to the Arch navigation
and footer.

When updating from `www.archlinux.de`, compare `src/_bootstrap.scss` and
`internal/ui/layout/base.templ`. Bootstrap supplies the dark defaults.
Check the computed page background in both modes after Flarum upgrades.
Its inline loading styles can override the compiled dark background.

## Maintaining the Flarum scaffolding

Run the [Flarum CLI](https://docs.flarum.org/extend/cli/) audit from the repository root.

```sh
npx --yes @flarum/cli@3 audit infra --no-interaction
```

Review fixes in a disposable copy first. Both `audit infra --fix` and `infra`
can overwrite local files and leave obsolete files behind.

### Intentional differences from the CLI

- The forum initializer needs no `extend.ts`. The generated file imports
  `../common/extend`, which this forum-only extension lacks.
- TypeScript reads Flarum's declarations from `vendor/`, so the frontend
  workflow needs Composer. There are no local `src/@types` files to copy.
- Leave `type_coverage_script` empty. The CLI's suggested coverage tool
  requires an older TypeScript than Flarum uses.
- The frontend workflow commits `js/dist` and `js/dist-typings` on pushes
  to `main`. Exclude both directories from local commits.
- The local backend workflow runs unit tests and PHPStan without a database.
  The reusable workflow expects `composer test:setup`, and `flarum/phpstan`
  boots a test site with SQLite. Add [integration setup](https://docs.flarum.org/extend/testing/)
  when a test needs it.
