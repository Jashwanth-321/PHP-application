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

## Credits

Menu photos from [Wikimedia Commons](https://commons.wikimedia.org/):

- Espresso: Jubair1985, CC0
- Cappuccino: Deepak-nsk, CC0
- Latte: Badger1, CC0
- Cold Brew: Anke Klitzing, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) — [File](https://commons.wikimedia.org/wiki/File:Iced_coffee_(Eiskaffee).jpg)
- Masala Chai: Gkm563, CC0
- Green Tea: Nizil Shah, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) — [File](https://commons.wikimedia.org/wiki/File:Green_Tea_in_Turkish_Cup_and_Saucer_01.jpg)
- Croissant: בר, [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/) — [File](https://commons.wikimedia.org/wiki/File:Croissant_In_Austria.jpg)
- Chocolate Muffin: Andy Li, CC0
- Veg Sandwich: Jemin Ramoliya, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) — [File](https://commons.wikimedia.org/wiki/File:Vegetable_grill_sandwich-Ahmedabad-Gujarat-0005.jpg)
- Cheesecake Slice: Mythe, [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/) — [File](https://commons.wikimedia.org/wiki/File:Slice_of_cheesecake.JPG)

## Stop

```bash
docker compose down        # keep data
docker compose down -v     # also delete database volume
```