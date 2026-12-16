<?php
require_once __DIR__ . '/config/config.php';
require_login();
$user = current_user();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT a.*, u.original_name, u.sha256_hash, u.integrity_status, u.previous_hash, u.file_size, u.uploaded_at
     FROM analyses a
     JOIN uploads u ON u.id = a.upload_id
     WHERE a.id = ? AND a.investigator_id = ?
     LIMIT 1'
);
$stmt->execute([$id, (int) $user['id']]);
$analysis = $stmt->fetch();
if (!$analysis) {
    flash('danger', 'Analysis not found.');
    redirect('history.php');
}

$preds = db()->prepare('SELECT * FROM predictions WHERE analysis_id = ? ORDER BY sample_index ASC');
$preds->execute([$id]);
$predictions = $preds->fetchAll();

$report = db()->prepare('SELECT * FROM reports WHERE analysis_id = ? LIMIT 1');
$report->execute([$id]);
$reportRow = $report->fetch();

$focus = null;
foreach ($predictions as $p) {
    if ($p['predicted_class'] === 'Malware') {
        $focus = $p;
        break;
    }
}
if (!$focus && $predictions) {
    $focus = $predictions[0];
}

$focusFeatures = $focus ? (json_decode((string) $focus['top_features_json'], true) ?: []) : [];
$focusShap = $focus ? (json_decode((string) $focus['shap_json'], true) ?: []) : [];
$focusRecs = $focus ? (json_decode((string) $focus['recommendations_json'], true) ?: []) : [];

