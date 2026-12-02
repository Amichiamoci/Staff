# Staff Portal HTTP API

Use the Portal installation URL with paths such as `/api/edition` when the API is enabled.
The examples use `https://staff.example.invalid/api`.
Keep any installation prefix before `/api`, such as `/staff/api`.

## Authentication and responses

Send the active application token in the `App-Bearer` header on every request.
Use HTTPS and make requests from the Web App backend.
Only `POST /api/login` accepts the signed-in user's verified email.
Derive the email from the Web App session and prevent browsers from choosing its value.
Email matching ignores surrounding whitespace and case.
Keep the application token and session identifier on the Web App backend.
Exclude session query strings from access logs and traces.
When an administrator rotates the token, update the Web App backend to use the replacement.

Success returns HTTP `200` and the JSON array or object for the requested route.
Lists are JSON arrays and return `[]` when empty.
IDs are JSON integers.
Date and time fields use `YYYY-MM-DD` and `HH:MM:SS` in the event's local time, Europe/Rome.
Unset values are `null` where indicated.
Send the documented POST fields as `application/x-www-form-urlencoded`.
Simple MVC rejects unrecognized form fields before the API action runs.
Omit optional request fields when you have no value to send.

Errors return a JSON object with an `error` string.

```json
{
  "error": "This profile is unavailable."
}
```

| HTTP status | Meaning |
| --- | --- |
| `400` | Invalid input, body, or method |
| `401` | Missing, invalid, or revoked token |
| `403` | Profile access or save refused, new participants disabled, or the participant requires staff assistance |
| `404` | Unknown API resource |
| `500` | Request failed on the server |

An unregistered route, including any API route while the API is disabled, returns the Portal's standard HTML route error.
Use the status code for application logic.

## Web App logins

### `POST /api/login`

After a successful Web App sign-in, send the user's verified `email`.
Supply `ipAddress` as the user's IPv4 or IPv6 address observed by the Web App backend.
If omitted, the Portal uses its normal client IP lookup, which can use an address supplied by the Portal’s proxy.
Each successful call returns a fresh `session` identifier bound to the application token used.
The session expires 31 days after login, including when it has been used recently.
An invalid, expired or wrong-application session returns HTTP `403`.

```sh
curl 'https://staff.example.invalid/api/login' \
  -H 'App-Bearer: REPLACE_WITH_APP_TOKEN' \
  --data-urlencode 'email=participant1@example.invalid' \
  --data-urlencode 'ipAddress=2001:db8::123'
```

```json
{
  "session": "REPLACE_WITH_SESSION",
  "people": []
}
```

### `GET /api/my_data?session=REPLACE_WITH_SESSION`

Returns the same `people` array as login without creating a session.
Each entry in `people` contains the fields documented for `POST /api/people` plus `participation`.
This field contains the current registration described under `POST /api/participants`, or `null` for an unenrolled person.
The list includes profiles with the verified email and those managed through a current guardian relationship.

## Event and competition

```sh
curl 'https://staff.example.invalid/api/edition' \
  -H 'App-Bearer: REPLACE_WITH_APP_TOKEN'
```

### `GET /api/edition`

Returns the current edition, registration choices, fields, and document storage settings.
`edition` is `null` if no edition has been configured for the current year, and `motto` can be `null`.

```json
{
  "edition": {
    "year": 2026,
    "motto": "motto here"
  },
  "participantsOpen": true,
  "parishes": [
    {
      "id": 12,
      "name": "Parish1Name"
    }
  ],
  "documentTypes": [
    {
      "id": 1,
      "label": "Carta d'Identità"
    }
  ],
  "shirtSizes": [
    "XS",
    "S",
    "M",
    "L",
    "XL",
    "XXL",
    "3XL"
  ],
  "fields": [
    {
      "id": 3,
      "name": "Field1Name",
      "address": "1 Example Street",
      "latitude": 41.9,
      "longitude": 12.5
    }
  ],
  "storage": {
    "sources": ["app:///"],
    "preferred": "app:///"
  }
}
```

### `GET /api/leaderboard`

Returns the current parish standings in rank order.

```json
[
  {
    "parishId": 12,
    "parishName": "Parish1Name",
    "points": 18,
    "rankPosition": 1
  }
]
```

### `GET /api/tournaments`

Returns current-edition tournaments.
`matchCount` counts all matches, including those awaiting a date or field.
`matchesWithResults` counts matches with a recorded score or a forfeit result.

```json
[
  {
    "id": 5,
    "name": "Tournament1Name",
    "sportId": 2,
    "sport": {
      "id": 2,
      "name": "Pallavolo mista",
      "area": "Pallavolo"
    },
    "type": "Italiana (girone)",
    "teamCount": 2,
    "matchCount": 1,
    "matchesWithResults": 1
  }
]
```

