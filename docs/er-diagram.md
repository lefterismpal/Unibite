# UniBite — ER diagram

Listing **status** (`active` / `inactive` / `deleted` by 48h age) is computed in PHP, not stored.

Paste the Mermaid block into [mermaid.live](https://mermaid.live) or the dbdiagram block into [dbdiagram.io](https://dbdiagram.io) for the report figure.

## Mermaid

```mermaid
erDiagram
  users {
    int id PK
    varchar name
    varchar email UK
    varchar password_hash
    enum role
    int credits
    datetime created_at
  }

  listings {
    int id PK
    int cook_id FK
    varchar title
    text notes
    varchar photo_path
    int portions_total
    int portions_available
    varchar pickup_text
    decimal lat
    decimal lng
    datetime pickup_time
    datetime created_at
    datetime deleted_at
  }

  listing_allergens {
    int listing_id PK_FK
    varchar allergen_code PK
  }

  requests {
    int id PK
    int listing_id FK
    int consumer_id FK
    enum status
    datetime created_at
    datetime decided_at
    datetime picked_up_at
  }

  ratings {
    int id PK
    int request_id FK_UK
    tinyint stars
    datetime created_at
  }

  credit_ledger {
    int id PK
    int user_id FK
    int delta
    varchar reason
    int request_id FK
    datetime created_at
  }

  users ||--o{ listings : "cooks"
  users ||--o{ requests : "requests as consumer"
  users ||--o{ credit_ledger : "credit history"
  listings ||--o{ listing_allergens : "EU allergens"
  listings ||--o{ requests : "receives"
  requests ||--o| ratings : "one rating"
  requests ||--o{ credit_ledger : "optional link"
```

## dbdiagram.io

```
Table users {
  id int [pk, increment]
  name varchar(120) [not null]
  email varchar(190) [unique, not null]
  password_hash varchar(255) [not null]
  role enum [not null, note: 'student | admin']
  credits int [not null, default: 5]
  created_at datetime [not null]
}

Table listings {
  id int [pk, increment]
  cook_id int [not null, ref: > users.id]
  title varchar(160) [not null]
  notes text
  photo_path varchar(255)
  portions_total int [not null]
  portions_available int [not null]
  pickup_text varchar(255) [not null]
  lat decimal(10,7) [not null]
  lng decimal(10,7) [not null]
  pickup_time datetime [not null]
  created_at datetime [not null]
  deleted_at datetime
}

Table listing_allergens {
  listing_id int [not null, ref: > listings.id]
  allergen_code varchar(32) [not null]
  indexes {
    (listing_id, allergen_code) [pk]
  }
}

Table requests {
  id int [pk, increment]
  listing_id int [not null, ref: > listings.id]
  consumer_id int [not null, ref: > users.id]
  status enum [not null, note: 'pending | approved | rejected | picked_up | no_show']
  created_at datetime [not null]
  decided_at datetime
  picked_up_at datetime
}

Table ratings {
  id int [pk, increment]
  request_id int [unique, not null, ref: > requests.id]
  stars tinyint [not null, note: '1-5']
  created_at datetime [not null]
}

Table credit_ledger {
  id int [pk, increment]
  user_id int [not null, ref: > users.id]
  delta int [not null]
  reason varchar(64) [not null]
  request_id int [ref: > requests.id]
  created_at datetime [not null]
}
```

## Integrity rules (enforced later in PHP + transactions)

- A user cannot request their own listing (`consumer_id <> cook_id`).
- At most one `pending` or `approved` request per (`listing_id`, `consumer_id`).
- Credit changes always insert a `credit_ledger` row in the same transaction as `users.credits`.
