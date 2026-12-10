
<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/notifications.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/collabtower-app/dashboard/matches.php');
}

$userId = (int) $_SESSION['user_id'];

// Validate CSRF token.
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    set_flash_message(
        'error',
        'Your session has expired. Please try again.'
    );

    redirect('/collabtower-app/dashboard/matches.php');
}

// Validate submitted information.
$matchId = filter_input(
    INPUT_POST,
    'match_id',
    FILTER_VALIDATE_INT
);

$action = $_POST['action'] ?? '';

if (
    !$matchId ||
    !in_array($action, ['interested', 'passed'], true)
) {
    set_flash_message('error', 'Invalid match action.');

    redirect('/collabtower-app/dashboard/matches.php');
}

try {

    $pdo->beginTransaction();

    // Lock the match and verify that the current user belongs to it.
    $stmt = $pdo->prepare(
        'SELECT
            m.id,
            m.startup_id,
            m.creator_id,
            m.startup_interest,
            m.creator_interest,
            m.match_status,
            u.account_type,
            u.full_name AS current_user_name

         FROM matches m

         INNER JOIN users u
            ON u.id = :user_id

         WHERE m.id = :match_id
           AND (
                m.startup_id = :startup_id
                OR m.creator_id = :creator_id
           )

         LIMIT 1
         FOR UPDATE'
    );

    $stmt->execute([
        'user_id' => $userId,
        'match_id' => $matchId,
        'startup_id' => $userId,
        'creator_id' => $userId
    ]);

    $match = $stmt->fetch();

    if (!$match) {
        throw new RuntimeException('Match not found.');
    }

    if (
        $match['match_status'] === 'rejected' ||
        $match['startup_interest'] === 'passed' ||
        $match['creator_interest'] === 'passed'
    ) {
        throw new RuntimeException('This match is no longer available.');
    }

    // Identify the current user's interest column.
    if ($match['account_type'] === 'startup') {

        $interestColumn = 'startup_interest';
        $otherInterest = $match['creator_interest'];
        $otherUserId = (int) $match['creator_id'];

    } else {

        $interestColumn = 'creator_interest';
        $otherInterest = $match['startup_interest'];
        $otherUserId = (int) $match['startup_id'];

    }

    if ($action === 'interested') {

        if ($match[$interestColumn] === 'interested') {
            throw new RuntimeException(
                'You have already expressed interest in this match.'
            );
        }

        $newStatus = $otherInterest === 'interested'
            ? 'mutual'
            : 'pending';

        $sql = "
            UPDATE matches
            SET $interestColumn = 'interested',
                match_status = :status
            WHERE id = :match_id
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            'status' => $newStatus,
            'match_id' => $matchId
        ]);

        $pdo->commit();

        if ($newStatus === 'mutual') {

            // Notify the person who expressed interest first.
            try {

                create_notification(
                    $pdo,
                    $otherUserId,
                    'mutual_match',
                    'It is a mutual match!',
                    $match['current_user_name'] .
                    ' is also interested in collaborating with you.',
                    '/collabtower-app/dashboard/conversations.php'
                );

            } catch (Throwable $notificationError) {

                error_log(
                    'Mutual match notification failed: ' .
                    $notificationError->getMessage()
                );

            }

            set_flash_message(
                'success',
                'It is a mutual match! Both parties are interested.'
            );

        } else {

            set_flash_message(
                'success',
                'Your interest has been recorded. We will notify you when the other party responds.'
            );

        }

    } else {

        // Record the pass action.
        $sql = "
            UPDATE matches
            SET $interestColumn = 'passed',
                match_status = 'rejected'
            WHERE id = :match_id
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            'match_id' => $matchId
        ]);

        $pdo->commit();

        set_flash_message(
            'success',
            'You have passed on this match.'
        );
    }

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    $errorMessage = $e instanceof RuntimeException
        ? $e->getMessage()
        : 'Something went wrong while updating your match. Please try again.';

    set_flash_message('error', $errorMessage);
}

redirect('/collabtower-app/dashboard/matches.php');