### `GET /api/tournament_standings?tournament_id=5`

Returns the standings for the selected current-edition tournament, ordered by descending points.
Points and match counts can be `null` when unavailable.

```json
[
  {
    "teamId": 20,
    "teamName": "Team1Name",
    "parishId": 12,
    "sportId": 2,
    "sport": {
      "id": 2,
      "name": "Pallavolo mista",
      "area": "Pallavolo"
    },
    "points": 3,
    "matchesRemaining": 0,
    "matchesPlanned": 1
  }
]
```

### `GET /api/teams?parish_id=12` and `GET /api/teams?tournament_id=5`

Supply at least one filter to list current-edition teams.
When both filters are supplied, teams must match both.
The response has the same team fields as `GET /api/my_teams?session=REPLACE_WITH_SESSION`.

### `GET /api/my_teams?session=REPLACE_WITH_SESSION`

Returns each current team of a managed participant once.

```sh
curl 'https://staff.example.invalid/api/my_teams?session=REPLACE_WITH_SESSION' \
  -H 'App-Bearer: REPLACE_WITH_APP_TOKEN'
```

```json
[
  {
    "teamId": 20,
    "teamName": "Team1Name",
    "sportId": 2,
    "sport": {
      "id": 2,
      "name": "Pallavolo mista",
      "area": "Pallavolo"
    },
    "parishId": 12
  }
]
```

### `GET /api/matches?team_id=20&tournament_id=5`

Both filters are optional and can be combined.
A team matches either side of the match.
Use `GET /api/my_teams?session=REPLACE_WITH_SESSION` to find the user's team IDs.
`date`, `time`, and `fieldId` can be `null` while scheduling is pending.
`forfeitWinnerTeamId` identifies the awarded winner when a forfeit result exists and is otherwise `null`.
`scores` contains the recorded score entries in order, or `[]` for matches without scores or with an awarded forfeit.
Score values are strings.
The embedded `field` has the same shape as a venue from `GET /api/edition`, including nullable latitude and longitude.
It is `null` when the game has no assigned venue.

```json
[
  {
    "id": 61,
    "tournamentId": 5,
    "date": "2026-06-20",
    "time": "17:30:00",
    "fieldId": 3,
    "field": {
      "id": 3,
      "name": "Field1Name",
      "address": "1 Example Street",
      "latitude": 41.9,
      "longitude": 12.5
    },
    "forfeitWinnerTeamId": null,
    "homeTeam": {
      "id": 20,
      "name": "Team1Name",
      "sport": {
        "id": 2,
        "name": "Pallavolo mista",
        "area": "Pallavolo"
      }
    },
    "awayTeam": {
      "id": 21,
      "name": "Team2Name",
      "sport": {
        "id": 2,
        "name": "Pallavolo mista",
        "area": "Pallavolo"
      }
    },
    "scores": [
      {
        "home": "25",
        "away": "18"
      },
      {
        "home": "25",
        "away": "22"
      }
    ]
  }
]
```

### `GET /api/my_matches?session=REPLACE_WITH_SESSION`

Lists current-edition matches involving any team of a managed participant.
Each match appears once, with the same results and scheduling fields as `GET /api/matches`.

### `GET /api/parish_matches?parish_id=12`

Returns all current-edition matches where either team belongs to the parish, including unscheduled matches.
Results use the same format as `GET /api/matches`.

### `GET /api/today_matches?parish_id=12`

Returns today's matches for the current edition where either team belongs to the specified parish.
Use a parish ID from `GET /api/edition`.
Results use the same format as `GET /api/matches`, including recorded scores and forfeits.
A parish with no matches today receives `[]`.

### `GET /api/live_matches`

Returns non-forfeited matches scheduled between 60 minutes ago and 10 minutes from now, inclusive.
Results use the same format as `GET /api/matches` and include `sportId` and `sportName`.
Scores can change while a match is in progress.
An empty window returns `[]`.

## Document storage

Read the `storage` object from `GET /api/edition` on the Web App backend before accepting identity documents and medical certificates.
`sources` lists the allowed URI roots and `preferred` identifies the default root.

```json
{
  "sources": ["app:///", "drive:///"],
  "preferred": "app:///"
}
```

Store the file before submitting its URI.
Send an identity document as `documentUri` under `documenti/` and a medical certificate as `certificateUri` under `certificati/`.
Use a single unique filename with ASCII letters, digits, underscores or hyphens and a lowercase `.pdf` extension.
For example, `app:///documenti/documento_123abc.pdf` and `drive:///certificati/2026_789def.pdf` are valid references when their roots are allowed.
The Web App handles PDF preparation, file validation, storage, ownership, retrieval and orphan cleanup.
The API accepts references only.

## People and participants

All requests in this section require the login identifier as `session` in the POST body.
The API derives the verified email from that session.

