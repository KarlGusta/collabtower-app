
<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/notifications.php';

require_login();

$userId = (int) $_SESSION['user_id'];

$conversationId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$conversationId) {
    redirect('/collabtower-app/dashboard/conversations.php');
}

// Verify conversation access.
$stmt = $pdo->prepare(
    'SELECT
        c.id,
        m.startup_id,
        m.creator_id,
        startup.full_name AS startup_name,
        creator.full_name AS creator_name,
        startup_profile.profile_name AS startup_profile_name,
        creator_profile.profile_name AS creator_profile_name

     FROM conversations c

     INNER JOIN matches m
        ON m.id = c.match_id

     INNER JOIN users startup
        ON startup.id = m.startup_id

     INNER JOIN users creator
        ON creator.id = m.creator_id

     LEFT JOIN user_profiles startup_profile
        ON startup_profile.user_id = startup.id

     LEFT JOIN user_profiles creator_profile
        ON creator_profile.user_id = creator.id

     WHERE c.id = :conversation_id
       AND m.match_status = "mutual"
       AND (
            m.startup_id = :startup_id
            OR m.creator_id = :creator_id
       )

     LIMIT 1'
);

$stmt->execute([
    'conversation_id' => $conversationId,
    'startup_id' => $userId,
    'creator_id' => $userId
]);

$conversation = $stmt->fetch();

if (!$conversation) {

    set_flash_message(
        'error',
        'Conversation not found or you do not have permission to access it.'
    );

    redirect('/collabtower-app/dashboard/conversations.php');
}

// Identify the other participant.
$isStartup = (int) $conversation['startup_id'] === $userId;

$otherUserId = $isStartup
    ? (int) $conversation['creator_id']
    : (int) $conversation['startup_id'];

$otherUserName = $isStartup
    ? ($conversation['creator_profile_name'] ?: $conversation['creator_name'])
    : ($conversation['startup_profile_name'] ?: $conversation['startup_name']);

$otherAccountType = $isStartup ? 'Creator' : 'Startup';

// Create CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Process message submission.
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

        redirect(
            '/collabtower-app/dashboard/chat.php?id=' . $conversationId
        );
    }

    $message = trim($_POST['message'] ?? '');

    if ($message === '') {

        set_flash_message(
            'error',
            'Please enter a message before sending.'
        );

    } elseif (strlen($message) > 5000) {

        set_flash_message(
            'error',
            'Your message cannot exceed 5,000 characters.'
        );

    } else {

        try {

            $pdo->beginTransaction();

            // Lock and verify the conversation.
            $stmt = $pdo->prepare(
                'SELECT c.id
                 FROM conversations c
                 INNER JOIN matches m
                    ON m.id = c.match_id
                 WHERE c.id = :conversation_id
                   AND m.match_status = "mutual"
                   AND (
                        m.startup_id = :startup_id
                        OR m.creator_id = :creator_id
                   )
                 FOR UPDATE'
            );

            $stmt->execute([
                'conversation_id' => $conversationId,
                'startup_id' => $userId,
                'creator_id' => $userId
            ]);

            if (!$stmt->fetch()) {
                throw new RuntimeException('Conversation access denied.');
            }

            // Save the message.
            $stmt = $pdo->prepare(
                'INSERT INTO messages (
                    conversation_id,
                    sender_id,
                    message
                ) VALUES (
                    :conversation_id,
                    :sender_id,
                    :message
                )'
            );

            $stmt->execute([
                'conversation_id' => $conversationId,
                'sender_id' => $userId,
                'message' => $message
            ]);

            // Update conversation activity.
            $stmt = $pdo->prepare(
                'UPDATE conversations
                 SET updated_at = CURRENT_TIMESTAMP
                 WHERE id = :conversation_id'
            );

            $stmt->execute([
                'conversation_id' => $conversationId
            ]);

            $pdo->commit();

            // Notify the other participant.
            try {

                create_notification(
                    $pdo,
                    $otherUserId,
                    'message',
                    'New message from ' . $_SESSION['user_name'],
                    'You received a new message from ' . $_SESSION['user_name'] . '.',
                    '/collabtower-app/dashboard/chat.php?id=' . $conversationId
                );

            } catch (Throwable $notificationError) {

                error_log(
                    'Message notification failed: ' .
                    $notificationError->getMessage()
                );

            }

            set_flash_message(
                'success',
                'Your message has been sent.'
            );

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            set_flash_message(
                'error',
                'Unable to send your message. Please try again.'
            );
        }
    }

    redirect(
        '/collabtower-app/dashboard/chat.php?id=' . $conversationId
    );
}

// Mark received messages as read.
$stmt = $pdo->prepare(
    'UPDATE messages
     SET read_at = CURRENT_TIMESTAMP
     WHERE conversation_id = :conversation_id
       AND sender_id != :sender_id
       AND read_at IS NULL'
);

