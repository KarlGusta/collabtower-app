
<?php

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/notifications.php';

require_login();

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT id, full_name, email, account_type
     FROM users
     WHERE id = :id
     LIMIT 1'
);

$stmt->execute(['id' => $userId]);
$dashboardUser = $stmt->fetch();

if (!$dashboardUser) {
    redirect('/collabtower-app/auth/logout.php');
}

$unreadNotifications = get_unread_notification_count(
    $pdo,
    $userId
);

$pageTitle = $pageTitle ?? 'Dashboard';

$currentPage = basename($_SERVER['PHP_SELF']);

$navigation = [
    [
        'label' => 'Dashboard',
        'icon' => 'fa-house',
        'url' => '/collabtower-app/dashboard/home.php',
        'file' => 'home.php'
    ],
    [
        'label' => 'Discover Matches',
        'icon' => 'fa-users',
        'url' => '/collabtower-app/dashboard/matches.php',
        'file' => 'matches.php'
    ],
    [
        'label' => 'Conversations',
        'icon' => 'fa-comments',
        'url' => '/collabtower-app/dashboard/conversations.php',
        'file' => 'conversations.php'
    ],
    [
        'label' => 'Notifications',
        'icon' => 'fa-bell',
        'url' => '/collabtower-app/dashboard/notifications.php',
        'file' => 'notifications.php'
    ],
    [
        'label' => 'My Profile',
        'icon' => 'fa-user',
        'url' => '/collabtower-app/dashboard/profile.php',
        'file' => 'profile.php'
    ]
];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> | Collab Tower</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Bricolage Grotesque', 'sans-serif']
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

    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600;12..96,700;12..96,800&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <link rel="stylesheet" href="/collabtower-app/assets/css/style.css">

    <style>
        body {
            font-family: 'Bricolage Grotesque', sans-serif;
        }
    </style>
</head>

<body class="font-sans bg-[#f6f8fc] text-slate-800 antialiased">

