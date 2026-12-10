
<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int) $_SESSION['user_id'];

// Fetch the user's account details.
$stmt = $pdo->prepare(
    'SELECT id, full_name, account_type, account_status
     FROM users
     WHERE id = :id
     LIMIT 1'
);

$stmt->execute(['id' => $userId]);

$user = $stmt->fetch();

if (!$user || $user['account_status'] !== 'active') {
    redirect('/collabtower-app/auth/logout.php');
}

$accountType = $user['account_type'];
$isStartup = $accountType === 'startup';

$pageTitle = 'My Profile';
$currentPage = 'profile';

$errors = [];

// CSRF protection.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Default profile values.
$profile = [
    'profile_name' => '',
    'website' => '',
    'location' => '',
    'industry' => '',
    'bio' => '',
    'offerings' => '',
    'seeking' => '',
    'social_platforms' => '',
    'audience_size' => '',
    'startup_stage' => '',
    'collaboration_budget' => '',
    'creator_rate' => ''
];

// Load existing profile.
$stmt = $pdo->prepare(
    'SELECT *
     FROM user_profiles
     WHERE user_id = :user_id
     LIMIT 1'
);

$stmt->execute(['user_id' => $userId]);

$existingProfile = $stmt->fetch();

if ($existingProfile) {
    foreach ($profile as $key => $value) {
        $profile[$key] = $existingProfile[$key] ?? '';
    }
}

// Handle profile submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errors[] = 'Invalid form submission. Please refresh the page and try again.';
    }

    foreach ($profile as $key => $value) {
        $profile[$key] = trim($_POST[$key] ?? '');
    }

    if ($profile['profile_name'] === '') {
        $errors[] = $isStartup
            ? 'Please enter your company name.'
            : 'Please enter your creator or brand name.';
    }

    if (
        $profile['website'] !== '' &&
        !filter_var($profile['website'], FILTER_VALIDATE_URL)
    ) {
        $errors[] = 'Please enter a valid website URL, including https://.';
    }

    if ($profile['industry'] === '') {
        $errors[] = 'Please enter your industry or creator niche.';
    }

    if ($profile['bio'] === '') {
        $errors[] = 'Please tell us a little about yourself or your business.';
    }

    if ($profile['offerings'] === '') {
        $errors[] = 'Please describe what you bring to a collaboration.';
    }

    if ($profile['seeking'] === '') {
        $errors[] = 'Please describe the type of collaboration you are looking for.';
    }

    // Validate field lengths.
    $lengthLimits = [
        'profile_name' => 190,
        'website' => 255,
        'location' => 150,
        'industry' => 150,
        'audience_size' => 100,
        'startup_stage' => 100,
        'collaboration_budget' => 100,
        'creator_rate' => 100,
        'social_platforms' => 500
    ];

    foreach ($lengthLimits as $field => $limit) {
        if (strlen($profile[$field]) > $limit) {
            $errors[] = ucfirst(str_replace('_', ' ', $field))
                . " must not exceed {$limit} characters.";
        }
    }

    if (empty($errors)) {

        try {

            $stmt = $pdo->prepare(
                'INSERT INTO user_profiles (
                    user_id,
                    profile_name,
                    website,
                    location,
                    industry,
                    bio,
                    offerings,
                    seeking,
                    social_platforms,
                    audience_size,
                    startup_stage,
                    collaboration_budget,
                    creator_rate
                ) VALUES (
                    :user_id,
                    :profile_name,
                    :website,
                    :location,
                    :industry,
                    :bio,
                    :offerings,
                    :seeking,
                    :social_platforms,
                    :audience_size,
                    :startup_stage,
                    :collaboration_budget,
                    :creator_rate
                )
                ON DUPLICATE KEY UPDATE
                    profile_name = VALUES(profile_name),
                    website = VALUES(website),
                    location = VALUES(location),
                    industry = VALUES(industry),
                    bio = VALUES(bio),
                    offerings = VALUES(offerings),
                    seeking = VALUES(seeking),
                    social_platforms = VALUES(social_platforms),
                    audience_size = VALUES(audience_size),
                    startup_stage = VALUES(startup_stage),
                    collaboration_budget = VALUES(collaboration_budget),
                    creator_rate = VALUES(creator_rate)'
            );

            $stmt->execute([
                'user_id' => $userId,
                'profile_name' => $profile['profile_name'],
                'website' => $profile['website'] ?: null,
                'location' => $profile['location'] ?: null,
                'industry' => $profile['industry'],
                'bio' => $profile['bio'],
                'offerings' => $profile['offerings'],
                'seeking' => $profile['seeking'],
                'social_platforms' => $profile['social_platforms'] ?: null,
                'audience_size' => $profile['audience_size'] ?: null,
                'startup_stage' => $isStartup
                    ? ($profile['startup_stage'] ?: null)
                    : null,
                'collaboration_budget' => $isStartup
                    ? ($profile['collaboration_budget'] ?: null)
                    : null,
                'creator_rate' => !$isStartup
                    ? ($profile['creator_rate'] ?: null)
                    : null
            ]);

            set_flash_message(
                'success',
                'Your profile has been saved successfully.'
            );

            redirect('/collabtower-app/dashboard/profile.php');

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $errors[] = 'Unable to save your profile. Please try again.';
        }
    }
}

