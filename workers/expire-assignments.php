<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

$hours = max(1, min(168, (int) app_setting('developer_accept_hours', '24')));
$pdo = db();
$query = $pdo->prepare("SELECT a.id,a.project_id,a.developer_id,a.role,p.student_id,p.title FROM assignments a JOIN projects p ON p.id=a.project_id WHERE a.status='pending' AND a.assigned_at<DATE_SUB(NOW(),INTERVAL ? HOUR)");
$query->execute([$hours]);
$expired = 0;
$errors = 0;
foreach ($query->fetchAll() as $assignment) {
    $pdo->beginTransaction();
    try {
        $claim = $pdo->prepare("UPDATE assignments SET status='declined',ended_at=NOW(),decline_reason='No response within the assignment window' WHERE id=? AND status='pending'");
        $claim->execute([$assignment['id']]);
        if ($claim->rowCount() !== 1) {
            $pdo->rollBack();
            continue;
        }
        if ($assignment['role'] === 'lead') {
            $activeLead = $pdo->prepare("SELECT COUNT(*) FROM assignments WHERE project_id=? AND role='lead' AND status='accepted'");
            $activeLead->execute([$assignment['project_id']]);
            if ((int) $activeLead->fetchColumn() === 0) {
                $pdo->prepare("UPDATE projects SET status='paid' WHERE id=? AND status='assigned'")->execute([$assignment['project_id']]);
            }
        }
        $pdo->prepare("INSERT INTO project_events (project_id,actor_id,event_type,note) VALUES (?,NULL,'assignment_expired',?)")
            ->execute([$assignment['project_id'], 'Developer did not respond within ' . $hours . ' hours. The project is back in the assignment queue.']);
        $pdo->commit();
        notify_user((int) $assignment['student_id'], 'Assignment needs attention', 'The assignment window expired for ' . $assignment['title'] . '. The team is arranging the next step.', 'assignment_expired');
        $admins = $pdo->query("SELECT id FROM users WHERE role IN ('super_admin','admin') AND status='active'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $adminId) {
            notify_user((int) $adminId, 'Developer assignment expired', $assignment['title'] . ' is back in the assignment queue.', 'assignment_expired');
        }
        audit('assignment_expired', 'assignment', (int)$assignment['id'], ['status' => 'pending'], ['status' => 'declined']);
        $expired++;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Assignment expiry failed for #' . $assignment['id'] . ': ' . $exception->getMessage());
        $errors++;
    }
}
fwrite(STDOUT, "Assignment expiry finished. Expired: $expired; errors: $errors.\n");
if ($errors > 0) {
    exit(1);
}
