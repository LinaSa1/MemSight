<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): void
{
    if (strpos($path, 'http') === 0) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    }
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function csrf_token(): string
{
    if (empty($_SESSION[CSRF_TOKEN_KEY])) {
        $_SESSION[CSRF_TOKEN_KEY] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_KEY];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION[CSRF_TOKEN_KEY])
        && hash_equals($_SESSION[CSRF_TOKEN_KEY], $token);
}

function log_action(?int $investigatorId, string $action, string $details = ''): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO analysis_logs (investigator_id, action, details, ip_address) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $investigatorId,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        // Logging must not break the main flow
    }
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function priority_badge_class(string $priority): string
{
    $map = [
        'Low' => 'badge-priority-low',
        'Medium' => 'badge-priority-medium',
        'High' => 'badge-priority-high',
        'Critical' => 'badge-priority-critical',
    ];
    return $map[$priority] ?? 'badge-priority-low';
}

function class_badge_class(string $predicted): string
{
    return strtolower($predicted) === 'malware' ? 'badge-malware' : 'badge-benign';
}

function status_badge(string $status): string
{
    $map = [
        'completed' => ['badge-status-completed', 'bi-check-circle-fill'],
        'processing' => ['badge-status-processing', 'bi-arrow-repeat'],
        'pending' => ['badge-status-pending', 'bi-hourglass-split'],
        'failed' => ['badge-status-failed', 'bi-x-circle-fill'],
    ];
    $key = strtolower($status);
    [$cls, $icon] = $map[$key] ?? ['badge-status-pending', 'bi-circle'];
    return '<span class="badge-status ' . $cls . '"><i class="bi ' . $icon . '"></i> ' . e(ucfirst($status)) . '</span>';
}

function integrity_badge(string $status): string
{
    $map = [
        'new' => ['badge-integrity-new', 'bi-plus-circle'],
        'matched' => ['badge-integrity-matched', 'bi-shield-check'],
        'modified' => ['badge-integrity-modified', 'bi-exclamation-triangle'],
    ];
    $key = strtolower($status);
    [$cls, $icon] = $map[$key] ?? ['badge-integrity-new', 'bi-hash'];
    return '<span class="badge-integrity ' . $cls . '"><i class="bi ' . $icon . '"></i> ' . e(ucfirst($status)) . '</span>';
}

function type_badge(?string $type): string
{
    if ($type === null || $type === '') {
        return '<span class="badge-type badge-type-none"><i class="bi bi-dash-circle"></i> —</span>';
    }
    $map = [
        'spyware' => ['badge-type-spyware', 'bi-eye'],
        'ransomware' => ['badge-type-ransomware', 'bi-lock'],
        'trojan' => ['badge-type-trojan', 'bi-bug'],
    ];
    $key = strtolower($type);
    [$cls, $icon] = $map[$key] ?? ['badge-type-none', 'bi-tag'];
    return '<span class="badge-type ' . $cls . '"><i class="bi ' . $icon . '"></i> ' . e($type) . '</span>';
}

function class_badge_html(string $predicted): string
{
    $isMalware = strtolower($predicted) === 'malware';
    $cls = $isMalware ? 'badge-malware' : 'badge-benign';
    $icon = $isMalware ? 'bi-virus' : 'bi-shield-check';
    return '<span class="' . $cls . '"><i class="bi ' . $icon . '"></i> ' . e($predicted) . '</span>';
}

function priority_badge_html(string $priority): string
{
    $icons = [
        'Low' => 'bi-arrow-down-circle',
        'Medium' => 'bi-dash-circle',
        'High' => 'bi-arrow-up-circle',
        'Critical' => 'bi-exclamation-octagon',
    ];
    $icon = $icons[$priority] ?? 'bi-flag';
    return '<span class="' . priority_badge_class($priority) . '"><i class="bi ' . $icon . '"></i> ' . e($priority) . '</span>';
}

function ensure_dirs(): void
{
    foreach ([UPLOAD_DIR, REPORT_DIR] as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }
}

function format_bytes(int $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    $size = (float) $bytes;
    while ($size >= 1024 && $i < count($units) - 1) {
        $size /= 1024;
        $i++;
    }
    return round($size, 2) . ' ' . $units[$i];
}

function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
