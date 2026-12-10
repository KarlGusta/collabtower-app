
<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/matching.php';

require_login();

$userId = (int) $_SESSION['user_id'];

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// Get current user.
$stmt = $pdo->prepare(
    'SELECT
        u.id,
        u.full_name,
        u.account_type,
        u.account_status,
        p.profile_name,
        p.industry,
        p.location,
        p.bio,
        p.offerings,
        p.seeking
     FROM users u
     LEFT JOIN user_profiles p ON p.user_id = u.id
     WHERE u.id = :user_id
     LIMIT 1'
);

$stmt->execute(['user_id' => $userId]);

$currentUser = $stmt->fetch();

if (!$currentUser || $currentUser['account_status'] !== 'active') {
    redirect('/collabtower-app/auth/logout.php');
}

// Require a completed profile.
if (
    empty($currentUser['profile_name']) ||
    empty($currentUser['industry']) ||
    empty($currentUser['offerings']) ||
    empty($currentUser['seeking'])
) {
    set_flash_message(
        'error',
        'Complete your profile before discovering matches.'
    );

    redirect('/collabtower-app/dashboard/profile.php');
}

// Determine which account type to discover.
$oppositeType = $currentUser['account_type'] === 'startup'
    ? 'creator'
    : 'startup';

// Find active users with completed profiles.
$stmt = $pdo->prepare(
    'SELECT
        u.id,
        u.full_name,
        u.account_type,
        p.profile_name,
        p.industry,
        p.location,
        p.bio,
        p.offerings,
        p.seeking
     FROM users u
     INNER JOIN user_profiles p ON p.user_id = u.id
     WHERE u.account_type = :account_type
       AND u.account_status = "active"
       AND u.id != :user_id
       AND p.profile_name IS NOT NULL
       AND p.industry IS NOT NULL
       AND p.offerings IS NOT NULL
       AND p.seeking IS NOT NULL'
);

$stmt->execute([
    'account_type' => $oppositeType,
    'user_id' => $userId
]);

$candidates = $stmt->fetchAll();

// Generate and save compatibility scores.
foreach ($candidates as $candidate) {

    if ($currentUser['account_type'] === 'startup') {
        $startup = $currentUser;
        $creator = $candidate;
    } else {
        $startup = $candidate;
        $creator = $currentUser;
    }

    $result = calculate_match_score($startup, $creator);

    $stmt = $pdo->prepare(
        'INSERT INTO matches (
            startup_id,
            creator_id,
            compatibility_score,
            match_reason
        ) VALUES (
            :startup_id,
            :creator_id,
            :score,
            :reason
        )
        ON DUPLICATE KEY UPDATE
            compatibility_score = VALUES(compatibility_score),
            match_reason = VALUES(match_reason)'
    );

    $stmt->execute([
        'startup_id' => $startup['id'],
        'creator_id' => $creator['id'],
        'score' => $result['score'],
        'reason' => $result['reason']
    ]);
}

// Retrieve saved matches.
if ($currentUser['account_type'] === 'startup') {

    $stmt = $pdo->prepare(
        'SELECT
            m.id,
            m.compatibility_score,
            m.match_reason,
            m.match_status,
            m.startup_interest,
            m.creator_interest,
            u.full_name,
            p.profile_name,
            p.industry,
            p.location,
            p.bio
         FROM matches m
         INNER JOIN users u ON u.id = m.creator_id
         INNER JOIN user_profiles p ON p.user_id = u.id
         WHERE m.startup_id = :user_id
           AND m.match_status != "rejected"
         ORDER BY m.compatibility_score DESC'
    );

} else {

    $stmt = $pdo->prepare(
        'SELECT
            m.id,
            m.compatibility_score,
            m.match_reason,
            m.match_status,
            m.startup_interest,
            m.creator_interest,
            u.full_name,
            p.profile_name,
            p.industry,
            p.location,
            p.bio
         FROM matches m
         INNER JOIN users u ON u.id = m.startup_id
         INNER JOIN user_profiles p ON p.user_id = u.id
         WHERE m.creator_id = :user_id
           AND m.match_status != "rejected"
         ORDER BY m.compatibility_score DESC'
    );
}

$stmt->execute(['user_id' => $userId]);

$matches = $stmt->fetchAll();

$pageTitle = 'Discover Matches';
$currentPage = 'matches';

require_once __DIR__ . '/../includes/dashboard-header.php';

?>

