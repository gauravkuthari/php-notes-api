# PHP Notes API

A small, dependency-free JSON REST API written in plain PHP 8. It is a compact example of the pieces most real APIs need: routing, input validation, proper status codes, prepared statements, API key authentication and safe error handling.

It stores notes in SQLite, so there is nothing to install besides PHP.

## Features

- Full CRUD for notes: list, create, read, update, delete
- A tiny router with `{id}` style placeholders (about 40 lines)
- Validation with clear `422` error messages per field
- Correct status codes: `200`, `201`, `400`, `401`, `404`, `405`, `422`, `500`
- Prepared statements everywhere, so there is no SQL injection
- API key check using `hash_equals` (timing-safe)
- Internal errors are logged, never shown to the client

## Requirements

- PHP 8.1 or newer with the `pdo_sqlite` extension (enabled in most installs)

## Run it

```bash
git clone https://github.com/gauravkuthari/php-notes-api.git
cd php-notes-api
API_KEY=choose-a-long-random-secret php -S 127.0.0.1:8000 -t public public/index.php
```

The server refuses to answer until `API_KEY` is set. The SQLite file is created automatically in `data/` on the first request.

## Endpoints

Every request needs the header `X-API-Key: <your key>`.

| Method | Path          | What it does          |
|--------|---------------|-----------------------|
| GET    | `/notes`      | List all notes        |
| POST   | `/notes`      | Create a note         |
| GET    | `/notes/{id}` | Get one note          |
| PUT    | `/notes/{id}` | Replace title and body |
| DELETE | `/notes/{id}` | Delete a note         |

Body fields for POST and PUT: `title` (required, up to 120 characters) and `body` (optional, up to 5000 characters).

## Examples

Create a note:

```bash
curl -X POST http://127.0.0.1:8000/notes \
  -H "X-API-Key: choose-a-long-random-secret" \
  -H "Content-Type: application/json" \
  -d '{"title":"First note","body":"Hello"}'
```

Response (`201`):

```json
{"data":{"id":1,"title":"First note","body":"Hello","created_at":"2026-12-17T05:49:18+00:00","updated_at":"2026-12-17T05:49:18+00:00"}}
```

A validation error (`422`):

```json
{"error":"Validation failed.","fields":{"title":"Title is required."}}
```

## Project layout

```
public/index.php          entry point: auth, routes, error handling
src/Router.php            minimal router
src/NotesController.php   the five actions and input validation
src/Database.php          SQLite connection and table setup
data/                     created on first run; holds the SQLite file (ignored by git)
```

## Before using it for real

This is a teaching example. For production you would add HTTPS, rate limiting, per-user authentication (for example tokens or OAuth), pagination on the list endpoint and automated tests. For larger projects I use Laravel, which provides these out of the box.

## Author

Built by [Gaurav Kuthari](https://gauravkuthari.com), a freelance WordPress and PHP developer for agencies and small businesses.

## License

MIT. See `LICENSE`.
