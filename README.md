# UniBite

PHP + MySQL εφαρμογή προσφοράς/ζήτησης μερίδων φαγητού μεταξύ φοιτητών
(vanilla HTML/CSS/JS + PHP JSON API + Leaflet).

## Εκτέλεση στο XAMPP

1. Αντιγράψτε αυτόν τον φάκελο στο `C:\xampp\htdocs\unibite`.
2. Ξεκινήστε Apache + MySQL από το XAMPP Control Panel.
3. Εισάγετε στη MySQL, με αυτή τη σειρά:
   - `sql/schema.sql` — βάση `unibite` και πίνακες
   - `sql/seed.sql` — demo χρήστες και αγγελίες

   Ή το έτοιμο dump: `sql/unibite-dump.sql`

   Από γραμμή εντολών (cmd, όχι PowerShell pipe — αλλιώς τα ελληνικά γίνονται ???):

   ```
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < sql\schema.sql
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 unibite < sql\seed.sql
   ```

4. Άνοιγμα: http://localhost/unibite/public/

Σύνδεση MySQL: `api/config.php` (προεπιλογή XAMPP: `127.0.0.1`, user `root`, κενό password).

## Λογαριασμοί επίδειξης

Κωδικός για όλους: `password`

| Email | Ρόλος |
| --- | --- |
| admin@unibite.local | Admin |
| cook@unibite.local | Φοιτητής (μάγειρας) |
| student@unibite.local | Φοιτητής |
| giorgos@unibite.local | Φοιτητής (μουσακάς / παστίτσιο) |
| eleni@unibite.local | Φοιτητής (νηστίσιμα) |
| kostas@unibite.local | Φοιτητής (σουβλάκι) |
| alexandra@unibite.local | Φοιτητής (ριζότο / μπράουνις) |
| petros@unibite.local | Φοιτητής |
| sofia@unibite.local | Φοιτητής |
| dimitris@unibite.local | Φοιτητής |
| anna@unibite.local | Φοιτητής |

Έξτρα demo (χρήστες, αγγελίες, αιτήματα, ratings): `sql/seed-variety.php` — τρέχει μία φορά.

## Τι κάνει η εφαρμογή

- Εγγραφή / σύνδεση / αποσύνδεση (κωδικοί hashed)
- CRUD αγγελιών, 14 αλλεργιογόνα EU, προαιρετική φωτο, σημείο στον χάρτη, αυτόματο 48ωρο
- Feed καρτών + Leaflet, ταξινόμηση απόστασης, sold-out UI
- Αιτήματα: δέσμευση πόντου, approve/reject, παραλαβή, no-show
- Ratings 1–5 και ποινή αν δεν βαθμολογήσεις σε 48 ώρες
- Admin: μερίδες μήνα, Top Donor, top γεύματα

## Δομή

- `public/` — HTML, CSS, JS (χωρίς reload· Fetch + DOM)
- `api/` — PHP endpoints JSON
- `sql/schema.sql` + `sql/seed.sql` + `sql/unibite-dump.sql`
- `docs/er-diagram.md` — ER για mermaid.live / dbdiagram.io
- `docs/documentation/schema-explanation.md` — αναλυτική επεξήγηση του σχήματος της βάσης
- `docs/UniBite_Senaria_Epideixis.docx` — σενάρια επίδειξης με screenshot ανά σενάριο
- `docs/anafora.txt` — οδηγός αναφοράς / screenshots
- `tests/` — σενάρια CLI (Apache + MySQL ανοιχτά)

```
C:\xampp\php\php.exe tests\auth-scenarios.php
C:\xampp\php\php.exe tests\listings-scenarios.php
C:\xampp\php\php.exe tests\flow-scenarios.php
```
