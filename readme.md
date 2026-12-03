# Yu-Gi-Oh API

**Yu-Gi-Oh API** is a complete backend solution to get all cards from the popular TCG [Yu-Gi-Oh](https://www.yugioh-card.com/).

We use the [YGOPRODeck API](https://ygoprodeck.com/) to get all Card and Set information.

## Run the project

### Create .env file
You can take the `.env.example` file as a template to create your own.

### Create the database with tables

Run `php bin/console doctrine:database:create` to have your empty database.

Run `php bin/console doctrine:schema:update --force --complete` to create all tables with relations.

Change `$username` and `$password` values in `src/DataFixtures/User.php`

Finally, run `php bin/console doctrine:fixtures:load --append --group=user --group=country` to have an Admin ready to use and the countries. Card categories, types, etc. are created by the import.

Be aware that we also have fixtures for testing purposes called `UserTestFixtures`.
Delete these two users in your database or rename the file by adding `.old` to the filename to prevent them from being loaded by doctrine.

### Card import

`php bin/console app:import [--limit=N]` imports or updates every card (Skill cards excluded), nothing is stored on disk but the pictures:
- [YGOPRODeck](https://ygoprodeck.com/api-guide/): structure, stats, sets, rarities, english prints, pictures.
  Read page by page (200 cards, 1 s between calls) only when its database version changed, the position is saved in `database_ygo`.
- [YGOResources](https://db.ygoresources.com/): official french/english texts and french prints, keyed by Konami id.
  Called only for a card never synced, in failure, or reported as changed by their manifest.

Each card has a `card_import_state`: hash of its YGOPRODeck data (an unchanged card is not written), version where it was seen
(cards not seen in a complete pass get `removedAt`), technical failures to retry (picture, YGOResources).
Translations and prints keep their source, YGOPRODeck never overwrites the french text of YGOResources.
Missing data which should exist for the kind of card (pendulum text of a pendulum, ATK of a monster...) is reported as an anomaly.

`--limit` is the max number of new, changed or retried cards in one run, the first import is done in slices
(`--limit=100` once to check, then `--limit=1000` with a pause between runs).
Each processed card is logged in `var/log/<date>_import.txt`, a summary is sent to Telegram in production.

### Set Google JSON Auth file for the Backup

You can use the Backup functionality in the `src/Command` folder, but you need to have a Gmail account with Google Drive access.

You need to create a Service Account and enable the Google Drive API in your Google Cloud Platform console. If you need help, you can refer to [this guide](https://github.com/googleapis/google-api-php-client/blob/main/docs/oauth-server.md).

After that, you need to create a folder named `Backup` at the root of your Drive `My Drive` and share it with the Service Account email.

Download the auth.json file and add it to the `var/google` folder of the project.

### Send logs to Telegram

Be aware that only error & warning logs in production will be sent to avoid too much spam.

You need to first set the `SEND_LOG_TO_TELEGRAM` variable to `"TRUE"` in your `.env` file.

You can send logs to a Telegram chat room. First, you need to create a bot and interact with it to initiate a chat room between you and the bot. More info [here](https://core.telegram.org/bots/tutorial#getting-ready).

After creating your bot, send a message to your newly created bot from Telegram.

Then go to `https://api.telegram.org/bot<YOUR_BOT_Token>/getUpdates` to get a JSON response.

You need to get the chat id from `result[0]["message"]["chat"]["id"]`.
You can now update your `.env` file with the bot token, name, and chat id.

### Prepare Docker

We've prepared a Dockerfile to avoid installing all the dependencies needed to run the project.
We use the `Europe/Paris` timezone, which you can change in the `Dockerfile` if needed.

We've already named the container `yu-gi-oh-api`, but you can rename it in the `docker-compose.yaml` file.

Run `docker-compose -f docker-compose.yml build`
then `docker-compose -f docker-compose.yml up -d` to have your container ready to use.

### Install dependencies if not using Docker

Just run `composer install` in the root of the project.

## Logger

You can see all logs in the `var/log` directory of the project.

The Logger creates text files with the nomenclature `YYYY-MM-DD_IS_CRON_LOG_LEVEL.txt`
(e.g. `2024-03-21_cron_error.txt`, `2024-03-22_info.txt`).

We separate logs from CRON jobs from the rest of the project to make them easier to find.

Please be aware that if you activate the `Backup` cron, it deletes all old log files that were not created on the day the cron is launched.

Errors related to non-existent routes or existing routes with incorrect request methods are not
logged. Instead, we only display a JSONResponse with the documentation route.

## Crontab

Use the `cron.txt` file to help you with the implementation of various tasks such as Import or Backup in your cron daemon.

## Documentation

The documentation is available at the `/swagger` route.

## Search

- `GET /search/filters`: every filterable value (categories with sub categories, types, sub types, attributes, link arrows,
  archetypes, formats, rarities, sets, print languages) and the min/max of the numeric and date fields.
- `POST /search/card`: `text` (french or english name, `searchDescription=1` to search in the texts too), id lists separated by commas
  (`category`, `subCategory`, `type`, `attribute`, `subType`, `archetype`, `linkArrow`, `format`, `set`, `rarity`), `printLanguage`,
  `<field>Min` / `<field>Max` for atk, def, level, rank, linkRating, pendulumScale, tcgReleaseDate, ocgReleaseDate,
  `isEffect`, `isPendulum`, `isAtkUnknown`, `isDefUnknown` (0 or 1), `sort` like `atk:desc,name:asc` (`sortLanguage` en or fr), `page`, `limit` (max 100).
  Several values of a filter match any of them (all of them with `subTypeAll`, `archetypeAll`, `linkArrowAll`, `formatAll` = 1),
  different filters must all match. Empty values are always sorted last, without sort a text search is sorted by relevance.
- `POST /search/set`, `POST /search/deck-current-user`, `POST /search/card-collection-current-user`.

## Deck and collection

- `/deck/create`, `/deck/info/{uuid}`, `/deck/edit/{uuid}` (the whole deck is replaced), `/deck/delete/{uuid}`.
  `cards[i][card]` card uuid, `cards[i][zone]` main-deck / extra-deck / side-deck, `cards[i][quantity]`, `cards[i][picture]` artwork uuid.
  A deck breaking the rules is saved, `validation.errors` gives the reasons (codes for the front): `MAIN_DECK_TOO_SMALL`,
  `MAIN_DECK_TOO_BIG`, `EXTRA_DECK_TOO_BIG`, `SIDE_DECK_TOO_BIG`, `TOO_MANY_COPIES` (sizes and copies from the `.env`).
- `/card-collection/...` same routes, `cards[i][print]` print id (optional when unknown), `cards[i][quantity]`,
  `cards[i][condition]` (mint, near-mint, excellent, good, light-played, played, poor), `cards[i][edition]` (1st-edition, unlimited, limited).
- Visible by the owner, an admin, or anyone when public; only the owner can edit or delete.

## Authentication

Login (`POST /user/login`) returns a JWT valid 15 minutes and a refresh token valid 7 days.

- The JWT only carries its id (`jti`) and its dates. Each request checks its signature and expiration, then its `UserToken`
  row and the user in one query: the role always comes from the database, a revoked token is rejected at once.
- The refresh token is random, stored hashed and usable once: `POST /user/refresh-login` with `refreshToken` deletes the row,
  which revokes the previous JWT, and returns a new JWT and refresh token for the same `sessionUuid`.
- Logout and token revocation delete the row, a password change deletes the other sessions of the user.

### UserTracking

Written at login and refresh only, when the ip or the browser of the session changed: IP address, user-agent, accepted
encoding/language, geolocation (with the help of MaxMind, see below). See `src/Service/Tool/UserTracking/Entity.php`.

### MaxMind

We use MaxMind's GeoLite2 database, which is a free database service where you input an IP address and it returns the associated city/country/ASN.

MaxMind offers 3 databases, one for each purpose (city/country/ASN). To use them, you first need to sign up [here](https://www.maxmind.com/en/geolite2/signup).

Then go to the License key page (you will see it in the Account category on the left after logging in).

Create a new license key and store it in your `.env` file as `MAXMIND_LICENSE_KEY`. Don't forget to put your account id in `MAXMIND_ACCOUNT_ID`.

After that, you just need to run the `GeoIpCheck` command with `php bin/console app:geo-ip` or let your crontab handle it for you (see the crontab section).

### Geocode.maps

We use [geocode.maps](https://geocode.maps.co) as a free API for reverse geocoding.

All you need is to create an account and store your API key as `GEOCODE_MAPS_CO_API_KEY` in your `.env` file.

## Testing

### Package

We use the `symfony/test-pack` for testing the project, which comes with PHPUnit.

Be aware that this package is only required in the dev environment, not in production.

### Initialization

Tests use their own database: the test environment adds the `_test` suffix to the database name, the dev database is never touched.
The test environment does not read `.env.local`, put your `DATABASE_URL` in a `.env.test.local` file (ignored by git), then:

```
php bin/console doctrine:database:create --env=test --if-not-exists
php bin/console doctrine:migrations:migrate --env=test -n
php bin/console doctrine:fixtures:load --env=test -n --group=user-test --group=country --group=card-test
```

`card-test` creates a few cards of each kind (normal, pendulum, link, tuner, spell, token) with the real import services,
no import or network call is needed.

### Run Tests

`php bin/phpunit`, or a directory / file / `--filter`: the tests do not depend on each other.
