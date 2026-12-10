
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

$pageTitle = 'Conversation with ' . $otherUserName;

require_once __DIR__ . '/../includes/dashboard-header.php';

?>

<div class="max-w-6xl mx-auto">

    <?php display_flash_message(); ?>

    <!-- Back Link -->
    <div class="mb-5">

        <a
            href="/collabtower-app/dashboard/conversations.php"
            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-brand-600 transition"
        >
            <i class="fas fa-arrow-left"></i>
            Back to Conversations
        </a>

    </div>

    <!-- Chat Workspace -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">

        <!-- Conversation Header -->
        <div class="px-5 sm:px-7 py-5 border-b border-slate-200 flex items-center justify-between gap-4">

            <div class="flex items-center gap-4 min-w-0">

                <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-brand-100 text-brand-700 flex items-center justify-center font-bold text-xl flex-shrink-0">

                    <?= e(strtoupper(substr($otherUserName, 0, 1))) ?>

                </div>

                <div class="min-w-0">

                    <h1 class="text-lg sm:text-xl font-bold text-slate-900 truncate">
                        <?= e($otherUserName) ?>
                    </h1>

                    <div class="flex flex-wrap items-center gap-2 mt-1">

                        <span class="text-sm text-slate-500">
                            <?= e($otherAccountType) ?>
                        </span>

                        <span class="text-slate-300">•</span>

                        <span class="text-xs font-semibold text-green-700">
                            Mutual Match
                        </span>

                    </div>

                </div>

            </div>

            <div class="hidden sm:flex items-center gap-2 bg-green-50 text-green-700 px-3 py-2 rounded-full text-xs font-semibold flex-shrink-0">

                <span class="w-2 h-2 bg-green-500 rounded-full"></span>

                Connected

            </div>

        </div>

        <!-- Chat Introduction -->
        <div class="px-5 sm:px-7 py-3 bg-slate-50 border-b border-slate-100">

            <p class="text-xs sm:text-sm text-slate-500 text-center">
                This is a private conversation between you and your mutual match.
            </p>

        </div>

        <!-- Messages -->
        <div
            id="chat-messages"
            class="h-[55vh] min-h-[380px] max-h-[650px] overflow-y-auto px-4 sm:px-7 py-6 space-y-6 bg-[#f8fafc]"
        >

            <?php if (empty($messages)): ?>

                <div class="h-full flex flex-col items-center justify-center text-center px-5">

                    <div class="w-16 h-16 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center mb-5">

                        <i class="fas fa-comments text-2xl"></i>

                    </div>

                    <h2 class="text-lg font-bold text-slate-900">
                        Start your conversation
                    </h2>

                    <p class="text-sm text-slate-500 mt-2 max-w-md leading-relaxed">
                        You both expressed interest in collaborating. Introduce yourself, share your ideas, and explore how you can work together.
                    </p>

                </div>

            <?php else: ?>

                <?php

                $previousDate = '';

                foreach ($messages as $message):

                    $isMine = (int) $message['sender_id'] === $userId;

                    $messageDate = date(
                        'Y-m-d',
                        strtotime($message['created_at'])
                    );

                ?>

                    <?php if ($previousDate !== $messageDate): ?>

                        <div class="flex items-center justify-center py-2">

                            <span class="text-xs font-semibold text-slate-400 bg-white border border-slate-200 rounded-full px-4 py-1.5">

                                <?= $messageDate === date('Y-m-d')
                                    ? 'Today'
                                    : date('F j, Y', strtotime($message['created_at'])) ?>

                            </span>

                        </div>

                        <?php $previousDate = $messageDate; ?>

                    <?php endif; ?>

                    <div class="flex <?= $isMine ? 'justify-end' : 'justify-start' ?>">

                        <div class="max-w-[88%] sm:max-w-[75%]">

                            <?php if (!$isMine): ?>

                                <p class="text-xs font-semibold text-slate-500 mb-2 ml-1">
                                    <?= e($message['sender_name']) ?>
                                </p>

                            <?php endif; ?>

                            <div class="<?= $isMine
                                ? 'bg-brand-600 text-white rounded-2xl rounded-br-md'
                                : 'bg-white border border-slate-200 text-slate-800 rounded-2xl rounded-bl-md' ?> px-4 py-3 shadow-sm">

                                <p class="text-sm leading-6 whitespace-pre-wrap break-words"><?= e($message['message']) ?></p>

                            </div>

                            <div class="flex items-center gap-2 mt-2 px-1 <?= $isMine ? 'justify-end' : 'justify-start' ?>">

                                <span class="text-xs text-slate-400">
                                    <?= date('g:i A', strtotime($message['created_at'])) ?>
                                </span>

                                <?php if ($isMine && $message['read_at']): ?>

                                    <span class="text-xs font-medium text-brand-600">
                                        Read
                                    </span>

                                <?php elseif ($isMine): ?>

                                    <span class="text-xs text-slate-400">
                                        Sent
                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

        <!-- Message Composer -->
        <div class="p-4 sm:p-6 border-t border-slate-200 bg-white">

            <form method="POST" action="">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']) ?>"
                >

                <div class="border border-slate-200 rounded-2xl focus-within:border-brand-400 focus-within:ring-2 focus-within:ring-brand-100 transition overflow-hidden">

                    <label for="message" class="sr-only">
                        Write your message
                    </label>

                    <textarea
                        id="message"
                        name="message"
                        rows="3"
                        maxlength="5000"
                        required
                        placeholder="Write your message..."
                        class="w-full resize-none border-0 bg-transparent px-4 py-4 text-sm text-slate-800 outline-none focus:ring-0 placeholder:text-slate-400"
                    ></textarea>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-4 pb-4">

                        <p class="text-xs text-slate-400">
                            Keep your collaboration conversations respectful and professional.
                        </p>

                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 bg-brand-600 hover:bg-brand-700 text-white font-semibold px-6 py-3 rounded-xl transition"
                        >
                            Send Message
                            <i class="fas fa-paper-plane"></i>
                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const messagesContainer = document.getElementById('chat-messages');
    const messageInput = document.getElementById('message');

    if (messagesContainer) {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    if (messageInput) {

        messageInput.addEventListener('keydown', function (event) {

            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();

                if (this.value.trim() !== '') {
                    this.form.requestSubmit();
                }
            }

        });

    }

});
</script>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>
