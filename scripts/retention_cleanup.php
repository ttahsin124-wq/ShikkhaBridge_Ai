<?php
// Deletes old logs we no longer need (see docs/PRIVACY_OPERATIONS.md). Run daily or weekly:
//   php scripts/retention_cleanup.php
if (PHP_SAPI !== 'cli') { exit('Run this from the command line.'); }
require __DIR__ . '/../app/bootstrap.php';

$rules = [
    'failed logins older than 30 days' =>
        'DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 30 DAY',
    'used or expired password-reset links older than 30 days' =>
        'DELETE FROM password_resets WHERE expires_at < NOW() - INTERVAL 30 DAY',
    'AI-assistant (MCP) access logs older than 365 days' =>
        'DELETE FROM mcp_calls WHERE created_at < NOW() - INTERVAL 365 DAY',
    'saved AI lesson-plan drafts older than ' . LessonPlanner::CACHE_DAYS . ' days' =>
        'DELETE FROM ai_drafts WHERE created_at < NOW() - INTERVAL ' . LessonPlanner::CACHE_DAYS . ' DAY',
];
foreach ($rules as $what => $sql) {
    echo 'Deleted ' . Database::execute($sql) . " $what\n";
}
