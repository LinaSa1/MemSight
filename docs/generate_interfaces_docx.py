"""Generate a Word document describing MemSight UI interfaces with screenshot placeholders."""
from docx import Document
from docx.shared import Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml.ns import qn
from pathlib import Path

OUT = Path(__file__).resolve().parents[1] / "MemSight_System_Interfaces.docx"


def set_run(run, bold=False, size=11, color=None):
    run.bold = bold
    run.font.size = Pt(size)
    run.font.name = "Calibri"
    run._element.rPr.rFonts.set(qn("w:eastAsia"), "Calibri")
    if color:
        run.font.color.rgb = RGBColor(*color)


def add_interface(doc, title, line1, line2, url, capture_tip):
    h = doc.add_heading(title, level=2)
    for run in h.runs:
        set_run(run, bold=True, size=14, color=(0, 90, 130))

    p1 = doc.add_paragraph()
    r1 = p1.add_run(line1)
    set_run(r1, size=11)
    p1.paragraph_format.space_after = Pt(2)

    p2 = doc.add_paragraph()
    r2 = p2.add_run(line2)
    set_run(r2, size=11)
    p2.paragraph_format.space_after = Pt(8)

    box = doc.add_paragraph()
    box.alignment = WD_ALIGN_PARAGRAPH.CENTER
    rb = box.add_run("[Insert a screenshot of this page here]")
    set_run(rb, bold=True, size=12, color=(0, 102, 153))

    tip = doc.add_paragraph()
    rt = tip.add_run(f"Capture from: {url}\nTip: {capture_tip}")
    set_run(rt, size=9, color=(100, 100, 100))
    tip.paragraph_format.space_after = Pt(18)


