## Setup

```yaml
# /config/routes.yaml

BoShurikTelegramBotBundle:
  resource: "@BoShurikTelegramBotBundle/Resources/config/routing.yml"
  prefix: '_telegram/%telegram_route_secret%'
```

### Restore docker database

* https://simkimsia.com/how-to-restore-database-dumps-for-postgres-in-docker-container/

1. **Find `name` and `ID`**<br>`docker ps`
2. **Find the volumes**<br>`docker inspect -f '{{ json .Mounts }}' <container_id> | python -m json.tool`
3. **Copy the dump**<br>`docker cp </path/to/dump/in/host> <container_name>:<path_to_volume>`
4. **Execute `psql`**<br> `docker exec <container_name> psql -U <database_owner> -d <database_name> -f <path_to_dump>`<br>NOTE: Use `docker exec -it ...` to use the psql binary from the docker container.

or better...
`cat backup.sql | docker exec -i 4e-website-bot_database_1 psql -U main`

and using pg_restore
`cat backup_dbdump | docker exec -i 4e-website-bot-database-1 pg_restore -U main -d main`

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

## Google OAuth

https://hugo-soltys.com/blog/easily-implement-google-login-with-symfony-4

## Telegram bots

### Get updates
    https://api.telegram.org/bot<YourBOTToken>/getUpdates

## Update medal images and CSS

```text
bin/console app:update:badgedata
```

* Add the badge "code" in `src/Service/MedalChecker.php`
    See [This commit](https://github.com/4e-ecuador/website-bot/commit/ec7da179a0a4b469a0307938e96e271f9bb3eaec#diff-b27ba46e8094e3228d04607361f593fe)


### Emoji unicodes.

https://apps.timwhitlock.info/emoji/tables/unicode

### Security

* https://paragonie.com/blog/2017/02/split-tokens-token-based-authentication-protocols-without-side-channels
* https://stackoverflow.com/a/46207302/1906767