$pageTitle = 'Results #' . $id;
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="page-heading d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="page-kicker"><i class="bi bi-clipboard2-check"></i> Triage results</div>
            <h1><span class="icon-chip icon-chip-teal icon-chip-sm"><i class="bi bi-radar"></i></span> Analysis Results #<?= $id ?></h1>
            <p><i class="bi bi-filetype-csv text-info"></i> <?= e($analysis['original_name']) ?> · <i class="bi bi-calendar3"></i> <?= e($analysis['completed_at'] ?? $analysis['started_at']) ?></p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($reportRow): ?>
                <a class="btn btn-cyan" href="<?= url('download_report.php?id=' . $id) ?>"><i class="bi bi-filetype-pdf"></i> Download PDF</a>
            <?php endif; ?>
            <a class="btn btn-ghost" href="<?= url('analyze.php') ?>"><i class="bi bi-plus-circle"></i> New Analysis</a>
        </div>
    </div>

    <?php if ($analysis['status'] !== 'completed'): ?>
        <div class="alert alert-memsight alert-warning">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>Status: <?= status_badge($analysis['status']) ?>
            <?php if ($analysis['error_message']): ?> — <?= e($analysis['error_message']) ?><?php endif; ?></div>
        </div>
    <?php endif; ?>

    <div class="result-hero">
        <div class="stat-card tone-cyan">
            <div class="icon-chip icon-chip-cyan"><i class="bi bi-collection"></i></div>
            <div class="stat-body">
                <div class="label">Samples</div>
                <div class="value tone-cyan"><?= (int) $analysis['total_samples'] ?></div>
            </div>
        </div>
        <div class="stat-card tone-red">
            <div class="icon-chip icon-chip-red"><i class="bi bi-virus"></i></div>
            <div class="stat-body">
                <div class="label">Malware</div>
                <div class="value tone-red"><?= (int) $analysis['malware_count'] ?></div>
            </div>
        </div>
        <div class="stat-card tone-green">
            <div class="icon-chip icon-chip-green"><i class="bi bi-shield-check"></i></div>
            <div class="stat-body">
                <div class="label">Benign</div>
                <div class="value tone-green"><?= (int) $analysis['benign_count'] ?></div>
            </div>
        </div>
        <div class="stat-card tone-amber">
            <div class="icon-chip icon-chip-amber"><i class="bi bi-exclamation-octagon"></i></div>
            <div class="stat-body">
                <div class="label">High / Critical</div>
                <div class="value tone-amber"><?= (int) $analysis['high_priority_count'] ?></div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="panel h-100 accent-blue">
                <div class="panel-header"><h2 class="section-title mb-0"><i class="bi bi-fingerprint text-info"></i> File Integrity (SHA-256)</h2></div>
                <div class="panel-body">
                    <p class="mb-2"><strong>Status:</strong> <?= integrity_badge($analysis['integrity_status']) ?></p>
                    <div class="hash-box mb-2"><i class="bi bi-hash"></i> <?= e($analysis['sha256_hash']) ?></div>
                    <?php if ($analysis['previous_hash'] && $analysis['integrity_status'] === 'modified'): ?>
                        <p class="text-muted-ms small mb-1">First-seen hash differed:</p>
                        <div class="hash-box"><?= e($analysis['previous_hash']) ?></div>
                        <div class="alert alert-memsight alert-warning mt-3 mb-0 small">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <div>This filename was seen before with a different hash — the file may have been modified since first upload.</div>
                        </div>
                    <?php elseif ($analysis['integrity_status'] === 'matched'): ?>
                        <div class="alert alert-memsight alert-success mt-3 mb-0 small">
                            <i class="bi bi-shield-check"></i>
                            <div>Hash matches the first recorded upload of this filename.</div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-memsight alert-info mt-3 mb-0 small">
                            <i class="bi bi-info-circle-fill"></i>
                            <div>First time MemSight recorded this filename. Hash stored for future comparisons.</div>
                        </div>
                    <?php endif; ?>
                    <p class="text-muted-ms small mt-3 mb-0"><i class="bi bi-hdd"></i> Size: <?= e(format_bytes((int) $analysis['file_size'])) ?></p>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="panel h-100 accent-teal">
                <div class="panel-header"><h2 class="section-title mb-0"><i class="bi bi-pie-chart text-info"></i> Class Distribution</h2></div>
                <div class="panel-body">
                    <div class="chart-box">
                        <canvas id="classChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="panel mb-4 accent-cyan">
        <div class="panel-header">
            <div>
                <h2 class="section-title"><i class="bi bi-table text-info"></i> Prediction Table</h2>
                <p class="section-sub">Class, malware type, confidence, and investigation priority</p>
            </div>
        </div>
        <div class="panel-body p-0">
            <div class="table-responsive">
                <table class="table table-memsight table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Class</th>
                        <th>Type / Family</th>
                        <th>Confidence</th>
                        <th>Priority</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($predictions as $p): ?>
                        <tr>
                            <td class="mono"><?= (int) $p['sample_index'] + 1 ?></td>
                            <td><?= class_badge_html($p['predicted_class']) ?></td>
                            <td><?= type_badge($p['malware_type']) ?></td>
                            <td style="min-width:140px">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="mono"><i class="bi bi-percent"></i> <?= number_format((float) $p['confidence'] * 100, 2) ?>%</span>
                                </div>
                                <div class="progress-cyan" data-progress="<?= (float) $p['confidence'] * 100 ?>"><span style="width:0"></span></div>
                            </td>
                            <td><?= priority_badge_html($p['investigation_priority']) ?></td>
                            <td><a class="btn btn-sm btn-ghost" href="#sample-<?= (int) $p['id'] ?>"><i class="bi bi-search"></i> Details</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($focus): ?>
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="panel h-100 accent-cyan">
                <div class="panel-header">
                    <h2 class="section-title mb-0"><i class="bi bi-bar-chart text-info"></i> Feature Importance (Top)</h2>
                </div>
                <div class="panel-body">
                    <div class="chart-box"><canvas id="fiChart"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="panel h-100 accent-teal">
                <div class="panel-header">
                    <h2 class="section-title mb-0"><i class="bi bi-lightbulb text-info"></i> SHAP Contributors (Focus Sample)</h2>
                </div>
                <div class="panel-body">
                    <div class="chart-box"><canvas id="shapChart"></canvas></div>
                    <p class="text-muted-ms small mt-2 mb-0 sample-meta">
                        <span class="soft-pill"><i class="bi bi-hash"></i> Sample #<?= (int) $focus['sample_index'] + 1 ?></span>
                        <?= class_badge_html($focus['predicted_class']) ?>
                        <?= type_badge($focus['malware_type']) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="panel mb-4 accent-amber">
        <div class="panel-header">
            <h2 class="section-title mb-0"><i class="bi bi-clipboard2-pulse text-warning"></i> Impact & Recommendations</h2>
        </div>
        <div class="panel-body">
            <p class="mb-2">
                <span class="soft-pill"><i class="bi bi-thermometer-half"></i> Severity: <?= e($focusRecs['severity'] ?? 'N/A') ?></span>
            </p>
            <p><?= e($focus['impact_summary'] ?? '') ?></p>
            <?php if (!empty($focusRecs['damage'])): ?>
                <p><i class="bi bi-exclamation-diamond text-warning"></i> <strong>Potential damage:</strong> <?= e($focusRecs['damage']) ?></p>
            <?php endif; ?>
            <div class="impact-grid mt-3">
                <div class="impact-box prevention">
                    <h3><i class="bi bi-shield-plus"></i> Prevention</h3>
                    <ul class="checklist">
                        <?php foreach (($focusRecs['prevention'] ?? []) as $item): ?>
                            <li class="ok"><i class="bi bi-check2-circle"></i><span><?= e($item) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="impact-box response">
                    <h3><i class="bi bi-lightning-charge"></i> Response</h3>
                    <ul class="checklist">
                        <?php foreach (($focusRecs['response'] ?? []) as $item): ?>
                            <li class="warn"><i class="bi bi-arrow-right-circle"></i><span><?= e($item) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <div class="alert alert-memsight alert-info mt-3 mb-0 small">
                <i class="bi bi-info-circle-fill"></i>
                <div>MemSight assists investigation and decision-making; it does not replace professional judgment.</div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php foreach ($predictions as $p):
        $recs = json_decode((string) $p['recommendations_json'], true) ?: [];
        $shap = json_decode((string) $p['shap_json'], true) ?: [];
        $accent = strtolower($p['predicted_class']) === 'malware' ? 'accent-red' : 'accent-green';
        ?>
        <div class="panel mb-3 <?= $accent ?>" id="sample-<?= (int) $p['id'] ?>">
            <div class="panel-header">
                <div>
                    <h2 class="section-title"><i class="bi bi-file-earmark-medical text-info"></i> Sample #<?= (int) $p['sample_index'] + 1 ?></h2>
                    <div class="sample-meta">
                        <?= class_badge_html($p['predicted_class']) ?>
                        <?= type_badge($p['malware_type']) ?>
                        <span class="soft-pill"><i class="bi bi-percent"></i> <?= number_format((float) $p['confidence'] * 100, 2) ?>%</span>
                        <?= priority_badge_html($p['investigation_priority']) ?>
                    </div>
                </div>
            </div>
            <div class="panel-body">
                <p class="mb-3"><?= e($p['impact_summary'] ?? '') ?></p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <h3 class="h6"><i class="bi bi-lightbulb text-info"></i> Top SHAP features</h3>
                        <ul class="checklist">
                            <?php foreach (array_slice($shap, 0, 8) as $s): ?>
                                <?php if (($s['feature'] ?? '') === '_shap_error') continue; ?>
                                <li class="ok"><i class="bi bi-dot"></i><span class="mono"><?= e($s['feature']) ?> · <?= e(number_format((float) ($s['shap_value'] ?? 0), 4)) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h3 class="h6"><i class="bi bi-lightning-charge text-warning"></i> Response actions</h3>
                        <ul class="checklist">
                            <?php foreach (array_slice($recs['response'] ?? [], 0, 5) as $item): ?>
                                <li class="warn"><i class="bi bi-arrow-right-circle"></i><span><?= e($item) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php
