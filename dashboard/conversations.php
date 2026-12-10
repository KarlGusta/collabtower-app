
<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int) $_SESSION['user_id'];

// Automatically create conversations for all mutual matches.
$stmt = $pdo->prepare(
    'INSERT INTO conversations (match_id)
     SELECT id
     FROM matches
     WHERE match_status = "mutual"
       AND (
            startup_id = :startup_id
            OR creator_id = :creator_id
       )
     ON DUPLICATE KEY UPDATE match_id = VALUES(match_id)'
);

$stmt->execute([
    'startup_id' => $userId,
    'creator_id' => $userId
]);

// Fetch the user's conversations.
$stmt = $pdo->prepare(
    'SELECT
        c.id AS conversation_id,
        c.created_at AS conversation_created,

        other_user.id AS other_user_id,
        other_user.full_name,
        other_user.account_type,

        profile.profile_name,

        (
            SELECT message
            FROM messages
            WHERE conversation_id = c.id
            ORDER BY created_at DESC, id DESC
            LIMIT 1
        ) AS latest_message,

        (
            SELECT created_at
            FROM messages
            WHERE conversation_id = c.id
            ORDER BY created_at DESC, id DESC
            LIMIT 1
        ) AS latest_message_date,

        (
            SELECT sender_id
            FROM messages
            WHERE conversation_id = c.id
            ORDER BY created_at DESC, id DESC
            LIMIT 1
        ) AS latest_sender_id,

        (
            SELECT COUNT(*)
            FROM messages
            WHERE conversation_id = c.id
              AND sender_id != :sender_id
              AND read_at IS NULL
        ) AS unread_count

     FROM conversations c

     INNER JOIN matches m
        ON m.id = c.match_id

     INNER JOIN users other_user
        ON other_user.id = CASE
            WHEN m.startup_id = :current_startup_id
            THEN m.creator_id
            ELSE m.startup_id
        END

     LEFT JOIN user_profiles profile
        ON profile.user_id = other_user.id

     WHERE m.match_status = "mutual"
       AND (
            m.startup_id = :startup_id
            OR m.creator_id = :creator_id
       )

     ORDER BY
        COALESCE(
            (
                SELECT created_at
                FROM messages
                WHERE conversation_id = c.id
                ORDER BY created_at DESC, id DESC
                LIMIT 1
            ),
            c.created_at
        ) DESC'
);

$stmt->execute([
    'sender_id' => $userId,
    'current_startup_id' => $userId,
    'startup_id' => $userId,
    'creator_id' => $userId
]);

$conversations = $stmt->fetchAll();

