# PHP API (version simple)

Même sujet que le PDF (**Réservation d'espaces de co‑working**) mais en **PHP 8.2** sans framework.

## Installation
Dans `php-api/`:
```bash
composer install
```

## Lancer l’API
```bash
composer start
```
Puis `GET /health` sur `http://localhost:3000/health`.

### Stockage interchangeable
- **SQLite (défaut)**: rien à faire
- **Fichiers JSON**:

PowerShell:
```powershell
$env:STORAGE="file"
composer start
```

Variables:
- `STORAGE=sqlite|file`
- `DATA_DIR` (défaut `php-api/data`)
- `SQLITE_PATH` (défaut `php-api/data/app.sqlite`)

## Endpoints
- `POST /users` `{ "id":"u1", "name":"Alice" }`
- `POST /users/{id}/credits/grant` `{ "credits": 100 }`
- `POST /resources` `{ "id":"room1","kind":"ROOM","name":"Room A","baseCreditsPerHour":10 }`
- `POST /reservations` `{ "userId":"u1","resourceIds":["room1"],"start":"...","end":"..." }`
- `POST /reservations/{id}/cancel`
- `GET /reservations/by-user/{userId}`
- `GET /reservations/balance/{userId}`

## Tests (Stub + Mock)
```bash
composer test
```

