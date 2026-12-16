#!/usr/bin/env python
"""
MemSight inference engine
- Validates CSV features
- Binary Benign/Malware prediction + confidence
- Malware type/family prediction when malware
- Feature importance + SHAP top contributors
- Investigation priority
- Impact / recommendations
- Structured PDF report (ReportLab)
"""
from __future__ import annotations

import argparse
import hashlib
import json
import sys
import traceback
from datetime import datetime
from pathlib import Path


def _patch_hashlib_usedforsecurity() -> None:
    """
    Compatibility for older Python builds / OpenSSL wrappers that reject
    usedforsecurity=... (common with SHAP on Python < 3.9).
    Error seen: 'usedforsecurity' is an invalid keyword argument for openssl_md5()
    """
    for name in ("md5", "sha1", "sha224", "sha256", "sha384", "sha512"):
        original = getattr(hashlib, name, None)
        if original is None:
            continue
        try:
            original(b"", usedforsecurity=False)
            continue  # native support OK
        except TypeError:
            pass

        def _make_wrapper(fn):
            def _wrapper(*args, **kwargs):
                kwargs.pop("usedforsecurity", None)
                return fn(*args, **kwargs)

            return _wrapper

        setattr(hashlib, name, _make_wrapper(original))


_patch_hashlib_usedforsecurity()

import joblib
import numpy as np
import pandas as pd

ROOT = Path(__file__).resolve().parent
MODELS = ROOT / "models"
PREP = ROOT / "preprocessing"
KNOWLEDGE = ROOT / "knowledge" / "malware_profiles.json"


def load_artifacts():
    return {
        "binary": joblib.load(MODELS / "random_forest_binary.pkl"),
        "type": joblib.load(MODELS / "random_forest_type.pkl"),
        "scaler": joblib.load(PREP / "scaler.pkl"),
        "le_binary": joblib.load(PREP / "label_encoder_binary.pkl"),
        "le_type": joblib.load(PREP / "label_encoder_type.pkl"),
        "features": joblib.load(PREP / "feature_names.pkl"),
        "profiles": json.loads(KNOWLEDGE.read_text(encoding="utf-8")),
        "global_fi": (
            pd.read_csv(ROOT / "results" / "feature_importance.csv")
            if (ROOT / "results" / "feature_importance.csv").exists()
            else None
        ),
    }


def validate_dataframe(df: pd.DataFrame, feature_names: list) -> pd.DataFrame:
    # Drop label columns if present (analyst may upload labeled samples)
    drop_cols = [c for c in ("Category", "Class", "class", "category") if c in df.columns]
    work = df.drop(columns=drop_cols, errors="ignore").copy()

    missing = [f for f in feature_names if f not in work.columns]
    if missing:
        raise ValueError(
            "CSV is missing required features expected by the trained model. "
            f"Missing ({len(missing)}): {', '.join(missing[:8])}"
            + ("..." if len(missing) > 8 else "")
        )

    # Keep only model features, in training order
    work = work[feature_names]
    # Coerce numeric
    for col in work.columns:
        work[col] = pd.to_numeric(work[col], errors="coerce")
    if work.isnull().any().any():
        bad = work.columns[work.isnull().any()].tolist()
        raise ValueError(f"Non-numeric or empty values in features: {', '.join(bad[:8])}")
    if len(work) == 0:
        raise ValueError("CSV contains no data rows.")
    return work


def investigation_priority(pred_class: str, malware_type: str | None, confidence: float) -> str:
    if pred_class == "Benign":
        return "Low" if confidence >= 0.7 else "Medium"
    # Malware
    family = malware_type or "Malware"
    if family == "Ransomware":
        if confidence >= 0.75:
            return "Critical"
        return "High"
    if confidence >= 0.85:
        return "High"
    if confidence >= 0.6:
        return "Medium"
    return "Medium"


def profile_for(pred_class: str, malware_type: str | None, profiles: dict) -> dict:
    key = malware_type if (pred_class == "Malware" and malware_type in profiles) else None
    if key is None:
        key = pred_class if pred_class in profiles else ("Malware" if pred_class == "Malware" else "Benign")
    return profiles.get(key, profiles["Malware"])


