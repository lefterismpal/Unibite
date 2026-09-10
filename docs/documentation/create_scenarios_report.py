from pathlib import Path

from docx import Document
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Inches, Pt, RGBColor

ROOT = Path(__file__).resolve().parents[2]
DOCS = ROOT / "docs"
OUT = DOCS / "UniBite_Senaria_Epideixis.docx"


def shade(cell, fill):
    properties = cell._tc.get_or_add_tcPr()
    element = OxmlElement("w:shd")
    element.set(qn("w:fill"), fill)
    properties.append(element)


def table(doc, headers, rows):
    result = doc.add_table(rows=1, cols=len(headers))
    result.style = "Table Grid"
    result.alignment = WD_TABLE_ALIGNMENT.CENTER
    for index, header in enumerate(headers):
        cell = result.rows[0].cells[index]
        cell.text = header
        shade(cell, "176B62")
        for run in cell.paragraphs[0].runs:
            run.bold = True
            run.font.color.rgb = RGBColor(255, 255, 255)
    for row in rows:
        cells = result.add_row().cells
        for index, value in enumerate(row):
            cells[index].text = value
    doc.add_paragraph()


def add_screenshot(doc, filename, caption):
    path = DOCS / "screenshots" / filename
    doc.add_picture(str(path), width=Inches(6.4))
    doc.paragraphs[-1].alignment = WD_ALIGN_PARAGRAPH.CENTER
    paragraph = doc.add_paragraph()
    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = paragraph.add_run(caption)
    run.italic = True
    run.font.size = Pt(9)
    run.font.color.rgb = RGBColor(90, 90, 90)


