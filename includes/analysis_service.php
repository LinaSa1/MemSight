<?php
declare(strict_types=1);

/**
 * Handle CSV upload validation, integrity hashing, ML invocation, persistence.
 */
function validate_uploaded_csv(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload failed. Please select a valid CSV file.'];
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'File is empty or exceeds the 20 MB limit.'];
    }

    $original = (string) ($file['name'] ?? '');
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
        return ['ok' => false, 'error' => 'Only CSV files are accepted.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    $allowedMimes = ['text/plain', 'text/csv', 'application/vnd.ms-excel', 'application/csv', 'text/x-csv'];
    // Some Windows environments report CSV as application/octet-stream
    if (!in_array($mime, $allowedMimes, true) && $mime !== 'application/octet-stream') {
        return ['ok' => false, 'error' => 'Unsupported file type detected (' . $mime . ').'];
    }

    return ['ok' => true];
}

function sha256_file_hash(string $path): string
{
    $hash = hash_file('sha256', $path);
    if ($hash === false) {
        throw new RuntimeException('Unable to compute SHA-256 hash.');
    }
    return $hash;
}

function resolve_integrity(string $originalName, string $sha256, int $uploadId, int $investigatorId): array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM file_integrity WHERE original_name = ? LIMIT 1');
    $stmt->execute([$originalName]);
    $row = $stmt->fetch();

    if (!$row) {
        $ins = $pdo->prepare(
            'INSERT INTO file_integrity (original_name, first_sha256, first_upload_id, first_investigator_id)
             VALUES (?, ?, ?, ?)'
        );
        $ins->execute([$originalName, $sha256, $uploadId, $investigatorId]);
        return ['status' => 'new', 'previous_hash' => null];
    }

    if (hash_equals($row['first_sha256'], $sha256)) {
        return ['status' => 'matched', 'previous_hash' => $row['first_sha256']];
    }

    return ['status' => 'modified', 'previous_hash' => $row['first_sha256']];
}

function run_python_analysis(string $csvPath, string $reportPath, array $meta): array
{
    $outJson = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'memsight_' . bin2hex(random_bytes(8)) . '.json';
    $script = ML_DIR . DIRECTORY_SEPARATOR . 'predict.py';
    $metaJson = json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $cmd = [
        PYTHON_BIN,
        $script,
        '--csv', $csvPath,
        '--report', $reportPath,
        '--meta', $metaJson,
        '--out', $outJson,
    ];

    $descriptor = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $process = proc_open($cmd, $descriptor, $pipes, ML_DIR, null, ['bypass_shell' => true]);
    if (!is_resource($process)) {
        return ['ok' => false, 'error' => 'Failed to start Python analysis process.'];
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);

    $payload = null;
    if (is_file($outJson)) {
        $payload = json_decode((string) file_get_contents($outJson), true);
        @unlink($outJson);
    }

    if (!is_array($payload)) {
        return [
            'ok' => false,
            'error' => 'Analysis engine returned invalid output.',
            'debug' => ['code' => $code, 'stdout' => $stdout, 'stderr' => $stderr],
        ];
    }

    if (empty($payload['ok'])) {
        return [
            'ok' => false,
            'error' => $payload['error'] ?? 'Analysis failed.',
            'debug' => ['stderr' => $stderr, 'trace' => $payload['trace'] ?? null],
        ];
    }

    return $payload;
}

function persist_analysis_results(int $analysisId, int $investigatorId, array $payload, string $reportPath): void
{
    $pdo = db();
    $meta = $payload['meta'] ?? [];
    $predictions = $payload['predictions'] ?? [];

    $pdo->beginTransaction();
    try {
        $upd = $pdo->prepare(
            'UPDATE analyses
             SET status = ?, total_samples = ?, malware_count = ?, benign_count = ?, high_priority_count = ?, completed_at = NOW(), error_message = NULL
             WHERE id = ?'
        );
        $upd->execute([
            'completed',
            (int) ($meta['total_samples'] ?? count($predictions)),
            (int) ($meta['malware_count'] ?? 0),
            (int) ($meta['benign_count'] ?? 0),
            (int) ($meta['high_priority_count'] ?? 0),
            $analysisId,
        ]);

        $ins = $pdo->prepare(
            'INSERT INTO predictions
            (analysis_id, sample_index, predicted_class, malware_type, confidence, investigation_priority,
             top_features_json, shap_json, impact_summary, recommendations_json)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($predictions as $p) {
            $recs = [
                'severity' => $p['severity'] ?? null,
                'damage' => $p['damage'] ?? null,
                'prevention' => $p['prevention'] ?? [],
                'response' => $p['response'] ?? [],
            ];
            $ins->execute([
                $analysisId,
                (int) $p['sample_index'],
                $p['predicted_class'],
                $p['malware_type'] ?? null,
                $p['confidence'],
                $p['investigation_priority'],
                json_encode($p['top_features'] ?? [], JSON_UNESCAPED_UNICODE),
                json_encode($p['shap'] ?? [], JSON_UNESCAPED_UNICODE),
                $p['impact_summary'] ?? null,
                json_encode($recs, JSON_UNESCAPED_UNICODE),
            ]);
        }

        $relReport = 'reports/' . basename($reportPath);
        $rep = $pdo->prepare(
            'INSERT INTO reports (analysis_id, investigator_id, file_path)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE file_path = VALUES(file_path), generated_at = CURRENT_TIMESTAMP'
        );
        $rep->execute([$analysisId, $investigatorId, $relReport]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function mark_analysis_failed(int $analysisId, string $message): void
{
    $stmt = db()->prepare(
        'UPDATE analyses SET status = ?, error_message = ?, completed_at = NOW() WHERE id = ?'
    );
    $stmt->execute(['failed', $message, $analysisId]);
}