<div class="max-w-7xl mx-auto space-y-6">

    <!-- Page heading -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

        <div>

            <p class="text-sm font-semibold text-indigo-600 uppercase tracking-wide mb-2">
                Discover Opportunities
            </p>

            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">
                Your Potential Matches
            </h1>

            <p class="text-slate-500 mt-2 max-w-2xl text-sm sm:text-base">
                Find startups and creators with complementary offerings, needs and collaboration goals.
            </p>

        </div>

        <a
            href="/collabtower-app/dashboard/profile.php"
            class="inline-flex items-center justify-center gap-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold px-4 py-3 rounded-xl transition"
        >
            <i class="fas fa-user-edit"></i>
            Edit Profile
        </a>

    </div>


    <!-- Flash messages -->
    <?php display_flash_message(); ?>


    <?php if (empty($matches)): ?>

        <!-- Empty state -->
        <div class="bg-white border border-slate-200 rounded-2xl p-8 sm:p-12 text-center">

            <div class="w-16 h-16 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl mx-auto mb-5">
                <i class="fas fa-users"></i>
            </div>

            <h2 class="text-xl font-bold text-slate-900">
                No matches yet
            </h2>

            <p class="text-slate-500 mt-3 max-w-md mx-auto leading-relaxed">
                We haven't found any other users with completed profiles in the opposite account category.
                Check back as more people join Collab Tower.
            </p>

            <a
                href="/collabtower-app/dashboard/profile.php"
                class="inline-flex items-center justify-center gap-2 mt-6 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-5 py-3 rounded-xl transition"
            >
                <i class="fas fa-edit"></i>
                Review Your Profile
            </a>

        </div>

    <?php else: ?>

        <!-- Match overview -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

            <div class="bg-white border border-slate-200 rounded-2xl p-5">

                <div class="flex items-center justify-between">

                    <div>
                        <p class="text-sm text-slate-500">
                            Total Matches
                        </p>

                        <p class="text-2xl font-bold text-slate-900 mt-2">
                            <?= count($matches) ?>
                        </p>
                    </div>

                    <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i class="fas fa-users text-lg"></i>
                    </div>

                </div>

            </div>


            <div class="bg-white border border-slate-200 rounded-2xl p-5">

                <div class="flex items-center justify-between">

                    <div>
                        <p class="text-sm text-slate-500">
                            Mutual Matches
                        </p>

                        <p class="text-2xl font-bold text-emerald-600 mt-2">
                            <?php
                            echo count(array_filter(
                                $matches,
                                fn($match) => $match['match_status'] === 'mutual'
                            ));
                            ?>
                        </p>
                    </div>

                    <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i class="fas fa-handshake text-lg"></i>
                    </div>

                </div>

            </div>


            <div class="bg-white border border-slate-200 rounded-2xl p-5">

                <div class="flex items-center justify-between">

                    <div>
                        <p class="text-sm text-slate-500">
                            Pending Responses
                        </p>

                        <p class="text-2xl font-bold text-blue-600 mt-2">
                            <?php
                            echo count(array_filter(
                                $matches,
                                function ($match) use ($currentUser) {

                                    $myInterest = $currentUser['account_type'] === 'startup'
                                        ? $match['startup_interest']
                                        : $match['creator_interest'];

                                    return $myInterest === 'interested'
                                        && $match['match_status'] !== 'mutual';
                                }
                            ));
                            ?>
                        </p>
                    </div>

                    <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <i class="fas fa-clock text-lg"></i>
                    </div>

                </div>

            </div>

        </div>


        <!-- Recommended collaborators -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pt-2">

            <div>

                <h2 class="text-lg font-bold text-slate-900">
                    Recommended Collaborators
                </h2>

                <p class="text-sm text-slate-500 mt-1">
                    Ranked by compatibility with your profile.
                </p>

            </div>

            <span class="text-sm font-medium text-slate-500">
                <?= count($matches) ?> matches found
            </span>

        </div>


        <!-- Match cards -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">

            <?php foreach ($matches as $match): ?>

                <?php

                $myInterest = $currentUser['account_type'] === 'startup'
                    ? $match['startup_interest']
                    : $match['creator_interest'];

                $theirInterest = $currentUser['account_type'] === 'startup'
                    ? $match['creator_interest']
                    : $match['startup_interest'];

                $score = max(
                    0,
                    min(100, (float) $match['compatibility_score'])
                );

                ?>

                <article class="bg-white border border-slate-200 rounded-2xl overflow-hidden hover:border-indigo-200 hover:shadow-sm transition">

                    <div class="p-5 sm:p-6">

                        <!-- Profile heading -->
                        <div class="flex items-start justify-between gap-4">

                            <div class="flex items-start gap-3 min-w-0">

                                <div class="w-12 h-12 shrink-0 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center text-lg font-bold">
                                    <?= e(strtoupper(substr(
                                        $match['profile_name'] ?: $match['full_name'],
                                        0,
                                        1
                                    ))) ?>
                                </div>

                                <div class="min-w-0">

                                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                                        <?= e($match['industry']) ?>
                                    </p>

                                    <h3 class="text-lg font-bold text-slate-900 mt-1 break-words">
                                        <?= e($match['profile_name'] ?: $match['full_name']) ?>
                                    </h3>

                                    <p class="text-sm text-slate-500 mt-1">
                                        <i class="fas fa-map-marker-alt mr-1"></i>
                                        <?= e($match['location'] ?: 'Location not provided') ?>
                                    </p>

                                </div>

                            </div>


                            <!-- Compatibility score -->
                            <div class="shrink-0 text-right">

                                <p class="text-2xl font-bold text-indigo-600">
                                    <?= number_format($score, 0) ?>%
                                </p>

                                <p class="text-xs text-slate-500">
                                    Compatibility
                                </p>

                            </div>

                        </div>


                        <!-- Compatibility progress -->
                        <div class="mt-5">

                            <div class="h-2 bg-slate-100 rounded-full overflow-hidden">

                                <div
                                    class="h-full bg-indigo-600 rounded-full transition-all"
                                    style="width: <?= $score ?>%;"
                                ></div>

                            </div>

                        </div>


                        <!-- Profile description -->
                        <?php if (!empty($match['bio'])): ?>

                            <div class="mt-5">

                                <p class="text-sm text-slate-600 leading-relaxed">
                                    <?= nl2br(e($match['bio'])) ?>
                                </p>

                            </div>

                        <?php endif; ?>


                        <!-- Match reason -->
                        <div class="mt-5 bg-indigo-50 border border-indigo-100 rounded-xl p-4">

                            <div class="flex items-center gap-2 mb-2">

                                <i class="fas fa-lightbulb text-indigo-600"></i>

                                <p class="text-xs font-bold text-indigo-800 uppercase tracking-wide">
                                    Why this match?
                                </p>

                            </div>

                            <p class="text-sm text-indigo-900 leading-relaxed">
                                <?= e($match['match_reason']) ?>
                            </p>

                        </div>


                        <!-- Match actions and status -->
                        <div class="mt-5 pt-5 border-t border-slate-100">

                            <?php if ($match['match_status'] === 'mutual'): ?>

                                <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4">

                                    <div class="flex items-center gap-2 text-emerald-800 font-bold">

                                        <i class="fas fa-check-circle"></i>

                                        <span>Mutual Match</span>

                                    </div>

                                    <p class="text-sm text-emerald-700 mt-1">
                                        Both parties have expressed interest in collaborating.
                                    </p>

                                    <a
                                        href="/collabtower-app/dashboard/conversations.php"
                                        class="inline-flex items-center gap-2 mt-3 text-sm font-semibold text-emerald-800 hover:text-emerald-950"
                                    >
                                        Open Conversations
                                        <i class="fas fa-arrow-right"></i>
                                    </a>

                                </div>


                            <?php elseif ($myInterest === 'interested'): ?>

                                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">

                                    <div class="flex items-center gap-2 text-blue-800 font-bold">

                                        <i class="fas fa-paper-plane"></i>

                                        <span>Interest Sent</span>

                                    </div>

                                    <p class="text-sm text-blue-700 mt-1">

                                        <?php if ($theirInterest === 'interested'): ?>

                                            Both parties are interested. Your match status is being updated.

                                        <?php else: ?>

                                            Waiting for the other party to respond.

                                        <?php endif; ?>

                                    </p>

                                </div>


                            <?php else: ?>

                                <?php if ($theirInterest === 'interested'): ?>

                                    <div class="mb-4 flex items-start gap-2 text-sm text-emerald-700">

                                        <i class="fas fa-check-circle mt-0.5"></i>

                                        <p>
                                            This person is interested in collaborating with you.
                                        </p>

                                    </div>

                                <?php endif; ?>


                                <div class="flex flex-col sm:flex-row gap-3">

                                    <!-- Interested -->
                                    <form
                                        action="/collabtower-app/dashboard/match-action.php"
                                        method="POST"
                                        class="flex-1"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="match_id"
                                            value="<?= (int) $match['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="interested"
                                        >

                                        <button
                                            type="submit"
                                            class="w-full inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-3 rounded-xl transition"
                                        >
                                            <i class="fas fa-handshake"></i>
                                            I'm Interested
                                        </button>

                                    </form>


                                    <!-- Pass -->
                                    <form
                                        action="/collabtower-app/dashboard/match-action.php"
                                        method="POST"
                                        class="flex-1"
                                        onsubmit="return confirm('Are you sure you want to pass on this match?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="match_id"
                                            value="<?= (int) $match['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="passed"
                                        >

                                        <button
                                            type="submit"
                                            class="w-full inline-flex items-center justify-center gap-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold px-4 py-3 rounded-xl transition"
                                        >
                                            <i class="fas fa-times"></i>
                                            Pass
                                        </button>

                                    </form>

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>