def build():
    doc = Document()
    section = doc.sections[0]
    section.top_margin = Cm(1.7)
    section.bottom_margin = Cm(1.7)
    section.left_margin = Cm(1.8)
    section.right_margin = Cm(1.8)
    doc.styles["Normal"].font.name = "Aptos"
    doc.styles["Normal"]._element.rPr.rFonts.set(qn("w:eastAsia"), "Aptos")
    doc.styles["Normal"].font.size = Pt(10.5)
    for style_name in ("Title", "Heading 1", "Heading 2"):
        doc.styles[style_name].font.name = "Aptos Display"
        doc.styles[style_name]._element.rPr.rFonts.set(qn("w:eastAsia"), "Aptos Display")
        doc.styles[style_name].font.color.rgb = RGBColor(23, 107, 98)

    title = doc.add_paragraph(style="Title")
    title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    title.add_run("UniBite")
    subtitle = doc.add_paragraph()
    subtitle.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = subtitle.add_run("Σενάρια επίδειξης εφαρμογής με screenshots")
    run.bold = True
    run.font.size = Pt(16)
    doc.add_paragraph("Ημερομηνία επίδειξης: 10 Σεπτεμβρίου 2026 · Demo password: password").alignment = WD_ALIGN_PARAGRAPH.CENTER

    doc.add_heading("Οδηγίες επίδειξης", level=1)
    doc.add_paragraph(
        "Τα παρακάτω σενάρια ακολουθούν τη φυσική ροή της εκφώνησης. "
        "Η εφαρμογή χρησιμοποιεί έτοιμα demo δεδομένα χρηστών, αγγελιών, αιτημάτων και ratings. "
        "Κάθε σενάριο συνοδεύεται από ένα screenshot της αντίστοιχης οθόνης."
    )
    table(doc, ["Σενάριο", "Ρόλος", "Προδιαγραφές"], [
        ("1. Είσοδος και ρόλοι", "Φοιτητής / Admin", "Α1, Α2, Α3"),
        ("2. Δημιουργία αγγελίας", "Μάγειρας", "Β1, Β2, Β4"),
        ("3. Αναζήτηση και αίτημα", "Καταναλωτής", "Γ1, Γ2"),
        ("4. Παραλαβή και αξιολόγηση", "Μάγειρας / Καταναλωτής", "Β3, Γ3"),
        ("5. Στατιστικά πλατφόρμας", "Admin", "Δ1, Δ2"),
    ])

    scenarios = [
        (
            "1. Είσοδος και επιλογή ρόλου",
            "Ο χρήστης ανοίγει την εφαρμογή και συνδέεται με demo λογαριασμό. Η ίδια πλατφόρμα υποστηρίζει φοιτητές και διαχειριστή με διαφορετικά δικαιώματα και οθόνες.",
            ["Άνοιγμα της αρχικής οθόνης.", "Επιλογή demo λογαριασμού ή εισαγωγή email και κωδικού.", "Πάτημα του κουμπιού «Σύνδεση»."],
            "Εμφανίζεται η αντίστοιχη οθόνη χρήστη. Ο φοιτητής βλέπει Feed, Μάγειρας και Αιτήματά μου, ενώ ο Admin αποκτά πρόσβαση στα στατιστικά.",
            "Καλύπτει τους ρόλους Α1, Α2 και Α3, καθώς και την είσοδο στην εφαρμογή.",
            "00-login.png",
            "Screenshot 1: Αρχική οθόνη σύνδεσης και διαθέσιμοι demo λογαριασμοί.",
        ),
        (
            "2. Δημιουργία και διαχείριση αγγελίας",
            "Ο φοιτητής-μάγειρας δημοσιεύει μια αγγελία για περισσευούμενες μερίδες και ορίζει όλες τις απαραίτητες πληροφορίες παραλαβής.",
            ["Μετά τη σύνδεση, επιλογή «Μάγειρας».", "Συμπλήρωση τίτλου, μερίδων και σημειώσεων.", "Επιλογή αλλεργιογόνων από τη λίστα των 14 της ΕΕ.", "Ορισμός προαιρετικής φωτογραφίας, σημείου στον χάρτη και ώρας παραλαβής.", "Δημοσίευση, επεξεργασία ή διαγραφή της αγγελίας."],
            "Η αγγελία εμφανίζεται στη λίστα του μάγειρα με κατάσταση, διαθέσιμες μερίδες και αλλεργιογόνα. Μετά την παρέλευση 48 ωρών δεν εμφανίζεται στο Feed.",
            "Καλύπτει τα Β1, Β2 και την προβολή πόντων του Β4.",
            "02-cook.png",
            "Screenshot 2: Φόρμα δημιουργίας αγγελίας, αλλεργιογόνα, χάρτης και λίστα αγγελιών.",
        ),
        (
            "3. Αναζήτηση αγγελίας και αποστολή αιτήματος",
            "Ο φοιτητής-καταναλωτής αναζητά διαθέσιμο φαγητό κοντά του και δεσμεύει μία μερίδα χρησιμοποιώντας έναν πόντο.",
            ["Άνοιγμα του Feed.", "Χρήση της επιλογής «Είμαι εδώ» ή επιλογή σημείου στον χάρτη.", "Ρύθμιση ακτίνας και μέγιστου αριθμού αποτελεσμάτων.", "Έλεγχος μερίδων, σημείου, ώρας και αλλεργιογόνων.", "Πάτημα «Θέλω μερίδα»."],
            "Οι αγγελίες ταξινομούνται με βάση την απόσταση. Οι εξαντλημένες αγγελίες παραμένουν ορατές με διαφορετική επισήμανση. Για το νέο αίτημα αφαιρείται ένας πόντος από τον καταναλωτή.",
            "Καλύπτει τα Γ1 και Γ2. Ο νέος χρήστης ξεκινά με 5 πόντους.",
            "01-feed.png",
            "Screenshot 3: Δυναμικό Feed με κάρτες αγγελιών, φίλτρα, αλλεργιογόνα και χάρτη.",
        ),
        (
            "4. Έγκριση, παραλαβή, no-show και αξιολόγηση",
            "Ο μάγειρας διαχειρίζεται το αίτημα και ο καταναλωτής ολοκληρώνει τον κύκλο με παραλαβή και αξιολόγηση.",
            ["Ο μάγειρας ανοίγει την ενότητα «Αιτήματα». ", "Επιλέγει Approve ή Reject. Με Approve μειώνονται οι διαθέσιμες μερίδες, ενώ με Reject επιστρέφεται ο πόντος.", "Μετά την πραγματική παραλαβή επιλέγει Pickup. Σε περίπτωση μη παραλαβής επιλέγει No-show και αφαιρείται επιπλέον πόντος από τον καταναλωτή.", "Ο καταναλωτής ανοίγει «Αιτήματά μου» και βαθμολογεί από 1 έως 5.", "Για βαθμολογία πάνω από 3/5 ο μάγειρας λαμβάνει bonus πόντο. Αν δεν γίνει αξιολόγηση εντός 48 ωρών, ο καταναλωτής τιμωρείται με αφαίρεση πόντου."],
            "Το αίτημα εμφανίζεται με την τελική του κατάσταση και η βαθμολογία αποθηκεύεται μία φορά ανά αίτημα.",
            "Καλύπτει τα Β3 και Γ3, συμπεριλαμβανομένων των πόντων και της αξιολόγησης.",
            "03-requests.png",
            "Screenshot 4: Ιστορικό αιτημάτων με απορριφθέντα, παραληφθέντα και βαθμολογημένα αιτήματα.",
        ),
        (
            "5. Dashboard και στατιστικά Admin",
            "Ο διαχειριστής ελέγχει τη συνολική λειτουργία της πλατφόρμας και βλέπει συγκεντρωτικά αποτελέσματα.",
            ["Σύνδεση με τον λογαριασμό Admin.", "Άνοιγμα της οθόνης «Στατιστικά». ", "Έλεγχος του συνολικού αριθμού παραλαβών του τελευταίου μήνα.", "Έλεγχος κατανομής καταστάσεων αιτημάτων και βαθμολογιών.", "Προβολή Top Donor και γευμάτων με την υψηλότερη αξιολόγηση."],
            "Εμφανίζονται οι συνολικές παραλαβές, τα διαγράμματα και οι κατατάξεις. Η οθόνη είναι προσβάσιμη μόνο σε λογαριασμό με ρόλο Admin.",
            "Καλύπτει τα Δ1 και Δ2.",
            "04-admin.png",
            "Screenshot 5: Dashboard Admin με παραλαβές, διαγράμματα, Top Donor και Top γεύματα.",
        ),
    ]

    for title_text, purpose, steps, expected, specs, image, caption in scenarios:
        doc.add_page_break()
        doc.add_heading(title_text, level=1)
        doc.add_heading("Σκοπός", level=2)
        doc.add_paragraph(purpose)
        doc.add_heading("Βήματα", level=2)
        for step in steps:
            doc.add_paragraph(step, style="List Number")
        doc.add_heading("Αναμενόμενο αποτέλεσμα", level=2)
        doc.add_paragraph(expected)
        doc.add_heading("Αντιστοίχιση με την εκφώνηση", level=2)
        doc.add_paragraph(specs)
        add_screenshot(doc, image, caption)

    doc.add_page_break()
    doc.add_heading("Συνολική κάλυψη", level=1)
    doc.add_paragraph(
        "Με τα πέντε σενάρια παρουσιάζεται ο πλήρης κύκλος της εφαρμογής: είσοδος, δημιουργία αγγελίας, "
        "αναζήτηση, αίτημα, διαχείριση αιτήματος, παραλαβή, αξιολόγηση και εξαγωγή στατιστικών. "
        "Οι αγγελίες, οι καταστάσεις και τα ratings που φαίνονται στα screenshots προέρχονται από τα demo δεδομένα της βάσης."
    )
    doc.save(OUT)
    print(OUT)


if __name__ == "__main__":
    build()