def top_feature_importance(model, feature_names, k=10):
    if not hasattr(model, "feature_importances_"):
        return []
    imp = model.feature_importances_
    idx = np.argsort(imp)[::-1][:k]
    return [{"feature": feature_names[i], "importance": float(imp[i])} for i in idx]


def shap_top_features(model, row_scaled, feature_names, class_index=1, k=10):
    """Return top SHAP contributors for a single sample."""
    try:
        import shap

        explainer = shap.TreeExplainer(model)
        sv = explainer.shap_values(row_scaled)
        # Handle list / 3D / 2D shapes across SHAP versions
        if isinstance(sv, list):
            values = sv[class_index][0]
        else:
            arr = np.array(sv)
            if arr.ndim == 3:
                # (samples, features, classes) or (samples, classes, features)
                if arr.shape[-1] == len(feature_names):
                    values = arr[0, class_index, :]
                else:
                    values = arr[0, :, class_index]
            else:
                values = arr[0]
        values = np.asarray(values).reshape(-1)
        abs_vals = np.abs(values)
        idx = np.argsort(abs_vals)[::-1][:k]
        return [
            {
                "feature": feature_names[i],
                "shap_value": float(values[i]),
                "abs_shap": float(abs_vals[i]),
            }
            for i in idx
        ]
    except Exception as ex:
        return [{"feature": "_shap_error", "shap_value": 0.0, "abs_shap": 0.0, "error": str(ex)}]