$pageTitle = 'Conversations';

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
                Conversations
            </h1>

            <p class="text-sm text-slate-500 mt-2">
                Your conversations with mutual collaboration matches.
            </p>

        </div>

        <a
            href="/collabtower-app/dashboard/matches.php"
            class="inline-flex items-center justify-center gap-2 bg-brand-600 hover:bg-brand-700 text-white font-semibold px-5 py-3 rounded-xl transition"
        >
            <i class="fas fa-plus"></i>
            Find Collaborators
        </a>

    </div>

    <!-- Inbox Container -->
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">

        <!-- Inbox Header -->
        <div class="px-5 sm:px-7 py-5 border-b border-slate-200">

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

                <div>

                    <div class="flex items-center gap-3">

                        <h2 class="text-lg font-bold text-slate-900">
                            Your Inbox
                        </h2>

                        <span class="bg-brand-50 text-brand-700 text-xs font-bold px-3 py-1 rounded-full">
                            <?= count($conversations) ?>
                            <?= count($conversations) === 1 ? 'conversation' : 'conversations' ?>
                        </span>

                    </div>

                    <p class="text-sm text-slate-500 mt-1">
                        Messages from people who want to collaborate with you.
                    </p>

                </div>

            </div>

            <!-- Search -->
            <div class="relative mt-5">

                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>

                <input
                    type="search"
                    id="conversation-search"
                    placeholder="Search conversations..."
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-11 pr-4 py-3 text-sm outline-none focus:bg-white focus:border-brand-400 focus:ring-2 focus:ring-brand-100 transition"
                >

            </div>

        </div>

        <!-- Conversation List Header -->
        <div class="hidden sm:flex items-center justify-between px-7 py-3 bg-slate-50 border-b border-slate-100">

            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">
                All conversations
            </p>

            <p class="text-xs text-slate-400">
                Recent activity
            </p>

        </div>

        <?php if (empty($conversations)): ?>

            <!-- Empty State -->
            <div class="px-6 py-20 text-center">

                <div class="w-16 h-16 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center mx-auto mb-5">

                    <i class="fas fa-inbox text-2xl"></i>

                </div>

                <h3 class="text-xl font-bold text-slate-900">
                    Your inbox is empty
                </h3>

                <p class="text-sm text-slate-500 max-w-md mx-auto mt-2 leading-relaxed">
                    Your conversations will appear here when you and another startup or creator mutually express interest in collaborating.
                </p>

                <a
                    href="/collabtower-app/dashboard/matches.php"
                    class="inline-flex items-center gap-2 mt-7 bg-brand-600 hover:bg-brand-700 text-white font-semibold px-6 py-3 rounded-xl transition"
                >
                    <i class="fas fa-users"></i>
                    Discover Matches
                </a>

            </div>

        <?php else: ?>

            <!-- Conversation Rows -->
            <div id="conversation-list" class="divide-y divide-slate-100">

                <?php foreach ($conversations as $conversation): ?>

                    <?php

                    $displayName = $conversation['profile_name']
                        ?: $conversation['full_name'];

                    $unreadCount = (int) $conversation['unread_count'];

                    $isUnread = $unreadCount > 0;

                    $latestMessage = $conversation['latest_message']
                        ?: 'Start your conversation...';

                    $latestDate = $conversation['latest_message_date'];

                    $messageTime = $latestDate
                        ? date(
                            date('Y-m-d') === date('Y-m-d', strtotime($latestDate))
                                ? 'g:i A'
                                : 'M j',
                            strtotime($latestDate)
                        )
                        : '';

                    $searchText = strtolower(
                        $displayName . ' ' .
                        $conversation['full_name'] . ' ' .
                        $conversation['account_type'] . ' ' .
                        $latestMessage
                    );

                    ?>

                    <a
                        href="/collabtower-app/dashboard/chat.php?id=<?= (int) $conversation['conversation_id'] ?>"
                        class="conversation-row flex items-center gap-3 sm:gap-4 px-4 sm:px-7 py-5 hover:bg-slate-50 transition group"
                        data-search="<?= e($searchText) ?>"
                    >

                        <!-- Avatar -->
                        <div class="w-12 h-12 sm:w-13 sm:h-13 rounded-full bg-brand-100 text-brand-700 flex items-center justify-center font-bold text-lg flex-shrink-0">

                            <?= e(strtoupper(substr($conversation['full_name'], 0, 1))) ?>

                        </div>

                        <!-- Conversation Details -->
                        <div class="flex-1 min-w-0">

                            <div class="flex flex-wrap items-center gap-2">

                                <h3 class="text-sm sm:text-base <?= $isUnread ? 'font-extrabold text-slate-900' : 'font-semibold text-slate-800' ?> truncate">

                                    <?= e($displayName) ?>

                                </h3>

                                <span class="hidden sm:inline-flex text-xs bg-green-50 text-green-700 px-2 py-1 rounded-full font-semibold">
                                    Mutual Match
                                </span>

                            </div>

                            <div class="flex items-center gap-2 mt-1">

                                <span class="text-xs text-slate-500 capitalize">
                                    <?= e($conversation['account_type']) ?>
                                </span>

                                <span class="text-slate-300 text-xs">
                                    &bull;
                                </span>

                                <span class="text-xs text-slate-400">
                                    Connected
                                </span>

                            </div>

                            <p class="text-sm <?= $isUnread ? 'font-semibold text-slate-700' : 'text-slate-500' ?> mt-2 truncate">

                                <?= e($latestMessage) ?>

                            </p>

                        </div>

                        <!-- Date and Unread Count -->
                        <div class="flex flex-col items-end gap-2 flex-shrink-0">

                            <span class="text-xs <?= $isUnread ? 'font-bold text-brand-600' : 'text-slate-400' ?>">
                                <?= e($messageTime) ?>
                            </span>

                            <?php if ($isUnread): ?>

                                <span class="bg-brand-600 text-white text-xs font-bold rounded-full min-w-5 h-5 px-1 flex items-center justify-center">
                                    <?= $unreadCount > 99 ? '99+' : $unreadCount ?>
                                </span>

                            <?php else: ?>

                                <i class="fas fa-chevron-right text-slate-300 text-xs group-hover:text-brand-600 transition"></i>

                            <?php endif; ?>

                        </div>

                    </a>

                <?php endforeach; ?>

            </div>

            <!-- No Search Results -->
            <div id="no-search-results" class="hidden px-6 py-14 text-center">

                <i class="fas fa-search text-2xl text-slate-300"></i>

                <h3 class="font-bold text-slate-800 mt-4">
                    No conversations found
                </h3>

                <p class="text-sm text-slate-500 mt-1">
                    Try searching with a different name or message.
                </p>

            </div>

        <?php endif; ?>

    </div>

    <!-- Inbox Information -->
    <div class="flex items-center justify-center gap-2 text-xs text-slate-400 mt-6">

        <i class="fas fa-shield-alt"></i>

        Your conversations are private and only visible to matched participants.

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('conversation-search');
    const conversationRows = document.querySelectorAll('.conversation-row');
    const noResults = document.getElementById('no-search-results');

    if (!searchInput) {
        return;
    }

    searchInput.addEventListener('input', function () {

        const query = this.value.toLowerCase().trim();

        let visibleCount = 0;

        conversationRows.forEach(function (row) {

            const searchText = row.dataset.search || '';

            const matches = searchText.includes(query);

            row.classList.toggle('hidden', !matches);

            if (matches) {
                visibleCount++;
            }

        });

        if (noResults) {
            noResults.classList.toggle(
                'hidden',
                visibleCount > 0
            );
        }

    });

});
</script>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>
