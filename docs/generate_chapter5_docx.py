"""Generate Chapter 5 evidence Word document for MemSight report."""
from docx import Document
from docx.shared import Pt, Inches, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml.ns import qn
from pathlib import Path

OUT = Path(__file__).resolve().parents[1] / "Chapter5_Implementation_Evidence.docx"


def set_run(run, bold=False, size=11, color=None):
    run.bold = bold
    run.font.size = Pt(size)
    run.font.name = "Calibri"
    r = run._element
    r.rPr.rFonts.set(qn("w:eastAsia"), "Calibri")
    if color:
        run.font.color.rgb = RGBColor(*color)


def add_heading(doc, text, level=1):
    h = doc.add_heading(text, level=level)
    return h


def add_para(doc, text, bold=False):
    p = doc.add_paragraph()
    run = p.add_run(text)
    set_run(run, bold=bold, size=11)
    p.paragraph_format.space_after = Pt(8)
    return p


def add_bullet(doc, text):
    p = doc.add_paragraph(text, style="List Bullet")
    for run in p.runs:
        set_run(run, size=11)
    return p


def add_placeholder(doc, figure_id, caption, how_to_capture):
    p = doc.add_paragraph()
    run = p.add_run(f"Figure {figure_id}. {caption}")
    set_run(run, bold=True, size=11)
    box = doc.add_paragraph()
    r = box.add_run("[ (add image here) ]")
    set_run(r, bold=True, size=12, color=(0, 102, 153))
    box.alignment = WD_ALIGN_PARAGRAPH.CENTER
    note = doc.add_paragraph()
    nr = note.add_run(f"How to capture: {how_to_capture}")
    set_run(nr, size=10, color=(80, 80, 80))
    note.paragraph_format.space_after = Pt(12)


def add_table(doc, headers, rows):
    table = doc.add_table(rows=1 + len(rows), cols=len(headers))
    table.style = "Table Grid"
    for i, h in enumerate(headers):
        cell = table.rows[0].cells[i]
        cell.text = h
        for p in cell.paragraphs:
            for run in p.runs:
                set_run(run, bold=True, size=10)
    for r_i, row in enumerate(rows):
        for c_i, val in enumerate(row):
            cell = table.rows[r_i + 1].cells[c_i]
            cell.text = str(val)
            for p in cell.paragraphs:
                for run in p.runs:
                    set_run(run, size=10)
    doc.add_paragraph()