def build_pdf(report_path: Path, meta: dict, predictions: list, profiles_used: dict):
    from reportlab.lib import colors
    from reportlab.lib.enums import TA_CENTER, TA_JUSTIFY
    from reportlab.lib.pagesizes import A4
    from reportlab.lib.styles import ParagraphStyle, getSampleStyleSheet
    from reportlab.lib.units import mm
    from reportlab.platypus import (
        SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, PageBreak, HRFlowable
    )

    doc = SimpleDocTemplate(
        str(report_path),
        pagesize=A4,
        leftMargin=18 * mm,
        rightMargin=18 * mm,
        topMargin=16 * mm,
        bottomMargin=16 * mm,
        title="MemSight Forensic Analysis Report",
    )
    styles = getSampleStyleSheet()
    styles.add(ParagraphStyle(name="CoverTitle", fontSize=22, leading=26, alignment=TA_CENTER, textColor=colors.HexColor("#0a1628"), spaceAfter=8, fontName="Helvetica-Bold"))
    styles.add(ParagraphStyle(name="CoverSub", fontSize=11, leading=14, alignment=TA_CENTER, textColor=colors.HexColor("#1a6b8a"), spaceAfter=6))
    styles.add(ParagraphStyle(name="Section", fontSize=13, leading=16, textColor=colors.HexColor("#0a1628"), spaceBefore=12, spaceAfter=6, fontName="Helvetica-Bold"))
    styles.add(ParagraphStyle(name="BodyJust", fontSize=9.5, leading=13, alignment=TA_JUSTIFY, spaceAfter=4))
    styles.add(ParagraphStyle(name="Small", fontSize=8.5, leading=11, textColor=colors.HexColor("#334155")))
    styles.add(ParagraphStyle(name="Disclaimer", fontSize=8, leading=10, textColor=colors.HexColor("#64748b"), alignment=TA_JUSTIFY))

    story = []
    story.append(Paragraph("MemSight", styles["CoverTitle"]))
    story.append(Paragraph("Explainable Memory Malware Detection &amp; Forensic Analysis Report", styles["CoverSub"]))
    story.append(HRFlowable(width="100%", thickness=1.5, color=colors.HexColor("#00bcd4")))
    story.append(Spacer(1, 8))

    info = [
        ["Report ID", str(meta.get("analysis_id", "-"))],
        ["Generated", meta.get("generated_at", datetime.now().isoformat(timespec="seconds"))],
        ["Investigator", meta.get("investigator", "-")],
        ["Source File", meta.get("filename", "-")],
        ["SHA-256", meta.get("sha256", "-")],
        ["Integrity", meta.get("integrity_status", "-")],
        ["Samples Analyzed", str(meta.get("total_samples", len(predictions)))],
        ["Malware / Benign", f"{meta.get('malware_count', 0)} / {meta.get('benign_count', 0)}"],
    ]
    t = Table(info, colWidths=[40 * mm, 120 * mm])
    t.setStyle(TableStyle([
        ("BACKGROUND", (0, 0), (0, -1), colors.HexColor("#e0f7fa")),
        ("FONTNAME", (0, 0), (0, -1), "Helvetica-Bold"),
        ("FONTSIZE", (0, 0), (-1, -1), 9),
        ("VALIGN", (0, 0), (-1, -1), "MIDDLE"),
        ("GRID", (0, 0), (-1, -1), 0.3, colors.HexColor("#b2ebf2")),
        ("LEFTPADDING", (0, 0), (-1, -1), 6),
        ("RIGHTPADDING", (0, 0), (-1, -1), 6),
        ("TOPPADDING", (0, 0), (-1, -1), 4),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 4),
    ]))
    story.append(t)
    story.append(Spacer(1, 10))
    story.append(Paragraph(
        "Disclaimer: MemSight provides machine-learning decision-support for initial triage. "
        "Results must not replace professional forensic judgment or organizational incident response decisions.",
        styles["Disclaimer"],
    ))

    story.append(Paragraph("1. Executive Summary", styles["Section"]))
    story.append(Paragraph(
        f"This report summarizes automated analysis of memory-forensic features using Random Forest models "
        f"trained on CIC-MalMem-2022. Of {meta.get('total_samples', 0)} sample(s), "
        f"{meta.get('malware_count', 0)} were predicted as Malware and {meta.get('benign_count', 0)} as Benign. "
        f"High/Critical priority count: {meta.get('high_priority_count', 0)}.",
        styles["BodyJust"],
    ))

    # Summary table (cap rows for readability)
    story.append(Paragraph("2. Prediction Results", styles["Section"]))
    header = ["#", "Class", "Type", "Confidence", "Priority"]
    rows = [header]
    for p in predictions[:50]:
        rows.append([
            str(p["sample_index"] + 1),
            p["predicted_class"],
            p.get("malware_type") or "-",
            f"{p['confidence']*100:.1f}%",
            p["investigation_priority"],
        ])
    if len(predictions) > 50:
        rows.append(["...", f"+{len(predictions)-50} more", "", "", ""])
    pt = Table(rows, colWidths=[15 * mm, 30 * mm, 35 * mm, 30 * mm, 30 * mm])
    pt.setStyle(TableStyle([
        ("BACKGROUND", (0, 0), (-1, 0), colors.HexColor("#0a1628")),
        ("TEXTCOLOR", (0, 0), (-1, 0), colors.white),
        ("FONTNAME", (0, 0), (-1, 0), "Helvetica-Bold"),
        ("FONTSIZE", (0, 0), (-1, -1), 8),
        ("GRID", (0, 0), (-1, -1), 0.25, colors.HexColor("#cbd5e1")),
        ("ROWBACKGROUNDS", (0, 1), (-1, -1), [colors.white, colors.HexColor("#f8fafc")]),
        ("ALIGN", (0, 0), (-1, -1), "CENTER"),
        ("TOPPADDING", (0, 0), (-1, -1), 3),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 3),
    ]))
    story.append(pt)

    # Detail first sample (or first malware)
    focus = next((p for p in predictions if p["predicted_class"] == "Malware"), predictions[0])
    story.append(Paragraph("3. Explanation Highlights (Focus Sample)", styles["Section"]))
    story.append(Paragraph(
        f"Focus sample #{focus['sample_index']+1}: <b>{focus['predicted_class']}</b>"
        + (f" / {focus.get('malware_type')}" if focus.get("malware_type") else "")
        + f" — confidence {focus['confidence']*100:.2f}%, priority {focus['investigation_priority']}.",
        styles["BodyJust"],
    ))

    fi_rows = [["Feature", "Importance"]] + [
        [x["feature"], f"{x['importance']:.4f}"] for x in focus.get("top_features", [])[:10]
    ]
    shap_rows = [["Feature", "SHAP Value"]] + [
        [x["feature"], f"{x['shap_value']:.4f}"] for x in focus.get("shap", [])[:10]
        if x.get("feature") != "_shap_error"
    ]
    story.append(Paragraph("Random Forest Feature Importance (Top)", styles["Small"]))
    ft = Table(fi_rows, colWidths=[90 * mm, 40 * mm])
    ft.setStyle(TableStyle([
        ("BACKGROUND", (0, 0), (-1, 0), colors.HexColor("#0891b2")),
        ("TEXTCOLOR", (0, 0), (-1, 0), colors.white),
        ("FONTSIZE", (0, 0), (-1, -1), 8),
        ("GRID", (0, 0), (-1, -1), 0.25, colors.HexColor("#cbd5e1")),
    ]))
    story.append(ft)
    story.append(Spacer(1, 6))
    story.append(Paragraph("SHAP Contributors (Top)", styles["Small"]))
    st = Table(shap_rows if len(shap_rows) > 1 else [["Feature", "SHAP Value"], ["N/A", "0"]], colWidths=[90 * mm, 40 * mm])
    st.setStyle(TableStyle([
        ("BACKGROUND", (0, 0), (-1, 0), colors.HexColor("#0e7490")),
        ("TEXTCOLOR", (0, 0), (-1, 0), colors.white),
        ("FONTSIZE", (0, 0), (-1, -1), 8),
        ("GRID", (0, 0), (-1, -1), 0.25, colors.HexColor("#cbd5e1")),
    ]))
    story.append(st)

    story.append(Paragraph("4. Potential Impact &amp; Recommendations", styles["Section"]))
    # Unique malware types in results
    types_seen = sorted({(p.get("malware_type") or p["predicted_class"]) for p in predictions})
    for tname in types_seen:
        prof = profiles_used.get(tname) or profile_for(
            "Malware" if tname not in ("Benign",) else "Benign",
            tname if tname not in ("Benign",) else None,
            json.loads(KNOWLEDGE.read_text(encoding="utf-8")),
        )
        # Use passed profiles map if available
        if tname in profiles_used:
            prof = profiles_used[tname]
        story.append(Paragraph(f"<b>{tname}</b> — Severity: {prof.get('severity', 'N/A')}", styles["BodyJust"]))
        story.append(Paragraph(f"<b>Impact:</b> {prof.get('impact', '')}", styles["Small"]))
        story.append(Paragraph(f"<b>Potential damage:</b> {prof.get('damage', '')}", styles["Small"]))
        prev = "".join(f"<li>{e}</li>" for e in prof.get("prevention", [])[:5])
        resp = "".join(f"<li>{e}</li>" for e in prof.get("response", [])[:5])
        story.append(Paragraph(f"<b>Prevention:</b><ul>{prev}</ul>", styles["Small"]))
        story.append(Paragraph(f"<b>Response:</b><ul>{resp}</ul>", styles["Small"]))

    story.append(Paragraph("5. Model Notes", styles["Section"]))
    story.append(Paragraph(
        "Binary detection and malware-type identification use Random Forest classifiers trained on "
        "CIC-MalMem-2022 memory-forensic features with StandardScaler preprocessing. "
        "Explainability uses model feature importance and SHAP (TreeExplainer). "
        "Investigation priority is assigned from predicted class, malware family severity, and confidence.",
        styles["BodyJust"],
    ))
    story.append(Spacer(1, 12))
    story.append(HRFlowable(width="100%", thickness=0.8, color=colors.HexColor("#94a3b8")))
    story.append(Paragraph(
        "MemSight — Explainable Memory Malware Detection · Decision-support only",
        styles["CoverSub"],
    ))

    doc.build(story)


