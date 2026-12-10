
<?php

require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Collab Tower';
$pageDescription = $pageDescription ?? 'Find creators who actually want to work with you. AI-ranked creator matches, mutual interest, and warm introductions.';

$unreadNotifications = 0;

if (is_logged_in()) {
    require_once __DIR__ . '/database.php';
    require_once __DIR__ . '/notifications.php';

    $unreadNotifications = get_unread_notification_count(
        $pdo,
        (int) $_SESSION['user_id']
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> | Collab Tower</title>

    <meta name="description" content="<?= e($pageDescription) ?>">

    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif']
                    },
                    colors: {
                        brand: {
                            50: '#eef2ff',
                            100: '#e0e7ff',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                            900: '#1e1b4b'
                        }
                    }
                }
            }
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link rel="stylesheet" href="/collabtower-app/assets/css/style.css">
</head>

<body class="bg-white text-slate-900 antialiased">

<header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-100">

    <nav class="max-w-7xl mx-auto px-6 lg:px-8">

        <div class="flex items-center justify-between h-20">

            <a href="/collabtower-app/" class="flex items-center gap-2">

                <div class="w-10 h-10 rounded-xl bg-brand-600 flex items-center justify-center text-white font-extrabold text-xl">
                    C
                </div>

                <span class="text-xl font-extrabold tracking-tight text-slate-900">
                    Collab<span class="text-brand-600">Tower</span>
                </span>

            </a>

            <div class="hidden lg:flex items-center gap-8 text-sm font-semibold text-slate-600">

                <a href="/collabtower-app/startups.php" class="hover:text-brand-600 transition">
                    For Startups
                </a>

                <a href="/collabtower-app/creators.php" class="hover:text-brand-600 transition">
                    For Creators
                </a>

                <a href="/collabtower-app/blog.php" class="hover:text-brand-600 transition">
                    Blog
                </a>

                <a href="/collabtower-app/free-tools.php" class="hover:text-brand-600 transition">
                    Free Tools
                </a>

                <a href="/collabtower-app/resources.php" class="hover:text-brand-600 transition">
                    Resources
                </a>

            </div>

            <div class="hidden lg:flex items-center gap-5">

                <?php if (is_logged_in()): ?>

                    <a
                        href="/collabtower-app/dashboard/notifications.php"
                        class="relative flex items-center justify-center w-10 h-10 rounded-full text-slate-600 hover:text-brand-600 hover:bg-brand-50 transition"
                        aria-label="Notifications"
                        title="Notifications"
                    >

                        <i class="far fa-bell text-xl"></i>

                        <?php if ($unreadNotifications > 0): ?>

                            <span class="absolute -top-1 -right-1 min-w-5 h-5 px-1 flex items-center justify-center rounded-full bg-red-500 text-white text-xs font-bold">
                                <?= $unreadNotifications > 99 ? '99+' : $unreadNotifications ?>
                            </span>

                        <?php endif; ?>

                    </a>

                    <a
                        href="/collabtower-app/dashboard/home.php"
                        class="text-sm font-semibold text-slate-700 hover:text-brand-600"
                    >
                        Dashboard
                    </a>

                <?php else: ?>

                    <a href="/collabtower-app/auth/login.php" class="text-sm font-semibold text-slate-700 hover:text-brand-600">
                        Log in
                    </a>

                <?php endif; ?>

                <a href="/collabtower-app/auth/register.php" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-3 rounded-full text-sm font-bold transition shadow-lg shadow-brand-600/20">
                    Start Matching
                </a>

            </div>

            <button
                id="mobile-menu-button"
                class="lg:hidden text-slate-700 text-xl"
                aria-label="Open navigation menu"
                aria-expanded="false"
                aria-controls="mobile-menu"
            >
                <i class="fas fa-bars"></i>
            </button>

        </div>

        <div id="mobile-menu" class="hidden lg:hidden pb-6 space-y-4">

            <a href="/collabtower-app/startups.php" class="block text-sm font-semibold text-slate-700">
                For Startups
            </a>

            <a href="/collabtower-app/creators.php" class="block text-sm font-semibold text-slate-700">
                For Creators
            </a>

            <a href="/collabtower-app/blog.php" class="block text-sm font-semibold text-slate-700">
                Blog
            </a>

            <a href="/collabtower-app/free-tools.php" class="block text-sm font-semibold text-slate-700">
                Free Tools
            </a>

            <a href="/collabtower-app/resources.php" class="block text-sm font-semibold text-slate-700">
                Resources
            </a>

            <?php if (is_logged_in()): ?>

                <a href="/collabtower-app/dashboard/home.php" class="block text-sm font-semibold text-slate-700">
                    Dashboard
                </a>

                <a href="/collabtower-app/dashboard/notifications.php" class="flex items-center gap-3 text-sm font-semibold text-slate-700">

                    <span>
                        <i class="far fa-bell mr-1"></i>
                        Notifications
                    </span>

                    <?php if ($unreadNotifications > 0): ?>

                        <span class="min-w-5 h-5 px-1 flex items-center justify-center rounded-full bg-red-500 text-white text-xs font-bold">
                            <?= $unreadNotifications > 99 ? '99+' : $unreadNotifications ?>
                        </span>

                    <?php endif; ?>

                </a>

                <a href="/collabtower-app/auth/logout.php" class="block text-sm font-semibold text-slate-700">
                    Log out
                </a>

            <?php else: ?>

                <a href="/collabtower-app/auth/login.php" class="block text-sm font-semibold text-slate-700">
                    Log in
                </a>

            <?php endif; ?>

            <a href="/collabtower-app/auth/register.php" class="block text-center bg-brand-600 text-white px-6 py-3 rounded-full text-sm font-bold">
                Start Matching
            </a>

        </div>

    </nav>

</header>

<main>