def main():
    doc = Document()

    title = doc.add_paragraph()
    title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = title.add_run("Chapter 5 — System Implementation Evidence")
    set_run(r, bold=True, size=18)

    sub = doc.add_paragraph()
    sub.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = sub.add_run("MemSight: Web-Based Explainable Memory Malware Detection and Forensic Analysis System")
    set_run(r, size=12, color=(0, 102, 153))

    meta = doc.add_paragraph()
    meta.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = meta.add_run(
        "Practical evidence extracted from the implemented XAMPP web system "
        "(PHP/MySQL/Python). Screenshot placeholders are marked as “(add image here)”."
    )
    set_run(r, size=10, color=(90, 90, 90))

    # ------------------------------------------------------------------
    add_heading(doc, "5.1 Application Screenshots", level=1)
    add_para(
        doc,
        "This section lists the primary user-facing screens of MemSight. "
        "Each figure caption describes what the screenshot must show, followed by a placeholder and capture guidance."
    )

    add_placeholder(
        doc, "5.1",
        "MemSight Home / Main Interface",
        "Open http://localhost/MemSight/ while logged out or logged in. Capture the full hero section with logo, headline, CTA buttons, and feature cards."
    )
    add_placeholder(
        doc, "5.2",
        "Investigator Login Page",
        "Open http://localhost/MemSight/login.php and capture the sign-in form."
    )
    add_placeholder(
        doc, "5.3",
        "Dashboard Overview",
        "Sign in (investigator / MemSight@2026), open Dashboard, capture stats cards and Recent Analyses table."
    )
    add_placeholder(
        doc, "5.4",
        "CSV Upload / Analyze Page",
        "Open Analyze page. Capture the upload drop zone, sample CSV button, and “What you get” checklist."
    )
    add_placeholder(
        doc, "5.5",
        "Detection Results Summary (Class / Counts)",
        "Upload samples/sample_mixed.csv, wait for results. Capture the top result cards: Samples, Malware, Benign, High/Critical."
    )
    add_placeholder(
        doc, "5.6",
        "Prediction Table with Confidence Scores",
        "On the same Results page, capture the Prediction Table showing Class, Type/Family, Confidence (% progress bar), and Priority."
    )
    add_placeholder(
        doc, "5.7",
        "Feature Importance Chart",
        "On Results page, capture the “Feature Importance (Top)” bar chart panel."
    )
    add_placeholder(
        doc, "5.8",
        "SHAP Contributors Chart",
        "On Results page, capture the “SHAP Contributors (Focus Sample)” bar chart panel."
    )
    add_placeholder(
        doc, "5.9",
        "Impact and Recommendations Panel",
        "Capture Severity, impact text, Prevention and Response recommendation lists."
    )
    add_placeholder(
        doc, "5.10",
        "Generated PDF Forensic Report",
        "Click Download PDF on Results, open the PDF, and capture the first page (summary + prediction table)."
    )

    add_para(doc, "Example real output from a completed analysis (Analysis #1, sample_mixed.csv):", bold=True)
    add_table(
        doc,
        ["Sample #", "Predicted Class", "Malware Type", "Confidence", "Investigation Priority"],
        [
            ["1", "Benign", "—", "62.50%", "Medium"],
            ["2", "Benign", "—", "100.00%", "Low"],
            ["3", "Malware", "Spyware", "100.00%", "High"],
            ["4", "Malware", "Ransomware", "100.00%", "Critical"],
            ["5", "Malware", "Trojan", "100.00%", "High"],
        ],
    )

    # ------------------------------------------------------------------
    add_heading(doc, "5.2 System Workflow (CSV Upload → Results)", level=1)
    add_para(
        doc,
        "The following describes the practical end-to-end workflow implemented in MemSight "
        "(files: analyze.php, includes/analysis_service.php, ml/predict.py)."
    )
    add_para(doc, "Step-by-step sequence:", bold=True)
    steps = [
        "Investigator authenticates (login.php). Unauthenticated users are redirected away from Analyze/Dashboard/Results/History.",
        "Investigator opens Analyze and uploads a CSV file (drag-and-drop or file picker).",
        "PHP validates the upload: upload error check, size ≤ 20 MB, extension must be .csv, MIME type check.",
        "The file is stored under MemSight/uploads/ with a unique stored name (upload_YYYYMMDD_HHMMSS_<random>.csv).",
        "PHP computes SHA-256 of the uploaded file content.",
        "Integrity resolution: if the original filename was never seen, status=new and first hash is stored in file_integrity; if seen with same hash → matched; if seen with different hash → modified.",
        "Database records are created in uploads and analyses (status=processing), and an audit log entry is written.",
        "PHP launches the Python engine (ml/predict.py) with the CSV path, PDF output path, and metadata (analysis id, investigator, filename, hash, integrity status).",
        "Python validates required CIC-MalMem-2022 features (52 numeric features), drops optional Category/Class columns if present, and rejects missing/non-numeric features.",
        "Python applies StandardScaler preprocessing using the saved scaler.pkl.",
        "Binary Random Forest predicts Benign/Malware and confidence (predict_proba).",
        "If Malware: type Random Forest predicts Spyware / Ransomware / Trojan with type confidence.",
        "Investigation priority is assigned from class, malware family severity, and confidence.",
        "Explainability: global Random Forest feature importance + SHAP TreeExplainer top contributors for samples.",
        "Knowledge base (malware_profiles.json) supplies impact, damage, prevention, and response text.",
        "ReportLab generates a structured PDF under MemSight/reports/.",
        "PHP persists each sample prediction into predictions, updates analyses counters, stores reports row, sets status=completed.",
        "Browser redirects to results.php?id=<analysis_id> where charts, tables, integrity status, recommendations, and PDF download are displayed.",
    ]
    for i, s in enumerate(steps, 1):
        add_bullet(doc, f"{i}. {s}")

    add_placeholder(
        doc, "5.11",
        "Workflow Evidence — Analyze page during/after upload",
        "Capture Analyze page before upload and Results page immediately after completion (URL shows results.php?id=...)."
    )

    # ------------------------------------------------------------------
    add_heading(doc, "5.3 Model Results and Model Selection", level=1)
    add_para(
        doc,
        "During the machine-learning development phase (EMMD_Project.ipynb / Colab artifacts), "
        "multiple supervised algorithms were trained and compared for binary Benign/Malware detection "
        "on CIC-MalMem-2022 memory-forensic features."
    )
    add_para(doc, "Algorithms tested and comparison metrics (from ml_assets/Results/model_comparison_results.csv):", bold=True)
    add_table(
        doc,
        ["Algorithm", "Accuracy", "Precision", "Recall", "F1-Score"],
        [
            ["Logistic Regression (LR)", "0.9963", "1.0000", "0.9963", "0.9982"],
            ["Decision Tree (DT)", "0.9975", "1.0000", "0.9975", "0.9988"],
            ["Random Forest (RF)", "0.9993", "1.0000", "0.9993", "0.9996"],
            ["K-Nearest Neighbors (KNN)", "0.9975", "1.0000", "0.9975", "0.9988"],
            ["Support Vector Machine (SVM)", "0.9977", "1.0000", "0.9977", "0.9989"],
            ["Naive Bayes (NB)", "0.9868", "1.0000", "0.9868", "0.9934"],
            ["Gradient Boosting (GB)", "0.9970", "1.0000", "0.9970", "0.9985"],
            ["XGBoost", "0.9988", "1.0000", "0.9988", "0.9994"],
        ],
    )
    add_para(doc, "Final chosen model: Random Forest (RF).", bold=True)
    add_para(
        doc,
        "Rationale: Random Forest achieved the highest F1-score (0.9996) and accuracy (0.9993) among compared algorithms "
        "in the project comparison table. It also supports native feature importance and integrates well with SHAP TreeExplainer, "
        "which is required for explainability objectives. For deployment, MemSight uses Random Forest artifacts under ml/models/ "
        "(random_forest_binary.pkl for Benign/Malware and random_forest_type.pkl for Spyware/Ransomware/Trojan)."
    )
    add_para(
        doc,
        "Additional deployment evaluation (stratified 80/20, recorded in ml/results/metrics.json) for the retrained local models:"
    )
    add_bullet(doc, "Binary RF — Accuracy 1.0000, Precision 1.0000, Recall 1.0000, F1 1.0000")
    add_bullet(doc, "Malware-type RF — Accuracy 0.7472, Precision 0.7475, Recall 0.7472, F1 0.7472")
    add_para(
        doc,
        "Note: Near-perfect binary scores are commonly reported on CIC-MalMem-2022 due to strong feature separability. "
        "MemSight presents predictions as decision-support outputs, not final forensic conclusions."
    )
    add_placeholder(
        doc, "5.12",
        "Model Comparison Table / Confusion Matrix (from ML results)",
        "Use existing plots in ml_assets/Results/Plots/confusion_matrix.png and feature_importance.png, or re-open the notebook outputs and capture the comparison table."
    )
    add_placeholder(
        doc, "5.13",
        "About page Model Performance Snapshot (web UI)",
        "Open http://localhost/MemSight/about.php and capture the Model performance section."
    )

    # ------------------------------------------------------------------
    add_heading(doc, "5.4 File Inspection and Integrity (SHA-256)", level=1)
    add_para(doc, "Implemented checks (actual code paths):", bold=True)
    add_bullet(doc, "File type validation: extension whitelist (.csv only) in includes/analysis_service.php::validate_uploaded_csv().")
    add_bullet(doc, "MIME validation via PHP finfo (text/csv, text/plain, related CSV MIME types; octet-stream allowed as Windows fallback).")
    add_bullet(doc, "Size validation: empty file rejected; maximum 20 MB.")
    add_bullet(doc, "Content/schema validation in Python: required 52 feature columns must exist; non-numeric/empty feature values rejected.")
    add_bullet(doc, "SHA-256 hash calculated in PHP using hash_file('sha256', $path) and stored in uploads.sha256_hash.")
    add_bullet(
        doc,
        "Hash comparison against first-seen value for the same original filename via file_integrity table "
        "(status: new / matched / modified). Displayed on Results page."
    )

    add_para(doc, "Concrete database evidence from the running local system:", bold=True)
    add_bullet(doc, "sample_mixed.csv first SHA-256: e0ecd0ae0aa2e9353212599bf4d4c5e3f7c34b44ba54a817dacde5865785c106")
    add_bullet(doc, "First upload of sample_mixed.csv → integrity_status = new")
    add_bullet(doc, "Later re-uploads of the same unchanged file → integrity_status = matched")
    add_bullet(doc, "sample_mixed_labeled.csv recorded as a separate first-seen filename → integrity_status = new")

    add_placeholder(
        doc, "5.14",
        "Results page showing Integrity Status = new/matched and full SHA-256 hash",
        "Open any completed Results page and capture the File Integrity (SHA-256) panel."
    )
    add_placeholder(
        doc, "5.15",
        "Integrity Status = modified (optional demo)",
        "Upload a CSV named exactly like a previous file but with one cell changed. Capture the modified warning panel on Results."
    )

    # ------------------------------------------------------------------
    add_heading(doc, "5.5 Storage Architecture", level=1)
    add_para(doc, "MemSight uses a hybrid storage design: filesystem for artifacts + MySQL for structured records.", bold=True)

    add_para(doc, "A) Filesystem storage (under C:\\xampp\\htdocs\\MemSight\\):", bold=True)
    add_table(
        doc,
        ["Asset", "Location", "Notes"],
        [
            ["Uploaded CSV files", "uploads/", "Unique stored names; .htaccess blocks PHP execution"],
            ["Generated PDF reports", "reports/", "report_<analysisId>_<timestamp>.pdf"],
            ["Trained models", "ml/models/", "random_forest_binary.pkl, random_forest_type.pkl"],
            ["Preprocessing artifacts", "ml/preprocessing/", "scaler.pkl, label encoders, feature_names.pkl"],
            ["Malware knowledge base", "ml/knowledge/malware_profiles.json", "Impact/recommendations text"],
            ["Sample demo CSV", "samples/", "sample_mixed.csv for testing"],
            ["Original Colab assets", "ml_assets/", "Dataset, notebook exports, comparison CSV, plots"],
        ],
    )

    add_para(doc, "B) MySQL database: memsight (imported from sql/schema.sql)", bold=True)
    add_table(
        doc,
        ["Table", "Stores"],
        [
            ["investigators", "User accounts (name, email, username, password_hash, org, role)"],
            ["uploads", "File metadata, path, sha256_hash, integrity_status, previous_hash, size"],
            ["file_integrity", "First-seen SHA-256 per original filename"],
            ["analyses", "Analysis session status, sample counts, timestamps, errors"],
            ["predictions", "Per-sample class, type, confidence, priority, FI/SHAP JSON, recommendations"],
            ["reports", "PDF relative path linked to analysis"],
            ["analysis_logs", "Audit trail: login, upload, analysis_completed, download_report, etc."],
        ],
    )
    add_para(
        doc,
        "Observed local DB counts during evidence collection: investigators=3, analyses=5, predictions=25. "
        "Hash data is stored in MySQL (uploads + file_integrity), while raw CSV/PDF/model binaries remain on disk."
    )
    add_placeholder(
        doc, "5.16",
        "Storage Evidence — phpMyAdmin tables and/or uploads+reports folders",
        "Capture phpMyAdmin showing memsight tables, plus File Explorer windows for uploads/ and reports/ and ml/models/."
    )

    # ------------------------------------------------------------------
    add_heading(doc, "5.6 Security and Access Control", level=1)
    add_para(doc, "Implemented:", bold=True)
    add_bullet(doc, "User registration and login (investigators table).")
    add_bullet(doc, "Password hashing with PHP password_hash / password_verify (PASSWORD_DEFAULT / bcrypt).")
    add_bullet(doc, "Session-based authentication; require_login() protects Dashboard, Analyze, History, Results, PDF download.")
    add_bullet(doc, "CSRF tokens on login, register, and analyze forms.")
    add_bullet(doc, "Per-user ownership checks: results/reports are accessible only to the owning investigator_id.")
    add_bullet(doc, "Activity/audit logging in analysis_logs (login, logout, register, upload, analysis_completed, analysis_failed, download_report, login_failed).")
    add_bullet(doc, "Upload validation and schema validation before model inference.")
    add_bullet(doc, "SHA-256 integrity tracking for filename re-uploads.")
    add_bullet(doc, "Directory hardening via .htaccess for uploads/, reports/, ml/, config/.")
    add_bullet(doc, "UI disclaimer that outputs are decision-support, not final forensic conclusions.")

    add_para(doc, "Not implemented / limited:", bold=True)
    add_bullet(doc, "No multi-role RBAC beyond a role field defaulting to investigator (no admin console / privilege matrix UI).")
    add_bullet(doc, "No HTTPS/TLS termination configured in the local XAMPP lab setup (HTTP localhost).")
    add_bullet(doc, "No encrypted-at-rest database/file encryption layer beyond OS disk defaults.")
    add_bullet(doc, "No email verification, password reset flow, MFA, or account lockout policy.")
    add_bullet(doc, "No CAPTCHA / advanced bot protection.")
    add_bullet(doc, "Model files are protected from direct web access, but local filesystem access still depends on host OS permissions.")

    add_placeholder(
        doc, "5.17",
        "Access Control Evidence — redirect to login when opening Dashboard while logged out",
        "Sign out, then open http://localhost/MemSight/dashboard.php and capture the redirect/login warning."
    )
    add_placeholder(
        doc, "5.18",
        "Activity Log Evidence (phpMyAdmin analysis_logs)",
        "Capture recent rows showing login/upload/analysis_completed/download_report actions."
    )

    # ------------------------------------------------------------------
    add_heading(doc, "5.7 System Messages (Error / Alert Scenarios)", level=1)
    add_para(
        doc,
        "The following alerts are implemented in the live application. Capture each by reproducing the scenario."
    )

    add_para(doc, "Scenario A — Invalid file type (non-CSV)", bold=True)
    add_bullet(doc, "Action: Upload a .txt/.pdf/.png file on Analyze.")
    add_bullet(doc, "Expected alert: “Only CSV files are accepted.”")
    add_placeholder(doc, "5.19", "Error alert for non-CSV upload", "Reproduce Scenario A and capture the red alert on Analyze.")

    add_para(doc, "Scenario B — Empty / oversized file", bold=True)
    add_bullet(doc, "Action: Upload empty CSV or a file > 20 MB.")
    add_bullet(doc, "Expected alert: “File is empty or exceeds the 20 MB limit.”")
    add_placeholder(doc, "5.20", "Error alert for empty/oversized file", "Reproduce Scenario B and capture the alert.")

    add_para(doc, "Scenario C — CSV missing required features", bold=True)
    add_bullet(doc, "Action: Upload a CSV with wrong/missing columns (e.g., only 2 columns).")
    add_bullet(doc, "Expected alert from Python via PHP: message containing “CSV is missing required features expected by the trained model...”")
    add_placeholder(doc, "5.21", "Error alert for missing required features", "Create a bad CSV, upload it, capture the Analysis failed alert text.")

    add_para(doc, "Scenario D — Non-numeric feature values", bold=True)
    add_bullet(doc, "Action: Use correct headers but put text in a numeric feature cell.")
    add_bullet(doc, "Expected alert: “Non-numeric or empty values in features: ...”")
    add_placeholder(doc, "5.22", "Error alert for non-numeric values", "Reproduce Scenario D and capture the alert.")

    add_para(doc, "Scenario E — Auth / CSRF errors", bold=True)
    add_bullet(doc, "Invalid credentials → “Invalid credentials or inactive account.”")
    add_bullet(doc, "Invalid CSRF token → “Invalid security token. Please try again.”")
    add_placeholder(doc, "5.23", "Login failure alert", "Enter wrong password on login.php and capture the danger alert.")

    add_para(doc, "Scenario F — Integrity warning (modified file)", bold=True)
    add_bullet(doc, "Expected Results panel warning when integrity_status=modified.")
    add_placeholder(doc, "5.24", "Integrity modified warning on Results", "Reproduce modified re-upload and capture the warning box.")

    # ------------------------------------------------------------------
    add_heading(doc, "5.8 Implementation Status", level=1)
    add_para(doc, "Status of requirements relative to the current MemSight web implementation:", bold=True)
    add_table(
        doc,
        ["ID / Feature", "Status", "Evidence / Notes"],
        [
            ["FR-01 Investigator authentication", "Completed", "login.php / register.php / session auth"],
            ["FR-02 Accept CSV memory features", "Completed", "analyze.php upload"],
            ["FR-03 Preprocess per trained model", "Completed", "scaler.pkl in predict.py"],
            ["FR-04 Benign/Malware classification", "Completed", "random_forest_binary.pkl"],
            ["FR-05 Malware type identification", "Completed", "Spyware/Ransomware/Trojan model"],
            ["FR-06 Prediction confidence", "Completed", "Shown in Results table + DB"],
            ["FR-07 Feature importance", "Completed", "Chart + stored JSON"],
            ["FR-08 SHAP explanations", "Completed", "SHAP chart + stored JSON"],
            ["FR-09 One/multiple samples in CSV", "Completed", "Batch rows supported"],
            ["FR-10 Display analysis results (web UI)", "Completed", "results.php (HTML/PHP, not Streamlit)"],
            ["FR-11 Investigation priority", "Completed", "Low/Medium/High/Critical"],
            ["FR-12 Impact + prevention/response", "Completed", "malware_profiles.json + UI/PDF"],
            ["FR-13 Structured PDF report", "Completed", "ReportLab + download_report.php"],
            ["SR-01 Validate uploaded CSV", "Completed", "extension/MIME/size checks"],
            ["SR-02 Verify required features", "Completed", "Python schema validation"],
            ["SR-03 Train/test separation", "Completed (ML phase)", "Documented in notebook/metrics"],
            ["SR-04 Consistent preprocessing/model", "Completed", "Saved artifacts reused at inference"],
            ["SR-05 Decision-support disclaimer", "Completed", "UI + PDF disclaimer"],
            ["SR-06 SHA-256 store/compare", "Completed", "uploads + file_integrity"],
            ["SR-07 Reject invalid/unsupported files", "Completed", "Analyze error alerts"],
            ["SR-08 Restrict analysis to authenticated users", "Completed", "require_login()"],
            ["SR-09 Invalid input handling / no crash", "Completed", "Validated errors returned to UI"],
            ["SR-10 Analysis logging (timestamp/status/investigator)", "Completed", "analysis_logs + analyses tables"],
            ["SR-11 Restrict model/preprocessing web access", "Completed (basic)", ".htaccess deny on ml/; no advanced ACLs"],
            ["NFR-01 Reliable analysis in dataset scope", "Completed", "CIC-MalMem-2022 feature scope"],
            ["NFR-02 Understandable explanations", "Completed", "FI + SHAP panels"],
            ["NFR-03 Reasonable interactive processing time", "Completed (local)", "Typical small CSV finishes in seconds"],
            ["HTTPS / MFA / password reset / admin RBAC UI", "Not implemented", "Out of current local lab scope"],
            ["Live memory dump acquisition / dynamic malware execution", "Not implemented", "Out of project scope by design"],
            ["Automated host isolation / IR actions", "Not implemented", "Decision-support only"],
        ],
    )

    add_heading(doc, "5.9 How to Obtain the Screenshots (Quick Checklist)", level=1)
    add_bullet(doc, "Start Apache + MySQL in XAMPP.")
    add_bullet(doc, "Open http://localhost/MemSight/")
    add_bullet(doc, "Login: investigator / MemSight@2026")
    add_bullet(doc, "Use samples/sample_mixed.csv for a successful detection demo.")
    add_bullet(doc, "For missing-features error: create a CSV with headers a,b,c and two rows of numbers, then upload.")
    add_bullet(doc, "For modified integrity: upload sample_mixed.csv, then upload a slightly edited file with the same filename.")
    add_bullet(doc, "Capture with Windows Snipping Tool / Win+Shift+S; paste into this document replacing each “(add image here)” placeholder.")
    add_bullet(doc, "Optional existing static plots already available: ml_assets/Results/Plots/ and ml_assets/Results/SHAP_Outputs/.")

    add_heading(doc, "5.10 Source Evidence References", level=1)
    add_bullet(doc, "Web pages: index.php, login.php, register.php, dashboard.php, analyze.php, results.php, history.php, about.php, download_report.php")
    add_bullet(doc, "Backend: includes/analysis_service.php, includes/auth.php, config/config.php, sql/schema.sql")
    add_bullet(doc, "ML engine: ml/predict.py, ml/train_models.py, ml/models/*, ml/preprocessing/*, ml/results/metrics.json")
    add_bullet(doc, "Comparison metrics artifact: ml_assets/Results/model_comparison_results.csv")

    footer = doc.add_paragraph()
    r = footer.add_run(
        "End of Chapter 5 implementation evidence draft. Replace all “(add image here)” markers with captured screenshots before final submission."
    )
    set_run(r, size=10, color=(90, 90, 90))

    doc.save(OUT)
    print("Wrote", OUT)


if __name__ == "__main__":
    main()
