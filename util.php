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
                <A href="?op=student"<?php if ($page === 'student') print ' aria-current="page"'; ?>>My dashboard</A>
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
                                 LEFT JOIN sections s ON s.course_id=c.course_id
                                 LEFT JOIN student_evaluations e
                                    ON e.section_id=s.section_id AND e.is_hidden=0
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
                                <DETAILS class="review-details">
                                    <SUMMARY>Ratings and student comments</SUMMARY>
                                    <?php showRatingBreakdown($course); ?>
                                    <?php showAnonymousComments($db, 'course', $course['course_id']); ?>
                                </DETAILS>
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
                                <DETAILS class="review-details">
                                    <SUMMARY>Ratings and student comments</SUMMARY>
                                    <?php showRatingBreakdown($professor); ?>
                                    <?php showAnonymousComments($db, 'professor', $professor['professor_id']); ?>
                                </DETAILS>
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

function showAnonymousComments($db, $type, $id)
{
    if ($type === 'professor') {
        $sql = $db->prepare('SELECT c.course_code, e.comment
                             FROM student_evaluations e
                             JOIN sections s ON s.section_id=e.section_id
                             JOIN courses c ON c.course_id=s.course_id
                             WHERE e.professor_id=? AND e.is_hidden=0
                             ORDER BY e.created_at DESC LIMIT 20');
    } else {
        $sql = $db->prepare('SELECT e.comment
                             FROM student_evaluations e
                             JOIN sections s ON s.section_id=e.section_id
                             WHERE s.course_id=? AND e.is_hidden=0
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
    $sql = $db->prepare("SELECT user_id, first_name FROM users WHERE user_id=? AND is_active=1");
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
    $classes = [];
    $professors = [];
    $loadFailed = false;
    try {
        $professors = getProfessorDirectory($db);
        if ($tab === '') {
            $sql = $db->prepare("SELECT s.section_id, s.professor_id, c.course_code,
                                        c.course_name, s.section_number, t.term_name
                                 FROM sections s
                                 JOIN courses c ON c.course_id=s.course_id
                                 JOIN terms t ON t.term_id=s.term_id
                                 WHERE t.end_date<=CURRENT_DATE
                                   AND NOT EXISTS (
                                       SELECT 1 FROM student_evaluations e
                                       WHERE e.student_id=? AND e.section_id=s.section_id
                                   )
                                 ORDER BY t.end_date DESC, c.course_code, s.section_number");
            $sql->execute([$student['user_id']]);
            $classes = $sql->fetchAll();
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $message = 'Student review information could not be loaded. Please try again later.';
        $loadFailed = true;
    }
    showSiteHeader($student, 'student');
    ?>
    <MAIN class="workspace evaluation-workspace">
        <?php showStudentPage($student['first_name'], $classes, $tab, $message, false, $db, $student['user_id'], $loadFailed, $professors); ?>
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

function showStudentPage($name, $classes, $tab, $message, $readOnly = false, $db = null, $uid = 0, $loadFailed = false, $professors = [])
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
                <P>Completed class information is temporarily unavailable.</P>
            <?php } elseif (!$classes) { ?>
                <P>There are no completed course sections available to review.</P>
            <?php } else { ?>
                <FORM method="POST"<?php if (!$readOnly) print ' action="?op=post"'; ?>>
                    <?php if (!$readOnly) { ?>
                        <INPUT type="hidden" name="token" value="<?php print h($_SESSION['token']); ?>">
                    <?php } ?>
                    <LABEL for="section_id">Course</LABEL>
                    <SELECT id="section_id" name="section_id" required>
                        <OPTION value="">Choose a completed course</OPTION>
                        <?php foreach ($classes as $class) { ?>
                            <OPTION value="<?php print (int) $class['section_id']; ?>">
                                <?php print h($class['course_code'] . ' · ' . $class['course_name']
                                    . ' · Section ' . $class['section_number'] . ' · ' . $class['term_name']); ?>
                            </OPTION>
                        <?php } ?>
                    </SELECT>
                    <LABEL for="professor_id">Professor for this section</LABEL>
                    <SELECT id="professor_id" name="professor_id" required>
                        <OPTION value="">Choose the professor you had</OPTION>
                        <?php foreach ($professors as $professor) { ?>
                            <OPTION value="<?php print (int) $professor['professor_id']; ?>">
                                <?php print h($professor['full_name']); ?>
                            </OPTION>
                        <?php } ?>
                    </SELECT>
                    <P class="muted">Choose the professor who taught your selected section. Assignments vary by term.</P>
                    <P class="muted">Enrollment is not verified in this MVP; only review courses you completed.</P>
                    <P class="muted">For workload, 1 is light and 5 is heavy.</P>
                    <P class="muted">Your comment is shown without your name. Avoid including identifying information.</P>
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
            $sql = $db->prepare("SELECT e.evaluation_id, e.professor_id,
                                        e.teaching_clarity, e.workload_rating,
                                        e.grading_fairness, e.overall_rating, e.comment,
                                        e.created_at, c.course_code, c.course_name,
                                        s.section_number, t.term_name, p.full_name AS professor_name
                                 FROM student_evaluations e
                                 JOIN sections s ON s.section_id=e.section_id
                                 JOIN courses c ON c.course_id=s.course_id
                                 JOIN terms t ON t.term_id=s.term_id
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
                <P class="muted"><?php print h($selected['course_code'] . ' · ' . $selected['course_name']); ?>
                    · Section <?php print h($selected['section_number'] . ' · ' . $selected['term_name']); ?></P>
                <FORM method="POST" action="?op=edit">
                    <INPUT type="hidden" name="token" value="<?php print h($_SESSION['token']); ?>">
                    <INPUT type="hidden" name="evaluation_id" value="<?php print (int) $selected['evaluation_id']; ?>">
                    <LABEL for="professor_id">Professor for this section</LABEL>
                    <SELECT id="professor_id" name="professor_id" required>
                        <OPTION value="">Choose the professor you had</OPTION>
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
                            <P class="muted">Section <?php print h($evaluation['section_number']); ?>
                                · <?php print h($evaluation['term_name']); ?>
                                <?php if ($evaluation['professor_name']) { ?>
                                    · Professor: <?php print h($evaluation['professor_name']); ?>
                                <?php } ?>
                                · Posted <?php print h(date('M j, Y', strtotime($evaluation['created_at']))); ?></P>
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
            case 'admin':
                showAdminDashboard($tab);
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

function showAdminDashboard($tab)
{
    $tabs = ['courses' => 'Courses', 'sections' => 'Sections', 'moderation' => 'Moderation'];
    if (!is_string($tab) || !isset($tabs[$tab])) {
        $tab = 'courses';
    }
    ?>
    <HEADER class="page-intro">
        <H1>Admin dashboard</H1>
    </HEADER>
    <NAV class="page-tabs" aria-label="Admin dashboard">
        <?php foreach ($tabs as $name => $label) { ?>
            <A href="?op=admin&amp;tab=<?php print h($name); ?>"<?php if ($tab === $name) print ' aria-current="page"'; ?>>
                <?php print h($label); ?>
            </A>
        <?php } ?>
    </NAV>
    <?php
    switch ($tab) {
        case 'sections':
            showSectionManagement();
            break;
        case 'moderation':
            showModeration();
            break;
        default:
            showCourseManagement();
    }
}

function showCourseManagement()
{
    ?>
    <SECTION class="panel">
        <H2>Course catalog management</H2>
        <P>This administrator workflow is not connected to the database yet.</P>
    </SECTION>
    <?php
}

function showSectionManagement()
{
    ?>
    <SECTION class="panel">
        <H2>Class section management</H2>
        <P>Sections must be loaded from real term and instructor assignments. This administrator workflow is not connected yet.</P>
    </SECTION>
    <?php
}

function showModeration()
{
    ?>
    <SECTION class="panel">
        <H2>Evaluation moderation</H2>
        <P>Moderation is not connected to live review records yet.</P>
    </SECTION>
    <?php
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
        return 'Choose the professor who taught your section.';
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
        $sql = $db->prepare('SELECT s.professor_id
                             FROM student_evaluations e
                             JOIN sections s ON s.section_id=e.section_id
                             WHERE e.evaluation_id=? AND e.student_id=?');
        $sql->execute([$evaluationId, $uid]);
        $ownedEvaluation = $sql->fetch();
        if (!$ownedEvaluation) {
            return 'That evaluation could not be found.';
        }
        if ($ownedEvaluation['professor_id'] !== null
            && (int) $ownedEvaluation['professor_id'] !== $professor) {
            return 'Choose the professor assigned to that section.';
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
    $rawSection = $input['section_id'] ?? '';
    $section = is_scalar($rawSection) ? filter_var($rawSection, FILTER_VALIDATE_INT) : false;
    $rawProfessor = $input['professor_id'] ?? '';
    $professor = is_scalar($rawProfessor) ? filter_var($rawProfessor, FILTER_VALIDATE_INT) : false;
    $ratings = evaluationRatings($input);
    if (!$section || $section < 1) {
        return 'Choose a completed course section.';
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
        $sql = $db->prepare("SELECT s.section_id, s.professor_id FROM sections s
                             JOIN terms t ON t.term_id=s.term_id
                             WHERE s.section_id=? AND t.end_date<=CURRENT_DATE
                               AND NOT EXISTS (
                                   SELECT 1 FROM student_evaluations e
                                   WHERE e.student_id=? AND e.section_id=s.section_id
                               )");
        $sql->execute([$section, $uid]);
        $completedSection = $sql->fetch();
        if (!$completedSection) {
            return 'Choose a completed course section you have not already reviewed.';
        }
        if ($completedSection['professor_id'] !== null
            && (int) $completedSection['professor_id'] !== $professor) {
            return 'Choose the professor assigned to that section.';
        }

        $sql = $db->prepare('SELECT professor_id FROM professors WHERE professor_id=?');
        $sql->execute([$professor]);
        if (!$sql->fetch()) {
            return 'Choose a professor from the directory.';
        }

        $sql = $db->prepare('INSERT INTO student_evaluations
                            (student_id, section_id, professor_id, teaching_clarity,
                             workload_rating, grading_fairness, overall_rating, comment)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $sql->execute(array_merge([$uid, $section, $professor], $ratings, [$comment]));
        return 'Your ratings and comment were posted successfully.';
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return 'The evaluation could not be saved. Please try again.';
    }
}