require_once __DIR__ . '/../includes/dashboard-header.php';

?>

<div class="max-w-5xl mx-auto space-y-6">

    <!-- Page introduction -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

        <div>

            <p class="text-sm font-semibold text-indigo-600 mb-2">
                <?= $isStartup ? 'STARTUP WORKSPACE' : 'CREATOR WORKSPACE' ?>
            </p>

            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">
                My Profile
            </h1>

            <p class="text-slate-500 mt-2 text-sm sm:text-base">
                Tell potential collaboration partners more about you.
            </p>

        </div>

        <div class="flex items-center gap-2 bg-white border border-slate-200 rounded-xl px-4 py-3">

            <div class="w-10 h-10 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700">
                <i class="fas fa-user"></i>
            </div>

            <div>
                <p class="text-xs text-slate-500">Account type</p>
                <p class="text-sm font-semibold text-slate-800">
                    <?= $isStartup ? 'Startup' : 'Creator' ?>
                </p>
            </div>

        </div>

    </div>


    <!-- Profile notifications -->
    <?php display_flash_message(); ?>

    <?php if (!empty($errors)): ?>

        <div class="bg-red-50 border border-red-200 rounded-xl p-5">

            <div class="flex items-start gap-3">

                <i class="fas fa-exclamation-circle text-red-600 mt-1"></i>

                <div>

                    <h3 class="font-semibold text-red-800 mb-2">
                        Please check the following:
                    </h3>

                    <ul class="list-disc pl-5 space-y-1 text-sm text-red-700">

                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>

                    </ul>

                </div>

            </div>

        </div>

    <?php endif; ?>


    <!-- Profile form -->
    <form method="POST" class="space-y-6">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION['csrf_token']) ?>"
        >


        <!-- Basic information -->
        <section class="bg-white border border-slate-200 rounded-2xl overflow-hidden">

            <div class="px-6 py-5 border-b border-slate-100">

                <div class="flex items-center gap-3">

                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i class="fas fa-building"></i>
                    </div>

                    <div>

                        <h2 class="font-bold text-slate-900">
                            Basic Information
                        </h2>

                        <p class="text-sm text-slate-500 mt-1">
                            Your identity and background.
                        </p>

                    </div>

                </div>

            </div>

            <div class="p-6 space-y-5">

                <div>

                    <label for="profile_name" class="block text-sm font-semibold text-slate-700 mb-2">
                        <?= $isStartup ? 'Company Name' : 'Creator or Brand Name' ?>
                    </label>

                    <input
                        type="text"
                        id="profile_name"
                        name="profile_name"
                        value="<?= e($profile['profile_name']) ?>"
                        maxlength="190"
                        required
                        placeholder="<?= $isStartup ? 'Your company name' : 'Your creator or brand name' ?>"
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none transition"
                    >

                </div>


                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                    <div>

                        <label for="website" class="block text-sm font-semibold text-slate-700 mb-2">
                            Website
                        </label>

                        <input
                            type="url"
                            id="website"
                            name="website"
                            value="<?= e($profile['website']) ?>"
                            placeholder="https://example.com"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none transition"
                        >

                    </div>


                    <div>

                        <label for="location" class="block text-sm font-semibold text-slate-700 mb-2">
                            Location
                        </label>

                        <input
                            type="text"
                            id="location"
                            name="location"
                            value="<?= e($profile['location']) ?>"
                            maxlength="150"
                            placeholder="e.g. Nairobi, Kenya"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none transition"
                        >

                    </div>

                </div>


                <div>

                    <label for="industry" class="block text-sm font-semibold text-slate-700 mb-2">
                        <?= $isStartup ? 'Industry' : 'Creator Niche' ?>
                    </label>

                    <input
                        type="text"
                        id="industry"
                        name="industry"
                        value="<?= e($profile['industry']) ?>"
                        maxlength="150"
                        required
                        placeholder="<?= $isStartup ? 'e.g. Technology, Fashion' : 'e.g. Tech, Lifestyle, Fitness' ?>"
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none transition"
                    >

                </div>


                <div>

                    <label for="bio" class="block text-sm font-semibold text-slate-700 mb-2">
                        <?= $isStartup ? 'About Your Startup' : 'About You' ?>
                    </label>

                    <textarea
                        id="bio"
                        name="bio"
                        rows="4"
                        required
                        placeholder="Tell us about yourself, your business and your goals..."
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none transition resize-y"
                    ><?= e($profile['bio']) ?></textarea>

                </div>

            </div>

        </section>


        <!-- Collaboration details -->
        <section class="bg-white border border-slate-200 rounded-2xl overflow-hidden">

            <div class="px-6 py-5 border-b border-slate-100">

                <div class="flex items-center gap-3">

                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <i class="fas fa-handshake"></i>
                    </div>

                    <div>

                        <h2 class="font-bold text-slate-900">
                            Collaboration Details
                        </h2>

                        <p class="text-sm text-slate-500 mt-1">
                            Explain what you offer and what you need.
                        </p>

                    </div>

                </div>

            </div>

            <div class="p-6 space-y-5">

                <div>

                    <label for="offerings" class="block text-sm font-semibold text-slate-700 mb-2">
                        What do you bring to a collaboration?
                    </label>

                    <textarea
                        id="offerings"
                        name="offerings"
                        rows="4"
                        required
                        placeholder="Describe your skills, products, services, audience or resources..."
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none transition resize-y"
                    ><?= e($profile['offerings']) ?></textarea>

                </div>


                <div>

                    <label for="seeking" class="block text-sm font-semibold text-slate-700 mb-2">
                        What are you looking for?
                    </label>

                    <textarea
                        id="seeking"
                        name="seeking"
                        rows="4"
                        required
                        placeholder="Describe your ideal collaboration partner and goals..."
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none transition resize-y"
                    ><?= e($profile['seeking']) ?></textarea>

                </div>

            </div>

        </section>


        <?php if ($isStartup): ?>

            <!-- Startup information -->
            <section class="bg-white border border-slate-200 rounded-2xl overflow-hidden">

                <div class="px-6 py-5 border-b border-slate-100">

                    <div class="flex items-center gap-3">

                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <i class="fas fa-chart-line"></i>
                        </div>

                        <div>

                            <h2 class="font-bold text-slate-900">
                                Startup Information
                            </h2>

                            <p class="text-sm text-slate-500 mt-1">
                                Help creators understand your business.
                            </p>

                        </div>

                    </div>

                </div>

                <div class="p-6 space-y-5">

                    <div>

                        <label for="startup_stage" class="block text-sm font-semibold text-slate-700 mb-2">
                            Startup Stage
                        </label>

                        <select
                            id="startup_stage"
                            name="startup_stage"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none transition"
                        >

                            <option value="">Select your stage</option>

                            <?php
                            $stages = [
                                'Idea Stage',
                                'Pre-seed',
                                'Seed',
                                'Early Stage',
                                'Growth Stage',
                                'Established Business'
                            ];
                            ?>

                            <?php foreach ($stages as $stage): ?>

                                <option
                                    value="<?= e($stage) ?>"
                                    <?= $profile['startup_stage'] === $stage ? 'selected' : '' ?>
                                >
                                    <?= e($stage) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div>

                        <label for="collaboration_budget" class="block text-sm font-semibold text-slate-700 mb-2">
                            Collaboration Budget
                        </label>

                        <select
                            id="collaboration_budget"
                            name="collaboration_budget"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none transition"
                        >

                            <option value="">Select your budget</option>

                            <?php
                            $budgets = [
                                'Under $100',
                                '$100 - $500',
                                '$500 - $1,000',
                                '$1,000 - $5,000',
                                '$5,000+',
                                'Open to non-monetary collaborations'
                            ];
                            ?>

                            <?php foreach ($budgets as $budget): ?>

                                <option
                                    value="<?= e($budget) ?>"
                                    <?= $profile['collaboration_budget'] === $budget ? 'selected' : '' ?>
                                >
                                    <?= e($budget) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>

            </section>

        <?php else: ?>

            <!-- Creator information -->
            <section class="bg-white border border-slate-200 rounded-2xl overflow-hidden">

                <div class="px-6 py-5 border-b border-slate-100">

                    <div class="flex items-center gap-3">

                        <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                            <i class="fas fa-users"></i>
                        </div>

                        <div>

                            <h2 class="font-bold text-slate-900">
                                Creator Information
                            </h2>

                            <p class="text-sm text-slate-500 mt-1">
                                Share your audience and collaboration rates.
                            </p>

                        </div>

                    </div>

                </div>

                <div class="p-6 space-y-5">

                    <div>

                        <label for="social_platforms" class="block text-sm font-semibold text-slate-700 mb-2">
                            Social Media Platforms
                        </label>

                        <input
                            type="text"
                            id="social_platforms"
                            name="social_platforms"
                            value="<?= e($profile['social_platforms']) ?>"
                            maxlength="500"
                            placeholder="e.g. YouTube, Instagram, TikTok"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none transition"
                        >

                    </div>


                    <div>

                        <label for="audience_size" class="block text-sm font-semibold text-slate-700 mb-2">
                            Audience Size
                        </label>

                        <select
                            id="audience_size"
                            name="audience_size"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none transition"
                        >

                            <option value="">Select audience size</option>

                            <?php
                            $audiences = [
                                'Under 1,000',
                                '1,000 - 10,000',
                                '10,001 - 50,000',
                                '50,001 - 100,000',
                                '100,001 - 500,000',
                                '500,001 - 1 million',
                                'Over 1 million'
                            ];
                            ?>

                            <?php foreach ($audiences as $audience): ?>

                                <option
                                    value="<?= e($audience) ?>"
                                    <?= $profile['audience_size'] === $audience ? 'selected' : '' ?>
                                >
                                    <?= e($audience) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div>

                        <label for="creator_rate" class="block text-sm font-semibold text-slate-700 mb-2">
                            Collaboration Rate
                        </label>

                        <input
                            type="text"
                            id="creator_rate"
                            name="creator_rate"
                            value="<?= e($profile['creator_rate']) ?>"
                            maxlength="100"
                            placeholder="e.g. $200 per campaign, negotiable"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none transition"
                        >

                    </div>

                </div>

            </section>

        <?php endif; ?>


        <!-- Save button -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

            <p class="text-sm text-slate-500">
                <i class="fas fa-lock mr-1"></i>
                Your profile information is securely saved.
            </p>

            <button
                type="submit"
                class="inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-8 py-3 rounded-xl transition shadow-sm"
            >
                <i class="fas fa-save"></i>
                Save My Profile
            </button>

        </div>

    </form>

</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>
