
<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int) $_SESSION['user_id'];

$query = trim($_GET['q'] ?? '');

if (strlen($query) > 100) {
    $query = substr($query, 0, 100);
}

$matches = [];
$conversations = [];

if ($query !== '') {

    $searchTerm = '%' . addcslashes($query, '\\%_') . '%';

    // Get the current user's account type.
    $stmt = $pdo->prepare(
        'SELECT account_type
         FROM users
         WHERE id = :user_id
         LIMIT 1'
    );

    $stmt->execute([
        'user_id' => $userId
    ]);

    $currentUser = $stmt->fetch();

    if (!$currentUser) {
        redirect('/collabtower-app/auth/logout.php');
    }

    // Search matches belonging to the current user.
    $stmt = $pdo->prepare(
        'SELECT
            m.id AS match_id,
            m.compatibility_score,
            m.match_status,
            m.match_reason,

            other_user.id AS other_user_id,
            other_user.full_name,
            other_user.account_type,

            profile.profile_name,
            profile.industry,
            profile.location,
            profile.bio

         FROM matches m

         INNER JOIN users other_user
            ON other_user.id = CASE
                WHEN m.startup_id = :current_user
                THEN m.creator_id
                ELSE m.startup_id
            END

         LEFT JOIN user_profiles profile
            ON profile.user_id = other_user.id

         WHERE (
                m.startup_id = :startup_id
                OR m.creator_id = :creator_id
         )
         AND m.match_status != "rejected"
         AND (
                other_user.full_name LIKE :name_search
                OR profile.profile_name LIKE :profile_search
                OR profile.industry LIKE :industry_search
                OR profile.location LIKE :location_search
                OR profile.bio LIKE :bio_search
                OR m.match_reason LIKE :reason_search
         )

         ORDER BY m.compatibility_score DESC
         LIMIT 50'
    );

    $stmt->execute([
        'current_user' => $userId,
        'startup_id' => $userId,
        'creator_id' => $userId,
        'name_search' => $searchTerm,
        'profile_search' => $searchTerm,
        'industry_search' => $searchTerm,
        'location_search' => $searchTerm,
        'bio_search' => $searchTerm,
        'reason_search' => $searchTerm
    ]);

    $matches = $stmt->fetchAll();


    // Search mutual-match conversations and their messages.
    $stmt = $pdo->prepare(
        'SELECT
            c.id AS conversation_id,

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

            EXISTS (
                SELECT 1
                FROM messages matching_message
                WHERE matching_message.conversation_id = c.id
                  AND matching_message.message LIKE :message_search
            ) AS message_matches

         FROM conversations c

         INNER JOIN matches m
            ON m.id = c.match_id

         INNER JOIN users other_user
            ON other_user.id = CASE
                WHEN m.startup_id = :current_user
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
           AND (
                other_user.full_name LIKE :name_search
                OR profile.profile_name LIKE :profile_search
                OR EXISTS (
                    SELECT 1
                    FROM messages search_message
                    WHERE search_message.conversation_id = c.id
                      AND search_message.message LIKE :content_search
                )
           )

         ORDER BY COALESCE(
            (
                SELECT created_at
                FROM messages
                WHERE conversation_id = c.id
                ORDER BY created_at DESC, id DESC
                LIMIT 1
            ),
            c.created_at
         ) DESC

         LIMIT 50'
    );

    $stmt->execute([
        'message_search' => $searchTerm,
        'current_user' => $userId,
        'startup_id' => $userId,
        'creator_id' => $userId,
        'name_search' => $searchTerm,
        'profile_search' => $searchTerm,
        'content_search' => $searchTerm
    ]);

    $conversations = $stmt->fetchAll();
}

$totalResults = count($matches) + count($conversations);

$pageTitle = 'Search';

require_once __DIR__ . '/../includes/dashboard-header.php';

?>

