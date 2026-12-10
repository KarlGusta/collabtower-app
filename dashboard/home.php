
<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/notifications.php';

require_login();

$userId = (int) $_SESSION['user_id'];

// Fetch account information.
$stmt = $pdo->prepare(
    'SELECT id, full_name, email, account_type, account_status
     FROM users
     WHERE id = :id
     LIMIT 1'
);

$stmt->execute(['id' => $userId]);

$user = $stmt->fetch();

if (!$user || $user['account_status'] !== 'active') {
    redirect('/collabtower-app/auth/logout.php');
}

// Check profile completeness.
$stmt = $pdo->prepare(
    'SELECT profile_name, industry, bio, offerings, seeking
     FROM user_profiles
     WHERE user_id = :user_id
     LIMIT 1'
);

$stmt->execute(['user_id' => $userId]);

$profile = $stmt->fetch();

$profileComplete = $profile &&
    !empty($profile['profile_name']) &&
    !empty($profile['industry']) &&
    !empty($profile['bio']) &&
    !empty($profile['offerings']) &&
    !empty($profile['seeking']);

$unreadNotifications = get_unread_notification_count(
    $pdo,
    $userId
);

$pageTitle = 'Dashboard';

require_once __DIR__ . '/../includes/dashboard-header.php';

?>

