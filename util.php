<?php
$db = null;
if (!isLocalDevelopment() || !empty($_SESSION['uid']) || ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    include_once("db_connect.php");
}

function h($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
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
                <A href="?op=student"<?php if ($page === 'student') print ' aria-current="page"'; ?>>Student dashboard</A>
                <?php showLogoutForm(); ?>
            <?php } elseif ($page !== 'sign-in') { ?>
                <A href="?op=student">Sign in</A>
                <?php if ($page === 'home') { ?>
                    <BUTTON type="button" disabled title="Sign-up is coming soon"
                        aria-label="Sign up (coming soon)">Sign up</BUTTON>
                <?php } ?>
            <?php } ?>
        </NAV>
    </HEADER>
    <?php
}

function showLandingPage($student)
{
    // These examples illustrate the review format without publishing student records.
    $samples = [
        [
            'MATH 220 · Multivariable Calculus', 'Course review', '4.2',
            'Challenging but rewarding. The homework made the harder concepts click.',
            ['Challenging', 'Fair grading', 'Helpful materials']
        ],
        [
            'Student Performance', 'Professor evaluation', '4.8',
            'Came prepared, contributed to discussions, and worked well in groups.',
            ['Participation', 'Preparedness', 'Teamwork']
        ],
        [
            'CS 111 · Introduction to Computer Science', 'Course review', '4.6',
            'Clear explanations and projects that put the concepts into practice.',
            ['Clear teaching', 'Manageable workload', 'Fair grading']
        ]
    ];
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
                    <INPUT type="search" name="q" aria-label="Course code or title" placeholder="Search for a course">
                    <BUTTON type="submit">Search</BUTTON>
                </FORM>
            </DIV>

            <SECTION class="landing-examples" aria-label="Review examples">
                <?php foreach ($samples as [$title, $type, $rating, $comment, $tags]) { ?>
                    <ARTICLE class="sample-card">
                        <H2><?php print h($title); ?></H2>
                        <P class="sample-type"><?php print h($type); ?></P>
                        <P class="sample-rating">
                            <SPAN class="sample-stars" aria-hidden="true"
                                style="--filled: <?php print (float) $rating * 20; ?>%">★★★★★</SPAN>
                            <STRONG><?php print h($rating); ?> / 5</STRONG>
                        </P>
                        <P class="sample-comment">“<?php print h($comment); ?>”</P>
                        <UL class="sample-tags">
                            <?php foreach ($tags as $tag) { ?>
                                <LI><?php print h($tag); ?></LI>
                            <?php } ?>
                        </UL>
                    </ARTICLE>
                <?php } ?>
            </SECTION>
        </DIV>
    </MAIN>
    <?php
}

function sampleCourses()
{
    return [
        1 => [
            'code' => 'CS 111',
            'title' => 'Introduction to Computer Science',
            'department' => 'Computer Science',
            'description' => 'Programming fundamentals and problem solving.',
            'rating' => '4.6'
        ],
        2 => [
            'code' => 'MATH 220',
            'title' => 'Multivariable Calculus',
            'department' => 'Mathematics',
            'description' => 'Calculus of functions with several variables.',
            'rating' => '4.2'
        ],
        3 => [
            'code' => 'CS 360',
            'title' => 'Database Systems',
            'department' => 'Computer Science',
            'description' => 'Relational databases, schema design, and SQL.',
            'rating' => '4.5'
        ]
    ];
}

