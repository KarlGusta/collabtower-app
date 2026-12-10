
<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect users who are already logged in.
if (is_logged_in()) {
    redirect('/collabtower-app/dashboard/');
}

$pageTitle = 'Create Your Account | Collab Tower';
$pageDescription = 'Join Collab Tower and connect with the right startups and creators.';

$errors = [];

$fullName = '';
$email = '';
$accountType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $accountType = $_POST['account_type'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate full name.
    if ($fullName === '') {
        $errors[] = 'Please enter your full name.';
    } elseif (strlen($fullName) > 150) {
        $errors[] = 'Your name must not exceed 150 characters.';
    }

    // Validate email.
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (strlen($email) > 190) {
        $errors[] = 'Your email address is too long.';
    }

    // Validate account type.
    if (!in_array($accountType, ['startup', 'creator'], true)) {
        $errors[] = 'Please select whether you are a startup or creator.';
    }

    // Validate password.
    if (strlen($password) < 8) {
        $errors[] = 'Your password must contain at least 8 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Your passwords do not match.';
    }

    // Check whether the email already exists.
    if (empty($errors)) {

        $stmt = $pdo->prepare(
            'SELECT id FROM users WHERE email = :email LIMIT 1'
        );

        $stmt->execute([
            'email' => $email
        ]);

        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    // Create the account.
    if (empty($errors)) {

        try {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare(
                'INSERT INTO users
                (full_name, email, password, account_type)
                VALUES
                (:full_name, :email, :password, :account_type)'
            );

            $stmt->execute([
                'full_name' => $fullName,
                'email' => $email,
                'password' => $hashedPassword,
                'account_type' => $accountType
            ]);

            set_flash_message(
                'success',
                'Your account has been created successfully. Please log in.'
            );

            redirect('/collabtower-app/auth/login.php');

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $errors[] = 'Something went wrong while creating your account. Please try again.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';

?>

<section class="min-h-screen bg-gray-50 py-16 px-4">

    <div class="max-w-md mx-auto">

        <div class="text-center mb-8">

            <h1 class="text-3xl font-bold text-gray-900">
                Create your account
            </h1>

            <p class="text-gray-600 mt-3">
                Join Collab Tower and find the right people to work with.
            </p>

        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">

            <?php if (!empty($errors)): ?>

                <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-6">

                    <ul class="list-disc pl-5 space-y-1 text-sm">

                        <?php foreach ($errors as $error): ?>

                            <li><?= e($error) ?></li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            <?php endif; ?>

            <form method="POST" action="" class="space-y-5">

                <div>

                    <label for="full_name" class="block text-sm font-medium text-gray-700 mb-2">
                        Full name
                    </label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        value="<?= e($fullName) ?>"
                        required
                        maxlength="150"
                        autocomplete="name"
                        placeholder="Enter your full name"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                    >

                </div>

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

                    <label for="account_type" class="block text-sm font-medium text-gray-700 mb-2">
                        I am joining as
                    </label>

                    <select
                        id="account_type"
                        name="account_type"
                        required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white"
                    >

                        <option value="">Select account type</option>

                        <option value="startup" <?= $accountType === 'startup' ? 'selected' : '' ?>>
                            Startup
                        </option>

                        <option value="creator" <?= $accountType === 'creator' ? 'selected' : '' ?>>
                            Creator
                        </option>

                    </select>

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
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="At least 8 characters"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                    >

                </div>

                <div>

                    <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">
                        Confirm password
                    </label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Re-enter your password"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                    >

                </div>

                <button
                    type="submit"
                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 px-4 rounded-lg transition duration-200"
                >
                    Create Account
                </button>

            </form>

            <p class="text-center text-sm text-gray-600 mt-6">

                Already have an account?

                <a
                    href="/collabtower-app/auth/login.php"
                    class="text-indigo-600 hover:text-indigo-700 font-semibold"
                >
                    Log in
                </a>

            </p>

        </div>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
