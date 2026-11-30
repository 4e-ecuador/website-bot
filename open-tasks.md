# Open tasks

What is left after the update session of 2026-11-30 (Symfony 8.2 recipes, PHP 8.5,
asset updates, tooling). Everything listed under "Done" is committed on `master`.

## 1. Ship

`master` is 30 commits ahead of `origin/master`: nothing is pushed or deployed yet.
Deploy by pushing `master` to the `elkuku.dev` remote (runs `bin/deploy`).

### Before deploying

- [ ] Sign in once with Google on the dev site. The new `g_csrf_token` check
      (`89c2c73e`) is unit tested but not tried with the real Google flow.
- [ ] Check the server's `.env.local`: it must not rely on the old `TRUSTED_PROXIES`.
      `.env` now sets `SYMFONY_TRUSTED_PROXIES=127.0.0.1` (`bdf9185a`).
- [ ] Push to GitHub and let CI run.

### Behaviour changes users will notice

- A GET to `/logout` returns 405: logout is now a POST form with a CSRF token
  (`1da645f1`). Bookmarks or links to `/logout` no longer log out.
- If production runs behind a local proxy (Plesk nginx), the login attempt log
  records the real client IP instead of `127.0.0.1`.
- `/map2` is gone and returns 404 (`fca0f440`).

### After deploying

- [ ] Login attempts list (`/login-attempt/`, admin): paging, sorting, page size and
      email search work (`c1202233`).
- [ ] `/map`: clusters, clicking a cluster, marker popups, group selector
      (leaflet.markercluster 2.0).
- [ ] Logout from the user menu works.
- [ ] Account page shows "Agente: <nickname>"; stat import page shows the image and
      the agent-stats.com link (`trans_html`).
- [ ] The deploy log page (`/admin/logview`) shows the new run.

## 2. Follow-ups worth doing

Each is its own task; the numbers are from measurements on 2026-11-30.

- [ ] **PHPStan level 8**: 78 errors (61 in `src/`), mostly calls on values that can
      be null (`method.nonObject`, `argument.type`). Real potential bugs.
- [ ] **Doctrine mutable dates**: 10 entity fields use the deprecated
      `Types::DATETIME_MUTABLE` (AgentStat, Challenge, Comment, Event, IngressEvent).
      Moving to `DATETIME_IMMUTABLE` changes the entity property types to
      `DateTimeImmutable`.
- [ ] **PHPStan extensions** `phpstan/phpstan-deprecation-rules` and
      `phpstan/phpstan-phpunit`: tried and removed again. They report the dates above,
      34 always-true test assertions, and 124 findings in the generated
      `config/reference.php` (exclude that file).
- [ ] **Rector `phpunitCodeQuality`**: 100 test files (final test classes,
      `$this->assert…` instead of `self::assert…`, stricter asserts).
- [ ] **`declare(strict_types=1)`** via the PHP CS Fixer risky sets: about 160-180
      files. Changes how PHP converts types at runtime, so run the full suite and
      check the pages.

## 3. Small things

- [ ] Delete `config/bootstrap.php`: an old Symfony 4 bootstrap file that nothing
      uses any more (`tests/object-manager.php` no longer loads it).
- [ ] Install PlantUML (`pacman -S plantuml` or `composer require --dev jawira/plantuml`)
      to generate diagrams: `doctrine:diagram:*` now converts locally only.
- [ ] Decide what to do with the uncommitted PhpStorm files `.idea/php.xml` and
      `.idea/dataSources.local.xml`.

## 4. Left alone on purpose

- **Recipes not applied**: `doctrine/doctrine-migrations-bundle` (would move
  `migrations/` to `src/Migrations` and need a SQL rename on production),
  `symfony/form` and `symfony/security-csrf` (stateless CSRF brings nothing for this
  logged-in app). `composer recipes` keeps listing them.
- **`ergebnis/agent-detector` 2.x**: held back by PHP CS Fixer (`^2.0`) until a new
  release allows 3.x.
- **Deprecation in `telegram-bot/api`** (`BotApi::call()` implicit nullable
  parameter): needs an upstream fix.

## Done in this session

- Login attempts pagination: options are read from the POST form again (`c1202233`).
- Assets: bootstrap 5.3.9, slim-select 4.7.0, leaflet.markercluster 2.0.0 (`23a0f8fa`).
- Removed the UX Map based `/map2` (`fca0f440`).
- 13 Symfony 8.2 recipe updates (`a4884522` … `affeb756`).
- 8.2 cleanups: `trans_html` instead of `|raw` (`34351bfc`), logout via POST
  (`1da645f1`), defaults dropped (`23ff0ec2`), Doctrine entity auto-discovery
  (`d8bf33d7`).
- Recipes installed: property-info, doctrine-diagram-bundle, doctrine/deprecations
  (`e1db3fc1`).
- No stray output in the test run (`2a51de24`).
- Google sign-in CSRF check (`89c2c73e`), trusted proxies (`bdf9185a`), Rector config
  (`c6365381`), deploy log test isolation (`afe7be8d`), local-only diagrams
  (`7cf88d45`).
- PHP 8.5 required (`acff1eca`), more Rector sets (`2cf67498`), PHPStan validates DQL
  (`e2935d59`).