function showCoursesPage($student, $search)
{
    $search = is_string($search) ? trim($search) : '';
    $searchKey = str_replace(' ', '', $search);
    $courses = array_filter(sampleCourses(), function ($course) use ($searchKey) {
        $label = $course['code'] . $course['title'] . $course['department'];
        return $searchKey === '' || stripos(str_replace(' ', '', $label), $searchKey) !== false;
    });
    showSiteHeader($student, 'courses');
    ?>
    <MAIN class="workspace">
        <HEADER class="page-intro">
            <H1>Browse courses</H1>
        </HEADER>
        <FORM class="course-search panel" method="GET" action="dashboard.php" role="search" aria-label="Course search">
            <INPUT type="hidden" name="op" value="courses">
            <LABEL for="course-search">Course code, title, or department</LABEL>
            <DIV class="search-row">
                <INPUT id="course-search" type="search" name="q" value="<?php print h($search); ?>" placeholder="e.g. CS 111">
                <BUTTON type="submit">Search</BUTTON>
                <?php if ($search !== '') { ?><A href="?op=courses">Clear</A><?php } ?>
            </DIV>
        </FORM>
        <?php if (!$courses) { ?>
            <P class="panel">No courses match “<?php print h($search); ?>”.</P>
        <?php } else { ?>
            <DIV class="course-grid">
                <?php foreach ($courses as $course) { ?>
                    <ARTICLE class="panel course-card">
                        <P class="muted"><?php print h($course['code']); ?> · <?php print h($course['department']); ?></P>
                        <H2><?php print h($course['title']); ?></H2>
                        <P><?php print h($course['description']); ?></P>
                        <P class="course-rating"><STRONG><?php print h($course['rating']); ?> / 5</STRONG> Overall rating</P>
                    </ARTICLE>
                <?php } ?>
            </DIV>
        <?php } ?>
    </MAIN>
    <?php
}

function getStudent($db, $uid)
{
    if (!$db || !$uid)
        return false;
    $sql = $db->prepare("SELECT user_id, first_name FROM users WHERE user_id=? AND role='student' AND is_active=1");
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
        </SECTION>
    </MAIN>
    <?php
}

