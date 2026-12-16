</main>
<footer class="memsight-footer">
    <div class="container">
        <div class="row gy-3 align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <img src="<?= asset('img/logo.jpg') ?>" alt="" class="brand-logo brand-logo-sm">
                    <strong class="brand-text">MemSight</strong>
                </div>
                <p class="footer-copy mb-0">
                    Explainable memory malware detection and forensic analysis for cybersecurity operations.
                </p>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="footer-meta mb-1"><i class="bi bi-shield-check"></i> Decision-support platform — not a replacement for professional judgment</p>
                <p class="footer-meta mb-0"><i class="bi bi-database"></i> CIC-MalMem-2022 · <i class="bi bi-cpu"></i> Random Forest · <i class="bi bi-lightbulb"></i> SHAP · v<?= e(APP_VERSION) ?></p>
            </div>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?= asset('js/memsight.js') ?>"></script>
<?php if (!empty($pageScripts)) echo $pageScripts; ?>
</body>
</html>
