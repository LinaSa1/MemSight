<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'Home';
$pageDescription = 'MemSight — explainable memory malware detection and forensic analysis';
$bodyClass = 'page-home';
require __DIR__ . '/includes/header.php';
$user = current_user();
?>
<section class="hero container">
    <div class="hero-grid">
        <div>
            <div class="hero-kicker reveal"><i class="bi bi-radar"></i> Memory Forensics · ML · XAI</div>
            <h1 class="hero-brand reveal reveal-delay-1"><span>MemSight</span></h1>
            <p class="hero-lead reveal reveal-delay-2">
                Detect malware from memory-forensic features, identify malware families,
                explain predictions with SHAP, and generate structured PDF investigation reports —
                built for cybersecurity and digital forensic analysts.
            </p>
            <div class="hero-actions reveal reveal-delay-3">
                <?php if ($user): ?>
                    <a class="btn btn-cyan" href="<?= url('analyze.php') ?>"><i class="bi bi-cpu"></i>Start Analysis</a>
                    <a class="btn btn-ghost" href="<?= url('dashboard.php') ?>"><i class="bi bi-speedometer2"></i> Open Dashboard</a>
                <?php else: ?>
                    <a class="btn btn-cyan" href="<?= url('login.php') ?>"><i class="bi bi-shield-lock"></i>Investigator Sign In</a>
                    <a class="btn btn-ghost" href="<?= url('register.php') ?>"><i class="bi bi-person-plus"></i> Create Account</a>
                <?php endif; ?>
            </div>
            <div class="pill-row reveal reveal-delay-3">
                <span class="soft-pill"><i class="bi bi-shield-check"></i> Decision support</span>
                <span class="soft-pill"><i class="bi bi-lightning-charge"></i> Fast triage</span>
                <span class="soft-pill"><i class="bi bi-file-earmark-lock"></i> SHA-256 integrity</span>
                <span class="soft-pill"><i class="bi bi-lightbulb"></i> SHAP explainability</span>
            </div>
        </div>
        <div class="hero-visual reveal reveal-delay-2">
            <div class="hero-ring"></div>
            <div class="hero-ring hero-ring-2"></div>
            <img src="<?= asset('img/logo.jpg') ?>" alt="MemSight eye-chip emblem">
        </div>
    </div>

    <div class="feature-row">
        <div class="feature-tile tone-cyan">
            <div class="icon-chip icon-chip-cyan"><i class="bi bi-binary"></i></div>
            <h3>Benign / Malware</h3>
            <p>Random Forest classification on CIC-MalMem-2022 memory features with prediction confidence.</p>
        </div>
        <div class="feature-tile tone-violet">
            <div class="icon-chip icon-chip-violet"><i class="bi bi-diagram-3"></i></div>
            <h3>Malware Family</h3>
            <p>Identifies Spyware, Ransomware, or Trojan when a sample is predicted malicious.</p>
        </div>
        <div class="feature-tile tone-teal">
            <div class="icon-chip icon-chip-teal"><i class="bi bi-lightbulb"></i></div>
            <h3>Explainable AI</h3>
            <p>Feature importance and SHAP highlight why the model made each decision.</p>
        </div>
        <div class="feature-tile tone-orange">
            <div class="icon-chip icon-chip-orange"><i class="bi bi-file-earmark-pdf"></i></div>
            <h3>PDF Reports</h3>
            <p>Automated forensic reports with priority, impact, and response recommendations.</p>
        </div>
    </div>
</section>

<section class="container pb-5">
    <div class="panel accent-cyan">
        <div class="panel-body">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6">
                    <div class="section-block-title">
                        <div class="icon-chip icon-chip-cyan"><i class="bi bi-crosshair"></i></div>
                        <h2>Built for initial threat triage</h2>
                    </div>
                    <p class="section-sub mb-3">
                        MemSight assists investigators during early memory malware analysis.
                        Final forensic conclusions remain under professional judgment.
                    </p>
                    <ul class="checklist">
                        <li class="ok"><i class="bi bi-shield-lock-fill"></i><span>Investigator authentication and analysis logging</span></li>
                        <li class="ok"><i class="bi bi-ui-checks-grid"></i><span>CSV validation against the trained feature schema</span></li>
                        <li class="ok"><i class="bi bi-fingerprint"></i><span>SHA-256 file integrity checks across re-uploads</span></li>
                        <li class="warn"><i class="bi bi-flag-fill"></i><span>Investigation priority for High / Critical triage</span></li>
                    </ul>
                </div>
                <div class="col-lg-6">
                    <div class="stat-grid">
                        <div class="stat-card tone-cyan">
                            <div class="icon-chip icon-chip-cyan"><i class="bi bi-database"></i></div>
                            <div class="stat-body">
                                <div class="label">Dataset</div>
                                <div class="value tone-cyan" style="font-size:1.15rem">CIC-MalMem</div>
                            </div>
                        </div>
                        <div class="stat-card tone-blue">
                            <div class="icon-chip icon-chip-blue"><i class="bi bi-grid-3x3-gap"></i></div>
                            <div class="stat-body">
                                <div class="label">Features</div>
                                <div class="value">52</div>
                            </div>
                        </div>
                        <div class="stat-card tone-violet">
                            <div class="icon-chip icon-chip-violet"><i class="bi bi-bug"></i></div>
                            <div class="stat-body">
                                <div class="label">Families</div>
                                <div class="value">3</div>
                            </div>
                        </div>
                        <div class="stat-card tone-amber">
                            <div class="icon-chip icon-chip-amber"><i class="bi bi-lightbulb"></i></div>
                            <div class="stat-body">
                                <div class="label">XAI</div>
                                <div class="value tone-amber" style="font-size:1.15rem">SHAP</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
