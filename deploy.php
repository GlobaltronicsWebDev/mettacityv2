<?php

/**
 * GitHub Webhook Auto-Deployment Script
 *
 * Disabled by default. Prefer CI/SSH deployment.
 * To explicitly enable (not recommended on shared hosting), set:
 * - DEPLOY_WEBHOOK_ENABLED=true
 * - DEPLOY_WEBHOOK_SECRET
 * - DEPLOY_REPO_PATH
 * - DEPLOY_BRANCH (optional, defaults to main)
 */

http_response_code(403);
header('Content-Type: text/plain; charset=UTF-8');

if (PHP_SAPI !== 'cli' && getenv('DEPLOY_WEBHOOK_ENABLED') !== 'true') {
    echo 'Deployment webhook is disabled.';
    exit;
}

$secretToken = (string) getenv('DEPLOY_WEBHOOK_SECRET');
$repoPath = (string) getenv('DEPLOY_REPO_PATH');
$branch = (string) (getenv('DEPLOY_BRANCH') ?: 'main');
$logFile = __DIR__ . '/deploy.log';

$logMessage = static function (string $message) use ($logFile): void {
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] {$message}\n", FILE_APPEND);
};

if ($secretToken === '' || $repoPath === '') {
    http_response_code(503);
    echo 'Deployment webhook is not configured.';
    exit;
}

$payload = file_get_contents('php://input') ?: '';
$signature = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
$hash = 'sha256=' . hash_hmac('sha256', $payload, $secretToken);

if ($signature === '' || !hash_equals($hash, $signature)) {
    http_response_code(403);
    echo 'Invalid signature';
    exit;
}

$data = json_decode($payload, true);
if (!is_array($data)) {
    http_response_code(400);
    echo 'Invalid payload';
    exit;
}

$logMessage('=== Deployment Started ===');
$logMessage('Branch: ' . ($data['ref'] ?? 'unknown'));
$logMessage('Pusher: ' . ($data['pusher']['name'] ?? 'unknown'));

if (($data['ref'] ?? '') !== 'refs/heads/' . $branch) {
    $logMessage('Skipped: Not the target branch');
    echo json_encode(['status' => 'skipped', 'message' => 'Not the target branch']);
    exit;
}

if (!is_dir($repoPath) || !chdir($repoPath)) {
    $logMessage('Repository path not found or inaccessible');
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Repository path not found']);
    exit;
}

$output = [];
$returnVar = 0;
exec('git pull origin ' . escapeshellarg($branch) . ' 2>&1', $output, $returnVar);

$logMessage('Git Pull Output:');
foreach ($output as $line) {
    $logMessage('  ' . $line);
}

if ($returnVar !== 0) {
    $logMessage('Git pull failed');
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Git pull failed']);
    exit;
}

$commands = [
    'php artisan config:clear',
    'php artisan cache:clear',
    'php artisan route:clear',
    'php artisan view:clear',
    'php artisan config:cache',
    'php artisan route:cache',
    'php artisan view:cache',
];

foreach ($commands as $command) {
    $cmdOutput = [];
    $cmdReturn = 0;
    exec($command . ' 2>&1', $cmdOutput, $cmdReturn);
    $logMessage('Running: ' . $command);
    $logMessage($cmdReturn === 0 ? '  Success' : '  Failed: ' . implode("\n", $cmdOutput));
}

$logMessage('=== Deployment Completed ===');
echo json_encode(['status' => 'success', 'message' => 'Deployment completed']);
