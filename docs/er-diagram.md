# UniBite — Entity-Relationship Diagram

Σχεσιακή βάση MySQL/MariaDB (`unibite`). Το status μιας αγγελίας **δεν** αποθηκεύεται: υπολογίζεται στο API
(`active` / `inactive` / `deleted` με βάση ηλικία 48 ωρών και διαθέσιμες μερίδες).

## Cardinalities

| Σχέση | Πληθικότητα | Σημασία |
| --- | --- | --- |
| users → listings | 1 : N | Ένας μάγειρας δημοσιεύει πολλές αγγελίες (`cook_id`) |
| listings → listing_allergens | 1 : N | Πολλά αλλεργιογόνα ΕΕ ανά αγγελία (σύνθετο PK) |
| listings → requests | 1 : N | Πολλά αιτήματα ανά αγγελία |
| users → requests | 1 : N | Ένας καταναλωτής κάνει πολλά αιτήματα (`consumer_id`) |
| requests → ratings | 1 : 0..1 | Το πολύ μία βαθμολογία ανά αίτημα |
| users → credit_ledger | 1 : N | Ιστορικό πόντων |
| requests → credit_ledger | 1 : N | Κινήσεις πόντων συνδεδεμένες με αίτημα |

```mermaid
erDiagram
    USERS ||--o{ LISTINGS : cook_id
    USERS ||--o{ REQUESTS : consumer_id
    USERS ||--o{ CREDIT_LEDGER : user_id
    LISTINGS ||--o{ LISTING_ALLERGENS : listing_id
    LISTINGS ||--o{ REQUESTS : listing_id
    REQUESTS ||--o| RATINGS : request_id
    REQUESTS ||--o{ CREDIT_LEDGER : request_id

    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password_hash
        enum role
        int credits
        datetime created_at
    }
    LISTINGS {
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
    LISTING_ALLERGENS {
        int listing_id PK_FK
        varchar allergen_code PK
    }
    REQUESTS {
        int id PK
        int listing_id FK
        int consumer_id FK
        enum status
        datetime created_at
        datetime decided_at
        datetime picked_up_at
    }
    RATINGS {
        int id PK
        int request_id UK_FK
        tinyint stars
        datetime created_at
    }
    CREDIT_LEDGER {
        int id PK
        int user_id FK
        int delta
        varchar reason
        int request_id FK
        datetime created_at
    }
```
