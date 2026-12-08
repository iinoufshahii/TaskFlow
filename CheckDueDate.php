<?php
// Generate one-day and seven-day reminders for the signed-in user or all users from the CLI scheduler.
date_default_timezone_set('Asia/Kuala_Lumpur');

$isCli = PHP_SAPI === 'cli';
$userId = null;
if (!$isCli) {
    session_start();
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        exit('Please sign in to check reminders.');
    }
    $userId = (int) $_SESSION['user_id'];
}

include 'TaskFlowDB.php';

$oneDayAway = date('Y-m-d', strtotime('+1 day'));
$sevenDaysAway = date('Y-m-d', strtotime('+7 days'));
$sql = "SELECT id, task_name, due_date, users_id
        FROM tasks
        WHERE due_date IN (?, ?) AND status <> 'Completed'";
if (!$isCli) {
    $sql .= ' AND users_id = ?';
}
$sql .= ' ORDER BY due_date, id';

$taskStatement = $conn->prepare($sql);
if ($isCli) {
    $taskStatement->bind_param('ss', $oneDayAway, $sevenDaysAway);
} else {
    $taskStatement->bind_param('ssi', $oneDayAway, $sevenDaysAway, $userId);
}
$taskStatement->execute();
$tasks = $taskStatement->get_result();
$createdCount = 0;
$existingCount = 0;

while ($task = $tasks->fetch_assoc()) {
    if ($task['due_date'] === $oneDayAway) {
        $message = "Reminder: Your task '{$task['task_name']}' is due tomorrow. 📅";
    } else {
        $message = "Reminder: Your task '{$task['task_name']}' is due in 7 days. 🗓️";
    }
    $taskUserId = (int) $task['users_id'];

    $checkStatement = $conn->prepare(
        'SELECT id FROM notifications WHERE users_id = ? AND message = ? LIMIT 1'
    );
    $checkStatement->bind_param('is', $taskUserId, $message);
    $checkStatement->execute();
    $checkStatement->store_result();

    if ($checkStatement->num_rows === 0) {
        $insertStatement = $conn->prepare(
            "INSERT INTO notifications (title, message, created_at, users_id)
             VALUES ('Task Reminder', ?, NOW(), ?)"
        );
        $insertStatement->bind_param('si', $message, $taskUserId);
        $insertStatement->execute();
        $insertStatement->close();
        $createdCount++;
    } else {
        $existingCount++;
    }

    $checkStatement->close();
}

$taskStatement->close();
$conn->close();

if ($isCli) {
    echo "Reminder check complete. Created: $createdCount; already present: $existingCount." . PHP_EOL;
} else {
    echo "Reminder check complete. Created: $createdCount; already present: $existingCount.";
}
?>
