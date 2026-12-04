[![Build Status](https://travis-ci.org/4e-ecuador/website-bot.svg?branch=master)](https://travis-ci.org/4e-ecuador/website-bot)

# This is:

* A Symfony web site
* A Telegram bot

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

## Database

<!-- doctrine-mermaid:start -->
```mermaid
---
title: "Database"
---
erDiagram
    agent["Agent (agent)"] {
        integer id PK "generated"
        string nickname
        string real_name "nullable"
        decimal(10,6) lat "nullable"
        decimal(10,6) lon "nullable"
        text custom_medals "nullable"
        string telegram_name "nullable"
        integer telegram_id "nullable"
        string(48) telegram_connection_secret "nullable"
        boolean has_notify_upload_stats "nullable"
        boolean has_notify_events "nullable"
        boolean has_notify_stats_result "nullable"
        string(2) locale "nullable"
        integer faction_id FK "nullable"
        integer map_group_id FK "nullable"
    }
    agent_stat["AgentStat (agent_stat)"] {
        integer id PK "generated"
        datetime datetime "nullable"
        integer ap
        integer explorer "nullable"
        integer recon "nullable"
        integer seer "nullable"
        integer trekker "nullable"
        integer builder "nullable"
        integer connector "nullable"
        integer mind_controller "nullable"
        integer illuminator "nullable"
        integer recharger "nullable"
        integer liberator "nullable"
        integer pioneer "nullable"
        integer engineer "nullable"
        integer purifier "nullable"
        integer specops "nullable"
        integer hacker "nullable"
        integer translator "nullable"
        integer sojourner "nullable"
        integer recruiter "nullable"
        integer missionday "nullable"
        integer nl1331_meetups "nullable"
        integer ifs "nullable"
        integer current_challenge "nullable"
        integer level "nullable"
        integer scout "nullable"
        integer scout_controller "nullable"
        integer longest_link "nullable"
        integer largest_field "nullable"
        integer recursions "nullable"
        string(50) faction "nullable"
        string(150) nickname "nullable"
        integer drone_flight_distance "nullable"
        integer maverick "nullable"
        integer drone_portals_visited "nullable"
        integer drone_forced_recalls "nullable"
        integer kinetic_capsules_completed "nullable"
        integer months_subscribed "nullable"
        integer epoch "nullable"
        integer portals_discovered "nullable"
        integer drones_returned "nullable"
        integer second_sunday "nullable"
        integer reclaimer "nullable"
        integer agent_id FK "nullable"
    }
    agent_user["User (agent_user)"] {
        integer id PK "generated"
        json roles
        string email UK
        string(100) google_id "nullable"
        string fire_base_token "nullable"
        string api_token "nullable"
        string avatar "nullable"
        text avatar_encoded "nullable"
        integer agent_id FK, UK "nullable"
    }
    challenge["Challenge (challenge)"] {
        integer id PK "generated"
        string name
        datetime date_start "nullable"
        datetime date_end "nullable"
        string code_name "nullable"
    }
    comment["Comment (comment)"] {
        integer id PK "generated"
        text text
        datetime datetime "nullable"
        integer agent_id FK "nullable"
        integer commenter_id FK "nullable"
    }
    event["Event (event)"] {
        integer id PK "generated"
        string name
        datetime date_start "nullable"
        datetime date_end "nullable"
        string event_type "nullable"
        string recurring "nullable"
    }
    faction["Faction (faction)"] {
        integer id PK "generated"
        string name
    }
    fs_data["FsData (fs_data)"] {
        integer id PK "generated"
        integer attendees_count
        json data
        datetime_immutable created_at
    }
    help["Help (help)"] {
        integer id PK "generated"
        text text
        string slug
        string title
    }
    ingress_event["IngressEvent (ingress_event)"] {
        integer id PK "generated"
        string name
        string type
        datetime date_start "nullable"
        datetime date_end "nullable"
        text description "nullable"
        string link "nullable"
    }
    login_attempt["LoginAttempt (login_attempt)"] {
        integer id PK "generated"
        datetime created_at
        string(180) email "nullable"
        boolean success
        string(45) ip_address "nullable"
        string(30) auth_method
    }
    map_group["MapGroup (map_group)"] {
        integer id PK "generated"
        string name
    }
    test_stat["TestStat (test_stat)"] {
        integer id PK "generated"
        text csv
    }
    agent |o--o{ agent_stat : "agent"
    agent |o--o{ comment : "agent / comments"
    agent |o--o| agent_user : "agent"
    agent_user |o--o{ comment : "commenter"
    faction |o--o{ agent : "faction"
    map_group |o--o{ agent : "map_group / agents"
```
<!-- doctrine-mermaid:end -->

After you change an entity, update the diagram with

```shell
composer db-diagram
```

## Credits

* Ingress badges: https://ingress.plus/
* Ingress Logos: http://cr0ybot.github.io/ingress-logos/

Devs: [dev.md](dev.md)

**Disclaimer** Of course this is not affiliated or related in any way with [Ingress](https://ingress.com), [Niantic](https://nianticlabs.com), [Google](https://google.com) or the [Bundesnachrichtendienst](https://www.bnd.bund.de) ;=) 
