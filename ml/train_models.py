"""
MemSight — retrain binary + malware-type Random Forest models locally
for Python/NumPy compatibility, and persist deployment artifacts.

Notes on splitting:
- The notebook StratifiedGroupKFold approach treats all Benign rows as one
  group, so Benign can be entirely excluded from a fold (invalid metrics).
- Here we use stratified random splits for fair evaluation, then refit on
  the full dataset for deployment models.
"""
import json
import joblib
import pandas as pd
from pathlib import Path
from sklearn.ensemble import RandomForestClassifier
from sklearn.model_selection import train_test_split
from sklearn.preprocessing import StandardScaler, LabelEncoder
from sklearn.metrics import (
    accuracy_score, precision_score, recall_score, f1_score,
    classification_report, confusion_matrix
)

ROOT = Path(__file__).resolve().parent
PROJECT = ROOT.parent
DATA = PROJECT / "ml_assets" / "Data_Cleaned" / "cleaned_data.csv"
OUT_MODELS = ROOT / "models"
OUT_PREP = ROOT / "preprocessing"
OUT_RESULTS = ROOT / "results"

OUT_MODELS.mkdir(parents=True, exist_ok=True)
OUT_PREP.mkdir(parents=True, exist_ok=True)
OUT_RESULTS.mkdir(parents=True, exist_ok=True)


def extract_family(category: str) -> str:
    s = str(category)
    if "-" in s:
        family = s.split("-")[0].strip()
    else:
        family = s.strip()
    mapping = {
        "spyware": "Spyware",
        "ransomware": "Ransomware",
        "trojan": "Trojan",
        "benign": "Benign",
    }
    return mapping.get(family.lower(), family)


def metrics_dict(y_true, y_pred):
    return {
        "accuracy": round(float(accuracy_score(y_true, y_pred)), 4),
        "precision": round(float(precision_score(y_true, y_pred, average="weighted", zero_division=0)), 4),
        "recall": round(float(recall_score(y_true, y_pred, average="weighted", zero_division=0)), 4),
        "f1_score": round(float(f1_score(y_true, y_pred, average="weighted", zero_division=0)), 4),
    }


def main():
    print("Loading cleaned dataset...")
    df = pd.read_csv(DATA)
    df = df.drop_duplicates()

    constant_cols = [c for c in df.columns if df[c].nunique() <= 1]
    if constant_cols:
        print(f"Dropping constant columns: {constant_cols}")
        df = df.drop(columns=constant_cols)

    feature_cols = [c for c in df.columns if c not in ("Category", "Class")]
    X = df[feature_cols].copy()
    y_binary = df["Class"].astype(str)
    families = df["Category"].apply(extract_family)

    print(f"Samples: {len(df)}, Features: {len(feature_cols)}")
    print("Binary Class counts:\n", y_binary.value_counts())
    print("Family counts:\n", families.value_counts())

    le_binary = LabelEncoder()
    y_bin = le_binary.fit_transform(y_binary)

    # --- Evaluate binary with stratified split ---
    X_train, X_test, y_train, y_test = train_test_split(
        X, y_bin, test_size=0.2, random_state=42, stratify=y_bin
    )
    scaler_eval = StandardScaler()
    X_train_s = scaler_eval.fit_transform(X_train)
    X_test_s = scaler_eval.transform(X_test)

    print("\nEvaluating binary Random Forest (stratified 80/20)...")
    rf_eval = RandomForestClassifier(
        n_estimators=200, random_state=42, n_jobs=-1, class_weight="balanced"
    )
    rf_eval.fit(X_train_s, y_train)
    y_pred = rf_eval.predict(X_test_s)
    binary_metrics = metrics_dict(y_test, y_pred)
    print("Binary metrics:", binary_metrics)
    print(classification_report(y_test, y_pred, target_names=list(le_binary.classes_), zero_division=0))
    print("Confusion matrix:\n", confusion_matrix(y_test, y_pred))

    # --- Evaluate type model on malware only ---
    malware_mask = families != "Benign"
    X_mal = X[malware_mask]
    y_type_raw = families[malware_mask]
    le_type = LabelEncoder()
    y_type = le_type.fit_transform(y_type_raw)

    X_tr2, X_te2, y_tr2, y_te2 = train_test_split(
        X_mal, y_type, test_size=0.2, random_state=42, stratify=y_type
    )
    # Use same feature scaling approach as binary eval for metrics
    X_tr2_s = scaler_eval.fit_transform(X_tr2)  # type-only scaler for eval fairness
    X_te2_s = scaler_eval.transform(X_te2)

    print("\nEvaluating malware-type Random Forest (stratified 80/20)...")
    rf_type_eval = RandomForestClassifier(
        n_estimators=200, random_state=42, n_jobs=-1, class_weight="balanced"
    )
    rf_type_eval.fit(X_tr2_s, y_tr2)
    y_pred_type = rf_type_eval.predict(X_te2_s)
    type_metrics = metrics_dict(y_te2, y_pred_type)
    print("Type metrics:", type_metrics)
    print(classification_report(y_te2, y_pred_type, target_names=list(le_type.classes_), zero_division=0))
    print("Confusion matrix:\n", confusion_matrix(y_te2, y_pred_type))

    # --- Production models: fit on ALL data with a shared scaler ---
    print("\nFitting production models on full dataset...")
    scaler = StandardScaler()
    X_all_s = scaler.fit_transform(X)

    rf_binary = RandomForestClassifier(
        n_estimators=200, random_state=42, n_jobs=-1, class_weight="balanced"
    )
    rf_binary.fit(X_all_s, y_bin)

    X_mal_s = scaler.transform(X_mal)
    rf_type = RandomForestClassifier(
        n_estimators=200, random_state=42, n_jobs=-1, class_weight="balanced"
    )
    rf_type.fit(X_mal_s, y_type)

    fi = (
        pd.DataFrame({"Feature": feature_cols, "Importance": rf_binary.feature_importances_})
        .sort_values("Importance", ascending=False)
        .reset_index(drop=True)
    )
    fi.to_csv(OUT_RESULTS / "feature_importance.csv", index=False)

    joblib.dump(rf_binary, OUT_MODELS / "random_forest_binary.pkl")
    joblib.dump(rf_type, OUT_MODELS / "random_forest_type.pkl")
    joblib.dump(scaler, OUT_PREP / "scaler.pkl")
    joblib.dump(le_binary, OUT_PREP / "label_encoder_binary.pkl")
    joblib.dump(le_type, OUT_PREP / "label_encoder_type.pkl")
    joblib.dump(feature_cols, OUT_PREP / "feature_names.pkl")

    meta = {
        "binary_classes": list(le_binary.classes_),
        "type_classes": list(le_type.classes_),
        "n_features": len(feature_cols),
        "binary_metrics": binary_metrics,
        "type_metrics": type_metrics,
        "model": "RandomForestClassifier",
        "dataset": "CIC-MalMem-2022",
        "split": "stratified_80_20_for_evaluation_full_fit_for_deployment",
        "note": "Group-based fold can exclude Benign entirely; stratified split used for valid metrics.",
    }
    (OUT_RESULTS / "metrics.json").write_text(json.dumps(meta, indent=2), encoding="utf-8")
    print("\nSaved models to", OUT_MODELS)
    print("Done.")


if __name__ == "__main__":
    main()
