# Database structure

The authoritative definitions are in `db-schema.sql`, `functions/`, `procedures/`, and `views/`.
Keep this diagram synchronized whenever tables, columns, primary keys, foreign keys, or indexes change.
An edition is identified by its year, and an event participant by the composite key `(edition_year, person_id)`.
Each user references one person and one parish directly; a person can be linked to only one user.
Team membership references both the participant key and the team’s edition, preventing cross-edition memberships.
`PK` and `FK` mark primary-key and foreign-key columns; relationship labels list child columns in constraint order.
The email history index is `email_sent (sent)`, alongside `email_recipient (recipient)`.

```mermaid
erDiagram
    api_token ||--o{ web_app_login : "token_id"
    api_token ||--o{ web_app_verification_token : "token_id"
    web_app_user ||--o{ web_app_verification_token : "email"
    event {
        int id PK
        varchar(256) name UK
    }
    edition_event {
        int event_id PK,FK
        year edition_year PK,FK
        int parish FK
        datetime starts_at
        text description
        varchar(32) registration_label
        boolean show_food_needs
        datetime invited_at
    }
    event_registration {
        int event_id PK,FK
        year edition_year PK,FK
        int person_id PK,FK
        int attendees
        text food_needs
        timestamp(6) created_at
    }
    event ||--o{ edition_event : "event_id"
    edition ||--o{ edition_event : "edition_year"
    parish ||--o{ edition_event : "parish"
    edition_event ||--o{ event_registration : "event_id,edition_year"
    person ||--o{ event_registration : "person_id"
    document_type {
        int id PK
        varchar(64) label
    }
    person {
        int id PK
        varchar(128) name
        varchar(256) surname
        date birth_date
        varchar(256) birth_place
        varchar(16) phone
        varchar(128) email
        varchar(64) tax_code
        int document_type FK
        date document_expiry
        varchar(4096) document
        timestamp creation_ts
        timestamp update_ts
    }
    committee {
        int id PK
        varchar(256) name
    }
    parish {
        int id PK
        varchar(256) name
        varchar(256) address
        varchar(128) website
    }
    sport {
        int id PK
        varchar(256) name
        varchar(16) area
    }
    team {
        int id PK
        varchar(128) name
        int parish FK
        int sport FK
        year(4) edition_year FK
        varchar(2048) contacts
    }
    tournament_type {
        int id PK
        varchar(64) name
    }
    tournament {
        int id PK
        year(4) edition_year FK
        varchar(128) name
        int sport FK
        int tournament_type FK
    }
    team_participant {
        int team PK, FK
        year(4) edition_year FK
        int person_id PK, FK
    }
    field {
        int id PK
        varchar(128) name
        varchar(256) address
        point location
        decimal hourly_cost 
    }
    match {
        int id PK
        int tournament FK
        date date
        time time
        int field FK
        int home_team FK
        int away_team FK
        int forfeit_winner_team FK
    }
    match_invitation {
        int match_id PK "No FK: outlives deleted matches"
        varchar(64) calendar_id
        datetime starts_at
        char(64) fingerprint
        boolean is_test
    }
    score {
        int id PK
        int match FK
        varchar(8) home
        varchar(8) guest
    }
    tournament_team {
        int tournament PK, FK
        int team PK, FK
    }
    user {
        int id PK
        varchar(64) email
        varchar(256) password
        boolean is_admin
        boolean is_blocked
        int person_id FK
        int parish FK
    }
    user_role {
        int id PK
        int committee FK
        int user_id FK
        year(4) edition_year FK
    }
    login_session {
        int id PK
        int user_id FK
        varchar(64) user_flag
        varchar(32) device_ip
        timestamp time_log
        timestamp time_start
    }
    email {
        int id PK
        varchar(64) recipient
        varchar(128) subject
        text body
        timestamp sent "INDEX email_sent"
        timestamp opened
        boolean tracking_enabled
    }
    token {
        varchar(64) value PK
        varchar(8) secret
        datetime generation_date
        datetime expiration_date
        datetime usage_date
        int user_id FK
        varchar(64) email
        varchar(15) requesting_ip
        varchar(128) requesting_browser
    }
    edition {
        year(4) year PK
        varchar(256) motto
        varchar(254) google_group
    }
    shirt_size {
        varchar(8) size PK
    }
    parish_score {
        int parish PK, FK
        year(4) edition_year PK, FK
        varchar(8) score
    }
    participant {
        int person_id PK, FK
        year(4) edition_year PK, FK
        int guardian FK
        varchar(2048) medical_certificate
        int parish FK
        varchar(8) shirt_size FK
    }
    user_participation {
        int id PK
        int user_id FK
        year(4) edition_year FK
        varchar(8) shirt_size FK
    }
    api_token {
        int id PK
        varchar(256) name
        varchar(128) key
    }
    api_usage {
        int token_id PK, FK
        varchar(15) ip_address PK
        datetime last_usage
        int hits
    }
    web_app_user {
        varchar(128) email PK
        varchar(255) password
        boolean email_verified
    }
    web_app_verification_token {
        binary(32) token_hash PK
        varchar(128) email FK
        int token_id FK
        enum purpose
        timestamp(6) issued_at
        timestamp(6) used_at
        timestamp(6) revoked_at
    }
    web_app_login {
        timestamp(6) revoked_at
        binary(32) session_hash PK
        timestamp(6) logged_at
        varchar(128) email
        int token_id FK
        varchar(45) ip_address
    }
    cron {
        varchar(256) name PK
        varchar(256) function_name
        datetime last_run
        int interval_hours
    }
    settings {
        varchar(64) name PK
        boolean enabled
    }
    document_type ||--o{ person : "document_type"
    person ||--o| user : "person_id"
    parish ||--o{ user : "parish"
    committee ||--o{ user_role : "committee"
    user ||--o{ user_role : "user_id"
    edition ||--o{ user_role : "edition_year"
    parish ||--o{ team : "parish"
    sport ||--o{ team : "sport"
    edition ||--o{ team : "edition_year"
    sport ||--o{ tournament : "sport"
    tournament_type ||--o{ tournament : "tournament_type"
    edition ||--o{ tournament : "edition_year"
    team ||--o{ team_participant : "team,edition_year"
    participant ||--o{ team_participant : "edition_year,person_id"
    field |o--o{ match : "field"
    team ||--o{ match : "home_team"
    team ||--o{ match : "away_team"
    tournament ||--o{ match : "tournament"
    team |o--o{ match : "forfeit_winner_team"
    match ||--o{ score : "match"
    team ||--o{ tournament_team : "team"
    tournament ||--o{ tournament_team : "tournament"
    user ||--o{ login_session : "user_id"
    user ||--o{ token : "user_id"
    edition ||--o{ parish_score : "edition_year"
    parish ||--o{ parish_score : "parish"
    person ||--o{ participant : "person_id"
    person |o--o{ participant : "guardian"
    parish ||--o{ participant : "parish"
    edition ||--o{ participant : "edition_year"
    user ||--o{ user_participation : "user_id"
    edition ||--o{ user_participation : "edition_year"
    shirt_size ||--o{ participant : "shirt_size"
    shirt_size o|--o{ user_participation : "shirt_size"
    api_token ||--o{ api_usage : "token_id"
```

## Declared secondary indexes

| Table | Index | Columns | Unique |
| --- | --- | --- | --- |
| `person` | `tax_code` | `tax_code` | Yes |
| `person` | `person_email` | `email` | No |
| `team` | `team_edition` | `id`, `edition_year` | Yes |
| `user` | `person_id` | `person_id` | Yes |
| `user` | `email` | `email` | Yes |
| `user_role` | `user_role_user_edition_committee` | `user_id`, `edition_year`, `committee` | Yes |
| `user_participation` | `user_participation_user_edition` | `user_id`, `edition_year` | Yes |
| `email` | `email_recipient` | `recipient` | No |
| `email` | `email_sent` | `sent` | No |
| `api_token` | `key` | `key` | Yes |
| `web_app_verification_token` | `verification_email` | `email`, `issued_at` | No |
| `web_app_verification_token` | `verification_app` | `token_id` | No |
| `web_app_login` | `web_app_login_logged_at` | `logged_at` | No |
| `web_app_login` | `web_app_login_email` | `email` | No |
| `event` | `name` | `name` | Yes |
