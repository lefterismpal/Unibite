# UniBite

PHP + MySQL εφαρμογή προσφοράς/ζήτησης μερίδων φαγητού μεταξύ φοιτητών
(vanilla HTML/CSS/JS + PHP JSON API).

## Εκτέλεση στο XAMPP

1. Αντιγράψτε αυτόν τον φάκελο στο `C:\xampp\htdocs\unibite`.
2. Ξεκινήστε Apache + MySQL από το XAMPP Control Panel.
3. Εισάγετε στη MySQL, με αυτή τη σειρά:
   - `sql/schema.sql` — βάση `unibite` και πίνακες
   - `sql/seed.sql` — demo χρήστες και αγγελίες

   Από γραμμή εντολών:

   ```
   C:\xampp\mysql\bin\mysql.exe -u root < sql\schema.sql
   C:\xampp\mysql\bin\mysql.exe -u root unibite < sql\seed.sql
   ```

4. Άνοιγμα: http://localhost/unibite/public/

Σύνδεση MySQL: `api/config.php` (προεπιλογή XAMPP: `127.0.0.1`, user `root`, κενό password).

## Λογαριασμοί επίδειξης

Κωδικός για όλους: `password`

| Email | Ρόλος |
| --- | --- |
| admin@unibite.local | Admin |
| cook@unibite.local | Φοιτητής (μάγειρας στα seed) |
| student@unibite.local | Φοιτητής (καταναλωτής) |

## Δομή

- `public/` — HTML, CSS, JS (χωρίς reload· Fetch αργότερα)
- `api/` — PHP endpoints που επιστρέφουν JSON
- `sql/schema.sql` + `sql/seed.sql`
- `docs/er-diagram.md` — ER για mermaid.live / dbdiagram.io