$stmt->execute([
    'conversation_id' => $conversationId,
    'sender_id' => $userId
]);

// Fetch messages.
$stmt = $pdo->prepare(
    'SELECT
        m.id,
        m.sender_id,
        m.message,
        m.read_at,
        m.created_at,
        u.full_name AS sender_name

     FROM messages m

     INNER JOIN users u
        ON u.id = m.sender_id

     WHERE m.conversation_id = :conversation_id

     ORDER BY m.created_at ASC, m.id ASC'
);

$stmt->execute([
    'conversation_id' => $conversationId
]);

$messages = $stmt->fetchAll();

$pageTitle = 'Chat with ' . $otherUserName . ' | Collab Tower';
$pageDescription = 'Continue your mutual collaboration conversation.';

require_once __DIR__ . '/../includes/header.php';

?>

<section class="min-h-screen bg-gray-50">

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <?php display_flash_message(); ?>

        <a
            href="/collabtower-app/dashboard/conversations.php"
            class="inline-flex items-center gap-2 text-sm text-indigo-600 hover:text-indigo-800 font-medium mb-6"
        >
            <i class="fas fa-arrow-left"></i>
            Back to Conversations
        </a>

        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">

            <div class="px-5 sm:px-6 py-5 border-b border-gray-100 flex items-center gap-4">

                <div class="w-12 h-12 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold text-lg flex-shrink-0">
                    <?= e(strtoupper(substr($otherUserName, 0, 1))) ?>
                </div>

                <div class="flex-1 min-w-0">

                    <h1 class="font-bold text-gray-900 truncate">
                        <?= e($otherUserName) ?>
                    </h1>

                    <p class="text-sm text-gray-500">
                        <?= e($otherAccountType) ?> · Mutual Match
                    </p>

                </div>

                <span class="text-xs font-semibold bg-green-100 text-green-700 px-3 py-1 rounded-full">
                    Connected
                </span>

            </div>

            <div
                id="chat-messages"
                class="h-[480px] overflow-y-auto p-5 sm:p-6 space-y-5 bg-gray-50"
            >

                <?php if (empty($messages)): ?>

                    <div class="h-full flex flex-col items-center justify-center text-center">

                        <div class="w-14 h-14 rounded-full bg-indigo-100 flex items-center justify-center mb-4">
                            <i class="fas fa-comments text-xl text-indigo-600"></i>
                        </div>

                        <h2 class="font-semibold text-gray-900">
                            Start your conversation
                        </h2>

                        <p class="text-sm text-gray-500 mt-2 max-w-sm">
                            You both expressed interest in collaborating. Introduce yourself and discuss how you can work together.
                        </p>

                    </div>

                <?php else: ?>

                    <?php foreach ($messages as $message): ?>

                        <?php $isMine = (int) $message['sender_id'] === $userId; ?>

                        <div class="flex <?= $isMine ? 'justify-end' : 'justify-start' ?>">

                            <div class="max-w-[85%] sm:max-w-[75%]">

                                <?php if (!$isMine): ?>

                                    <p class="text-xs text-gray-500 mb-1 ml-1">
                                        <?= e($message['sender_name']) ?>
                                    </p>

                                <?php endif; ?>

                                <div class="<?= $isMine
                                    ? 'bg-indigo-600 text-white rounded-2xl rounded-br-sm'
                                    : 'bg-white border border-gray-200 text-gray-800 rounded-2xl rounded-bl-sm' ?> px-4 py-3 shadow-sm">

                                    <p class="text-sm whitespace-pre-wrap break-words"><?= e($message['message']) ?></p>

                                </div>

                                <div class="flex items-center gap-2 mt-1 px-1 <?= $isMine ? 'justify-end' : 'justify-start' ?>">

                                    <span class="text-xs text-gray-400">
                                        <?= date('M j, g:i a', strtotime($message['created_at'])) ?>
                                    </span>

                                    <?php if ($isMine && $message['read_at']): ?>

                                        <span class="text-xs text-indigo-600">
                                            Read
                                        </span>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

            <div class="p-4 sm:p-5 border-t border-gray-100 bg-white">

                <form method="POST" action="">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>"
                    >

                    <div class="flex items-end gap-3">

                        <div class="flex-1">

                            <label for="message" class="sr-only">
                                Write a message
                            </label>

                            <textarea
                                id="message"
                                name="message"
                                rows="2"
                                maxlength="5000"
                                required
                                placeholder="Write your message..."
                                class="w-full resize-none border border-gray-200 rounded-xl px-4 py-3 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                            ></textarea>

                            <p class="text-xs text-gray-400 mt-2">
                                Keep your collaboration conversations respectful and professional.
                            </p>

                        </div>

                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-5 py-3 rounded-xl transition"
                        >
                            <i class="fas fa-paper-plane"></i>
                            <span class="hidden sm:inline">Send</span>
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</section>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const messagesContainer = document.getElementById('chat-messages');

    if (messagesContainer) {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
