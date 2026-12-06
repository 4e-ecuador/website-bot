[![Build Status](https://travis-ci.org/4e-ecuador/website-bot.svg?branch=master)](https://travis-ci.org/4e-ecuador/website-bot)

# This is:

* A Symfony web site
* A Telegram bot

Project page: [4e-ecuador.github.io/website-bot](https://4e-ecuador.github.io/website-bot/), with the [code coverage report](https://4e-ecuador.github.io/website-bot/coverage/) of the latest `master`.
It is published by the GitHub Pages workflow after CI passes on `master`.

## Setup

1. `git clone` this repository
1. `cd` to repo
1. `composer install`
1. `yarn`
1. `yarn dev`
1. `docker-compose up -d` - or setup a PostgreSQL database "by hand" ;)
1. `symfony console doctrine:schem:create` - only for a NEW setup! (see below ⬇ )
1. `symfony console doctrine:fixtures:load` - only for a NEW setup! (see below ⬇ )
1. `symfony server:start -d`
1. `symfony open:local`

NOTE: If you deploy the site with a database dump, omit the steps `7` and `8` and import the database to docker or other database:

* 7 `docker cp </path/to/dump/in/host> <container_name>:<path_to_volume>`<br>
e.g.: `docker cp backups/dump.sql website-bot_database_1:/dump.sql`
* 8 `docker exec -it <container_name> psql -U <database_owner> -d <database_name> -f <path_to_dump>`<br>
e.g.: `docker exec -it website-bot_database_1 psql -U main -d main -f /dump.sql`

## Deployment

Push to the `elkuku.dev` git remote (Plesk); `bin/deploy` runs on the server after each pull. It turns maintenance
mode on, removes the prod cache, runs `composer install`, the asset compiler and
the migrations, and turns maintenance mode off again, but only if `bin/console about` succeeds. If a step fails,
the site stays in maintenance mode; fix the problem and deploy again.

While maintenance mode is on, `public/index.php` answers every request with the static page
`templates/maintenance.html` (Spanish, English and German at once) and status 503, except requests from the
IP addresses or CIDR ranges given to `on`, e.g. your own, to check the site. Turn it on or off by hand, or show its status:

```shell
bin/maintenance on [IP|CIDR ...]
bin/maintenance off
bin/maintenance status
```

If maintenance mode was turned on with `bin/maintenance`, `bin/deploy` leaves it on.
`bin/deploy`, `bin/maintenance` and `bin/maintenance.php` come from [elkuku/symfony-utils](https://github.com/elkuku/symfony-utils);
don't edit them here. `bin/deploy`, `bin/install`, `bin/start` and `bin/stop` run the scripts of that package from `vendor/`, so `composer update elkuku/symfony-utils` updates them (a new deploy script takes effect one deploy later). Only when a release changes the stubs or the maintenance scripts, get them with `composer recipes:install elkuku/symfony-utils --force --reset`.

## Credits

* Ingress badges: https://ingress.plus/
* Ingress Logos: http://cr0ybot.github.io/ingress-logos/

Devs: [dev.md](dev.md)

**Disclaimer** Of course this is not affiliated or related in any way with [Ingress](https://ingress.com), [Niantic](https://nianticlabs.com), [Google](https://google.com) or the [Bundesnachrichtendienst](https://www.bnd.bund.de) ;=) 