function loginStudent($db, $input)
{
    if (!$db)
        return 'Student sign-in is temporarily unavailable.';
    $sql = $db->prepare("SELECT user_id, password_hash FROM users WHERE email=? AND role='student' AND is_active=1");
    $sql->execute([trim($input['email'] ?? '')]);
    $student = $sql->fetch();
    if (!$student || !password_verify($input['password'] ?? '', $student['password_hash'])) {
        return 'Email or password is incorrect.';
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = $student['user_id'];
    return 'Signed in successfully.';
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
    $tab = ($_GET['tab'] ?? '') === 'history' ? 'history' : '';
    $classes = [];
    if ($tab !== 'history') {
        // Only completed sections that this student has not already reviewed.
        $sql = $db->prepare("SELECT s.section_id, c.course_code, s.section_number, t.term_name
                            FROM enrollments n JOIN sections s ON n.section_id=s.section_id
                            JOIN courses c ON s.course_id=c.course_id JOIN terms t ON s.term_id=t.term_id
                            LEFT JOIN student_evaluations e ON e.student_id=n.student_id AND e.section_id=n.section_id
                            WHERE n.student_id=? AND n.status='completed' AND n.completed_at<=CURRENT_DATE
                              AND t.end_date<=CURRENT_DATE AND e.evaluation_id IS NULL
                            ORDER BY c.course_code");
        $sql->execute([$student['user_id']]);
        $classes = $sql->fetchAll();
    }
    showSiteHeader($student, 'student');
    ?>
    <MAIN class="workspace evaluation-workspace">
        <?php showStudentPage($student['first_name'], $classes, $tab, $message); ?>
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

function showStudentPage($name, $classes, $tab, $message, $readOnly = false)
{
    $url = $readOnly ? '?op=student&view=dashboard' : '?op=student';
    $history = in_array($tab, ['history', 'edit', 'delete'], true);
    ?>
    <HEADER class="page-intro">
        <H1>Student dashboard</H1>
        <P>Welcome, <?php print h($name); ?>.</P>
    </HEADER>
    <NAV class="page-tabs" aria-label="Student dashboard">
        <A href="<?php print h($url); ?>"<?php if (!$history) print ' aria-current="page"'; ?>>Post evaluation</A>
        <A href="<?php print h($url . '&tab=history'); ?>"<?php if ($history) print ' aria-current="page"'; ?>>Evaluation history</A>
    </NAV>
    <?php if ($message !== '') {
        $success = in_array($message, ['Signed in successfully.', 'Your ratings and comment were posted successfully.'], true);
        ?>
        <P class="<?php print $success ? 'notice' : 'notice notice-error'; ?>" role="<?php print $success ? 'status' : 'alert'; ?>">
            <?php print h($message); ?>
        </P>
    <?php } ?>
    <?php if ($history) { ?>
        <?php showEvaluationHistory($tab, $readOnly); ?>
    <?php } else { ?>
        <SECTION class="panel">
            <H2>Post ratings and a comment</H2>
            <?php if (!$classes) { ?>
                <P>You have no completed classes waiting for an evaluation.</P>
            <?php } else { ?>
                <FORM method="POST"<?php if (!$readOnly) print ' action="?op=post"'; ?>>
                    <?php if (!$readOnly) { ?>
                        <INPUT type="hidden" name="token" value="<?php print h($_SESSION['token']); ?>">
                    <?php } ?>
                    <LABEL for="section_id">Completed class</LABEL>
                    <SELECT id="section_id" name="section_id" required>
                        <OPTION value="">Choose a class</OPTION>
                        <?php foreach ($classes as $class) { ?>
                            <OPTION value="<?php print (int) $class['section_id']; ?>">
                                <?php print h($class['course_code'] . ' · Section ' . $class['section_number'] . ' · ' . $class['term_name']); ?>
                            </OPTION>
                        <?php } ?>
                    </SELECT>
                    <P class="muted">For workload, 1 is light and 5 is heavy.</P>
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

function showEvaluationHistory($tab, $readOnly)
{
    $course = 'MATH 220 · Multivariable Calculus';
    $ratings = ['teaching_clarity' => 4, 'workload_rating' => 4, 'grading_fairness' => 5, 'overall_rating' => 4];
    $comment = 'The practice problems helped me prepare for the exams.';
    $historyUrl = '?op=student&view=dashboard&tab=history';
    ?>
    <SECTION class="panel">
        <?php if (!$readOnly) { ?>
            <H2>Evaluation history</H2>
            <P>Past evaluations will appear here once evaluation history is available.</P>
        <?php } elseif ($tab === 'edit') { ?>
            <H2>Edit evaluation</H2>
            <P class="muted"><?php print h($course); ?> · Spring 2026</P>
            <FORM method="POST">
                <?php showEvaluationFields(studentRatingLabels(), $ratings, $comment); ?>
                <DIV class="form-actions">
                    <BUTTON type="submit" disabled>Save changes</BUTTON>
                    <A href="<?php print h($historyUrl); ?>">Cancel</A>
                </DIV>
            </FORM>
        <?php } elseif ($tab === 'delete') { ?>
            <H2>Delete evaluation?</H2>
            <P class="notice notice-error">This action removes the ratings and comment for <?php print h($course); ?>.</P>
            <DIV class="form-actions">
                <BUTTON type="button" class="danger-button" disabled>Delete evaluation</BUTTON>
                <A href="<?php print h($historyUrl); ?>">Cancel</A>
            </DIV>
        <?php } else { ?>
            <H2>Evaluation history</H2>
            <H3><?php print h($course); ?></H3>
            <P class="muted">Section 01 · Spring 2026</P>
            <DL class="rating-summary">
                <?php foreach (studentRatingLabels() as $field => $label) {
                    $score = $ratings[$field];
                    ?>
                    <DIV>
                        <DT><?php print h($label); ?></DT>
                        <DD>
                            <SPAN role="img" aria-label="<?php print $score; ?> out of 5 stars">
                                <SPAN class="filled-stars"><?php print str_repeat('★', $score); ?></SPAN><?php print str_repeat('☆', 5 - $score); ?>
                            </SPAN>
                        </DD>
                    </DIV>
                <?php } ?>
            </DL>
            <P><?php print h($comment); ?></P>
            <FORM class="form-actions" method="GET" action="dashboard.php">
                <INPUT type="hidden" name="op" value="student">
                <INPUT type="hidden" name="view" value="dashboard">
                <BUTTON type="submit" name="tab" value="edit">Edit</BUTTON>
                <BUTTON type="submit" class="danger-button" name="tab" value="delete">Delete</BUTTON>
            </FORM>
        <?php } ?>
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
                $classes = [
                    ['section_id' => 1, 'course_code' => 'CS 111', 'section_number' => '01', 'term_name' => 'Spring 2026'],
                    ['section_id' => 2, 'course_code' => 'CS 360', 'section_number' => '01', 'term_name' => 'Fall 2026']
                ];
                showStudentPage('Sample Student', $classes, $tab, '', true);
        }
        ?>
    </MAIN>
    <?php
}

function showProfessorDashboard()
{
    ?>
    <HEADER class="page-intro">
        <H1>Professor dashboard</H1>
    </HEADER>
    <SECTION class="panel">
        <H2>Evaluate a student</H2>
        <FORM method="POST">
            <DIV class="form-grid">
                <DIV>
                    <LABEL for="section_id">Class section</LABEL>
                    <SELECT id="section_id" name="section_id" required>
                        <OPTION value="">Choose a section</OPTION>
                        <OPTION value="1">CS 111 · Section 01 · Fall 2026</OPTION>
                        <OPTION value="2">CS 360 · Section 01 · Fall 2026</OPTION>
                    </SELECT>
                </DIV>
                <DIV>
                    <LABEL for="student_id">Student</LABEL>
                    <SELECT id="student_id" name="student_id" required>
                        <OPTION value="">Choose a student</OPTION>
                        <OPTION value="1">Sample Student A</OPTION>
                        <OPTION value="2">Sample Student B</OPTION>
                    </SELECT>
                </DIV>
            </DIV>
            <?php showEvaluationFields([
                'participation_rating' => 'Participation',
                'preparedness_rating' => 'Preparedness',
                'teamwork_rating' => 'Teamwork',
                'professionalism_rating' => 'Professionalism'
            ]); ?>
            <DIV class="form-actions">
                <BUTTON type="submit" disabled>Post evaluation</BUTTON>
            </DIV>
        </FORM>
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
    $courses = sampleCourses();
    $edit = $_GET['edit'] ?? '';
    $course = $courses[is_string($edit) ? $edit : ''] ?? [];
    ?>
    <DIV class="management-layout">
        <SECTION class="panel">
            <H2>Course catalog</H2>
            <DIV class="table-scroll">
                <TABLE>
                    <THEAD><TR><TH scope="col">Course</TH><TH scope="col">Department</TH><TH scope="col">Action</TH></TR></THEAD>
                    <TBODY>
                        <?php foreach ($courses as $id => $row) { ?>
                            <TR>
                                <TD><STRONG><?php print h($row['code']); ?></STRONG><BR><?php print h($row['title']); ?></TD>
                                <TD><?php print h($row['department']); ?></TD>
                                <TD><A href="?op=admin&amp;tab=courses&amp;edit=<?php print $id; ?>#editor"
                                    aria-label="Edit <?php print h($row['code']); ?>">Edit</A></TD>
                            </TR>
                        <?php } ?>
                    </TBODY>
                </TABLE>
            </DIV>
        </SECTION>
        <SECTION class="panel" id="editor">
            <H2><?php print $course ? 'Edit course' : 'Add a course'; ?></H2>
            <FORM method="POST">
                <LABEL for="course_code">Course code</LABEL>
                <INPUT id="course_code" name="course_code" maxlength="15" value="<?php print h($course['code'] ?? ''); ?>" required>
                <LABEL for="course_name">Course title</LABEL>
                <INPUT id="course_name" name="course_name" maxlength="120" value="<?php print h($course['title'] ?? ''); ?>" required>
                <LABEL for="department">Department</LABEL>
                <INPUT id="department" name="department" maxlength="80" value="<?php print h($course['department'] ?? ''); ?>" required>
                <LABEL for="description">Description</LABEL>
                <TEXTAREA id="description" name="description" rows="3" required><?php print h($course['description'] ?? ''); ?></TEXTAREA>
                <DIV class="form-actions">
                    <BUTTON type="submit" disabled><?php print $course ? 'Save changes' : 'Add course'; ?></BUTTON>
                    <?php if ($course) { ?><A href="?op=admin&amp;tab=courses#editor">Cancel</A><?php } ?>
                </DIV>
            </FORM>
        </SECTION>
    </DIV>
    <?php
}

function showSectionManagement()
{
    $editing = ($_GET['edit'] ?? '') === '1';
    ?>
    <DIV class="management-layout">
        <SECTION class="panel">
            <H2>Class sections</H2>
            <DIV class="table-scroll">
                <TABLE>
                    <THEAD><TR><TH scope="col">Section</TH><TH scope="col">Term</TH><TH scope="col">Professor</TH><TH scope="col">Action</TH></TR></THEAD>
                    <TBODY>
                        <TR>
                            <TD><STRONG>CS 111 · 01</STRONG><BR>MWF 10:00 AM · Room 101</TD>
                            <TD>Fall 2026</TD>
                            <TD>Sample Professor</TD>
                            <TD><A href="?op=admin&amp;tab=sections&amp;edit=1#editor" aria-label="Edit CS 111 section 01">Edit</A></TD>
                        </TR>
                    </TBODY>
                </TABLE>
            </DIV>
        </SECTION>
        <SECTION class="panel" id="editor">
            <H2><?php print $editing ? 'Edit section' : 'Add a section'; ?></H2>
            <FORM method="POST">
                <LABEL for="course_id">Course</LABEL>
                <SELECT id="course_id" name="course_id" required>
                    <OPTION value="">Choose a course</OPTION>
                    <?php foreach (sampleCourses() as $id => $course) { ?>
                        <OPTION value="<?php print $id; ?>"<?php if ($editing && $id === 1) print ' selected'; ?>>
                            <?php print h($course['code'] . ' · ' . $course['title']); ?>
                        </OPTION>
                    <?php } ?>
                </SELECT>
                <DIV class="form-grid">
                    <DIV>
                        <LABEL for="section_number">Section number</LABEL>
                        <INPUT id="section_number" name="section_number" maxlength="10" value="<?php if ($editing) print '01'; ?>" required>
                    </DIV>
                    <DIV>
                        <LABEL for="term_id">Term</LABEL>
                        <SELECT id="term_id" name="term_id" required>
                            <OPTION value="">Choose a term</OPTION>
                            <OPTION value="1"<?php if ($editing) print ' selected'; ?>>Fall 2026</OPTION>
                            <OPTION value="2">Spring 2027</OPTION>
                        </SELECT>
                    </DIV>
                </DIV>
                <LABEL for="professor_id">Professor</LABEL>
                <SELECT id="professor_id" name="professor_id" required>
                    <OPTION value="">Choose a professor</OPTION>
                    <OPTION value="1"<?php if ($editing) print ' selected'; ?>>Sample Professor</OPTION>
                </SELECT>
                <DIV class="form-grid">
                    <DIV>
                        <LABEL for="schedule">Schedule</LABEL>
                        <INPUT id="schedule" name="schedule" maxlength="80" value="<?php if ($editing) print 'MWF 10:00 AM'; ?>" required>
                    </DIV>
                    <DIV>
                        <LABEL for="room">Room</LABEL>
                        <INPUT id="room" name="room" maxlength="40" value="<?php if ($editing) print '101'; ?>" required>
                    </DIV>
                </DIV>
                <DIV class="form-actions">
                    <BUTTON type="submit" disabled><?php print $editing ? 'Save changes' : 'Add section'; ?></BUTTON>
                    <?php if ($editing) { ?><A href="?op=admin&amp;tab=sections#editor">Cancel</A><?php } ?>
                </DIV>
            </FORM>
        </SECTION>
    </DIV>
    <?php
}

function showModeration()
{
    $reviews = [
        1 => ['MATH 220 course review', 'Visible', 'The practice problems helped me prepare for the exams.'],
        2 => ['CS 111 student evaluation', 'Hidden', 'Contributed to group discussions and submitted assignments on time.']
    ];
    $selected = ($_GET['review'] ?? '') === '2' ? 2 : 1;
    ?>
    <DIV class="management-layout">
        <SECTION class="panel">
            <H2>Evaluations</H2>
            <DIV class="table-scroll">
                <TABLE>
                    <THEAD><TR><TH scope="col">Evaluation</TH><TH scope="col">Visibility</TH><TH scope="col">Action</TH></TR></THEAD>
                    <TBODY>
                        <?php foreach ($reviews as $id => [$title, $status]) { ?>
                            <TR>
                                <TD><?php print h($title); ?></TD>
                                <TD><?php print h($status); ?></TD>
                                <TD><A href="?op=admin&amp;tab=moderation&amp;review=<?php print $id; ?>#editor"
                                    aria-label="Review <?php print h($title); ?>"<?php if ($id === $selected) print ' aria-current="true"'; ?>>Review</A></TD>
                            </TR>
                        <?php } ?>
                    </TBODY>
                </TABLE>
            </DIV>
        </SECTION>
        <SECTION class="panel" id="editor">
            <H2>Moderate evaluation</H2>
            <H3><?php print h($reviews[$selected][0]); ?></H3>
            <P><?php print h($reviews[$selected][2]); ?></P>
            <FORM method="POST">
                <LABEL for="moderation-action">Moderation action</LABEL>
                <SELECT id="moderation-action" name="action" required>
                    <OPTION value="">Choose an action</OPTION>
                    <OPTION value="hidden">Hide</OPTION>
                    <OPTION value="restored">Restore</OPTION>
                    <OPTION value="deleted">Delete</OPTION>
                </SELECT>
                <LABEL for="reason">Reason</LABEL>
                <TEXTAREA id="reason" name="reason" rows="3" maxlength="255" required></TEXTAREA>
                <BUTTON type="submit" disabled>Apply action</BUTTON>
            </FORM>
        </SECTION>
    </DIV>
    <?php
}

function postEvaluation($db, $uid, $input)
{
    if (!$db || !$uid)
        return 'Please sign in as a student before posting.';
    $section = filter_var($input['section_id'] ?? '', FILTER_VALIDATE_INT);
    $ratings = [];
    foreach (['teaching_clarity', 'workload_rating', 'grading_fairness', 'overall_rating'] as $field) {
        $rating = filter_var($input[$field] ?? '', FILTER_VALIDATE_INT);
        if ($rating === false || $rating < 1 || $rating > 5)
            return 'Ratings must be whole numbers from 1 to 5.';
        $ratings[] = $rating;
    }
    $comment = trim($input['comment'] ?? '');
    if ($comment === '' || mb_strlen($comment) > 2000)
        return 'Enter a comment of 1 to 2,000 characters.';

    // Check enrollment on the server rather than trusting the selected class.
    $sql = $db->prepare("SELECT n.section_id FROM enrollments n
                        JOIN sections s ON n.section_id=s.section_id JOIN terms t ON s.term_id=t.term_id
                        WHERE n.student_id=? AND n.section_id=? AND n.status='completed'
                          AND n.completed_at<=CURRENT_DATE AND t.end_date<=CURRENT_DATE");
    $sql->execute([$uid, $section]);
    if (!$sql->fetch())
        return 'You can only evaluate a class you have completed.';

    $sql = $db->prepare('INSERT INTO student_evaluations
                        (student_id, section_id, teaching_clarity, workload_rating, grading_fairness, overall_rating, comment)
                        VALUES (?, ?, ?, ?, ?, ?, ?)');
    try {
        $sql->execute(array_merge([$uid, $section], $ratings, [$comment]));
        return 'Your ratings and comment were posted successfully.';
    } catch (PDOException $e) {
        if ($e->getCode() === '23000')
            return 'You have already evaluated this class.';
        error_log($e->getMessage());
        return 'The evaluation could not be saved. Please try again.';
    }
}
