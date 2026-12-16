"""Patch EMMD_Project.ipynb: typos, eval-split note, malware-type model, safer plots/XGBoost."""
import json
from pathlib import Path

nb_path = Path(__file__).resolve().parents[1] / "EMMD_Project.ipynb"
nb = json.loads(nb_path.read_text(encoding="utf-8"))


def set_source(cell, text: str):
    cell["source"] = [text] if not text.endswith("\n") else [text]
    # Jupyter prefers list of lines
    lines = text.splitlines(keepends=True)
    if lines and not text.endswith("\n"):
        # keep as-is single string chunks
        cell["source"] = lines if lines else [text]
    else:
        cell["source"] = lines


# Fix markdown typos
for cell in nb["cells"]:
    if cell.get("cell_type") != "markdown":
        continue
    src = "".join(cell.get("source", []))
    fixed = (
        src.replace("Taask 15", "Task 15")
        .replace("Data Sepration", "Data Separation")
        .replace("SHAP Insallation", "SHAP Installation")
    )
    if fixed != src:
        set_source(cell, fixed)

# Fix confusion-matrix cell to create output directory
for cell in nb["cells"]:
    src = "".join(cell.get("source", []))
    if "confusion_matrix.png" in src and "os.makedirs" not in src:
        set_source(
            cell,
            """from sklearn.metrics import confusion_matrix, ConfusionMatrixDisplay
import matplotlib.pyplot as plt
import os

rf_model = models["Random Forest (RF)"]
y_pred_rf = rf_model.predict(X_test_scaled)

cm = confusion_matrix(y_test, y_pred_rf)

plt.figure(figsize=(6, 5))
disp = ConfusionMatrixDisplay(confusion_matrix=cm, display_labels=le.classes_)
disp.plot(cmap=plt.cm.Blues)
plt.title("Random Forest - Confusion Matrix")

cm_dir = "/content/drive/MyDrive/EMMD-FAS_Project/Results/Plots"
os.makedirs(cm_dir, exist_ok=True)
cm_path = os.path.join(cm_dir, "confusion_matrix.png")
plt.savefig(cm_path, bbox_inches="tight", dpi=300)
plt.show()
""",
        )

# Make XGBoost optional
for cell in nb["cells"]:
    src = "".join(cell.get("source", []))
    if "from xgboost import XGBClassifier" in src and "_HAS_XGB" not in src:
        set_source(
            cell,
            """from sklearn.ensemble import RandomForestClassifier, GradientBoostingClassifier
from sklearn.tree import DecisionTreeClassifier
from sklearn.svm import SVC
from sklearn.linear_model import LogisticRegression
from sklearn.neighbors import KNeighborsClassifier
from sklearn.naive_bayes import GaussianNB
from sklearn.metrics import accuracy_score, precision_score, recall_score, f1_score
import pandas as pd

try:
    from xgboost import XGBClassifier
    _HAS_XGB = True
except Exception:
    XGBClassifier = None
    _HAS_XGB = False

models = {
    "Logistic Regression (LR)": LogisticRegression(max_iter=1000, random_state=42),
    "Decision Tree (DT)": DecisionTreeClassifier(random_state=42),
    "Random Forest (RF)": RandomForestClassifier(random_state=42),
    "K-Nearest Neighbors (KNN)": KNeighborsClassifier(),
    "Support Vector Machine (SVM)": SVC(random_state=42),
    "Naive Bayes (NB)": GaussianNB(),
    "Gradient Boosting (GB)": GradientBoostingClassifier(random_state=42),
}
if _HAS_XGB:
    models["XGBoost"] = XGBClassifier(random_state=42, eval_metric="logloss")

results = []

for name, model in models.items():
    model.fit(X_train_scaled, y_train)
    y_pred = model.predict(X_test_scaled)

    acc = accuracy_score(y_test, y_pred)
    prec = precision_score(y_test, y_pred, average="weighted", zero_division=0)
    rec = recall_score(y_test, y_pred, average="weighted", zero_division=0)
    f1 = f1_score(y_test, y_pred, average="weighted", zero_division=0)

    results.append({
        "Algorithm": name,
        "Accuracy": round(acc, 4),
        "Precision": round(prec, 4),
        "Recall": round(rec, 4),
        "F1-Score": round(f1, 4),
    })
results_df = pd.DataFrame(results)

print(results_df.to_string(index=False))
""",
        )

