<?php
// Authors: Anh Duc Nguyen, Nhan X. Nguyen, and John Shenasky
$op = $_GET['op'] ?? 'home';
if ($op === 'professor-sign-in') {
    header('Location: dashboard.php?op=student');
    exit();
}

session_start();
include("util.php");

if (!isset($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(16));
}
$student = getStudent($db, $_SESSION['uid'] ?? 0);

// Handle submitted forms before displaying the page.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkForm();
    $destination = 'student';
    switch ($op) {
        case 'login':
            $_SESSION['message'] = loginStudent($db, $_POST);
            break;
        case 'sign-up':
            $result = createAccount($db, $_POST);
            $_SESSION['message'] = $result['message'];
            if (!$result['success']) {
                $destination = 'sign-up';
            }
            break;
        case 'post':
            $_SESSION['message'] = postEvaluation($db, $student['user_id'] ?? 0, $_POST);
            break;
        case 'edit':
            $_SESSION['message'] = updateStudentEvaluation($db, $student['user_id'] ?? 0, $_POST);
            break;
        case 'delete':
            $_SESSION['message'] = deleteStudentEvaluation($db, $student['user_id'] ?? 0, $_POST);
            break;
        case 'logout':
            unset($_SESSION['uid']);
            $destination = 'home';
            break;
    }
    if (in_array($op, ['edit', 'delete'], true)) {
        $destination .= '&tab=history';
    }
    header('Location: dashboard.php?op=' . $destination);
    exit();
}
?>
<!DOCTYPE html>
<HTML lang="en">

<HEAD>
    <META charset="UTF-8">
    <META name="viewport" content="width=device-width, initial-scale=1">
    <TITLE>ClassExp</TITLE>
    <LINK rel="stylesheet" href="style.css?v=<?php print filemtime(__DIR__ . '/style.css'); ?>">
</HEAD>

<BODY class="site-page">
    <?php
    switch ($op) {
        case 'student':
            $message = $_SESSION['message'] ?? '';
            unset($_SESSION['message']);

            if ($student) {
                showStudentDashboard($db, $student, $message);
            } elseif (isLocalDevelopment() && ($_GET['view'] ?? '') === 'dashboard') {
                showLocalDashboard('student');
            } else {
                showSignInPage($message);
            }
            break;
        case 'sign-up':
            $message = $_SESSION['message'] ?? '';
            unset($_SESSION['message']);
            showSignUpPage($message);
            break;
        case 'courses':
            showCoursesPage($db, $student, $_GET['q'] ?? '');
            break;
        case 'professor':
        case 'admin':
            if (isLocalDevelopment()) {
                showLocalDashboard($op);
                break;
            }
            // Staff access will use server-side role checks once connected.
        default:
            showLandingPage($student);
            break;
    }
    ?>
    <SCRIPT>
        document.addEventListener('click', event => {
            const target = event.target;
            if (!(target instanceof Element)) {
                return;
            }
            const trigger = target.closest('[data-review-dialog]');
            if (trigger) {
                const dialog = document.getElementById(trigger.getAttribute('data-review-dialog'));
                if (dialog instanceof HTMLDialogElement) {
                    dialog.showModal();
                }
                return;
            }
            if (target instanceof HTMLDialogElement && target.classList.contains('review-dialog')) {
                target.close();
            }
        });
    </SCRIPT>
</BODY>

</HTML>
