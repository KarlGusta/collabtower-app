
<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    redirect('/collabtower-app/dashboard/');
}

$pageTitle = 'Log In | Collab Tower';
$pageDescription = 'Log in to your Collab Tower account.';

$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = 'Please enter a valid email address.';

    } elseif ($password === '') {

        $error = 'Please enter your password.';

    } else {

        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, password, account_type, account_status
             FROM users
             WHERE email = :email
             LIMIT 1'
        );

        $stmt->execute([
            'email' => $email
        ]);

        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {

            $error = 'Invalid email address or password.';

        } elseif ($user['account_status'] !== 'active') {

            $error = 'Your account is currently suspended. Please contact support.';

        } else {

            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['account_type'] = $user['account_type'];

            redirect('/collabtower-app/dashboard/');
        }
    }
}

require_once __DIR__ . '/../includes/header.php';

?>

<section class="min-h-screen bg-gray-50 py-16 px-4">

    <div class="max-w-md mx-auto">

        <div class="text-center mb-8">

            <h1 class="text-3xl font-bold text-gray-900">
                Welcome back
            </h1>

            <p class="text-gray-600 mt-3">
                Log in to continue building meaningful collaborations.
            </p>

        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">

            <?php display_flash_message(); ?>

            <?php if ($error): ?>

                <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-6 text-sm">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="" class="space-y-5">

                <div>

                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                        Email address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e($email) ?>"
                        required
                        maxlength="190"
                        autocomplete="email"
                        placeholder="you@example.com"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                    >

                </div>

                <div>

                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                        Password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Enter your password"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                    >

                </div>

                <button
                    type="submit"
                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 px-4 rounded-lg transition duration-200"
                >
                    Log In
                </button>

            </form>

            <p class="text-center text-sm text-gray-600 mt-6">

                Don't have an account?

                <a
                    href="/collabtower-app/auth/register.php"
                    class="text-indigo-600 hover:text-indigo-700 font-semibold"
                >
                    Create an account
                </a>

            </p>

        </div>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