<div class="min-h-screen flex">

    <!-- Mobile Sidebar Overlay -->
    <div
        id="dashboard-overlay"
        class="fixed inset-0 bg-slate-900/40 z-40 hidden lg:hidden"
    ></div>

    <!-- Sidebar -->
    <aside
        id="dashboard-sidebar"
        class="fixed lg:sticky top-0 left-0 z-50 h-screen w-72 bg-white border-r border-slate-200 flex flex-col -translate-x-full lg:translate-x-0 transition-transform duration-300"
    >

        <!-- Logo -->
        <div class="h-20 px-6 flex items-center justify-between border-b border-slate-100">

            <a href="/collabtower-app/dashboard/home.php" class="flex items-center gap-3">

                <div class="w-10 h-10 rounded-xl bg-brand-600 flex items-center justify-center text-white font-extrabold text-xl">
                    C
                </div>

                <span class="text-xl font-extrabold tracking-tight text-slate-900">
                    Collab<span class="text-brand-600">Tower</span>
                </span>

            </a>

            <button
                id="dashboard-close"
                class="lg:hidden text-slate-500 hover:text-slate-900 text-xl"
                aria-label="Close sidebar"
            >
                <i class="fas fa-times"></i>
            </button>

        </div>


        <!-- Main Action -->
        <div class="px-5 py-6">

            <a
                href="/collabtower-app/dashboard/matches.php"
                class="flex items-center justify-center gap-3 w-full bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3.5 px-5 rounded-xl shadow-sm transition"
            >
                <i class="fas fa-search"></i>
                Discover Matches
            </a>

        </div>


        <!-- Navigation -->
        <div class="px-4">

            <p class="px-3 mb-3 text-xs font-bold uppercase tracking-wider text-slate-400">
                Workspace
            </p>

            <nav class="space-y-1">

                <?php foreach ($navigation as $item): ?>

                    <?php
                    $active = $currentPage === $item['file'];

                    $classes = $active
                        ? 'bg-brand-50 text-brand-700 font-bold'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900';
                    ?>

                    <a
                        href="<?= e($item['url']) ?>"
                        class="flex items-center justify-between px-3 py-3 rounded-xl transition <?= $classes ?>"
                    >

                        <span class="flex items-center gap-3">

                            <i class="fas <?= e($item['icon']) ?> w-5 text-center"></i>

                            <span class="text-sm">
                                <?= e($item['label']) ?>
                            </span>

                        </span>

                        <?php if ($item['file'] === 'notifications.php' && $unreadNotifications > 0): ?>

                            <span class="bg-red-500 text-white text-xs font-bold min-w-5 h-5 px-1 rounded-full flex items-center justify-center">
                                <?= $unreadNotifications > 99 ? '99+' : $unreadNotifications ?>
                            </span>

                        <?php endif; ?>

                    </a>

                <?php endforeach; ?>

            </nav>

        </div>


        <!-- Account Section -->
        <div class="mt-auto p-4 border-t border-slate-100">

            <div class="flex items-center gap-3 p-3 mb-2">

                <div class="w-10 h-10 rounded-full bg-brand-100 text-brand-700 flex items-center justify-center font-bold">
                    <?= e(strtoupper(substr($dashboardUser['full_name'], 0, 1))) ?>
                </div>

                <div class="min-w-0">

                    <p class="text-sm font-bold text-slate-900 truncate">
                        <?= e($dashboardUser['full_name']) ?>
                    </p>

                    <p class="text-xs text-slate-500 capitalize">
                        <?= e($dashboardUser['account_type']) ?>
                    </p>

                </div>

            </div>

            <a
                href="/collabtower-app/auth/logout.php"
                class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-semibold text-slate-600 hover:bg-red-50 hover:text-red-600 transition"
            >
                <i class="fas fa-sign-out-alt w-5 text-center"></i>
                Sign out
            </a>

        </div>

    </aside>


    <!-- Main Workspace -->
    <div class="flex-1 min-w-0">

        <!-- Top Navigation -->
        <header class="sticky top-0 z-30 min-h-20 bg-white border-b border-slate-200 px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-4">

            <!-- Left Section -->
            <div class="flex items-center gap-4 shrink-0">

                <button
                    id="dashboard-menu-button"
                    class="lg:hidden text-slate-600 hover:text-brand-600 text-xl"
                    aria-label="Open sidebar"
                >
                    <i class="fas fa-bars"></i>
                </button>

                <div class="hidden sm:block">

                    <p class="text-sm font-bold text-slate-900">
                        <?= e($pageTitle) ?>
                    </p>

                    <p class="text-xs text-slate-500">
                        Welcome back, <?= e($dashboardUser['full_name']) ?>
                    </p>

                </div>

            </div>


            <!-- Global Search -->
            <form
                action="/collabtower-app/dashboard/search.php"
                method="GET"
                class="flex-1 max-w-xl"
                role="search"
            >

                <div class="relative">

                    <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>

                    <input
                        type="search"
                        name="q"
                        placeholder="Search matches and conversations..."
                        aria-label="Search matches and conversations"
                        class="w-full bg-slate-100 hover:bg-slate-50 focus:bg-white border border-transparent focus:border-brand-500 rounded-xl pl-11 pr-4 py-3 text-sm outline-none focus:ring-4 focus:ring-brand-100 transition"
                        autocomplete="off"
                    >

                </div>

            </form>


            <!-- Right Section -->
            <div class="flex items-center gap-2 sm:gap-4 shrink-0">

                <a
                    href="/collabtower-app/dashboard/notifications.php"
                    class="relative w-10 h-10 rounded-full flex items-center justify-center text-slate-600 hover:bg-slate-100 hover:text-brand-600 transition"
                    aria-label="Notifications"
                    title="Notifications"
                >

                    <i class="far fa-bell text-xl"></i>

                    <?php if ($unreadNotifications > 0): ?>

                        <span class="absolute top-1 right-1 w-2.5 h-2.5 bg-red-500 border-2 border-white rounded-full"></span>

                    <?php endif; ?>

                </a>


                <a
                    href="/collabtower-app/dashboard/profile.php"
                    class="flex items-center gap-2"
                    title="My Profile"
                >

                    <div class="w-9 h-9 rounded-full bg-brand-100 text-brand-700 flex items-center justify-center font-bold">
                        <?= e(strtoupper(substr($dashboardUser['full_name'], 0, 1))) ?>
                    </div>

                    <span class="hidden xl:block text-sm font-semibold text-slate-700">
                        <?= e($dashboardUser['full_name']) ?>
                    </span>

                </a>

            </div>

        </header>


        <!-- Page Content -->
        <main class="p-4 sm:p-6 lg:p-8">