$fiLabels = array_column(array_slice($focusFeatures, 0, 10), 'feature');
$fiValues = array_map(static fn($x) => (float) ($x['importance'] ?? 0), array_slice($focusFeatures, 0, 10));
$shapLabels = [];
$shapValues = [];
foreach (array_slice($focusShap, 0, 10) as $s) {
    if (($s['feature'] ?? '') === '_shap_error') continue;
    $shapLabels[] = $s['feature'];
    $shapValues[] = (float) ($s['shap_value'] ?? 0);
}
$pageScripts = '<script>
const classChart = new Chart(document.getElementById("classChart"), {
  type: "doughnut",
  data: {
    labels: ["Malware", "Benign"],
    datasets: [{
      data: [' . (int) $analysis['malware_count'] . ', ' . (int) $analysis['benign_count'] . '],
      backgroundColor: ["#ff5c7a", "#3ddc97"],
      borderWidth: 0
    }]
  },
  options: {
    plugins: { legend: { labels: { color: "#c9dde8" } } },
    cutout: "62%"
  }
});
' . ($focus ? '
const fiChart = new Chart(document.getElementById("fiChart"), {
  type: "bar",
  data: {
    labels: ' . json_encode($fiLabels) . ',
    datasets: [{
      label: "Importance",
      data: ' . json_encode($fiValues) . ',
      backgroundColor: "rgba(0, 210, 230, 0.7)"
    }]
  },
  options: {
    indexAxis: "y",
    plugins: { legend: { display: false } },
    scales: {
      x: { ticks: { color: "#8aa3b5" }, grid: { color: "rgba(255,255,255,0.05)" } },
      y: { ticks: { color: "#c9dde8", font: { size: 10 } }, grid: { display: false } }
    }
  }
});
const shapChart = new Chart(document.getElementById("shapChart"), {
  type: "bar",
  data: {
    labels: ' . json_encode($shapLabels) . ',
    datasets: [{
      label: "SHAP",
      data: ' . json_encode($shapValues) . ',
      backgroundColor: "rgba(20, 184, 166, 0.75)"
    }]
  },
  options: {
    indexAxis: "y",
    plugins: { legend: { display: false } },
    scales: {
      x: { ticks: { color: "#8aa3b5" }, grid: { color: "rgba(255,255,255,0.05)" } },
      y: { ticks: { color: "#c9dde8", font: { size: 10 } }, grid: { display: false } }
    }
  }
});
' : '') . '
</script>';
require __DIR__ . '/includes/footer.php';
?>
