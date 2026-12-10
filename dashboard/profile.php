
<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int) $_SESSION['user_id'];

// Fetch the user's account type.
$stmt = $pdo->prepare(
    'SELECT id, full_name, account_type, account_status
     FROM users
     WHERE id = :id
     LIMIT 1'
);

$stmt->execute(['id' => $userId]);

$user = $stmt->fetch();

if (!$user) {
    redirect('/collabtower-app/auth/logout.php');
}

if ($user['account_status'] !== 'active') {
    redirect('/collabtower-app/auth/logout.php');
}

$accountType = $user['account_type'];

$isStartup = $accountType === 'startup';

$pageTitle = 'My Profile | Collab Tower';
$pageDescription = 'Build your Collab Tower profile and improve your collaboration opportunities.';

$errors = [];
$success = '';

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

require_once __DIR__ . '/../includes/header.php';

?>

<section class="min-h-screen bg-gray-50 py-12 px-4">

    <div class="max-w-3xl mx-auto">

        <div class="mb-8">

            <p class="text-sm text-indigo-600 font-semibold uppercase tracking-wide">
                <?= $isStartup ? 'Startup Profile' : 'Creator Profile' ?>
            </p>

            <h1 class="text-3xl font-bold text-gray-900 mt-2">
                Build your profile
            </h1>

            <p class="text-gray-600 mt-2">
                Help us understand who you are, what you offer and the collaborations you want.
            </p>

        </div>

        <?php display_flash_message(); ?>

        <?php if (!empty($errors)): ?>

            <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-6">

                <ul class="list-disc pl-5 space-y-1 text-sm">

                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>

        <form method="POST" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 md:p-8 space-y-6">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>"
            >

            <div>

                <h2 class="text-lg font-bold text-gray-900 mb-4">
                    Basic Information
                </h2>

                <div class="space-y-5">

                    <div>

                        <label for="profile_name" class="block text-sm font-medium text-gray-700 mb-2">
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
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none"
                        >

                    </div>

                    <div>

                        <label for="website" class="block text-sm font-medium text-gray-700 mb-2">
                            Website
                        </label>

                        <input
                            type="url"
                            id="website"
                            name="website"
                            value="<?= e($profile['website']) ?>"
                            placeholder="https://example.com"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none"
                        >

                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        <div>

                            <label for="location" class="block text-sm font-medium text-gray-700 mb-2">
                                Location
                            </label>

                            <input
                                type="text"
                                id="location"
                                name="location"
                                value="<?= e($profile['location']) ?>"
                                maxlength="150"
                                placeholder="e.g. Nairobi, Kenya"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none"
                            >

                        </div>

                        <div>

                            <label for="industry" class="block text-sm font-medium text-gray-700 mb-2">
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
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none"
                            >

                        </div>

                    </div>

                    <div>

                        <label for="bio" class="block text-sm font-medium text-gray-700 mb-2">
                            <?= $isStartup ? 'About Your Startup' : 'About You' ?>
                        </label>

                        <textarea
                            id="bio"
                            name="bio"
                            rows="4"
                            required
                            placeholder="Tell us about yourself, your business and your goals..."
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none"
                        ><?= e($profile['bio']) ?></textarea>

                    </div>

                </div>

            </div>

            <div class="border-t border-gray-100 pt-6">

                <h2 class="text-lg font-bold text-gray-900 mb-4">
                    Collaboration Details
                </h2>

                <div class="space-y-5">

                    <div>

                        <label for="offerings" class="block text-sm font-medium text-gray-700 mb-2">
                            What do you bring to a collaboration?
                        </label>

                        <textarea
                            id="offerings"
                            name="offerings"
                            rows="4"
                            required
                            placeholder="Describe your skills, products, services, audience or resources..."
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none"
                        ><?= e($profile['offerings']) ?></textarea>

                    </div>

                    <div>

                        <label for="seeking" class="block text-sm font-medium text-gray-700 mb-2">
                            What are you looking for?
                        </label>

                        <textarea
                            id="seeking"
                            name="seeking"
                            rows="4"
                            required
                            placeholder="Describe your ideal collaboration partner and goals..."
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none"
                        ><?= e($profile['seeking']) ?></textarea>

                    </div>

                </div>

            </div>

            <?php if ($isStartup): ?>

                <div class="border-t border-gray-100 pt-6">

                    <h2 class="text-lg font-bold text-gray-900 mb-4">
                        Startup Information
                    </h2>

                    <div class="space-y-5">

                        <div>

                            <label for="startup_stage" class="block text-sm font-medium text-gray-700 mb-2">
                                Startup Stage
                            </label>

                            <select
                                id="startup_stage"
                                name="startup_stage"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500 outline-none"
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

                            <label for="collaboration_budget" class="block text-sm font-medium text-gray-700 mb-2">
                                Collaboration Budget
                            </label>

                            <select
                                id="collaboration_budget"
                                name="collaboration_budget"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500 outline-none"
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

                </div>

            <?php else: ?>

                <div class="border-t border-gray-100 pt-6">

                    <h2 class="text-lg font-bold text-gray-900 mb-4">
                        Creator Information
                    </h2>

                    <div class="space-y-5">

                        <div>

                            <label for="social_platforms" class="block text-sm font-medium text-gray-700 mb-2">
                                Social Media Platforms
                            </label>

                            <input
                                type="text"
                                id="social_platforms"
                                name="social_platforms"
                                value="<?= e($profile['social_platforms']) ?>"
                                maxlength="500"
                                placeholder="e.g. YouTube, Instagram, TikTok"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none"
                            >

                        </div>

                        <div>

                            <label for="audience_size" class="block text-sm font-medium text-gray-700 mb-2">
                                Audience Size
                            </label>

                            <select
                                id="audience_size"
                                name="audience_size"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500 outline-none"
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

                            <label for="creator_rate" class="block text-sm font-medium text-gray-700 mb-2">
                                Collaboration Rate
                            </label>

                            <input
                                type="text"
                                id="creator_rate"
                                name="creator_rate"
                                value="<?= e($profile['creator_rate']) ?>"
                                maxlength="100"
                                placeholder="e.g. $200 per campaign, negotiable"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none"
                            >

                        </div>

                    </div>

                </div>

            <?php endif; ?>

            <div class="pt-4">

                <button
                    type="submit"
                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 px-6 rounded-lg transition duration-200"
                >
                    Save My Profile
                </button>

            </div>

        </form>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
