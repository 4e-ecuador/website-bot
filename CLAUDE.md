@AGENTS.md

# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

A Symfony 8 web application and Telegram bot for the Ingress game community in Ecuador. Manages agents, badges/medals, events, and challenges.

- **PHP 8.5+** with Symfony 8.2 (MicroKernel)
- **PostgreSQL 17** via Docker (docker-compose.yaml)
- **Frontend:** AssetMapper with importmap (no Node build), Stimulus JS, Bootstrap 5, Leaflet maps, FullCalendar

## Commands

### Development Setup
```bash
composer install
docker-compose up -d              # PostgreSQL database
symfony server:start -d
```

### Testing
```bash
make tests                        # Full check: PHPUnit + PHPStan + Rector + PHP CS Fixer
make cs                           # Fix code style with PHP CS Fixer
symfony php vendor/bin/phpunit    # Run tests only
symfony php vendor/bin/phpunit --filter=TestName  # Single test
vendor/bin/phpstan analyse        # Static analysis (level 7)
vendor/bin/rector process --dry-run  # Check code modernization
vendor/bin/php-cs-fixer check --diff  # Check code style (@Symfony)
```

### Database
```bash
symfony console doctrine:migrations:migrate
symfony console doctrine:fixtures:load
```

### Translations
```bash
composer translate                # Extract translations (en, es, de)
```

### Update Badge Data
```bash
bin/console app:update:badgedata  # Update medal images and CSS
```

## Known Pitfalls

- PHPStan: fix the reported error. Never add entries to the baseline or `@phpstan-ignore` comments to make it pass.
- Migrations: after `doctrine:migrations:diff`, remove the "Auto-generated Migration" docblock, fill in `getDescription()`, and check that the migration contains only the schema changes of the current task.
- Run PHP and console commands through `symfony php` and `symfony console`. Plain `php` and `bin/console` don't see the env vars of the Docker containers, so database commands fail.

## Architecture

### Layered Structure
```
Controller → Service → Repository → Entity
```
- **Controllers** (`src/Controller/`): Thin HTTP handlers delegating to services
- **Services** (`src/Service/`): Business logic (MedalChecker, EventHelper, TelegramBotHelper, etc.)
- **Repositories** (`src/Repository/`): Doctrine data access with custom queries
- **Entities** (`src/Entity/`): Doctrine ORM entities with PHP 8 attributes

### Key Components
- `src/BotCommand/`: Telegram bot commands (Start, Agents, Cite, Guides)
- `src/Command/`: Console commands for scheduled tasks
- `src/EventListener/`, `src/EventSubscriber/`: Event-driven architecture
- `templates/emails/`: Email templates using Inky + CSS inliner

### Main Entities
- **Agent**: Primary entity linked to User, Faction, AgentStat, MapGroup
- **Event/Challenge**: Game events and user challenges
- **AgentStat**: Historical agent statistics

## Code Quality

- **PHPStan level 7** with Symfony and Doctrine extensions; `tests/object-manager.php` lets it validate DQL against the entity mapping
- **Rector** for code modernization: PHP sets follow the PHP version in `composer.json`, plus Symfony, Doctrine, PHPUnit and Twig sets from the installed versions
- **Complexity rules**: the `complexity` rule set of `symplify/phpstan-rules`; its other rule sets are turned off in `phpstan.dist.neon`

## External Integrations

- Google OAuth (authentication)
- Telegram Bot API (via boshurik/telegram-bot-bundle)
- Firebase Cloud Messaging (push notifications)
- Google SMTP (email via Symfony Mailer)

## Adding New Badges

1. Add badge "code" in `src/Service/MedalChecker.php`
2. Run `bin/console app:update:badgedata` to update images/CSS
