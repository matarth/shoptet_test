# Pickup point import

Onboarding task implements a generic import flow for pickup points and one carrier
implementation for Balikovna.

The import downloads the Balikovna XML feed, streams it row by row, validates the
required fields, maps each valid row to an import DTO and stores the data into the
`pickup_points` table. Existing rows are updated by the unique key
`carrier_externalId_country` (`carrier`, `external_id`, `country`). Rows missing
from the latest carrier feed are marked as `terminated`.

Balikovna feed URL is configured in `config/services.yaml`:

```yaml
pickup_points.balikovna.feed_url: 'http://napostu.ceskaposta.cz/vystupy/balikovny.xml'
```

## Run the import

Start the project containers:

```bash
docker compose up -d
```

Create or update the database schema:

```bash
docker compose exec -T php php bin/console doctrine:migrations:migrate
```

Run the pickup point import command:

```bash
docker compose exec -T php php bin/console app:pickup-point:import
```

The command logs import progress to stdout.
