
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

$pageTitle = 'Conversations | Collab Tower';
$pageDescription = 'Connect with your mutual collaboration matches.';

require_once __DIR__ . '/../includes/header.php';

?>

<section class="min-h-screen bg-gray-50">

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        <?php display_flash_message(); ?>

        <div class="mb-8">

            <a
                href="/collabtower-app/dashboard/home.php"
                class="text-sm text-indigo-600 hover:text-indigo-800 font-medium"
            >
                <i class="fas fa-arrow-left mr-2"></i>
                Back to Dashboard
            </a>

            <h1 class="text-3xl font-bold text-gray-900 mt-5">
                Your Conversations
            </h1>

            <p class="text-gray-600 mt-2">
                Connect with startups and creators who have mutually expressed interest in working with you.
            </p>

        </div>

        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">

            <div class="px-6 py-5 border-b border-gray-100">

                <h2 class="font-bold text-gray-900">
                    Mutual Connections
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    <?= count($conversations) ?> conversations
                </p>

            </div>

            <?php if (empty($conversations)): ?>

                <div class="px-6 py-16 text-center">

                    <div class="w-16 h-16 rounded-full bg-indigo-50 flex items-center justify-center mx-auto mb-5">

                        <i class="fas fa-comments text-2xl text-indigo-600"></i>

                    </div>

                    <h3 class="text-lg font-bold text-gray-900">
                        No conversations yet
                    </h3>

                    <p class="text-sm text-gray-600 max-w-md mx-auto mt-2">
                        When you and another user both express interest in working together, your conversation will appear here.
                    </p>

                    <a
                        href="/collabtower-app/dashboard/matches.php"
                        class="inline-flex items-center gap-2 mt-6 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-5 py-3 rounded-lg transition"
                    >
                        <i class="fas fa-users"></i>
                        Discover Matches
                    </a>

                </div>

            <?php else: ?>

                <div class="divide-y divide-gray-100">

                    <?php foreach ($conversations as $conversation): ?>

                        <a
                            href="/collabtower-app/dashboard/chat.php?id=<?= (int) $conversation['conversation_id'] ?>"
                            class="flex items-center gap-4 px-6 py-5 hover:bg-gray-50 transition"
                        >

                            <div class="w-12 h-12 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold text-lg flex-shrink-0">

                                <?= e(strtoupper(substr(
                                    $conversation['full_name'],
                                    0,
                                    1
                                ))) ?>

                            </div>

                            <div class="flex-1 min-w-0">

                                <div class="flex flex-wrap items-center gap-2">

                                    <h3 class="font-semibold text-gray-900 truncate">

                                        <?= e(
                                            $conversation['profile_name']
                                            ?: $conversation['full_name']
                                        ) ?>

                                    </h3>

                                    <span class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded-full">
                                        Mutual Match
                                    </span>

                                </div>

                                <p class="text-xs text-gray-500 mt-1 capitalize">
                                    <?= e($conversation['account_type']) ?>
                                </p>

                                <p class="text-sm text-gray-500 mt-2 truncate">

                                    <?= !empty($conversation['latest_message'])
                                        ? e($conversation['latest_message'])
                                        : 'Start your conversation...' ?>

                                </p>

                            </div>

                            <div class="flex flex-col items-end gap-2 flex-shrink-0">

                                <?php if (!empty($conversation['latest_message_date'])): ?>

                                    <span class="text-xs text-gray-400">
                                        <?= date(
                                            'M j, Y',
                                            strtotime($conversation['latest_message_date'])
                                        ) ?>
                                    </span>

                                <?php endif; ?>

                                <?php if ((int) $conversation['unread_count'] > 0): ?>

                                    <span class="bg-indigo-600 text-white text-xs font-bold rounded-full min-w-5 h-5 px-1 flex items-center justify-center">
                                        <?= (int) $conversation['unread_count'] ?>
                                    </span>

                                <?php endif; ?>

                                <i class="fas fa-chevron-right text-gray-400 text-sm"></i>

                            </div>

                        </a>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
