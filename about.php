<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'About';
require __DIR__ . '/includes/header.php';

$metricsPath = ML_DIR . '/results/metrics.json';
$metrics = is_file($metricsPath) ? json_decode((string) file_get_contents($metricsPath), true) : null;
?>
<div class="container pb-5">
    <div class="page-heading">
        <div class="page-kicker"><i class="bi bi-info-circle"></i> Platform overview</div>
        <h1><span class="icon-chip icon-chip-cyan icon-chip-sm"><i class="bi bi-eye"></i></span> About MemSight</h1>
        <p>Explainable memory malware detection and forensic analysis for security operations.</p>
    </div>

    <div class="panel mb-4 accent-cyan">
        <div class="panel-body">
            <div class="section-block-title">
                <div class="icon-chip icon-chip-cyan"><i class="bi bi-hdd-stack"></i></div>
                <h2>Platform overview</h2>
            </div>
            <p class="mb-3">
                MemSight is a web-based platform for explainable memory malware detection and forensic triage.
                It helps cybersecurity and digital forensic analysts rapidly assess memory-forensic feature samples
                using machine learning, with transparent explanations and actionable investigation guidance.
            </p>
            <p class="text-muted-ms mb-0">
                The system classifies samples as Benign or Malware, identifies malware family type when supported,
                explains predictions with feature importance and SHAP, assigns investigation priority, presents
                potential impact with prevention and response recommendations, and generates structured PDF forensic reports.
            </p>
            <div class="pill-row">
                <span class="soft-pill"><i class="bi bi-shield-check"></i> Decision support</span>
                <span class="soft-pill"><i class="bi bi-cpu"></i> Random Forest</span>
                <span class="soft-pill"><i class="bi bi-lightbulb"></i> SHAP XAI</span>
                <span class="soft-pill"><i class="bi bi-file-earmark-pdf"></i> PDF reports</span>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="panel h-100 accent-teal">
                <div class="panel-header"><h2 class="section-title mb-0"><i class="bi bi-stars text-info"></i> Core capabilities</h2></div>
                <div class="panel-body">
                    <ul class="checklist">
                        <li class="ok"><i class="bi bi-shield-check"></i><span>Benign / Malware classification with prediction confidence</span></li>
                        <li class="ok"><i class="bi bi-diagram-3"></i><span>Malware family identification (Spyware, Ransomware, Trojan)</span></li>
                        <li class="ok"><i class="bi bi-lightbulb"></i><span>Explainable AI via feature importance and SHAP</span></li>
                        <li class="warn"><i class="bi bi-flag"></i><span>Investigation priority for immediate threat triage</span></li>
                        <li class="ok"><i class="bi bi-clipboard2-pulse"></i><span>Impact assessment with prevention and response guidance</span></li>
                        <li class="ok"><i class="bi bi-file-earmark-pdf"></i><span>Automated PDF investigation reports and analysis history</span></li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="panel h-100 accent-violet">
                <div class="panel-header"><h2 class="section-title mb-0"><i class="bi bi-gear text-info"></i> Technology</h2></div>
                <div class="panel-body">
                    <ul class="checklist">
                        <li class="ok"><i class="bi bi-window"></i><span>Web interface: HTML, CSS, JavaScript, Bootstrap 5</span></li>
                        <li class="ok"><i class="bi bi-server"></i><span>Application layer: PHP 8 + MySQL</span></li>
                        <li class="ok"><i class="bi bi-cpu"></i><span>Machine learning: Python, Scikit-learn, Pandas, NumPy</span></li>
                        <li class="ok"><i class="bi bi-lightbulb"></i><span>Explainability: SHAP (TreeExplainer)</span></li>
                        <li class="ok"><i class="bi bi-filetype-pdf"></i><span>Reporting: ReportLab PDF generation</span></li>
                        <li class="ok"><i class="bi bi-database"></i><span>Training basis: CIC-MalMem-2022 memory-forensic features</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <?php if ($metrics): ?>
    <div class="panel mb-4 accent-blue">
        <div class="panel-header"><h2 class="section-title mb-0"><i class="bi bi-graph-up-arrow text-info"></i> Model performance</h2></div>
        <div class="panel-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="feature-tile tone-green h-100">
                        <div class="icon-chip icon-chip-green"><i class="bi bi-shield-check"></i></div>
                        <h3>Binary detection (Benign / Malware)</h3>
                        <ul class="list-soft mono mt-2 mb-0">
                            <?php foreach ($metrics['binary_metrics'] as $k => $v): ?>
                                <li><?= e($k) ?>: <?= e((string) $v) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="feature-tile tone-violet h-100">
                        <div class="icon-chip icon-chip-violet"><i class="bi bi-bug"></i></div>
                        <h3>Malware type (Spyware / Ransomware / Trojan)</h3>
                        <ul class="list-soft mono mt-2 mb-0">
                            <?php foreach ($metrics['type_metrics'] as $k => $v): ?>
                                <li><?= e($k) ?>: <?= e((string) $v) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
            <p class="text-muted-ms small mb-0 mt-3">
                <i class="bi bi-info-circle"></i>
                Evaluation uses a stratified hold-out split. Production models are trained on the full cleaned dataset.
            </p>
        </div>
    </div>
    <?php endif; ?>

    <div class="panel accent-amber">
        <div class="panel-header"><h2 class="section-title mb-0"><i class="bi bi-briefcase text-warning"></i> Intended use</h2></div>
        <div class="panel-body">
            <p class="text-muted-ms mb-0">
                MemSight is designed as a decision-support system for initial analysis and threat triage.
                It assists investigators by accelerating interpretation of memory-forensic features, while final
                forensic conclusions and response actions remain under professional judgment and organizational policy.
            </p>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