<div class="max-w-7xl mx-auto space-y-7">

    <!-- Heading -->
    <div>

        <p class="text-sm font-semibold text-brand-600 uppercase tracking-wide">
            Workspace Search
        </p>

        <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 mt-2">
            Search Collab Tower
        </h1>

        <p class="text-sm text-slate-500 mt-2">
            Find collaborators, matches and conversations.
        </p>

    </div>


    <!-- Search Form -->
    <div class="bg-white border border-slate-200 rounded-2xl p-5">

        <form
            action="/collabtower-app/dashboard/search.php"
            method="GET"
            class="flex flex-col sm:flex-row gap-3"
        >

            <div class="relative flex-1">

                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>

                <input
                    type="search"
                    name="q"
                    value="<?= e($query) ?>"
                    placeholder="Search profiles, industries, matches or messages..."
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-brand-500 focus:ring-4 focus:ring-brand-100 rounded-xl pl-11 pr-4 py-3.5 text-sm outline-none transition"
                    maxlength="100"
                    required
                    autofocus
                >

            </div>

            <button
                type="submit"
                class="bg-brand-600 hover:bg-brand-700 text-white font-semibold px-7 py-3.5 rounded-xl transition"
            >
                Search
            </button>

        </form>

    </div>


    <?php if ($query === ''): ?>

        <!-- Initial State -->
        <div class="bg-white border border-slate-200 rounded-2xl px-6 py-16 text-center">

            <div class="w-16 h-16 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center mx-auto mb-5">
                <i class="fas fa-search text-2xl"></i>
            </div>

            <h2 class="text-xl font-bold text-slate-900">
                What are you looking for?
            </h2>

            <p class="text-sm text-slate-500 max-w-md mx-auto mt-2">
                Enter a name, industry, location or message to search your Collab Tower workspace.
            </p>

        </div>


    <?php else: ?>

        <!-- Results Summary -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">

            <div>

                <h2 class="text-lg font-bold text-slate-900">
                    Search Results
                </h2>

                <p class="text-sm text-slate-500 mt-1">
                    Results for "<span class="font-semibold text-slate-700"><?= e($query) ?></span>"
                </p>

            </div>

            <span class="text-sm font-semibold text-brand-700 bg-brand-50 px-3 py-2 rounded-lg">
                <?= $totalResults ?> results found
            </span>

        </div>


        <!-- Match Results -->
        <section class="space-y-4">

            <div class="flex items-center justify-between">

                <h2 class="text-lg font-bold text-slate-900">
                    <i class="fas fa-users text-brand-600 mr-2"></i>
                    Matches
                </h2>

                <span class="text-sm text-slate-500">
                    <?= count($matches) ?> found
                </span>

            </div>


            <?php if (empty($matches)): ?>

                <div class="bg-white border border-slate-200 rounded-xl p-6">

                    <p class="text-sm text-slate-500">
                        No matching profiles found.
                    </p>

                </div>

            <?php else: ?>

                <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">

                    <?php foreach ($matches as $match): ?>

                        <?php

                        $displayName = $match['profile_name']
                            ?: $match['full_name'];

                        $score = max(
                            0,
                            min(100, (float) $match['compatibility_score'])
                        );

                        ?>

                        <article class="bg-white border border-slate-200 rounded-xl p-5">

                            <div class="flex items-start justify-between gap-3">

                                <div class="flex items-center gap-3 min-w-0">

                                    <div class="w-11 h-11 shrink-0 rounded-xl bg-brand-100 text-brand-700 flex items-center justify-center font-bold">
                                        <?= e(strtoupper(substr($displayName, 0, 1))) ?>
                                    </div>

                                    <div class="min-w-0">

                                        <h3 class="font-bold text-slate-900 truncate">
                                            <?= e($displayName) ?>
                                        </h3>

                                        <p class="text-xs text-slate-500 mt-1 capitalize">
                                            <?= e($match['account_type']) ?>
                                            <?php if (!empty($match['industry'])): ?>
                                                &bull; <?= e($match['industry']) ?>
                                            <?php endif; ?>
                                        </p>

                                    </div>

                                </div>

                                <span class="text-sm font-bold text-brand-600 shrink-0">
                                    <?= number_format($score, 0) ?>%
                                </span>

                            </div>


                            <p class="text-sm text-slate-500 mt-4">
                                <?= e($match['location'] ?: 'Location not provided') ?>
                            </p>


                            <p class="text-sm text-slate-600 mt-3 leading-relaxed">
                                <?= e($match['match_reason'] ?: 'Potential collaboration match.') ?>
                            </p>


                            <div class="mt-4 flex items-center justify-between gap-3">

                                <span class="text-xs font-semibold px-3 py-1.5 rounded-full
                                    <?= $match['match_status'] === 'mutual'
                                        ? 'bg-green-50 text-green-700'
                                        : 'bg-blue-50 text-blue-700' ?>">
                                    <?= $match['match_status'] === 'mutual'
                                        ? 'Mutual Match'
                                        : 'Pending' ?>
                                </span>

                                <a
                                    href="/collabtower-app/dashboard/matches.php"
                                    class="text-sm font-semibold text-brand-600 hover:text-brand-800"
                                >
                                    View Matches
                                    <i class="fas fa-arrow-right ml-1"></i>
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>


        <!-- Conversation Results -->
        <section class="space-y-4">

            <div class="flex items-center justify-between">

                <h2 class="text-lg font-bold text-slate-900">
                    <i class="fas fa-comments text-brand-600 mr-2"></i>
                    Conversations
                </h2>

                <span class="text-sm text-slate-500">
                    <?= count($conversations) ?> found
                </span>

            </div>


            <?php if (empty($conversations)): ?>

                <div class="bg-white border border-slate-200 rounded-xl p-6">

                    <p class="text-sm text-slate-500">
                        No matching conversations found.
                    </p>

                </div>

            <?php else: ?>

                <div class="bg-white border border-slate-200 rounded-2xl divide-y divide-slate-100 overflow-hidden">

                    <?php foreach ($conversations as $conversation): ?>

                        <?php

                        $displayName = $conversation['profile_name']
                            ?: $conversation['full_name'];

                        $latestMessage = $conversation['latest_message']
                            ?: 'Start your conversation...';

                        ?>

                        <a
                            href="/collabtower-app/dashboard/chat.php?id=<?= (int) $conversation['conversation_id'] ?>"
                            class="flex items-center gap-4 p-5 hover:bg-slate-50 transition"
                        >

                            <div class="w-11 h-11 shrink-0 rounded-full bg-brand-100 text-brand-700 flex items-center justify-center font-bold">
                                <?= e(strtoupper(substr($displayName, 0, 1))) ?>
                            </div>

                            <div class="flex-1 min-w-0">

                                <div class="flex flex-wrap items-center gap-2">

                                    <h3 class="font-bold text-slate-900">
                                        <?= e($displayName) ?>
                                    </h3>

                                    <span class="text-xs text-green-700 bg-green-50 px-2 py-1 rounded-full">
                                        Mutual Match
                                    </span>

                                </div>

                                <p class="text-xs text-slate-500 capitalize mt-1">
                                    <?= e($conversation['account_type']) ?>
                                </p>

                                <p class="text-sm text-slate-600 mt-2 truncate">
                                    <?= e($latestMessage) ?>
                                </p>

                                <?php if ((int) $conversation['message_matches'] === 1): ?>

                                    <p class="text-xs text-brand-600 mt-2 font-semibold">
                                        Your search matched a message in this conversation.
                                    </p>

                                <?php endif; ?>

                            </div>

                            <i class="fas fa-chevron-right text-slate-300"></i>

                        </a>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>


        <?php if ($totalResults === 0): ?>

            <div class="bg-white border border-slate-200 rounded-2xl px-6 py-14 text-center">

                <div class="w-14 h-14 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-search text-xl"></i>
                </div>

                <h3 class="text-lg font-bold text-slate-900">
                    No results found
                </h3>

                <p class="text-sm text-slate-500 mt-2">
                    Try another name, industry, location or keyword.
                </p>

            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>
