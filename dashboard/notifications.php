
<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/notifications.php';

require_login();

$userId = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Process notification actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        set_flash_message(
            'error',
            'Your session has expired. Please try again.'
        );

        redirect('/collabtower-app/dashboard/notifications.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'mark_all') {

        mark_all_notifications_as_read($pdo, $userId);

        set_flash_message(
            'success',
            'All notifications have been marked as read.'
        );

    } elseif ($action === 'mark_read') {

        $notificationId = filter_input(
            INPUT_POST,
            'notification_id',
            FILTER_VALIDATE_INT
        );

        if ($notificationId) {

            mark_notification_as_read(
                $pdo,
                $notificationId,
                $userId
            );

            set_flash_message(
                'success',
                'Notification marked as read.'
            );

        } else {

            set_flash_message(
                'error',
                'Invalid notification.'
            );
        }

    } else {

        set_flash_message(
            'error',
            'Invalid notification action.'
        );
    }

    redirect('/collabtower-app/dashboard/notifications.php');
}

// Fetch notifications.
$notifications = get_user_notifications(
    $pdo,
    $userId,
    50
);

$unreadCount = get_unread_notification_count(
    $pdo,
    $userId
);

$pageTitle = 'Notifications | Collab Tower';
$pageDescription = 'View your Collab Tower notifications and updates.';

require_once __DIR__ . '/../includes/header.php';

?>

<section class="min-h-screen bg-gray-50">

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        <?php display_flash_message(); ?>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">

            <div>

                <a
                    href="/collabtower-app/dashboard/home.php"
                    class="text-sm text-indigo-600 hover:text-indigo-800 font-medium"
                >
                    <i class="fas fa-arrow-left mr-2"></i>
                    Back to Dashboard
                </a>

                <h1 class="text-3xl font-bold text-gray-900 mt-5">
                    Notifications
                </h1>

                <p class="text-gray-600 mt-2">
                    Stay updated on your matches and conversations.
                </p>

            </div>

            <?php if ($unreadCount > 0): ?>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="mark_all"
                    >

                    <button
                        type="submit"
                        class="text-sm font-semibold text-indigo-600 hover:text-indigo-800"
                    >
                        <i class="fas fa-check-double mr-1"></i>
                        Mark all as read
                    </button>

                </form>

            <?php endif; ?>

        </div>

        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">

            <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">

                <h2 class="font-bold text-gray-900">
                    All Notifications
                </h2>

                <span class="text-sm text-gray-500">
                    <?= $unreadCount ?> unread
                </span>

            </div>

            <?php if (empty($notifications)): ?>

                <div class="px-6 py-16 text-center">

                    <div class="w-16 h-16 rounded-full bg-indigo-50 flex items-center justify-center mx-auto mb-5">

                        <i class="fas fa-bell text-2xl text-indigo-600"></i>

                    </div>

                    <h3 class="text-lg font-bold text-gray-900">
                        You're all caught up
                    </h3>

                    <p class="text-sm text-gray-500 mt-2">
                        New matches and messages will appear here.
                    </p>

                </div>

            <?php else: ?>

                <div class="divide-y divide-gray-100">

                    <?php foreach ($notifications as $notification): ?>

                        <div class="px-6 py-5 flex items-start gap-4 <?= !$notification['is_read'] ? 'bg-indigo-50/50' : 'bg-white' ?>">

                            <div class="w-11 h-11 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center flex-shrink-0">

                                <?php if ($notification['notification_type'] === 'message'): ?>

                                    <i class="fas fa-comment"></i>

                                <?php elseif ($notification['notification_type'] === 'mutual_match'): ?>

                                    <i class="fas fa-handshake"></i>

                                <?php else: ?>

                                    <i class="fas fa-bell"></i>

                                <?php endif; ?>

                            </div>

                            <div class="flex-1 min-w-0">

                                <div class="flex items-center gap-2 flex-wrap">

                                    <h3 class="font-semibold text-gray-900">
                                        <?= e($notification['title']) ?>
                                    </h3>

                                    <?php if (!$notification['is_read']): ?>

                                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span>

                                        <span class="text-xs font-medium text-indigo-600">
                                            New
                                        </span>

                                    <?php endif; ?>

                                </div>

                                <p class="text-sm text-gray-600 mt-1">
                                    <?= e($notification['message']) ?>
                                </p>

                                <p class="text-xs text-gray-400 mt-2">
                                    <?= date(
                                        'M j, Y \a\t g:i a',
                                        strtotime($notification['created_at'])
                                    ) ?>
                                </p>

                                <div class="flex items-center gap-4 mt-3">

                                    <?php
                                    $notificationLink = $notification['link'] ?? '';

                                    $validLink = (
                                        is_string($notificationLink) &&
                                        str_starts_with(
                                            $notificationLink,
                                            '/collabtower-app/'
                                        ) &&
                                        !str_starts_with(
                                            $notificationLink,
                                            '//'
                                        )
                                    );
                                    ?>

                                    <?php if ($validLink): ?>

                                        <a
                                            href="<?= e($notificationLink) ?>"
                                            class="text-sm font-semibold text-indigo-600 hover:text-indigo-800"
                                        >
                                            View
                                            <i class="fas fa-arrow-right ml-1"></i>
                                        </a>

                                    <?php endif; ?>

                                    <?php if (!$notification['is_read']): ?>

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION['csrf_token']) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="mark_read"
                                            >

                                            <input
                                                type="hidden"
                                                name="notification_id"
                                                value="<?= (int) $notification['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="text-sm text-gray-500 hover:text-indigo-600"
                                            >
                                                Mark as read
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
