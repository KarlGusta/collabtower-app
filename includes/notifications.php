
<?php

/**
 * Create a notification for a user.
 */
function create_notification(
    PDO $pdo,
    int $userId,
    string $type,
    string $title,
    string $message,
    ?string $link = null
): bool {

    $stmt = $pdo->prepare(
        'INSERT INTO notifications (
            user_id,
            notification_type,
            title,
            message,
            link
        ) VALUES (
            :user_id,
            :type,
            :title,
            :message,
            :link
        )'
    );

    return $stmt->execute([
        'user_id' => $userId,
        'type' => $type,
        'title' => $title,
        'message' => $message,
        'link' => $link
    ]);
}


/**
 * Count unread notifications.
 */
function get_unread_notification_count(
    PDO $pdo,
    int $userId
): int {

    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM notifications
         WHERE user_id = :user_id
           AND is_read = 0'
    );

    $stmt->execute([
        'user_id' => $userId
    ]);

    return (int) $stmt->fetchColumn();
}


/**
 * Retrieve recent notifications.
 */
function get_user_notifications(
    PDO $pdo,
    int $userId,
    int $limit = 10
): array {

    $limit = max(1, min(50, $limit));

    $stmt = $pdo->prepare(
        'SELECT
            id,
            notification_type,
            title,
            message,
            link,
            is_read,
            created_at
         FROM notifications
         WHERE user_id = :user_id
         ORDER BY created_at DESC, id DESC
         LIMIT ' . $limit
    );

    $stmt->execute([
        'user_id' => $userId
    ]);

    return $stmt->fetchAll();
}


/**
 * Mark one notification as read.
 */
function mark_notification_as_read(
    PDO $pdo,
    int $notificationId,
    int $userId
): bool {

    $stmt = $pdo->prepare(
        'UPDATE notifications
         SET is_read = 1
         WHERE id = :notification_id
           AND user_id = :user_id'
    );

    $stmt->execute([
        'notification_id' => $notificationId,
        'user_id' => $userId
    ]);

    return $stmt->rowCount() > 0;
}


/**
 * Mark all notifications as read.
 */
function mark_all_notifications_as_read(
    PDO $pdo,
    int $userId
): bool {

    $stmt = $pdo->prepare(
        'UPDATE notifications
         SET is_read = 1
         WHERE user_id = :user_id
           AND is_read = 0'
    );

    return $stmt->execute([
        'user_id' => $userId
    ]);
}