def main():
    doc = Document()

    title = doc.add_paragraph()
    title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = title.add_run("MemSight System Interfaces")
    set_run(r, bold=True, size=18)

    sub = doc.add_paragraph()
    sub.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = sub.add_run(
        "Two-line description of each interface with a screenshot placeholder.\n"
        "Replace each placeholder with an actual screen capture from the running system."
    )
    set_run(r, size=10, color=(90, 90, 90))

    note = doc.add_paragraph()
    r = note.add_run(
        "Base URL: http://localhost/MemSight/\n"
        "Demo login: investigator / MemSight@2026"
    )
    set_run(r, size=10)

    interfaces = [
        (
            "1. Home Page",
            "Introduces MemSight as an explainable memory malware detection and forensic analysis platform and presents the main call-to-action buttons for sign-in or analysis.",
            "It also highlights the core capabilities of the system, including malware classification, family identification, SHAP explainability, and PDF report generation.",
            "http://localhost/MemSight/index.php",
            "Capture the hero section with logo, headline, buttons, and feature cards.",
        ),
        (
            "2. Login Page",
            "Allows an authorized investigator to sign in to MemSight using a username/email and password in order to access protected analysis functions.",
            "The page validates credentials securely, uses CSRF protection, and redirects successful users to the dashboard workspace.",
            "http://localhost/MemSight/login.php",
            "Capture the full login form while logged out.",
        ),
        (
            "3. Registration Page",
            "Enables a new investigator to create an account by providing full name, email, username, optional organization, and password.",
            "The system validates input, stores a hashed password, and prepares the account for authenticated access to analysis features.",
            "http://localhost/MemSight/register.php",
            "Capture the registration form fields and submit button.",
        ),
        (
            "4. Dashboard Page",
            "Provides an overview of the investigator’s analysis activity, including completed analyses and counts of malware, benign, and high/critical samples.",
            "It also displays a recent-analyses table with status and integrity information, and offers quick navigation to open results or start a new analysis.",
            "http://localhost/MemSight/dashboard.php",
            "Sign in first, then capture stats cards and the recent analyses table.",
        ),
        (
            "5. Analyze Page (CSV Upload)",
            "Allows the investigator to upload a CSV file containing memory-forensic features for machine-learning triage.",
            "The interface supports drag-and-drop upload, validates the file, and launches the Python prediction pipeline that produces classification, explanation, priority, and PDF outputs.",
            "http://localhost/MemSight/analyze.php",
            "Capture the upload zone and the “What you get” checklist before uploading.",
        ),
        (
            "6. Results Page — Summary",
            "Displays the outcome of a completed analysis, including total samples and the distribution of malware versus benign detections.",
            "It also shows high/critical triage counts and provides access to download the generated forensic PDF report.",
            "http://localhost/MemSight/results.php?id=1",
            "After uploading sample_mixed.csv, capture the top result summary cards and action buttons.",
        ),
        (
            "7. Results Page — Integrity and Class Distribution",
            "Presents the SHA-256 hash of the uploaded file and its integrity status (new, matched, or modified) compared with previously stored values.",
            "A class-distribution chart visualizes the proportion of malware and benign predictions for the analyzed batch.",
            "http://localhost/MemSight/results.php?id=1",
            "Capture the File Integrity panel and the Class Distribution chart together.",
        ),
        (
            "8. Results Page — Prediction Table (Confidence and Priority)",
            "Lists each analyzed sample with predicted class, malware type/family (when applicable), prediction confidence, and investigation priority.",
            "Confidence is shown numerically and as a progress bar to support rapid triage decisions by the investigator.",
            "http://localhost/MemSight/results.php?id=1",
            "Capture the full Prediction Table including confidence bars and priority badges.",
        ),
        (
            "9. Results Page — Feature Importance",
            "Shows the top contributing features according to the Random Forest model’s feature-importance scores.",
            "This view helps investigators understand which memory-forensic indicators most influenced the overall model behavior.",
            "http://localhost/MemSight/results.php?id=1",
            "Capture the Feature Importance (Top) chart panel.",
        ),
        (
            "10. Results Page — SHAP Explanation",
            "Presents SHAP-based explanations that highlight the features contributing most strongly to the focus sample’s prediction.",
            "This explainability panel supports transparent interpretation of model decisions during forensic triage.",
            "http://localhost/MemSight/results.php?id=1",
            "Capture the SHAP Contributors chart and the focus-sample badges below it.",
        ),
        (
            "11. Results Page — Impact and Recommendations",
            "Provides potential impact and damage information associated with the detected malware type, based on predefined forensic guidance.",
            "It also lists prevention and response recommendations to assist the investigator during initial threat triage.",
            "http://localhost/MemSight/results.php?id=1",
            "Capture severity, impact text, and the Prevention/Response boxes.",
        ),
        (
            "12. Results Page — Per-Sample Details",
            "Expands analysis details for each individual sample, including class, type, confidence, and priority badges.",
            "Each sample section also shows top SHAP features and recommended response actions for that prediction.",
            "http://localhost/MemSight/results.php?id=1",
            "Scroll to a malware sample card and capture one complete sample details panel.",
        ),
        (
            "13. History Page",
            "Displays the investigator’s full analysis history with file names, processing status, sample counts, integrity status, and timestamps.",
            "From this page, the user can reopen any completed analysis to review results or continue documentation.",
            "http://localhost/MemSight/history.php",
            "Capture the history table with status and integrity badges visible.",
        ),
        (
            "14. About Page",
            "Describes MemSight’s purpose, core capabilities, and technology stack in a professional product-oriented format.",
            "It also presents model-performance metrics and clarifies that the system is intended as decision-support rather than a replacement for professional judgment.",
            "http://localhost/MemSight/about.php",
            "Capture the overview section and the Model performance panel.",
        ),
        (
            "15. PDF Forensic Report",
            "Provides a downloadable structured PDF summarizing prediction outcomes, confidence, priority, explanations, impact, and recommendations.",
            "The report supports documentation of the analysis findings for investigation records and follow-up review.",
            "Download from Results → Download PDF",
            "Open the generated PDF and capture the first page (summary and prediction table).",
        ),
    ]

    for item in interfaces:
        add_interface(doc, *item)

    end = doc.add_paragraph()
    r = end.add_run(
        "End of interface catalogue. Insert screenshots in place of each placeholder before including this section in the report."
    )
    set_run(r, size=10, color=(90, 90, 90))

    doc.save(OUT)
    print("Wrote", OUT)


if __name__ == "__main__":
    main()