<div class="max-w-7xl mx-auto">

    <?php display_flash_message(); ?>

    <!-- Welcome Section -->
    <div class="mb-8">

        <p class="text-sm font-semibold text-brand-600 uppercase tracking-wide">
            <?= e($user['account_type']) ?> workspace
        </p>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mt-2">

            <div>

                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">
                    Welcome, <?= e($user['full_name']) ?>!
                </h1>

                <p class="text-slate-500 mt-2">
                    Your next great collaboration could start here.
                </p>

            </div>

            <a
                href="/collabtower-app/dashboard/profile.php"
                class="inline-flex items-center justify-center gap-2 bg-brand-600 hover:bg-brand-700 text-white font-semibold px-5 py-3 rounded-xl transition"
            >
                <i class="fas fa-user-edit"></i>
                <?= $profileComplete ? 'Edit Profile' : 'Complete Profile' ?>
            </a>

        </div>

    </div>

    <!-- Profile Status -->
    <?php if (!$profileComplete): ?>

        <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 mb-8">

            <div class="flex items-start gap-3">

                <i class="fas fa-exclamation-circle text-amber-600 mt-1"></i>

                <div>

                    <h2 class="font-semibold text-amber-900">
                        Complete your profile
                    </h2>

                    <p class="text-sm text-amber-800 mt-1">
                        Add your information to help Collab Tower understand your collaboration goals.
                    </p>

                    <a
                        href="/collabtower-app/dashboard/profile.php"
                        class="inline-block mt-3 text-sm font-semibold text-amber-900 hover:underline"
                    >
                        Complete your profile →
                    </a>

                </div>

            </div>

        </div>

    <?php else: ?>

        <div class="bg-green-50 border border-green-200 rounded-xl p-4 mb-8 flex items-center gap-3">

            <i class="fas fa-check-circle text-green-600 text-lg"></i>

            <div>

                <p class="font-semibold text-green-800">
                    Your profile is complete
                </p>

                <p class="text-sm text-green-700">
                    Your information has been saved successfully.
                </p>

            </div>

        </div>

    <?php endif; ?>

    <!-- Quick Overview -->
    <div class="mb-4">

        <h2 class="text-lg font-bold text-slate-900">
            Your workspace
        </h2>

        <p class="text-sm text-slate-500 mt-1">
            Manage your account and collaboration activities.
        </p>

    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-10">

        <!-- Profile -->
        <a
            href="/collabtower-app/dashboard/profile.php"
            class="group bg-white border border-slate-200 rounded-2xl p-6 hover:border-brand-300 hover:shadow-md transition"
        >

            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-brand-600 flex items-center justify-center text-xl mb-5">
                <i class="fas fa-user-circle"></i>
            </div>

            <h3 class="font-bold text-slate-900 group-hover:text-brand-600 transition">
                My Profile
            </h3>

            <p class="text-sm text-slate-500 mt-2 leading-relaxed">
                Manage your information, offerings and collaboration interests.
            </p>

            <div class="mt-5 text-sm font-semibold text-brand-600">
                Manage Profile
                <i class="fas fa-arrow-right ml-1"></i>
            </div>

        </a>

        <!-- Matches -->
        <a
            href="/collabtower-app/dashboard/matches.php"
            class="group bg-white border border-slate-200 rounded-2xl p-6 hover:border-brand-300 hover:shadow-md transition"
        >

            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl mb-5">
                <i class="fas fa-users"></i>
            </div>

            <h3 class="font-bold text-slate-900 group-hover:text-brand-600 transition">
                Discover Matches
            </h3>

            <p class="text-sm text-slate-500 mt-2 leading-relaxed">
                Find startups and creators with complementary goals and skills.
            </p>

            <div class="mt-5 text-sm font-semibold text-brand-600">
                Explore Matches
                <i class="fas fa-arrow-right ml-1"></i>
            </div>

        </a>

        <!-- Conversations -->
        <a
            href="/collabtower-app/dashboard/conversations.php"
            class="group bg-white border border-slate-200 rounded-2xl p-6 hover:border-brand-300 hover:shadow-md transition"
        >

            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl mb-5">
                <i class="fas fa-comments"></i>
            </div>

            <h3 class="font-bold text-slate-900 group-hover:text-brand-600 transition">
                Conversations
            </h3>

            <p class="text-sm text-slate-500 mt-2 leading-relaxed">
                Connect with startups and creators through mutual interest.
            </p>

            <div class="mt-5 text-sm font-semibold text-brand-600">
                Open Conversations
                <i class="fas fa-arrow-right ml-1"></i>
            </div>

        </a>

        <!-- Notifications -->
        <a
            href="/collabtower-app/dashboard/notifications.php"
            class="group bg-white border border-slate-200 rounded-2xl p-6 hover:border-brand-300 hover:shadow-md transition"
        >

            <div class="flex items-center justify-between mb-5">

                <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl">
                    <i class="fas fa-bell"></i>
                </div>

                <?php if ($unreadNotifications > 0): ?>

                    <span class="bg-red-50 text-red-600 text-xs font-bold px-3 py-1 rounded-full">
                        <?= $unreadNotifications ?> new
                    </span>

                <?php endif; ?>

            </div>

            <h3 class="font-bold text-slate-900 group-hover:text-brand-600 transition">
                Notifications
            </h3>

            <p class="text-sm text-slate-500 mt-2 leading-relaxed">
                Stay updated on new messages, mutual matches and account activity.
            </p>

            <div class="mt-5 text-sm font-semibold text-brand-600">
                View Notifications
                <i class="fas fa-arrow-right ml-1"></i>
            </div>

        </a>

    </div>

    <!-- Account Information -->
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">

        <div class="px-6 py-5 border-b border-slate-100">

            <h2 class="font-bold text-slate-900">
                Account Information
            </h2>

            <p class="text-sm text-slate-500 mt-1">
                Your registered Collab Tower account details.
            </p>

        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 p-6">

            <div>

                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                    Full name
                </p>

                <p class="font-semibold text-slate-800 mt-2">
                    <?= e($user['full_name']) ?>
                </p>

            </div>

            <div>

                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                    Email address
                </p>

                <p class="font-semibold text-slate-800 mt-2 break-all">
                    <?= e($user['email']) ?>
                </p>

            </div>

            <div>

                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                    Account type
                </p>

                <p class="font-semibold text-slate-800 mt-2 capitalize">
                    <?= e($user['account_type']) ?>
                </p>

            </div>

            <div>

                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                    Account status
                </p>

                <p class="font-semibold text-green-600 mt-2 capitalize">
                    <?= e($user['account_status']) ?>
                </p>

            </div>

        </div>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>
