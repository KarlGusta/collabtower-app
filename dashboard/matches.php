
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

$pageTitle = 'Discover Matches | Collab Tower';
$pageDescription = 'Discover relevant collaboration opportunities.';

require_once __DIR__ . '/../includes/header.php';

?>

<section class="min-h-screen bg-gray-50">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        <div class="mb-10">

            <p class="text-sm font-semibold text-indigo-600 uppercase tracking-wide">
                Discover Opportunities
            </p>

            <h1 class="text-3xl font-bold text-gray-900 mt-2">
                Your Potential Matches
            </h1>

            <p class="text-gray-600 mt-3 max-w-2xl">
                Discover startups and creators with complementary
                offerings, needs and collaboration goals.
            </p>

        </div>

        <?php display_flash_message(); ?>

        <?php if (empty($matches)): ?>

            <div class="bg-white border border-gray-100 rounded-2xl p-10 text-center shadow-sm">

                <div class="text-indigo-600 text-4xl mb-5">
                    <i class="fas fa-users"></i>
                </div>

                <h2 class="text-xl font-bold text-gray-900">
                    No matches yet
                </h2>

                <p class="text-gray-600 mt-3">
                    We haven't found any other users with completed
                    profiles in the opposite account category.
                </p>

                <a
                    href="/collabtower-app/dashboard/profile.php"
                    class="inline-flex items-center justify-center mt-6 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-5 py-3 rounded-lg transition"
                >
                    Review Your Profile
                </a>

            </div>

        <?php else: ?>

            <div class="flex items-center justify-between mb-6">

                <h2 class="text-lg font-bold text-gray-900">
                    Recommended Collaborators
                </h2>

                <span class="text-sm text-gray-500">
                    <?= count($matches) ?> matches found
                </span>

            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                <?php foreach ($matches as $match): ?>

                    <?php

                    $myInterest = $currentUser['account_type'] === 'startup'
                        ? $match['startup_interest']
                        : $match['creator_interest'];

                    $theirInterest = $currentUser['account_type'] === 'startup'
                        ? $match['creator_interest']
                        : $match['startup_interest'];

                    ?>

                    <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-sm hover:shadow-md transition">

                        <div class="flex items-start justify-between gap-4">

                            <div>

                                <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                                    <?= e($match['industry']) ?>
                                </p>

                                <h3 class="text-xl font-bold text-gray-900 mt-2">
                                    <?= e($match['profile_name'] ?: $match['full_name']) ?>
                                </h3>

                                <p class="text-sm text-gray-500 mt-1">
                                    <?= e($match['location'] ?: 'Location not provided') ?>
                                </p>

                            </div>

                            <div class="text-right shrink-0">

                                <p class="text-2xl font-bold text-indigo-600">
                                    <?= number_format((float) $match['compatibility_score'], 0) ?>%
                                </p>

                                <p class="text-xs text-gray-500">
                                    Compatibility
                                </p>

                            </div>

                        </div>

                        <?php if (!empty($match['bio'])): ?>

                            <p class="text-sm text-gray-600 mt-5 leading-relaxed">
                                <?= e($match['bio']) ?>
                            </p>

                        <?php endif; ?>

                        <div class="mt-5 bg-indigo-50 rounded-xl p-4">

                            <p class="text-xs font-semibold text-indigo-800 uppercase tracking-wide mb-2">
                                Why this match?
                            </p>

                            <p class="text-sm text-indigo-900 leading-relaxed">
                                <?= e($match['match_reason']) ?>
                            </p>

                        </div>

                        <div class="mt-5 pt-4 border-t border-gray-100">

                            <?php if ($match['match_status'] === 'mutual'): ?>

                                <div class="bg-green-50 border border-green-200 rounded-lg p-4">

                                    <p class="font-semibold text-green-800">
                                        Mutual Match!
                                    </p>

                                    <p class="text-sm text-green-700 mt-1">
                                        Both parties have expressed interest.
                                    </p>

                                </div>

                            <?php elseif ($myInterest === 'interested'): ?>

                                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">

                                    <p class="font-semibold text-blue-800">
                                        Interest Sent
                                    </p>

                                    <p class="text-sm text-blue-700 mt-1">
                                        <?php if ($theirInterest === 'interested'): ?>
                                            Both parties are interested.
                                        <?php else: ?>
                                            Waiting for the other party to respond.
                                        <?php endif; ?>
                                    </p>

                                </div>

                            <?php else: ?>

                                <?php if ($theirInterest === 'interested'): ?>

                                    <p class="text-sm text-green-700 font-medium mb-3">
                                        This person is interested in collaborating with you.
                                    </p>

                                <?php endif; ?>

                                <div class="flex flex-col sm:flex-row gap-3">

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
                                            class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-3 rounded-lg transition"
                                        >
                                            <i class="fas fa-handshake mr-2"></i>
                                            I'm Interested
                                        </button>

                                    </form>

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
                                            class="w-full bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 font-semibold px-4 py-3 rounded-lg transition"
                                        >
                                            Pass
                                        </button>

                                    </form>

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
