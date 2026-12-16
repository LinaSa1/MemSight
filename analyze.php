<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/analysis_service.php';
require_login();
ensure_dirs();

$user = current_user();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $file = $_FILES['csv_file'] ?? [];
        $check = validate_uploaded_csv($file);
        if (!$check['ok']) {
            $error = $check['error'];
        } else {
            $pdo = db();
            $original = basename((string) $file['name']);
            $stored = 'upload_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.csv';
            $dest = UPLOAD_DIR . DIRECTORY_SEPARATOR . $stored;

            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                $error = 'Failed to store uploaded file.';
            } else {
                try {
                    $sha = sha256_file_hash($dest);

                    $pdo->beginTransaction();
                    $up = $pdo->prepare(
                        'INSERT INTO uploads (investigator_id, original_name, stored_name, file_path, sha256_hash, file_size)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $relPath = 'uploads/' . $stored;
                    $up->execute([(int) $user['id'], $original, $stored, $relPath, $sha, (int) $file['size']]);
                    $uploadId = (int) $pdo->lastInsertId();

                    $integrity = resolve_integrity($original, $sha, $uploadId, (int) $user['id']);
                    $pdo->prepare('UPDATE uploads SET integrity_status = ?, previous_hash = ? WHERE id = ?')
                        ->execute([$integrity['status'], $integrity['previous_hash'], $uploadId]);

                    $an = $pdo->prepare(
                        'INSERT INTO analyses (investigator_id, upload_id, status) VALUES (?, ?, ?)'
                    );
                    $an->execute([(int) $user['id'], $uploadId, 'processing']);
                    $analysisId = (int) $pdo->lastInsertId();
                    $pdo->commit();

                    log_action((int) $user['id'], 'upload', "Uploaded {$original}; integrity={$integrity['status']}; analysis #{$analysisId}");

                    $reportName = 'report_' . $analysisId . '_' . date('Ymd_His') . '.pdf';
                    $reportAbs = REPORT_DIR . DIRECTORY_SEPARATOR . $reportName;

                    $payload = run_python_analysis($dest, $reportAbs, [
                        'analysis_id' => $analysisId,
                        'investigator' => $user['full_name'] . ' (' . $user['username'] . ')',
                        'filename' => $original,
                        'sha256' => $sha,
                        'integrity_status' => $integrity['status'],
                    ]);

                    if (empty($payload['ok'])) {
                        mark_analysis_failed($analysisId, (string) ($payload['error'] ?? 'Unknown error'));
                        $error = 'Analysis failed: ' . ($payload['error'] ?? 'Unknown error');
                        log_action((int) $user['id'], 'analysis_failed', $error);
                    } else {
                        persist_analysis_results($analysisId, (int) $user['id'], $payload, $reportAbs);
                        $pdo->prepare('UPDATE uploads SET sample_count = ? WHERE id = ?')
                            ->execute([(int) ($payload['meta']['total_samples'] ?? 0), $uploadId]);
                        log_action((int) $user['id'], 'analysis_completed', "Analysis #{$analysisId} completed");
                        flash('success', 'Analysis completed successfully.');
                        redirect('results.php?id=' . $analysisId);
                    }
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error = 'Unexpected error: ' . $e->getMessage();
                }
            }
        }
    }
}

$pageTitle = 'Analyze';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="page-heading">
        <div class="page-kicker"><i class="bi bi-cpu"></i> Analysis pipeline</div>
        <h1><span class="icon-chip icon-chip-cyan icon-chip-sm"><i class="bi bi-graph-up-arrow"></i></span> Memory Feature Analysis</h1>
        <p>Upload a CSV of CIC-MalMem-2022 style memory-forensic features for ML triage.</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-memsight alert-danger"><i class="bi bi-x-circle-fill"></i><div><?= e($error) ?></div></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="panel accent-cyan">
                <div class="panel-header">
                    <div>
                        <h2 class="section-title"><i class="bi bi-cloud-arrow-up text-info"></i> Upload CSV</h2>
                        <p class="section-sub">Validated structured features only · schema checked before inference</p>
                    </div>
                </div>
                <div class="panel-body">
                    <form id="analyzeForm" method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <div id="uploadZone" class="upload-zone mb-3">
                            <div class="icon-chip icon-chip-cyan mx-auto mb-2" style="width:56px;height:56px;font-size:1.6rem"><i class="bi bi-filetype-csv"></i></div>
                            <h3 class="h5 mt-2 mb-1">Drop CSV here or click to browse</h3>
                            <p class="text-muted-ms mb-2">Max 20 MB · .csv only</p>
                            <div id="fileLabel" class="mono text-muted-ms">No file selected</div>
                            <div class="upload-hints">
                                <span class="soft-pill"><i class="bi bi-check2-circle"></i> Feature schema validation</span>
                                <span class="soft-pill"><i class="bi bi-fingerprint"></i> SHA-256 hashing</span>
                                <span class="soft-pill"><i class="bi bi-file-earmark-pdf"></i> Auto PDF report</span>
                            </div>
                            <input type="file" id="csvFile" name="csv_file" accept=".csv,text/csv" hidden required>
                        </div>
                        <button class="btn btn-cyan" type="submit">
                            <i class="bi bi-cpu"></i> Run MemSight Analysis
                        </button>
                        <a class="btn btn-ghost ms-2" href="<?= url('samples/sample_mixed.csv') ?>"><i class="bi bi-download"></i> Sample CSV</a>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="panel h-100 accent-teal">
                <div class="panel-header">
                    <h2 class="section-title mb-0"><i class="bi bi-stars text-info"></i> What you get</h2>
                </div>
                <div class="panel-body">
                    <ul class="checklist">
                        <li class="ok"><i class="bi bi-shield-check"></i><span>Benign vs Malware prediction with confidence</span></li>
                        <li class="ok"><i class="bi bi-diagram-3"></i><span>Malware type: Spyware / Ransomware / Trojan</span></li>
                        <li class="warn"><i class="bi bi-flag"></i><span>Investigation priority for triage</span></li>
                        <li class="ok"><i class="bi bi-lightbulb"></i><span>Feature importance + SHAP explanations</span></li>
                        <li class="ok"><i class="bi bi-clipboard2-pulse"></i><span>Potential impact and response recommendations</span></li>
                        <li class="ok"><i class="bi bi-file-earmark-lock"></i><span>SHA-256 integrity status + PDF forensic report</span></li>
                    </ul>
                    <div class="alert alert-memsight alert-info mt-3 mb-0 small">
                        <i class="bi bi-info-circle-fill"></i>
                        <div>Predictions are decision-support outputs. They do not replace professional forensic conclusions.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="loadingOverlay" class="loading-overlay">
    <div class="spinner-cyan"></div>
    <div class="text-center">
        <strong><i class="bi bi-cpu"></i> Running MemSight models…</strong>
        <div class="text-muted-ms small mt-1">
            <i class="bi bi-gear"></i> Preprocessing ·
            <i class="bi bi-radar"></i> Prediction ·
            <i class="bi bi-lightbulb"></i> SHAP ·
            <i class="bi bi-file-earmark-pdf"></i> PDF
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
