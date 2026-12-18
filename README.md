# PHP-application — Cafe App

A cafe ordering app built with PHP 8.3 and PostgreSQL 17, deployed as three services
(same topology as the diagram: public web → private API → private database).

| Service      | Folder   | Exposed | Role                                   |
|--------------|----------|---------|----------------------------------------|
| `web`        | `web/`   | Yes     | Static UI (nginx), proxies `/api/`     |
| `api-server` | `api/`   | No      | PHP JSON API on port 8080              |
| `db`         | `db/`    | No      | PostgreSQL 17, schema + seed data      |

## Run

```bash
docker compose up -d --build
```

Open http://localhost:8081 (change with `WEB_PORT=...`). Set `DB_PASSWORD` to override the default database password.

## API

| Method | Path       | Description                                              |
|--------|------------|----------------------------------------------------------|
| GET    | `/api/health`  | Health check                                         |
| GET    | `/api/menu`    | Available menu items                                 |
| GET    | `/api/orders`  | 50 most recent orders                                |
| POST   | `/api/orders`  | Body: `{"customer_name": "...", "items": [{"id": 1, "qty": 2}]}` |

Prices are always read from the database, so the client cannot change them.

## Stop

```bash
docker compose down        # keep data
docker compose down -v     # also delete database volume
```