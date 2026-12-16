<?php
require_once __DIR__ . '/config/config.php';
require_login();
$user = current_user();

$stats = [
    'analyses' => 0,
    'malware' => 0,
    'benign' => 0,
    'high' => 0,
];
$stmt = db()->prepare(
    'SELECT COUNT(*) AS c,
            COALESCE(SUM(malware_count),0) AS malware,
            COALESCE(SUM(benign_count),0) AS benign,
            COALESCE(SUM(high_priority_count),0) AS high_count
     FROM analyses WHERE investigator_id = ? AND status = ?'
);
$stmt->execute([(int) $user['id'], 'completed']);
$row = $stmt->fetch() ?: [];
$stats['analyses'] = (int) ($row['c'] ?? 0);
$stats['malware'] = (int) ($row['malware'] ?? 0);
$stats['benign'] = (int) ($row['benign'] ?? 0);
$stats['high'] = (int) ($row['high_count'] ?? 0);

$recent = db()->prepare(
    'SELECT a.*, u.original_name, u.sha256_hash, u.integrity_status
     FROM analyses a
     JOIN uploads u ON u.id = a.upload_id
     WHERE a.investigator_id = ?
     ORDER BY a.started_at DESC
     LIMIT 8'
);
$recent->execute([(int) $user['id']]);
$items = $recent->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="page-heading d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="page-kicker"><i class="bi bi-speedometer2"></i> Operations workspace</div>
            <h1><span class="icon-chip icon-chip-cyan icon-chip-sm"><i class="bi bi-person-workspace"></i></span> Welcome, <?= e($user['full_name']) ?></h1>
            <p>MemSight decision-support workspace for memory malware triage.</p>
        </div>
        <a class="btn btn-cyan" href="<?= url('analyze.php') ?>"><i class="bi bi-upload"></i> New Analysis</a>
    </div>

    <div class="stat-grid mb-4">
        <div class="stat-card tone-cyan">
            <div class="icon-chip icon-chip-cyan"><i class="bi bi-clipboard2-data"></i></div>
            <div class="stat-body">
                <div class="label">Completed Analyses</div>
                <div class="value tone-cyan"><?= $stats['analyses'] ?></div>
            </div>
        </div>
        <div class="stat-card tone-red">
            <div class="icon-chip icon-chip-red"><i class="bi bi-virus"></i></div>
            <div class="stat-body">
                <div class="label">Malware Samples</div>
                <div class="value tone-red"><?= $stats['malware'] ?></div>
            </div>
        </div>
        <div class="stat-card tone-green">
            <div class="icon-chip icon-chip-green"><i class="bi bi-shield-check"></i></div>
            <div class="stat-body">
                <div class="label">Benign Samples</div>
                <div class="value tone-green"><?= $stats['benign'] ?></div>
            </div>
        </div>
        <div class="stat-card tone-amber">
            <div class="icon-chip icon-chip-amber"><i class="bi bi-exclamation-octagon"></i></div>
            <div class="stat-body">
                <div class="label">High / Critical</div>
                <div class="value tone-amber"><?= $stats['high'] ?></div>
            </div>
        </div>
    </div>

    <div class="panel accent-cyan">
        <div class="panel-header">
            <div>
                <h2 class="section-title"><i class="bi bi-clock-history text-info"></i> Recent Analyses</h2>
                <p class="section-sub">Latest uploads and triage outcomes</p>
            </div>
            <a class="btn btn-ghost btn-sm" href="<?= url('history.php') ?>"><i class="bi bi-list-ul"></i> View all</a>
        </div>
        <div class="panel-body p-0">
            <div class="table-responsive">
                <table class="table table-memsight table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        <th><i class="bi bi-hash"></i> ID</th>
                        <th><i class="bi bi-file-earmark-spreadsheet"></i> File</th>
                        <th><i class="bi bi-activity"></i> Status</th>
                        <th><i class="bi bi-collection"></i> Samples</th>
                        <th><i class="bi bi-virus"></i> Malware</th>
                        <th><i class="bi bi-fingerprint"></i> Integrity</th>
                        <th><i class="bi bi-calendar-event"></i> Started</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$items): ?>
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <i class="bi bi-inbox"></i>
                                    No analyses yet. Upload a CSV to begin.
                                    <div class="mt-3"><a class="btn btn-cyan btn-sm" href="<?= url('analyze.php') ?>"><i class="bi bi-upload"></i> Start Analysis</a></div>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td class="mono">#<?= (int) $item['id'] ?></td>
                            <td>
                                <div class="file-cell">
                                    <i class="bi bi-filetype-csv"></i>
                                    <span><?= e($item['original_name']) ?></span>
                                </div>
                            </td>
                            <td><?= status_badge($item['status']) ?></td>
                            <td><?= (int) $item['total_samples'] ?></td>
                            <td><span class="badge-malware"><i class="bi bi-virus"></i> <?= (int) $item['malware_count'] ?></span></td>
                            <td><?= integrity_badge($item['integrity_status']) ?></td>
                            <td class="mono"><?= e($item['started_at']) ?></td>
                            <td>
                                <?php if ($item['status'] === 'completed'): ?>
                                    <a class="btn btn-sm btn-ghost" href="<?= url('results.php?id=' . (int) $item['id']) ?>"><i class="bi bi-box-arrow-up-right"></i> Open</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
