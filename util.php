<?php
// Authors: Anh Duc Nguyen, Nhan X. Nguyen, and John Shenasky
$db = null;
if (!isLocalDevelopment() || !empty($_SESSION['uid']) || ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    include_once("db_connect.php");
}

function h($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function databaseUnavailableMessage()
{
    if (($GLOBALS['dbError'] ?? '') === 'password_missing') {
        return 'The server did not pass the database password to PHP. Check the .htaccess configuration.';
    }
    return 'The database connection failed. Check the database settings and PHP error log.';
}

function checkForm()
{
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        http_response_code(403);
        exit('Please reload the page and submit the form again.');
    }
}

function isLocalDevelopment()
{
    return PHP_SAPI === 'cli-server' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

function showSiteHeader($student, $page = 'home')
{
    ?>
    <HEADER class="landing-header">
        <A class="landing-brand" href="?op=home" aria-label="ClassExp home">
            <IMG class="landing-logo" src="gettysburg-college-seal.png"
                alt="Gettysburg College seal" width="60" height="60">
            <SPAN>Class<SPAN class="landing-accent">Exp</SPAN></SPAN>
        </A>
        <NAV class="landing-nav" aria-label="Main navigation">
            <?php if ($page !== 'home') { ?>
                <A href="?op=home">Home</A>
            <?php } ?>
            <A href="?op=courses"<?php if ($page === 'courses') print ' aria-current="page"'; ?>>Courses</A>
            <?php if ($student) { ?>
                <?php if ($student['role'] === 'admin') { ?>
                    <A href="?op=admin"<?php if ($page === 'admin') print ' aria-current="page"'; ?>>Admin dashboard</A>
                <?php } else { ?>
                    <A href="?op=student"<?php if ($page === 'student') print ' aria-current="page"'; ?>>My dashboard</A>
                <?php } ?>
                <?php showLogoutForm(); ?>
            <?php } else { ?>
                <?php if ($page !== 'sign-in') { ?>
                    <A href="?op=student"<?php if ($page === 'student') print ' aria-current="page"'; ?>>Sign in</A>
                <?php } ?>
                <?php if ($page !== 'sign-up') { ?>
                    <A href="?op=sign-up">Sign up</A>
                <?php } ?>
            <?php } ?>
        </NAV>
    </HEADER>
    <?php
}

function showLandingPage($student)
{
    showSiteHeader($student);
    ?>
    <MAIN class="landing-hero">
        <DIV class="landing-layout">
            <DIV class="landing-intro">
                <H1>Real Experience. <SPAN>Better Choices.</SPAN></H1>
                <P class="landing-description">Share what a class was really like. Rate the teaching,
                    workload, and grading to help Gettysburg College students choose their next course.</P>
                <FORM class="landing-search" method="GET" action="dashboard.php" role="search" aria-label="Course search">
                    <INPUT type="hidden" name="op" value="courses">
                    <SPAN class="search-icon" aria-hidden="true"></SPAN>
                    <INPUT type="search" name="q" aria-label="Course or professor" placeholder="Search courses and professors">
                    <BUTTON type="submit">Search</BUTTON>
                </FORM>
            </DIV>

            <SECTION class="landing-examples" aria-label="What you can do">
                <ARTICLE class="sample-card">
                    <H2>Browse course experiences</H2>
                    <P class="sample-comment">Search the catalog and expand a course to see real, anonymous student ratings and comments.</P>
                </ARTICLE>
                <ARTICLE class="sample-card">
                    <H2>Find professor feedback</H2>
                    <P class="sample-comment">Search the Computer Science faculty directory for ratings and comments submitted by students.</P>
                </ARTICLE>
                <ARTICLE class="sample-card">
                    <H2>Share your completed class</H2>
                    <P class="sample-comment">Students can review completed classes and the professor they had for that section.</P>
                </ARTICLE>
            </SECTION>
        </DIV>
    </MAIN>
    <?php
}

function showCoursesPage($db, $student, $search)
{
    $search = is_string($search) ? trim($search) : '';
    $courses = [];
    $professors = [];
    $loadFailed = !$db;
    if ($db) {
        try {
            $match = '%' . $search . '%';
            $searchCode = '%' . str_replace(' ', '', $search) . '%';
            $sql = $db->prepare("SELECT c.course_id, c.course_code AS code,
                                        c.course_name AS title, c.department, c.description,
                                        ROUND(AVG(e.overall_rating), 1) AS rating,
                                        COUNT(DISTINCT e.evaluation_id) AS review_count,
                                        ROUND(AVG(e.teaching_clarity), 1) AS clarity,
                                        ROUND(AVG(e.workload_rating), 1) AS workload,
                                        ROUND(AVG(e.grading_fairness), 1) AS fairness
                                 FROM courses c
                                 LEFT JOIN student_evaluations e
                                    ON e.course_id=c.course_id AND e.is_hidden=0
                                 WHERE (:search='' OR REPLACE(c.course_code, ' ', '') LIKE :search_code
                                        OR c.course_name LIKE :search_title
                                        OR c.department LIKE :search_department)
                                 GROUP BY c.course_id, c.course_code, c.course_name,
                                          c.department, c.description
                                 ORDER BY c.course_code");
            $sql->execute([
                'search' => $search,
                'search_code' => $searchCode,
                'search_title' => $match,
                'search_department' => $match
            ]);
            $courses = $sql->fetchAll();

            $sql = $db->prepare("SELECT p.professor_id, p.full_name, p.title,
                                        p.department, p.academic_focus, p.email, p.phone,
                                        ROUND(AVG(e.overall_rating), 1) AS rating,
                                        COUNT(e.evaluation_id) AS review_count,
                                        ROUND(AVG(e.teaching_clarity), 1) AS clarity,
                                        ROUND(AVG(e.workload_rating), 1) AS workload,
                                        ROUND(AVG(e.grading_fairness), 1) AS fairness
                                 FROM professors p
                                 LEFT JOIN student_evaluations e
                                    ON e.professor_id=p.professor_id AND e.is_hidden=0
                                 WHERE (:search='' OR p.full_name LIKE :search_name
                                        OR p.title LIKE :search_title
                                        OR p.department LIKE :search_department
                                        OR p.academic_focus LIKE :search_focus)
                                 GROUP BY p.professor_id, p.full_name, p.title, p.department,
                                          p.academic_focus, p.email, p.phone
                                 ORDER BY p.full_name");
            $sql->execute([
                'search' => $search,
                'search_name' => $match,
                'search_title' => $match,
                'search_department' => $match,
                'search_focus' => $match
            ]);
            $professors = $sql->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $loadFailed = true;
        }
    }
    showSiteHeader($student, 'courses');
    ?>
    <MAIN class="workspace">
        <HEADER class="page-intro">
            <H1>Browse courses and professors</H1>
        </HEADER>
        <FORM class="course-search panel" method="GET" action="dashboard.php" role="search" aria-label="Course search">
            <INPUT type="hidden" name="op" value="courses">
            <LABEL for="course-search">Course, professor, department, or area of study</LABEL>
            <DIV class="search-row">
                <INPUT id="course-search" type="search" name="q" value="<?php print h($search); ?>" placeholder="e.g. CS 111 or professor name">
                <BUTTON type="submit">Search</BUTTON>
                <?php if ($search !== '') { ?><A href="?op=courses">Clear</A><?php } ?>
            </DIV>
        </FORM>
        <?php if ($loadFailed) { ?>
            <?php
            $catalogMessage = $db
                ? 'The catalog is temporarily unavailable. Check the database setup and try again.'
                : databaseUnavailableMessage();
            ?>
            <P class="notice notice-error" role="alert"><?php print h($catalogMessage); ?></P>
        <?php } else { ?>
            <SECTION aria-labelledby="course-results-title">
                <HEADER class="page-intro"><H2 id="course-results-title">Courses</H2></HEADER>
                <?php if (!$courses) { ?><P class="panel">No courses match this search.</P><?php } else { ?>
                    <DIV class="course-grid">
                        <?php foreach ($courses as $course) { ?>
                            <ARTICLE class="panel course-card">
                                <P class="muted"><?php print h($course['code']); ?> · <?php print h($course['department']); ?></P>
                                <H2><?php print h($course['title']); ?></H2>
                                <P><?php print h($course['description']); ?></P>
                                <?php showReviewAverage($course); ?>
                                <?php showReviewDialog($db, 'course', $course['course_id'], $course); ?>
                            </ARTICLE>
                        <?php } ?>
                    </DIV>
                <?php } ?>
            </SECTION>
            <SECTION class="professor-results" aria-labelledby="professor-results-title">
                <HEADER class="page-intro"><H2 id="professor-results-title">Professors</H2></HEADER>
                <?php if (!$professors) { ?><P class="panel">No professors match this search.</P><?php } else { ?>
                    <DIV class="course-grid">
                        <?php foreach ($professors as $professor) { ?>
                            <ARTICLE class="panel course-card">
                                <P class="muted"><?php print h($professor['title']); ?> · <?php print h($professor['department']); ?></P>
                                <H2><?php print h($professor['full_name']); ?></H2>
                                <P class="muted"><A href="mailto:<?php print h($professor['email']); ?>"><?php print h($professor['email']); ?></A>
                                    · <?php print h($professor['phone']); ?></P>
                                <?php if ($professor['academic_focus'] !== '') { ?>
                                    <P><?php print h($professor['academic_focus']); ?></P>
                                <?php } ?>
                                <?php showReviewAverage($professor); ?>
                                <?php showReviewDialog($db, 'professor', $professor['professor_id'], $professor); ?>
                            </ARTICLE>
                        <?php } ?>
                    </DIV>
                <?php } ?>
            </SECTION>
        <?php } ?>
    </MAIN>
    <?php
}

function showReviewAverage($review)
{
    ?>
    <P class="course-rating">
        <?php if ($review['rating'] !== null) { ?>
            <?php showRatingStars($review['rating']); ?>
            <STRONG><?php print h($review['rating']); ?> / 5</STRONG> average rating
            <SPAN>(<?php print (int) $review['review_count']; ?>
                <?php print (int) $review['review_count'] === 1 ? 'review' : 'reviews'; ?>)</SPAN>
        <?php } else { ?>
            <STRONG>No student reviews yet</STRONG>
        <?php } ?>
    </P>
    <?php
}

function showRatingStars($score)
{
    $rounded = (int) round((float) $score);
    $rounded = max(0, min(5, $rounded));
    ?>
    <SPAN class="review-stars" role="img" aria-label="<?php print h($score); ?> out of 5 stars">
        <SPAN class="filled-stars"><?php print str_repeat('★', $rounded); ?></SPAN><?php print str_repeat('☆', 5 - $rounded); ?>
    </SPAN>
    <?php
}

function showRatingBreakdown($review)
{
    ?>
    <DL class="rating-summary">
        <?php foreach ([
            'clarity' => 'Teaching clarity',
            'workload' => 'Workload',
            'fairness' => 'Grading fairness',
            'rating' => 'Overall experience'
        ] as $field => $label) { ?>
            <DIV>
                <DT><?php print h($label); ?></DT>
                <DD>
                    <?php if ($review[$field] === null) { ?>
                        <SPAN class="muted">No ratings</SPAN>
                    <?php } else { ?>
                        <?php showRatingStars($review[$field]); ?>
                        <SPAN><?php print h($review[$field]); ?> / 5</SPAN>
                    <?php } ?>
                </DD>
            </DIV>
        <?php } ?>
    </DL>
    <?php
}

function showReviewDialog($db, $type, $id, $review)
{
    $dialogId = $type . '-reviews-' . (int) $id;
    $heading = $type === 'professor'
        ? $review['full_name']
        : $review['code'] . ' · ' . $review['title'];
    ?>
    <BUTTON class="review-dialog-trigger" type="button" data-review-dialog="<?php print h($dialogId); ?>">
        Ratings and student comments
    </BUTTON>
    <DIALOG class="review-dialog" id="<?php print h($dialogId); ?>"
        aria-labelledby="<?php print h($dialogId . '-title'); ?>">
        <HEADER class="review-dialog-header">
            <H2 id="<?php print h($dialogId . '-title'); ?>">
                Ratings for <?php print h($heading); ?>
            </H2>
            <FORM method="dialog">
                <BUTTON class="review-dialog-close" type="submit">Close</BUTTON>
            </FORM>
        </HEADER>
        <?php showRatingBreakdown($review); ?>
        <?php showAnonymousComments($db, $type, $id); ?>
    </DIALOG>
    <?php
}

function showAnonymousComments($db, $type, $id)
{
    if ($type === 'professor') {
        $sql = $db->prepare('SELECT c.course_code, e.comment
                             FROM student_evaluations e
                             JOIN courses c ON c.course_id=e.course_id
                             WHERE e.professor_id=? AND e.is_hidden=0
                             ORDER BY e.created_at DESC LIMIT 20');
    } else {
        $sql = $db->prepare('SELECT e.comment
                             FROM student_evaluations e
                             WHERE e.course_id=? AND e.is_hidden=0
                             ORDER BY e.created_at DESC LIMIT 20');
    }
    $sql->execute([$id]);
    $comments = $sql->fetchAll();
    ?>
    <DIV class="anonymous-comments">
        <H3>Recent anonymous comments</H3>
        <?php if (!$comments) { ?>
            <P class="muted">No comments have been submitted.</P>
        <?php } else { ?>
            <?php foreach ($comments as $comment) { ?>
                <BLOCKQUOTE>
                    <?php if (isset($comment['course_code'])) { ?>
                        <P class="muted"><?php print h($comment['course_code']); ?></P>
                    <?php } ?>
                    <P><?php print nl2br(h($comment['comment'])); ?></P>
                </BLOCKQUOTE>
            <?php } ?>
        <?php } ?>
    </DIV>
    <?php
}

function getStudent($db, $uid)
{
    if (!$db || !$uid)
        return false;
    $sql = $db->prepare("SELECT user_id, first_name, role FROM users WHERE user_id=? AND is_active=1");
    $sql->execute([$uid]);
    return $sql->fetch();
}

function showSignInPage($message)
{
    showSiteHeader(null, 'sign-in');
    ?>
    <MAIN class="landing-hero sign-in-main">
        <SECTION class="sign-in-panel" aria-labelledby="sign-in-title">
            <H1 id="sign-in-title">Sign in</H1>
            <?php if ($message !== '') { ?>
                <P class="sign-in-error" role="alert"><?php print h($message); ?></P>
            <?php } ?>
            <FORM method="POST" action="?op=login">
                <INPUT type="hidden" name="token" value="<?php print h($_SESSION['token']); ?>">
                <LABEL for="email">Email</LABEL>
                <INPUT id="email" type="email" name="email" autocomplete="username" required>
                <LABEL for="password">Password</LABEL>
                <INPUT id="password" type="password" name="password" autocomplete="current-password" required>
                <BUTTON type="submit">Sign in</BUTTON>
            </FORM>
            <P>New here? <A href="?op=sign-up">Create an account</A>.</P>
        </SECTION>
    </MAIN>
    <?php
}

function showSignUpPage($message)
{
    showSiteHeader(null, 'sign-up');
    ?>
    <MAIN class="landing-hero sign-in-main">
        <SECTION class="sign-in-panel" aria-labelledby="sign-up-title">
            <H1 id="sign-up-title">Create an account</H1>
            <?php if ($message !== '') { ?>
                <P class="sign-in-error" role="alert"><?php print h($message); ?></P>
            <?php } ?>
            <FORM method="POST" action="?op=sign-up">
                <INPUT type="hidden" name="token" value="<?php print h($_SESSION['token']); ?>">
                <LABEL for="first_name">First name</LABEL>
                <INPUT id="first_name" type="text" name="first_name" autocomplete="given-name"
                    maxlength="50" required>
                <LABEL for="last_name">Last name</LABEL>
                <INPUT id="last_name" type="text" name="last_name" autocomplete="family-name"
                    maxlength="50" required>
                <LABEL for="email">Email</LABEL>
                <INPUT id="email" type="email" name="email" autocomplete="email"
                    maxlength="120" required>
                <LABEL for="password">Password (at least 8 characters)</LABEL>
                <INPUT id="password" type="password" name="password" autocomplete="new-password"
                    minlength="8" maxlength="72" required>
                <BUTTON type="submit">Create account</BUTTON>
            </FORM>
            <P>Already have an account? <A href="?op=student">Sign in</A>.</P>
        </SECTION>
    </MAIN>
    <?php
}

function loginStudent($db, $input)
{
    if (!$db) {
        return databaseUnavailableMessage();
    }
    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';
    if (!is_string($email) || !is_string($password)) {
        return 'Email or password is incorrect.';
    }
    $sql = $db->prepare('SELECT user_id, password_hash FROM users WHERE email=? AND is_active=1');
    $sql->execute([strtolower(trim($email))]);
    $account = $sql->fetch();
    if (!$account || !password_verify($password, $account['password_hash'])) {
        return 'Email or password is incorrect.';
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = $account['user_id'];
    return 'Signed in successfully.';
}

function createAccount($db, $input)
{
    if (!$db) {
        return ['success' => false, 'message' => databaseUnavailableMessage()];
    }

    $firstName = $input['first_name'] ?? null;
    $lastName = $input['last_name'] ?? null;
    $email = $input['email'] ?? null;
    $password = $input['password'] ?? null;
    if (!is_string($firstName) || !is_string($lastName)
        || !is_string($email) || !is_string($password)) {
        return ['success' => false, 'message' => 'Enter your name, a valid email, and a password.'];
    }

    $firstName = trim($firstName);
    $lastName = trim($lastName);
    $email = strtolower(trim($email));
    if ($firstName === '' || strlen($firstName) > 50
        || $lastName === '' || strlen($lastName) > 50
        || strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Enter your name and a valid email address.'];
    }
    $passwordLength = preg_match_all('/./us', $password, $matches);
    if ($passwordLength === false || $passwordLength < 8 || strlen($password) > 72) {
        return ['success' => false, 'message' => 'Choose a password of at least 8 characters and no more than 72 bytes.'];
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $sql = $db->prepare("INSERT INTO users
                                (first_name, last_name, email, password_hash, role, is_active)
                             VALUES (?, ?, ?, ?, 'student', 1)");
        $sql->execute([$firstName, $lastName, $email, $passwordHash]);
        session_regenerate_id(true);
        $_SESSION['uid'] = $db->lastInsertId();
        return ['success' => true, 'message' => 'Account created. You are signed in.'];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['success' => false, 'message' => 'An account with that email already exists.'];
        }
        error_log($e->getMessage());
        return ['success' => false, 'message' => 'The account could not be created. Please try again.'];
    }
}

function showLogoutForm()
{
    ?>
    <FORM method="POST" action="?op=logout">
        <INPUT type="hidden" name="token" value="<?php print h($_SESSION['token']); ?>">
        <BUTTON type="submit">Sign out</BUTTON>
    </FORM>
    <?php
}

function showStudentDashboard($db, $student, $message)
{
    $rawTab = $_GET['tab'] ?? '';
    $tab = is_string($rawTab) && in_array($rawTab, ['history', 'edit', 'delete'], true)
        ? $rawTab : '';
    $courses = [];
    $professors = [];
    $loadFailed = false;
    try {
        $professors = getProfessorDirectory($db);
        if ($tab === '') {
            $sql = $db->prepare("SELECT c.course_id, c.course_code, c.course_name
                                 FROM courses c
                                 WHERE NOT EXISTS (
                                     SELECT 1 FROM student_evaluations e
                                     WHERE e.student_id=? AND e.course_id=c.course_id
                                 )
                                 ORDER BY c.course_code");
            $sql->execute([$student['user_id']]);
            $courses = $sql->fetchAll();
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $message = 'Student review information could not be loaded. Please try again later.';
        $loadFailed = true;
    }
    showSiteHeader($student, 'student');
    ?>
    <MAIN class="workspace evaluation-workspace">
        <?php showStudentPage($student['first_name'], $courses, $tab, $message, false, $db, $student['user_id'], $loadFailed, $professors); ?>
    </MAIN>
    <?php
}

function studentRatingLabels()
{
    return [
        'teaching_clarity' => 'Teaching clarity',
        'workload_rating' => 'Workload',
        'grading_fairness' => 'Grading fairness',
        'overall_rating' => 'Overall experience'
    ];
}

function getProfessorDirectory($db)
{
    $sql = $db->query('SELECT professor_id, full_name, title, department,
                              academic_focus, email, phone
                       FROM professors ORDER BY full_name');
    return $sql->fetchAll();
}

function showEvaluationFields($labels, $values = [], $comment = '')
{
    ?>
    <DIV class="form-grid">
        <?php foreach ($labels as $field => $label) {
            $selected = (int) ($values[$field] ?? 0);
            ?>
            <FIELDSET class="rating-field">
                <LEGEND><?php print h($label); ?></LEGEND>
                <DIV class="rating-stars">
                    <?php for ($rating = 1; $rating <= 5; $rating++) {
                        $id = $field . '-' . $rating;
                        $text = $rating === 1 ? '1 star' : $rating . ' stars';
                        ?>
                        <INPUT id="<?php print h($id); ?>" type="radio" name="<?php print h($field); ?>"
                            value="<?php print $rating; ?>" aria-label="<?php print h($text); ?>" required<?php if ($rating === $selected) print ' checked'; ?>>
                        <LABEL for="<?php print h($id); ?>" title="<?php print h($text); ?>" aria-hidden="true"></LABEL>
                    <?php } ?>
                </DIV>
            </FIELDSET>
        <?php } ?>
    </DIV>
    <LABEL for="comment">Comment</LABEL>
    <TEXTAREA id="comment" name="comment" rows="4" maxlength="2000" required><?php print h($comment); ?></TEXTAREA>
    <?php
}

function showStudentPage($name, $courses, $tab, $message, $readOnly = false, $db = null, $uid = 0, $loadFailed = false, $professors = [])
{
    $url = $readOnly ? '?op=student&view=dashboard' : '?op=student';
    $history = in_array($tab, ['history', 'edit', 'delete'], true);
    ?>
    <HEADER class="page-intro">
        <H1>My dashboard</H1>
        <P>Welcome, <?php print h($name); ?>.</P>
    </HEADER>
    <NAV class="page-tabs" aria-label="My dashboard">
        <A href="<?php print h($url); ?>"<?php if (!$history) print ' aria-current="page"'; ?>>Post evaluation</A>
        <A href="<?php print h($url . '&tab=history'); ?>"<?php if ($history) print ' aria-current="page"'; ?>>Evaluation history</A>
    </NAV>
    <?php if ($message !== '') {
        $success = in_array($message, [
            'Signed in successfully.',
            'Account created. You are signed in.',
            'Your ratings and comment were posted successfully.',
            'Your evaluation was updated successfully.',
            'Your evaluation was deleted successfully.'
        ], true);
        ?>
        <P class="<?php print $success ? 'notice' : 'notice notice-error'; ?>" role="<?php print $success ? 'status' : 'alert'; ?>">
            <?php print h($message); ?>
        </P>
    <?php } ?>
    <?php if ($history) { ?>
        <?php showEvaluationHistory($db, $uid, $tab, $readOnly, $loadFailed, $professors); ?>
    <?php } else { ?>
        <SECTION class="panel">
            <H2>Post ratings and a comment</H2>
            <?php if ($loadFailed) { ?>
                <P>Course information is temporarily unavailable.</P>
            <?php } elseif (!$courses) { ?>
                <P>There are no courses available to review.</P>
            <?php } else { ?>
                <FORM method="POST"<?php if (!$readOnly) print ' action="?op=post"'; ?>>
                    <?php if (!$readOnly) { ?>
                        <INPUT type="hidden" name="token" value="<?php print h($_SESSION['token']); ?>">
                    <?php } ?>
                    <LABEL for="course_id">Course</LABEL>
                    <SELECT id="course_id" name="course_id" required>
                        <OPTION value="">Choose a course</OPTION>
                        <?php foreach ($courses as $course) { ?>
                            <OPTION value="<?php print (int) $course['course_id']; ?>">
                                <?php print h($course['course_code'] . ' · ' . $course['course_name']); ?>
                            </OPTION>
                        <?php } ?>
                    </SELECT>
                    <LABEL for="professor_id">Professor</LABEL>
                    <SELECT id="professor_id" name="professor_id" required>
                        <OPTION value="">Choose a professor</OPTION>
                        <?php foreach ($professors as $professor) { ?>
                            <OPTION value="<?php print (int) $professor['professor_id']; ?>">
                                <?php print h($professor['full_name']); ?>
                            </OPTION>
                        <?php } ?>
                    </SELECT>
                    <?php showEvaluationFields(studentRatingLabels()); ?>
                    <DIV class="form-actions">
                        <BUTTON type="submit"<?php if ($readOnly) print ' disabled'; ?>>Post evaluation</BUTTON>
                    </DIV>
                </FORM>
            <?php } ?>
        </SECTION>
    <?php } ?>
    <?php
}

function showEvaluationHistory($db, $uid, $tab, $readOnly, $loadFailed = false, $professors = [])
{
    if (!$readOnly && $db) {
        if ($loadFailed) {
            ?>
            <SECTION class="panel"><P class="notice notice-error" role="alert">
                Evaluation history is temporarily unavailable.</P></SECTION>
            <?php
            return;
        }
        try {
            $sql = $db->prepare("SELECT e.evaluation_id, e.course_id, e.section_id, e.professor_id,
                                        e.teaching_clarity, e.workload_rating,
                                        e.grading_fairness, e.overall_rating, e.comment,
                                        e.created_at, c.course_code, c.course_name,
                                        s.section_number, t.term_name, p.full_name AS professor_name
                                 FROM student_evaluations e
                                 JOIN courses c ON c.course_id=e.course_id
                                 LEFT JOIN sections s ON s.section_id=e.section_id
                                 LEFT JOIN terms t ON t.term_id=s.term_id
                                 LEFT JOIN professors p ON p.professor_id=e.professor_id
                                 WHERE e.student_id=?
                                 ORDER BY e.created_at DESC, e.evaluation_id DESC");
            $sql->execute([$uid]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            ?>
            <SECTION class="panel"><P class="notice notice-error" role="alert">
                Evaluation history is temporarily unavailable.</P></SECTION>
            <?php
            return;
        }
        $evaluations = $sql->fetchAll();
        $rawSelectedId = $_GET['id'] ?? '';
        $selectedId = is_scalar($rawSelectedId) ? filter_var($rawSelectedId, FILTER_VALIDATE_INT) : false;
        $selected = false;
        foreach ($evaluations as $evaluation) {
            if ($selectedId && (int) $evaluation['evaluation_id'] === $selectedId) {
                $selected = $evaluation;
                break;
            }
        }
        if (in_array($tab, ['edit', 'delete'], true) && !$selected) {
            ?>
            <SECTION class="panel">
                <P class="notice notice-error" role="alert">That evaluation could not be found.</P>
                <A href="?op=student&amp;tab=history">Return to evaluation history</A>
            </SECTION>
            <?php
            return;
        }
        if ($tab === 'edit' && $selected) {
            ?>
            <SECTION class="panel">
                <H2>Edit evaluation</H2>
                <P class="muted"><?php print h($selected['course_code'] . ' · ' . $selected['course_name']); ?></P>
                <FORM method="POST" action="?op=edit">
                    <INPUT type="hidden" name="token" value="<?php print h($_SESSION['token']); ?>">
                    <INPUT type="hidden" name="evaluation_id" value="<?php print (int) $selected['evaluation_id']; ?>">
                    <LABEL for="professor_id">Professor</LABEL>
                    <SELECT id="professor_id" name="professor_id" required>
                        <OPTION value="">Choose a professor</OPTION>
                        <?php foreach ($professors as $professor) { ?>
                            <OPTION value="<?php print (int) $professor['professor_id']; ?>"
                                <?php if ((int) $selected['professor_id'] === (int) $professor['professor_id']) print 'selected'; ?>>
                                <?php print h($professor['full_name']); ?>
                            </OPTION>
                        <?php } ?>
                    </SELECT>
                    <P class="muted">For workload, 1 is light and 5 is heavy.</P>
                    <?php showEvaluationFields(studentRatingLabels(), $selected, $selected['comment']); ?>
                    <DIV class="form-actions">
                        <BUTTON type="submit">Save changes</BUTTON>
                        <A href="?op=student&amp;tab=history">Cancel</A>
                    </DIV>
                </FORM>
            </SECTION>
            <?php
            return;
        }
        if ($tab === 'delete' && $selected) {
            ?>
            <SECTION class="panel">
                <H2>Delete evaluation?</H2>
                <P class="notice notice-error">This removes your ratings and comment for
                    <?php print h($selected['course_code'] . ' · ' . $selected['course_name']); ?>.</P>
                <FORM method="POST" action="?op=delete">
                    <INPUT type="hidden" name="token" value="<?php print h($_SESSION['token']); ?>">
                    <INPUT type="hidden" name="evaluation_id" value="<?php print (int) $selected['evaluation_id']; ?>">
                    <DIV class="form-actions">
                        <BUTTON type="submit" class="danger-button">Delete evaluation</BUTTON>
                        <A href="?op=student&amp;tab=history">Cancel</A>
                    </DIV>
                </FORM>
            </SECTION>
            <?php
            return;
        }
        ?>
        <SECTION class="panel">
            <H2>Evaluation history</H2>
            <?php if (!$evaluations) { ?>
                <P>You have not posted any evaluations yet.</P>
            <?php } else { ?>
                <DIV class="evaluation-list">
                    <?php foreach ($evaluations as $evaluation) { ?>
                        <ARTICLE class="evaluation-entry">
                            <H3><?php print h($evaluation['course_code'] . ' · ' . $evaluation['course_name']); ?></H3>
                            <P class="muted">
                                <?php if ($evaluation['section_number'] !== null) { ?>
                                    Section <?php print h($evaluation['section_number']); ?>
                                    <?php if ($evaluation['term_name'] !== null) { ?>
                                        · <?php print h($evaluation['term_name']); ?>
                                    <?php } ?>
                                <?php } ?>
                                <?php if ($evaluation['professor_name']) { ?>
                                    <?php if ($evaluation['section_number'] !== null) { ?> · <?php } ?>
                                    Professor: <?php print h($evaluation['professor_name']); ?>
                                <?php } ?>
                                <?php if ($evaluation['section_number'] !== null || $evaluation['professor_name']) { ?> · <?php } ?>
                                Posted <?php print h(date('M j, Y', strtotime($evaluation['created_at']))); ?>
                            </P>
                            <DL class="rating-summary">
                                <?php foreach (studentRatingLabels() as $field => $label) {
                                    $score = (int) $evaluation[$field];
                                    ?>
                                    <DIV>
                                        <DT><?php print h($label); ?></DT>
                                        <DD><SPAN role="img" aria-label="<?php print $score; ?> out of 5 stars">
                                            <SPAN class="filled-stars"><?php print str_repeat('★', $score); ?></SPAN><?php print str_repeat('☆', 5 - $score); ?>
                                        </SPAN></DD>
                                    </DIV>
                                <?php } ?>
                            </DL>
                            <P><?php print nl2br(h($evaluation['comment'])); ?></P>
                            <DIV class="form-actions">
                                <A href="?op=student&amp;tab=edit&amp;id=<?php print (int) $evaluation['evaluation_id']; ?>">Edit</A>
                                <A class="danger-link" href="?op=student&amp;tab=delete&amp;id=<?php print (int) $evaluation['evaluation_id']; ?>">Delete</A>
                            </DIV>
                        </ARTICLE>
                    <?php } ?>
                </DIV>
            <?php } ?>
        </SECTION>
        <?php
        return;
    }

    ?>
    <SECTION class="panel">
        <H2>Evaluation history preview</H2>
        <P>Sign in with your account to see evaluations you have submitted.</P>
    </SECTION>
    <?php
}

function showLocalDashboard($view)
{
    $tab = $_GET['tab'] ?? '';
    showSiteHeader(null, $view);
    ?>
    <MAIN class="workspace<?php if ($view !== 'admin') print ' evaluation-workspace'; ?>">
        <?php
        switch ($view) {
            case 'professor':
                showProfessorDashboard();
                break;
            default:
                showStudentPage('Preview Student', [], $tab, '', true);
        }
        ?>
    </MAIN>
    <?php
}

function showProfessorDashboard()
{
    ?>
    <SECTION class="panel">
        <H2>Professor dashboard</H2>
        <P>Professor sign-in and student evaluation are not implemented yet.</P>
    </SECTION>
    <?php
}

function showAdminDashboard($db, $admin, $tab, $message = '')
{
    $tabs = ['courses' => 'Courses', 'professors' => 'Professors'];
    if (!is_string($tab) || !isset($tabs[$tab])) {
        $tab = 'courses';
    }
    $courses = [];
    $professors = [];
    $courseForm = ['course_id' => '', 'course_code' => '', 'course_name' => '', 'department' => '', 'description' => ''];
    $professorForm = ['professor_id' => '', 'full_name' => '', 'title' => '', 'department' => '', 'academic_focus' => '', 'email' => '', 'phone' => ''];
    $loadFailed = !$db;
    if ($db) {
        try {
            $courses = $db->query('SELECT course_id, course_code, course_name, department, description
                                   FROM courses ORDER BY course_code')->fetchAll();
            $professors = $db->query('SELECT professor_id, full_name, title, department,
                                             academic_focus, email, phone
                                      FROM professors ORDER BY full_name')->fetchAll();
            $rawEditId = $tab === 'courses'
                ? ($_GET['edit_course'] ?? '')
                : ($_GET['edit_professor'] ?? '');
            $editId = is_scalar($rawEditId) ? filter_var($rawEditId, FILTER_VALIDATE_INT) : false;
            if ($editId && $editId > 0) {
                if ($tab === 'courses') {
                    $sql = $db->prepare('SELECT course_id, course_code, course_name, department, description
                                         FROM courses WHERE course_id=?');
                    $sql->execute([$editId]);
                    $courseForm = $sql->fetch() ?: $courseForm;
                } else {
                    $sql = $db->prepare('SELECT professor_id, full_name, title, department,
                                                academic_focus, email, phone
                                         FROM professors WHERE professor_id=?');
                    $sql->execute([$editId]);
                    $professorForm = $sql->fetch() ?: $professorForm;
                }
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $loadFailed = true;
        }
    }
    showSiteHeader($admin, 'admin');
    ?>
    <MAIN class="workspace">
        <HEADER class="page-intro">
            <H1>Admin dashboard</H1>
            <P>Welcome, <?php print h($admin['first_name']); ?>.</P>
        </HEADER>
        <NAV class="page-tabs" aria-label="Admin dashboard">
            <?php foreach ($tabs as $name => $label) { ?>
                <A href="?op=admin&amp;tab=<?php print h($name); ?>"<?php if ($tab === $name) print ' aria-current="page"'; ?>>
                    <?php print h($label); ?>
                </A>
            <?php } ?>
        </NAV>
        <?php if ($message !== '') { ?>
            <?php $success = str_ends_with($message, 'successfully.'); ?>
            <P class="notice<?php if (!$success) print ' notice-error'; ?>" role="<?php print $success ? 'status' : 'alert'; ?>">
                <?php print h($message); ?>
            </P>
        <?php } ?>
        <?php if ($loadFailed) { ?>
            <P class="notice notice-error" role="alert">
                <?php print h($db ? 'Admin data could not be loaded. Check the database setup and try again.' : databaseUnavailableMessage()); ?>
            </P>
        <?php } elseif ($tab === 'courses') { ?>
            <DIV class="management-layout">
                <SECTION class="panel">
                    <H2><?php print $courseForm['course_id'] ? 'Edit course' : 'Add course'; ?></H2>
                    <FORM method="POST" action="?op=admin-course-save">
                        <INPUT type="hidden" name="token" value="<?php print h($_SESSION['token']); ?>">
                        <INPUT type="hidden" name="course_id" value="<?php print h($courseForm['course_id']); ?>">
                        <LABEL for="course_code">Course code</LABEL>
                        <INPUT id="course_code" name="course_code" maxlength="15" value="<?php print h($courseForm['course_code']); ?>" required>
                        <LABEL for="course_name">Course name</LABEL>
                        <INPUT id="course_name" name="course_name" maxlength="120" value="<?php print h($courseForm['course_name']); ?>" required>
                        <LABEL for="course_department">Department</LABEL>
                        <INPUT id="course_department" name="department" maxlength="80" value="<?php print h($courseForm['department']); ?>" required>
                        <LABEL for="course_description">Description</LABEL>
                        <TEXTAREA id="course_description" name="description" rows="4" required><?php print h($courseForm['description']); ?></TEXTAREA>
                        <DIV class="form-actions">
                            <BUTTON type="submit"><?php print $courseForm['course_id'] ? 'Save course' : 'Add course'; ?></BUTTON>
                            <?php if ($courseForm['course_id']) { ?><A href="?op=admin&amp;tab=courses">Cancel</A><?php } ?>
                        </DIV>
                    </FORM>
                </SECTION>
                <SECTION class="panel">
                    <H2>Course catalog</H2>
                    <?php if (!$courses) { ?><P>No courses have been added.</P><?php } else { ?>
                        <DIV class="table-scroll">
                            <TABLE>
                                <THEAD><TR><TH>Course</TH><TH>Department</TH><TH>Actions</TH></TR></THEAD>
                                <TBODY><?php foreach ($courses as $course) { ?>
                                    <TR>
                                        <TD><?php print h($course['course_code'] . ' · ' . $course['course_name']); ?></TD>
                                        <TD><?php print h($course['department']); ?></TD>
                                        <TD>
                                            <A href="?op=admin&amp;tab=courses&amp;edit_course=<?php print (int) $course['course_id']; ?>">Edit</A>
                                            <FORM method="POST" action="?op=admin-course-delete">
                                                <INPUT type="hidden" name="token" value="<?php print h($_SESSION['token']); ?>">
                                                <INPUT type="hidden" name="course_id" value="<?php print (int) $course['course_id']; ?>">
                                                <BUTTON class="danger-button" type="submit"
                                                    onclick="return confirm('Delete this course?');">Delete</BUTTON>
                                            </FORM>
                                        </TD>
                                    </TR>
                                <?php } ?></TBODY>
                            </TABLE>
                        </DIV>
                    <?php } ?>
                </SECTION>
            </DIV>
        <?php } else { ?>
            <DIV class="management-layout">
                <SECTION class="panel">
                    <H2><?php print $professorForm['professor_id'] ? 'Edit professor' : 'Add professor'; ?></H2>
                    <FORM method="POST" action="?op=admin-professor-save">
                        <INPUT type="hidden" name="token" value="<?php print h($_SESSION['token']); ?>">
                        <INPUT type="hidden" name="professor_id" value="<?php print h($professorForm['professor_id']); ?>">
                        <LABEL for="full_name">Full name</LABEL>
                        <INPUT id="full_name" name="full_name" maxlength="100" value="<?php print h($professorForm['full_name']); ?>" required>
                        <LABEL for="professor_title">Title</LABEL>
                        <INPUT id="professor_title" name="title" maxlength="100" value="<?php print h($professorForm['title']); ?>" required>
                        <LABEL for="professor_department">Department</LABEL>
                        <INPUT id="professor_department" name="department" maxlength="80" value="<?php print h($professorForm['department']); ?>" required>
                        <LABEL for="professor_email">Email</LABEL>
                        <INPUT id="professor_email" type="email" name="email" maxlength="120" value="<?php print h($professorForm['email']); ?>" required>
                        <LABEL for="professor_phone">Phone</LABEL>
                        <INPUT id="professor_phone" name="phone" maxlength="30" value="<?php print h($professorForm['phone']); ?>">
                        <LABEL for="academic_focus">Academic focus</LABEL>
                        <TEXTAREA id="academic_focus" name="academic_focus" rows="3"><?php print h($professorForm['academic_focus']); ?></TEXTAREA>
                        <DIV class="form-actions">
                            <BUTTON type="submit"><?php print $professorForm['professor_id'] ? 'Save professor' : 'Add professor'; ?></BUTTON>
                            <?php if ($professorForm['professor_id']) { ?><A href="?op=admin&amp;tab=professors">Cancel</A><?php } ?>
                        </DIV>
                    </FORM>
                </SECTION>
                <SECTION class="panel">
                    <H2>Professor directory</H2>
                    <?php if (!$professors) { ?><P>No professors have been added.</P><?php } else { ?>
                        <DIV class="table-scroll">
                            <TABLE>
                                <THEAD><TR><TH>Name</TH><TH>Department</TH><TH>Actions</TH></TR></THEAD>
                                <TBODY><?php foreach ($professors as $professor) { ?>
                                    <TR>
                                        <TD><?php print h($professor['full_name']); ?><BR><SPAN class="muted"><?php print h($professor['email']); ?></SPAN></TD>
                                        <TD><?php print h($professor['department']); ?></TD>
                                        <TD>
                                            <A href="?op=admin&amp;tab=professors&amp;edit_professor=<?php print (int) $professor['professor_id']; ?>">Edit</A>
                                            <FORM method="POST" action="?op=admin-professor-delete">
                                                <INPUT type="hidden" name="token" value="<?php print h($_SESSION['token']); ?>">
                                                <INPUT type="hidden" name="professor_id" value="<?php print (int) $professor['professor_id']; ?>">
                                                <BUTTON class="danger-button" type="submit"
                                                    onclick="return confirm('Delete this professor?');">Delete</BUTTON>
                                            </FORM>
                                        </TD>
                                    </TR>
                                <?php } ?></TBODY>
                            </TABLE>
                        </DIV>
                    <?php } ?>
                </SECTION>
            </DIV>
        <?php } ?>
    </MAIN>
    <?php
}

function adminInputText($input, $field, $maxLength, $required = true)
{
    $value = $input[$field] ?? null;
    if (!is_string($value)) {
        return false;
    }
    $value = trim($value);
    if ($required && $value === '') {
        return false;
    }
    if (strlen($value) > $maxLength) {
        return false;
    }
    return $value;
}

function adminRecordId($input, $field)
{
    $rawId = $input[$field] ?? '';
    if ($rawId === '') {
        return null;
    }
    $id = is_scalar($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
    return $id && $id > 0 ? $id : false;
}

function saveAdminCourse($db, $input)
{
    if (!$db) {
        return databaseUnavailableMessage();
    }
    $id = adminRecordId($input, 'course_id');
    $code = adminInputText($input, 'course_code', 15);
    $name = adminInputText($input, 'course_name', 120);
    $department = adminInputText($input, 'department', 80);
    $description = adminInputText($input, 'description', 10000);
    if ($id === false || $code === false || $name === false
        || $department === false || $description === false) {
        return 'Enter a course code, name, department, and description within the field limits.';
    }

    try {
        if ($id !== null) {
            $sql = $db->prepare('SELECT course_id FROM courses WHERE course_id=?');
            $sql->execute([$id]);
            if (!$sql->fetch()) {
                return 'That course could not be found.';
            }
            $sql = $db->prepare('UPDATE courses
                                 SET course_code=?, course_name=?, department=?, description=?
                                 WHERE course_id=?');
            $sql->execute([$code, $name, $department, $description, $id]);
            return 'Course updated successfully.';
        }
        $sql = $db->prepare('INSERT INTO courses (course_code, course_name, department, description)
                             VALUES (?, ?, ?, ?)');
        $sql->execute([$code, $name, $department, $description]);
        return 'Course added successfully.';
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return 'That course code is already in use.';
        }
        error_log($e->getMessage());
        return 'The course could not be saved. Please try again.';
    }
}

function deleteAdminCourse($db, $input)
{
    if (!$db) {
        return databaseUnavailableMessage();
    }
    $id = adminRecordId($input, 'course_id');
    if (!$id) {
        return 'Choose a valid course to delete.';
    }
    try {
        $sql = $db->prepare('SELECT
                                (SELECT COUNT(*) FROM sections WHERE course_id=?) AS section_count,
                                (SELECT COUNT(*) FROM student_evaluations WHERE course_id=?) AS evaluation_count');
        $sql->execute([$id, $id]);
        $usage = $sql->fetch();
        if (!$usage || $usage['section_count'] > 0 || $usage['evaluation_count'] > 0) {
            return 'This course cannot be deleted while it has sections or student reviews.';
        }
        $sql = $db->prepare('DELETE FROM courses WHERE course_id=?');
        $sql->execute([$id]);
        return $sql->rowCount() === 1 ? 'Course deleted successfully.' : 'That course could not be found.';
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return 'The course could not be deleted. Please try again.';
    }
}

function saveAdminProfessor($db, $input)
{
    if (!$db) {
        return databaseUnavailableMessage();
    }
    $id = adminRecordId($input, 'professor_id');
    $name = adminInputText($input, 'full_name', 100);
    $title = adminInputText($input, 'title', 100);
    $department = adminInputText($input, 'department', 80);
    $email = adminInputText($input, 'email', 120);
    $phone = adminInputText($input, 'phone', 30, false);
    $focus = adminInputText($input, 'academic_focus', 10000, false);
    if ($id === false || $name === false || $title === false
        || $department === false || $email === false || $phone === false
        || $focus === false || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Enter valid professor details within the field limits.';
    }
    $email = strtolower($email);
    $nameParts = preg_split('/\s+/', $name, 2);
    $firstName = $nameParts[0];
    $lastName = $nameParts[1] ?? '';
    if (strlen($firstName) > 50 || strlen($lastName) > 50) {
        return 'The professor name must fit within 50 characters for each name field.';
    }

    try {
        $db->beginTransaction();
        if ($id !== null) {
            $sql = $db->prepare('SELECT professor_id FROM professors WHERE professor_id=?');
            $sql->execute([$id]);
            if (!$sql->fetch()) {
                $db->rollBack();
                return 'That professor could not be found.';
            }
            $sql = $db->prepare("SELECT user_id FROM users WHERE user_id=? AND role='professor'");
            $sql->execute([$id]);
            if (!$sql->fetch()) {
                $db->rollBack();
                return 'The professor account could not be found.';
            }
            $sql = $db->prepare('UPDATE users
                                 SET first_name=?, last_name=?, email=?
                                 WHERE user_id=?');
            $sql->execute([$firstName, $lastName, $email, $id]);
            $sql = $db->prepare('UPDATE professors
                                 SET full_name=?, title=?, department=?, academic_focus=?, email=?, phone=?
                                 WHERE professor_id=?');
            $sql->execute([$name, $title, $department, $focus, $email, $phone, $id]);
            $db->commit();
            return 'Professor updated successfully.';
        }

        $passwordHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
        $sql = $db->prepare("INSERT INTO users
                                (first_name, last_name, email, password_hash, role, is_active)
                             VALUES (?, ?, ?, ?, 'professor', 0)");
        $sql->execute([$firstName, $lastName, $email, $passwordHash]);
        $professorId = $db->lastInsertId();
        $sql = $db->prepare('INSERT INTO professors
                                (professor_id, full_name, title, department, academic_focus, email, phone)
                             VALUES (?, ?, ?, ?, ?, ?, ?)');
        $sql->execute([$professorId, $name, $title, $department, $focus, $email, $phone]);
        $db->commit();
        return 'Professor added successfully.';
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($e->getCode() === '23000') {
            return 'That professor email address is already in use.';
        }
        error_log($e->getMessage());
        return 'The professor could not be saved. Please try again.';
    }
}

function deleteAdminProfessor($db, $input)
{
    if (!$db) {
        return databaseUnavailableMessage();
    }
    $id = adminRecordId($input, 'professor_id');
    if (!$id) {
        return 'Choose a valid professor to delete.';
    }
    try {
        $sql = $db->prepare('SELECT professor_id FROM professors WHERE professor_id=?');
        $sql->execute([$id]);
        if (!$sql->fetch()) {
            return 'That professor could not be found.';
        }
        $sql = $db->prepare('SELECT
                                (SELECT COUNT(*) FROM sections WHERE professor_id=?) AS section_count,
                                (SELECT COUNT(*) FROM student_evaluations WHERE professor_id=?) AS evaluation_count,
                                (SELECT COUNT(*) FROM professor_evaluations WHERE professor_id=?) AS professor_evaluation_count');
        $sql->execute([$id, $id, $id]);
        $usage = $sql->fetch();
        if (!$usage || $usage['section_count'] > 0 || $usage['evaluation_count'] > 0
            || $usage['professor_evaluation_count'] > 0) {
            return 'This professor cannot be deleted while they have sections or evaluations.';
        }
        $db->beginTransaction();
        $sql = $db->prepare('DELETE FROM professors WHERE professor_id=?');
        $sql->execute([$id]);
        $sql = $db->prepare('DELETE FROM users WHERE user_id=? AND role=\'professor\'');
        $sql->execute([$id]);
        $db->commit();
        return 'Professor deleted successfully.';
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log($e->getMessage());
        return 'The professor could not be deleted. Please try again.';
    }
}

function updateStudentEvaluation($db, $uid, $input)
{
    if (!$db || !$uid) {
        return 'Please sign in before editing an evaluation.';
    }
    $rawId = $input['evaluation_id'] ?? '';
    $evaluationId = is_scalar($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
    if (!$evaluationId || $evaluationId < 1) {
        return 'Choose a valid evaluation to edit.';
    }

    $rawProfessor = $input['professor_id'] ?? '';
    $professor = is_scalar($rawProfessor) ? filter_var($rawProfessor, FILTER_VALIDATE_INT) : false;
    if (!$professor || $professor < 1) {
        return 'Choose a professor.';
    }
    $ratings = evaluationRatings($input);
    if ($ratings === false) {
        return 'Ratings must be whole numbers from 1 to 5.';
    }
    $comment = $input['comment'] ?? null;
    if (!is_string($comment)) {
        return 'Enter a comment of 1 to 2,000 characters.';
    }
    $comment = trim($comment);
    $commentLength = evaluationCommentLength($comment);
    if ($comment === '' || $commentLength === false || $commentLength > 2000) {
        return 'Enter a comment of 1 to 2,000 characters.';
    }

    try {
        $sql = $db->prepare('SELECT evaluation_id FROM student_evaluations
                             WHERE evaluation_id=? AND student_id=?');
        $sql->execute([$evaluationId, $uid]);
        $ownedEvaluation = $sql->fetch();
        if (!$ownedEvaluation) {
            return 'That evaluation could not be found.';
        }

        $sql = $db->prepare('SELECT professor_id FROM professors WHERE professor_id=?');
        $sql->execute([$professor]);
        if (!$sql->fetch()) {
            return 'Choose a professor from the directory.';
        }

        $sql = $db->prepare('UPDATE student_evaluations
                             SET professor_id=?, teaching_clarity=?, workload_rating=?,
                                 grading_fairness=?, overall_rating=?, comment=?
                             WHERE evaluation_id=? AND student_id=?');
        $sql->execute(array_merge([$professor], $ratings, [$comment, $evaluationId, $uid]));
        if ($sql->rowCount() === 0) {
            $sql = $db->prepare('SELECT evaluation_id FROM student_evaluations
                                 WHERE evaluation_id=? AND student_id=?');
            $sql->execute([$evaluationId, $uid]);
            if (!$sql->fetch()) {
                return 'That evaluation could not be found.';
            }
        }
        return 'Your evaluation was updated successfully.';
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return 'The evaluation could not be updated. Please try again.';
    }
}

function deleteStudentEvaluation($db, $uid, $input)
{
    if (!$db || !$uid) {
        return 'Please sign in before deleting an evaluation.';
    }
    $rawId = $input['evaluation_id'] ?? '';
    $evaluationId = is_scalar($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
    if (!$evaluationId || $evaluationId < 1) {
        return 'Choose a valid evaluation to delete.';
    }

    try {
        $sql = $db->prepare('DELETE FROM student_evaluations
                             WHERE evaluation_id=? AND student_id=?');
        $sql->execute([$evaluationId, $uid]);
        if ($sql->rowCount() !== 1) {
            return 'That evaluation could not be found.';
        }
        return 'Your evaluation was deleted successfully.';
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return 'The evaluation could not be deleted. Please try again.';
    }
}

function evaluationRatings($input)
{
    $ratings = [];
    foreach (['teaching_clarity', 'workload_rating', 'grading_fairness', 'overall_rating'] as $field) {
        $value = $input[$field] ?? null;
        $rating = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;
        if ($rating === false || $rating < 1 || $rating > 5) {
            return false;
        }
        $ratings[] = $rating;
    }
    return $ratings;
}

function evaluationCommentLength($comment)
{
    $length = preg_match_all('/./us', $comment, $matches);
    return $length === false ? false : $length;
}

function postEvaluation($db, $uid, $input)
{
    if (!$db || !$uid) {
        return 'Please sign in before posting an evaluation.';
    }
    $rawCourse = $input['course_id'] ?? '';
    $course = is_scalar($rawCourse) ? filter_var($rawCourse, FILTER_VALIDATE_INT) : false;
    $rawProfessor = $input['professor_id'] ?? '';
    $professor = is_scalar($rawProfessor) ? filter_var($rawProfessor, FILTER_VALIDATE_INT) : false;
    $ratings = evaluationRatings($input);
    if (!$course || $course < 1) {
        return 'Choose a course.';
    }
    if (!$professor || $professor < 1) {
        return 'Choose a professor.';
    }
    if ($ratings === false) {
        return 'Ratings must be whole numbers from 1 to 5.';
    }
    $rawComment = $input['comment'] ?? null;
    if (!is_string($rawComment)) {
        return 'Enter a comment of 1 to 2,000 characters.';
    }
    $comment = trim($rawComment);
    $commentLength = evaluationCommentLength($comment);
    if ($comment === '' || $commentLength === false || $commentLength > 2000) {
        return 'Enter a comment of 1 to 2,000 characters.';
    }

    try {
        $sql = $db->prepare("SELECT c.course_id FROM courses c
                             WHERE c.course_id=?
                               AND NOT EXISTS (
                                   SELECT 1 FROM student_evaluations e
                                   WHERE e.student_id=? AND e.course_id=c.course_id
                               )");
        $sql->execute([$course, $uid]);
        if (!$sql->fetch()) {
            return 'Choose a course you have not already reviewed.';
        }

        $sql = $db->prepare('SELECT professor_id FROM professors WHERE professor_id=?');
        $sql->execute([$professor]);
        if (!$sql->fetch()) {
            return 'Choose a professor from the directory.';
        }

        $sql = $db->prepare('INSERT INTO student_evaluations
                            (student_id, course_id, section_id, professor_id, teaching_clarity,
                             workload_rating, grading_fairness, overall_rating, comment)
                            VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?)');
        $sql->execute(array_merge([$uid, $course, $professor], $ratings, [$comment]));
        return 'Your ratings and comment were posted successfully.';
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return 'The evaluation could not be saved. Please try again.';
    }
}
