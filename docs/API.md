# Mobile API

Base URL: `{APP_URL}/api`. Send `Accept: application/json` on every request.

## Authentication

1. Sign the user in with the Firebase SDK in the app.
2. Get the Firebase **ID token** (`user.getIdToken()`).
3. Exchange it for an API token:

```
POST /auth/login
{ "id_token": "<firebase id token>", "device_name": "pixel-8" }
```

```json
{
  "token": "1|abc...",
  "token_type": "Bearer",
  "user": { "id": 1, "name": "Student", "email": "student@example.com", "phone": null, "avatar_url": null }
}
```

4. Send `Authorization: Bearer <token>` on every other request.

- Tokens last 30 days. On a `401`, get a fresh Firebase ID token and log in again.
- Logging in again with the same `device_name` replaces that device's previous token. Use a name unique to the device.
- Login errors: `401` bad or expired Firebase token, `422` missing field, `429` more than 10 attempts a minute, `503` server cannot verify right now.

## Endpoints

| Method | Path | Returns |
| --- | --- | --- |
| GET | `/auth/me` | The logged-in user |
| POST | `/auth/logout` | Revokes the current token |
| GET | `/categories` | Active categories |
| GET | `/categories/{id}` | One category |
| GET | `/courses` | Published courses, newest first, paginated |
| GET | `/courses/{id}` | One course with its outline |

`GET /courses` accepts `category_id`, `search` (course name), `per_page` (1 to 50, default 15) and `page`.

### Category

```json
{ "data": { "id": 1, "name": "Programming", "description": null, "image_url": null, "courses_count": 3 } }
```

### Course (`GET /courses/{id}`)

```json
{
  "data": {
    "id": 1,
    "name": "Laravel Basics",
    "description": "Intro",
    "image_url": "https://example.com/storage/course-images/a.jpg",
    "video": { "type": "file", "url": "https://example.com/api/media/courses/1/video?expires=...&signature=...", "expires_at": "2026-12-03T18:00:00+00:00" },
    "category": { "id": 1, "name": "Programming" },
    "lessons_count": 1,
    "outline": [
      {
        "id": 1,
        "title": "Getting started",
        "description": null,
        "duration_minutes": 8,
        "video": { "type": "external", "url": "https://youtu.be/...", "expires_at": null }
      }
    ]
  }
}
```

The list endpoint returns the same fields without `outline`, plus `links` and `meta` for pagination.

## Playing videos

- `type: "file"`: play `url` directly in a video player. No header is needed and seeking works. The link expires after 3 hours; fetch the course again for a new one.
- `type: "external"`: a link entered in the CMS (for example YouTube or Vimeo). Open it with the matching embedded player.
- `video` can be `null` if the course or lesson has none.