```sh
curl 'https://staff.example.invalid/api/people' \
  -H 'App-Bearer: REPLACE_WITH_APP_TOKEN' \
  --data-urlencode 'session=REPLACE_WITH_SESSION'
```

A managed profile is one whose email matches the signed-in user, or one whose current enrollment identifies a guardian with that email.
Use `POST /api/people` to discover profile IDs, `GET /api/edition` for the current edition and choices, and `POST /api/participants` to display registration status.

### `POST /api/people`

Returns the managed profiles.
`email`, `phone` and `documentExpiry` can be `null`.
`hasDocument` reports whether there is a saved reference.

```json
[
  {
    "id": 101,
    "firstName": "FirstName1",
    "lastName": "LastName1",
    "birthDate": "2000-04-05",
    "birthPlace": "Example City",
    "email": "participant1@example.invalid",
    "phone": null,
    "taxCode": "TAXCODE1",
    "documentTypeId": 1,
    "documentExpiry": "2030-04-05",
    "hasDocument": true
  }
]
```

### `POST /api/save_person`

Create a profile by omitting `id` and supplying `documentUri`.
The new profile uses the verified email.
Only the owner or a current guardian can update a profile.
Supply its `id` and the same `taxCode`.
The existing email and tax code stay fixed.
`phone` is optional, as is `documentUri` when updating a profile.
An omitted optional field preserves the saved value on an update.
The remaining fields shown below are required.
The response contains one profile object, with the same fields as a list item from `POST /api/people`.

```sh
curl 'https://staff.example.invalid/api/save_person' \
  -H 'App-Bearer: REPLACE_WITH_APP_TOKEN' \
  --data-urlencode 'session=REPLACE_WITH_SESSION' \
  --data-urlencode 'firstName=FirstName1' \
  --data-urlencode 'lastName=LastName1' \
  --data-urlencode 'birthDate=2000-04-05' \
  --data-urlencode 'birthPlace=Example City' \
  --data-urlencode 'taxCode=TAXCODE1' \
  --data-urlencode 'documentTypeId=1' \
  --data-urlencode 'documentExpiry=2030-04-05' \
  --data-urlencode 'documentUri=app:///documenti/documento_123abc.pdf'
```

### `POST /api/participants`

Returns current-edition registrations for managed profiles even when new participants are disabled.
A profile without a registration has no item in this list.
`guardianId` can be `null`.
`hasCertificate` reports whether there is a saved reference.

```json
[
  {
    "personId": 101,
    "editionYear": 2026,
    "parishId": 12,
    "shirtSize": "M",
    "guardianId": null,
    "hasCertificate": true
  }
]
```

### `POST /api/save_participant`

The alias `POST /api/save_participat` accepts the same fields and enforces the same access checks.
This endpoint creates or updates a managed profile's registration while the current edition is accepting new participants.
Use `edition.year` for `editionYear`, a `parishes[].id` for `parishId`, and a value from `shirtSizes` for `shirtSize` in the `GET /api/edition` response.
`certificateUri` and `guardianId` are optional.
If supplied, `guardianId` must identify a different profile with the signed-in user's verified email as its direct email.
Omitting either field during an update retains the previously saved value.
Each participant is identified by the pair `(editionYear, personId)`; there is no separate participant ID.
A repeated request updates that same pair.
The response contains one registration object, with the same fields as a list item from `POST /api/participants`.

```sh
curl 'https://staff.example.invalid/api/save_participant' \
  -H 'App-Bearer: REPLACE_WITH_APP_TOKEN' \
  --data-urlencode 'session=REPLACE_WITH_SESSION' \
  --data-urlencode 'personId=101' \
  --data-urlencode 'editionYear=2026' \
  --data-urlencode 'parishId=12' \
  --data-urlencode 'shirtSize=M' \
  --data-urlencode 'certificateUri=app:///certificati/2026_789def.pdf'
```

## Scheduled events

`GET /api/events` lists the current edition’s events with their ID, name, parish, venue, Italian local start time, Markdown description and registration flag.
It requires the usual application bearer header.
Show the signup form when `registration` is 1 and use `registration_label` as its submit label (“Segnala partecipazione” or “Iscrivi la tua squadra”).
An event without signup has a null label, and an event past its start has `registration` set to 0.
Show the optional dietary field when `show_food_needs` is 1.
Both signup modes use the same registration request, including when the dietary field is hidden.
`POST /api/register_event` also requires a participant session, `person_id` and `event_id`.
The optional `attendees` field defaults to 1 and must be a positive integer.
Use `food_needs` for allergy or dietary notes.
A successful request returns `{"registered":true}` and replaces any previous registration for that person, event and edition, including its timestamp and notes.
Only accessible profiles can register, and registrations close at the scheduled start.