def analyze(csv_path: Path, report_path: Path | None, meta: dict, max_shap_samples: int = 20) -> dict:
    arts = load_artifacts()
    df_raw = pd.read_csv(csv_path)
    X = validate_dataframe(df_raw, arts["features"])
    Xs = arts["scaler"].transform(X)

    binary_model = arts["binary"]
    type_model = arts["type"]
    le_bin = arts["le_binary"]
    le_type = arts["le_type"]
    features = arts["features"]
    profiles = arts["profiles"]

    proba = binary_model.predict_proba(Xs)
    preds = binary_model.predict(Xs)
    # class index for Malware
    classes = list(le_bin.classes_)
    malware_idx = classes.index("Malware") if "Malware" in classes else 1

    global_fi = top_feature_importance(binary_model, features, k=15)
    results = []
    profiles_used = {}

    for i in range(len(X)):
        pred_label = le_bin.inverse_transform([preds[i]])[0]
        conf = float(proba[i][preds[i]])
        malware_type = None
        type_conf = None

        if pred_label == "Malware":
            type_proba = type_model.predict_proba(Xs[i:i + 1])[0]
            type_pred = int(np.argmax(type_proba))
            malware_type = le_type.inverse_transform([type_pred])[0]
            type_conf = float(type_proba[type_pred])

        priority = investigation_priority(pred_label, malware_type, conf)
        prof = profile_for(pred_label, malware_type, profiles)
        key = malware_type or pred_label
        profiles_used[key] = prof

        # Per-sample FI uses global model importances (RF)
        sample_fi = global_fi[:10]

        # SHAP for first N samples (performance)
        if i < max_shap_samples:
            shap_vals = shap_top_features(binary_model, Xs[i:i + 1], features, class_index=malware_idx, k=10)
        else:
            shap_vals = sample_fi and [
                {"feature": f["feature"], "shap_value": f["importance"], "abs_shap": f["importance"], "approx": True}
                for f in sample_fi
            ]

        results.append({
            "sample_index": i,
            "predicted_class": pred_label,
            "malware_type": malware_type,
            "type_confidence": type_conf,
            "confidence": round(conf, 4),
            "investigation_priority": priority,
            "top_features": sample_fi,
            "shap": shap_vals,
            "impact_summary": prof.get("impact"),
            "severity": prof.get("severity"),
            "damage": prof.get("damage"),
            "prevention": prof.get("prevention", []),
            "response": prof.get("response", []),
        })

    malware_count = sum(1 for r in results if r["predicted_class"] == "Malware")
    benign_count = len(results) - malware_count
    high_priority_count = sum(1 for r in results if r["investigation_priority"] in ("High", "Critical"))

    out_meta = {
        **meta,
        "total_samples": len(results),
        "malware_count": malware_count,
        "benign_count": benign_count,
        "high_priority_count": high_priority_count,
        "generated_at": datetime.now().isoformat(timespec="seconds"),
        "global_feature_importance": global_fi,
    }

    if report_path:
        report_path.parent.mkdir(parents=True, exist_ok=True)
        build_pdf(report_path, out_meta, results, profiles_used)
        out_meta["report_path"] = str(report_path)

    return {"ok": True, "meta": out_meta, "predictions": results}


def main():
    parser = argparse.ArgumentParser(description="MemSight ML inference")
    parser.add_argument("--csv", required=True, help="Path to input CSV")
    parser.add_argument("--report", default="", help="Path to output PDF")
    parser.add_argument("--meta", default="{}", help="JSON metadata string")
    parser.add_argument("--out", default="", help="Write JSON result to this path (recommended)")
    args = parser.parse_args()

    try:
        meta = json.loads(args.meta) if args.meta else {}
        report_path = Path(args.report) if args.report else None
        result = analyze(Path(args.csv), report_path, meta)
        payload = json.dumps(result, ensure_ascii=False)
        if args.out:
            Path(args.out).write_text(payload, encoding="utf-8")
        else:
            # stdout may break on Windows code pages; still emit
            sys.stdout.reconfigure(encoding="utf-8") if hasattr(sys.stdout, "reconfigure") else None
            print(payload)
        sys.exit(0)
    except Exception as e:
        err = {"ok": False, "error": str(e), "trace": traceback.format_exc()}
        payload = json.dumps(err, ensure_ascii=False)
        if args.out:
            Path(args.out).write_text(payload, encoding="utf-8")
        else:
            print(payload)
        sys.exit(1)


if __name__ == "__main__":
    main()
