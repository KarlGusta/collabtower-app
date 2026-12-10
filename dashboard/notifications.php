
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

$pageTitle = 'Notifications';

require_once __DIR__ . '/../includes/dashboard-header.php';

?>

<div class="max-w-7xl mx-auto">

    <?php display_flash_message(); ?>

    <!-- Page Heading -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-7">

        <div>

            <p class="text-sm font-semibold text-brand-600 uppercase tracking-wide">
                Workspace
            </p>

            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1">
                Notifications
            </h1>

            <p class="text-sm text-slate-500 mt-2">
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
                    class="inline-flex items-center justify-center gap-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold px-5 py-3 rounded-xl transition"
                >
                    <i class="fas fa-check-double text-brand-600"></i>
                    Mark all as read
                </button>

            </form>

        <?php endif; ?>

    </div>

    <!-- Notifications Container -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">

        <!-- Notifications Header -->
        <div class="px-5 sm:px-7 py-5 border-b border-slate-200">

            <div class="flex items-center justify-between gap-4">

                <div>

                    <h2 class="text-lg font-bold text-slate-900">
                        All Notifications
                    </h2>

                    <p class="text-sm text-slate-500 mt-1">
                        Your latest account activity and updates.
                    </p>

                </div>

                <div class="text-right flex-shrink-0">

                    <p class="text-2xl font-bold text-brand-600 tabular-nums">
                        <?= (int) $unreadCount ?>
                    </p>

                    <p class="text-xs text-slate-400">
                        Unread
                    </p>

                </div>

            </div>

        </div>

        <?php if (empty($notifications)): ?>

            <!-- Empty State -->
            <div class="px-6 py-20 text-center">

                <div class="w-16 h-16 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center mx-auto mb-5">

                    <i class="fas fa-bell text-2xl"></i>

                </div>

                <h3 class="text-xl font-bold text-slate-900">
                    You're all caught up
                </h3>

                <p class="text-sm text-slate-500 max-w-md mx-auto mt-2">
                    New matches, messages and account updates will appear here.
                </p>

                <a
                    href="/collabtower-app/dashboard/home.php"
                    class="inline-flex items-center gap-2 mt-7 text-brand-600 hover:text-brand-700 font-semibold text-sm"
                >
                    Return to Dashboard
                    <i class="fas fa-arrow-right"></i>
                </a>

            </div>

        <?php else: ?>

            <!-- Notification List -->
            <div class="divide-y divide-slate-100">

                <?php foreach ($notifications as $notification): ?>

                    <?php

                    $isRead = (bool) $notification['is_read'];

                    $type = $notification['notification_type'];

                    if ($type === 'message') {

                        $icon = 'fa-comment-dots';
                        $iconBackground = 'bg-blue-50';
                        $iconColor = 'text-blue-600';

                    } elseif ($type === 'mutual_match') {

                        $icon = 'fa-handshake';
                        $iconBackground = 'bg-green-50';
                        $iconColor = 'text-green-600';

                    } else {

                        $icon = 'fa-bell';
                        $iconBackground = 'bg-brand-50';
                        $iconColor = 'text-brand-600';

                    }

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

                    <div class="px-5 sm:px-7 py-5 flex items-start gap-4 transition <?= !$isRead ? 'bg-brand-50/40' : 'bg-white' ?>">

                        <!-- Notification Icon -->
                        <div class="w-11 h-11 rounded-xl <?= $iconBackground ?> <?= $iconColor ?> flex items-center justify-center flex-shrink-0">

                            <i class="fas <?= $icon ?> text-lg"></i>

                        </div>

                        <!-- Notification Content -->
                        <div class="flex-1 min-w-0">

                            <div class="flex items-center gap-2 flex-wrap">

                                <h3 class="<?= !$isRead ? 'font-bold text-slate-900' : 'font-semibold text-slate-800' ?> text-sm sm:text-base">

                                    <?= e($notification['title']) ?>

                                </h3>

                                <?php if (!$isRead): ?>

                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-600">

                                        <span class="w-2 h-2 rounded-full bg-brand-600"></span>

                                        New

                                    </span>

                                <?php endif; ?>

                            </div>

                            <p class="text-sm text-slate-600 mt-1 leading-relaxed">
                                <?= e($notification['message']) ?>
                            </p>

                            <p class="text-xs text-slate-400 mt-2">
                                <i class="far fa-clock mr-1"></i>

                                <?= date(
                                    'M j, Y \a\t g:i a',
                                    strtotime($notification['created_at'])
                                ) ?>
                            </p>

                            <!-- Notification Actions -->
                            <div class="flex items-center gap-5 flex-wrap mt-3">

                                <?php if ($validLink): ?>

                                    <a
                                        href="<?= e($notificationLink) ?>"
                                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-600 hover:text-brand-700 transition"
                                    >
                                        View
                                        <i class="fas fa-arrow-right text-xs"></i>
                                    </a>

                                <?php endif; ?>

                                <?php if (!$isRead): ?>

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
                                            class="text-sm font-medium text-slate-500 hover:text-brand-600 transition"
                                        >
                                            Mark as read
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="text-xs text-slate-400">
                                        <i class="fas fa-check mr-1"></i>
                                        Read
                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- List Footer -->
            <div class="px-5 sm:px-7 py-4 bg-slate-50 border-t border-slate-100">

                <p class="text-xs text-slate-400 text-center">
                    Showing your latest <?= count($notifications) ?> notifications.
                </p>

            </div>

        <?php endif; ?>

    </div>

    <!-- Privacy Note -->
    <div class="flex items-center justify-center gap-2 text-xs text-slate-400 mt-6">

        <i class="fas fa-shield-alt"></i>

        Your account notifications are private.

    </div>

</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>
