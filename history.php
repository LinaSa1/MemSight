<?php
require_once __DIR__ . '/config/config.php';
require_login();
$user = current_user();

$stmt = db()->prepare(
    'SELECT a.*, u.original_name, u.sha256_hash, u.integrity_status
     FROM analyses a
     JOIN uploads u ON u.id = a.upload_id
     WHERE a.investigator_id = ?
     ORDER BY a.started_at DESC'
);
$stmt->execute([(int) $user['id']]);
$items = $stmt->fetchAll();

$pageTitle = 'History';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="page-heading d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="page-kicker"><i class="bi bi-clock-history"></i> Analysis archive</div>
            <h1><span class="icon-chip icon-chip-blue icon-chip-sm"><i class="bi bi-journal-text"></i></span> Analysis History</h1>
            <p>Tracked analyses with timestamps and investigator linkage.</p>
        </div>
        <a class="btn btn-cyan" href="<?= url('analyze.php') ?>"><i class="bi bi-upload"></i> New Analysis</a>
    </div>

    <div class="panel accent-blue">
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
                        <th><i class="bi bi-shield-check"></i> Benign</th>
                        <th><i class="bi bi-exclamation-octagon"></i> High/Critical</th>
                        <th><i class="bi bi-fingerprint"></i> Integrity</th>
                        <th><i class="bi bi-calendar-event"></i> Started</th>
                        <th><i class="bi bi-check2-circle"></i> Completed</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$items): ?>
                        <tr>
                            <td colspan="11">
                                <div class="empty-state">
                                    <i class="bi bi-inbox"></i>
                                    No history yet.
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
                            <td><span class="badge-benign"><i class="bi bi-shield-check"></i> <?= (int) $item['benign_count'] ?></span></td>
                            <td><span class="badge-priority-high"><i class="bi bi-flag"></i> <?= (int) $item['high_priority_count'] ?></span></td>
                            <td><?= integrity_badge($item['integrity_status']) ?></td>
                            <td class="mono"><?= e($item['started_at']) ?></td>
                            <td class="mono"><?= e($item['completed_at'] ?? '—') ?></td>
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
