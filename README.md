# MemSight

**Web-Based Explainable Memory Malware Detection and Forensic Analysis System Using Machine Learning**

Professional web platform for explainable memory malware detection and forensic triage.

## Features

- Investigator authentication (register / login)
- CSV upload of CIC-MalMem-2022 style memory features
- Benign vs Malware prediction with confidence
- Malware family type: Spyware / Ransomware / Trojan
- Feature importance + SHAP explanations
- Investigation priority (Low / Medium / High / Critical)
- Potential impact + prevention/response recommendations
- SHA-256 integrity tracking for re-uploaded filenames
- Automated PDF forensic reports (ReportLab)
- Analysis history & audit logging

## Stack

- HTML, CSS, JS, Bootstrap 5
- PHP 8 + MySQL (XAMPP)
- Python 3 + scikit-learn, pandas, numpy, SHAP, ReportLab

## Local setup (XAMPP)

1. Ensure **Apache** and **MySQL** are running in XAMPP.
2. Project path: `C:\xampp\htdocs\MemSight`
3. Open **http://localhost/MemSight/setup.php** once to import the database  
   (or import `sql/schema.sql` via phpMyAdmin).
4. Confirm Python packages:

```bash
pip install scikit-learn pandas numpy joblib shap reportlab
```

5. Models are already trained under `ml/models/`. To retrain:

```bash
python ml/train_models.py
```

6. Open **http://localhost/MemSight/**

### Demo account

- Username: `investigator`
- Password: `MemSight@2026`

### Sample CSV

- `samples/sample_mixed.csv` (5 rows: 2 benign + Spyware + Ransomware + Trojan)

## Main URLs

| Page | URL |
|------|-----|
| Home | `/MemSight/` |
| Sign in | `/MemSight/login.php` |
| Dashboard | `/MemSight/dashboard.php` |
| Analyze | `/MemSight/analyze.php` |
| History | `/MemSight/history.php` |
| About | `/MemSight/about.php` |

## Notes

- Predictions are **decision-support** only and do not replace professional forensic judgment.
- Delete `setup.php` after installation for better security.
- If PHP cannot find `python`, set `PYTHON_BIN` in `config/config.php` to the full path of your Python executable.
