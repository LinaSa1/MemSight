<?php
require_once __DIR__ . '/config/config.php';
require_login();
$user = current_user();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT r.*, a.investigator_id
     FROM reports r
     JOIN analyses a ON a.id = r.analysis_id
     WHERE r.analysis_id = ? AND a.investigator_id = ?
     LIMIT 1'
);
$stmt->execute([$id, (int) $user['id']]);
$report = $stmt->fetch();
if (!$report) {
    flash('danger', 'Report not found.');
    redirect('history.php');
}

$path = BASE_PATH . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $report['file_path']);
if (!is_file($path)) {
    flash('danger', 'Report file is missing on disk.');
    redirect('results.php?id=' . $id);
}

log_action((int) $user['id'], 'download_report', 'Downloaded report for analysis #' . $id);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="MemSight_Report_' . $id . '.pdf"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