joined = "\n".join("".join(c.get("source", [])) for c in nb["cells"])

if "Important Fix: Evaluation Split" not in joined:
    note = {
        "cell_type": "markdown",
        "metadata": {},
        "source": [
            "## Important Fix: Evaluation Split\n",
            "\n",
            "Using `StratifiedGroupKFold` with Benign as a **single group** can place **all Benign samples in training only** (or testing only), which produces invalid binary metrics.\n",
            "\n",
            "For fair evaluation used by the MemSight web system, prefer a **stratified random split**. Group-based splitting is still useful for family-generalization studies, but Benign grouping must be handled carefully.\n",
        ],
    }
    insert_at = len(nb["cells"])
    for i, cell in enumerate(nb["cells"]):
        if "StratifiedGroupKFold" in "".join(cell.get("source", [])):
            insert_at = i + 1
            break
    nb["cells"].insert(insert_at, note)

joined = "\n".join("".join(c.get("source", [])) for c in nb["cells"])
if "Malware Type / Family Classifier" not in joined:
    nb["cells"].append(
        {
            "cell_type": "markdown",
            "metadata": {},
            "source": [
                "## Task 22: Malware Type / Family Classifier (MemSight Fix)\n",
                "\n",
                "FR-05 requires identifying malware type. The binary model only predicts Benign/Malware.\n",
                "This section trains a second Random Forest on malware rows to classify **Spyware / Ransomware / Trojan**.\n",
            ],
        }
    )
    nb["cells"].append(
        {
            "cell_type": "code",
            "metadata": {},
            "execution_count": None,
            "outputs": [],
            "source": [
                "from sklearn.model_selection import train_test_split\n",
                "from sklearn.preprocessing import LabelEncoder, StandardScaler\n",
                "from sklearn.metrics import classification_report, accuracy_score, f1_score\n",
                "import joblib, os\n",
                "\n",
                "def extract_family(cat):\n",
                "    s = str(cat)\n",
                "    fam = s.split('-')[0] if '-' in s else s\n",
                "    mapping = {'spyware': 'Spyware', 'ransomware': 'Ransomware', 'trojan': 'Trojan', 'benign': 'Benign'}\n",
                "    return mapping.get(fam.lower(), fam)\n",
                "\n",
                "families = df_clean['Category'].apply(extract_family)\n",
                "malware_mask = families != 'Benign'\n",
                "X_mal = X[malware_mask]\n",
                "y_type_raw = families[malware_mask]\n",
                "\n",
                "le_type = LabelEncoder()\n",
                "y_type = le_type.fit_transform(y_type_raw)\n",
                "\n",
                "X_tr, X_te, y_tr, y_te = train_test_split(\n",
                "    X_mal, y_type, test_size=0.2, random_state=42, stratify=y_type\n",
                ")\n",
                "\n",
                "scaler_type = StandardScaler()\n",
                "X_tr_s = scaler_type.fit_transform(X_tr)\n",
                "X_te_s = scaler_type.transform(X_te)\n",
                "\n",
                "rf_type = RandomForestClassifier(n_estimators=200, random_state=42, class_weight='balanced')\n",
                "rf_type.fit(X_tr_s, y_tr)\n",
                "y_hat = rf_type.predict(X_te_s)\n",
                "\n",
                "print('Type Accuracy:', round(accuracy_score(y_te, y_hat), 4))\n",
                "print('Type F1:', round(f1_score(y_te, y_hat, average='weighted'), 4))\n",
                "print(classification_report(y_te, y_hat, target_names=list(le_type.classes_), zero_division=0))\n",
                "\n",
                "models_dir = '/content/drive/MyDrive/EMMD-FAS_Project/Models'\n",
                "prep_dir = '/content/drive/MyDrive/EMMD-FAS_Project/Preprocessing'\n",
                "os.makedirs(models_dir, exist_ok=True)\n",
                "os.makedirs(prep_dir, exist_ok=True)\n",
                "joblib.dump(rf_type, os.path.join(models_dir, 'random_forest_type_model.pkl'))\n",
                "joblib.dump(le_type, os.path.join(prep_dir, 'label_encoder_type.pkl'))\n",
                "print('Malware-type model saved.')\n",
            ],
        }
    )

nb_path.write_text(json.dumps(nb, indent=2, ensure_ascii=False), encoding="utf-8")
print("Updated", nb_path, "cells=", len(nb["cells"]))


if __name__ == "__main__":
    pass
