# RAPI API Response Reference

This API server uses `app\Controller::IndexApi()` for list/read endpoints and
`app\Controller::CRUD()` for create, update, and delete endpoints.

## Auth

Dedicated login route: value of `LOGIN_API_URL` in `.env` (default `ApiLogin`).

`POST /ApiLogin`

Request:

```json
{
  "email": "admin@rapi.id",
  "password": "admin123"
}
```

Success response:

```json
{
  "status": true,
  "data": {
    "token": "jwt-token",
    "user": {
      "id": "USR-001",
      "email": "admin@rapi.id",
      "role": "admin",
      "name": "Admin RAPI",
      "avatar": null,
      "display_label": "Admin RAPI",
      "displayLabel": "Admin RAPI",
      "memberId": null,
      "isActive": true,
      "lastLogin": "2026-05-11T10:00:00+07:00",
      "createdAt": "2020-01-15T08:00:00.000Z",
      "updatedAt": "2026-05-11T10:00:00+07:00"
    }
  }
}
```

Use the returned token as `Authorization: Bearer <token>` for all protected
`*-Api` and `*-CRUD` routes.

Member data is not stored or read from this API server. If `user.memberId` is
present, the Next.js BFF fetches the live member record from `panel.rapi`.
Admin/staff users normally have `memberId: null`.

`POST /Logout` flushes the PHP session and returns JSON:

```json
{
  "status": true,
  "data": {
    "msg": "Logout berhasil."
  }
}
```

## IndexApi Format

Route pattern:

```text
GET /Incidents-Api?limit=1000&SortBy=createdAt&SortWith=DESC
```

Response:

```json
{
  "status": true,
  "data": {
    "fields": [
      {
        "name": "id",
        "label": "Id",
        "small": "",
        "type": "text",
        "max": 32,
        "pnj": 12,
        "val": null,
        "req": false,
        "red": ""
      }
    ],
    "data": [
      {
        "id": "INC-001",
        "title": "Banjir di Jl. Sultan Syarif Kasim"
      }
    ],
    "filter": [],
    "primary": "id",
    "request": {
      "q": "",
      "SortBy": "createdAt",
      "SortWith": "DESC",
      "limit": "1000"
    },
    "tambahan": {
      "files": [],
      "select": [],
      "options": []
    }
  }
}
```

Notes:

- `data.data` is the actual row list.
- `data.meta` contains `{ page, limit, total, totalPages, offset, allLimitedTo }` for server-side pagination.
- `limit=all` is capped server-side for safety.
- JSON columns are decoded before output for RAPI entity controllers.
- Common query params are `q`, `SortBy`, `SortWith`, `limit`, and any
  controller `allowedWhere` fields.
- Some controllers also support `variant`, for example
  `Incidents-Api?variant=active`.
- The local `Members-Api` route is intentionally not registered. Member rows
  come from `panel.rapi` through the Next.js BFF.
- `Logs-Api` is registered for admin users and reads from the backend `log`
  table. `Logs-CRUD` is intentionally read-only and returns 403.

## Next.js BFF Member Enrichment

Frontend reads should go through:

```text
GET /api/bff/{Entity}
```

The BFF calls `api-server/{Entity}-Api`, extracts `memberId`, `member_id`, and
`taggedMemberIds`, then calls:

```text
GET panel.rapi/members?ids=1,2,3
```

`panel.rapi` returns:

```json
{
  "status": true,
  "data": {
    "members": [],
    "memberMap": {}
  }
}
```

Rows with a member link receive helper fields:

```json
{
  "member": null,
  "memberDisplayLabel": "-",
  "memberCallsign": "-",
  "memberKtaNumber": "-",
  "memberRadioDevice": "-"
}
```

When the member exists, those fields are filled from `panel.rapi`.

## CRUD Format

Create:

```text
POST /Incidents-CRUD
```

```json
{
  "input": {
    "id": "INC-999",
    "title": "New incident"
  }
}
```

Update:

```text
PUT /Incidents-CRUD
```

```json
{
  "key": "INC-999",
  "input": {
    "title": "Updated incident"
  }
}
```

Delete:

```text
DELETE /Incidents-CRUD
```

```json
{
  "key": "INC-999"
}
```

Create/update success response:

```json
{
  "status": true,
  "data": {
    "msg": "Data Berhasil ditambahkan",
    "filter": [],
    "data": {
      "id": "INC-999",
      "title": "New incident"
    }
  }
}
```

Delete success response:

```json
{
  "status": true,
  "data": {
    "msg": "Data berhasil dihapus",
    "filter": []
  }
}
```

Failure responses keep the same outer envelope:

```json
{
  "status": false,
  "data": {
    "msg": "Reason for failure"
  }
}
```
