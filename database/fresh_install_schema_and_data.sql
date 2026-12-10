-- Fresh install only: ClassExp schema and sample data.
-- Complete MySQL schema and seed data for local/demo testing.
-- Select your assigned database before importing this file.
-- Local example: mysql -u root class_exp < database/fresh_install_schema_and_data.sql
-- Importing replaces the project tables, including their existing data.
SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS moderation_log;
DROP TABLE IF EXISTS professor_evaluations;
DROP TABLE IF EXISTS student_evaluations;
DROP TABLE IF EXISTS enrollments;
DROP TABLE IF EXISTS sections;
DROP TABLE IF EXISTS terms;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS professors;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'professor', 'admin') NOT NULL,
    class_year YEAR NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE = InnoDB;

CREATE TABLE professors (
    professor_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    title VARCHAR(100) NOT NULL,
    department VARCHAR(80) NOT NULL,
    academic_focus TEXT NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(30) NOT NULL,
    CONSTRAINT fk_professors_user
        FOREIGN KEY (professor_id) REFERENCES users(user_id)
) ENGINE = InnoDB;

CREATE TABLE courses (
    course_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(15) NOT NULL UNIQUE,
    course_name VARCHAR(120) NOT NULL,
    department VARCHAR(80) NOT NULL,
    description TEXT NOT NULL
) ENGINE = InnoDB;

CREATE TABLE terms (
    term_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    term_name VARCHAR(40) NOT NULL UNIQUE,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL
) ENGINE = InnoDB;

CREATE TABLE sections (
    section_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id INT UNSIGNED NOT NULL,
    term_id INT UNSIGNED NOT NULL,
    section_number VARCHAR(10) NOT NULL,
    schedule VARCHAR(80) NOT NULL,
    room VARCHAR(40) NOT NULL,
    professor_id INT UNSIGNED NULL,
    CONSTRAINT fk_sections_course
        FOREIGN KEY (course_id) REFERENCES courses(course_id),
    CONSTRAINT fk_sections_term
        FOREIGN KEY (term_id) REFERENCES terms(term_id),
    CONSTRAINT fk_sections_professor
        FOREIGN KEY (professor_id) REFERENCES professors(professor_id),
    CONSTRAINT uq_section_term
        UNIQUE (course_id, term_id, section_number)
) ENGINE = InnoDB;

CREATE TABLE enrollments (
    enrollment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    section_id INT UNSIGNED NOT NULL,
    status ENUM('enrolled', 'completed', 'withdrawn') NOT NULL DEFAULT 'enrolled',
    completed_at DATE NULL,
    CONSTRAINT fk_enrollments_student
        FOREIGN KEY (student_id) REFERENCES users(user_id),
    CONSTRAINT fk_enrollments_section
        FOREIGN KEY (section_id) REFERENCES sections(section_id),
    CONSTRAINT uq_student_section
        UNIQUE (student_id, section_id)
) ENGINE = InnoDB;

CREATE TABLE student_evaluations (
    evaluation_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    section_id INT UNSIGNED NULL,
    professor_id INT UNSIGNED NULL,
    teaching_clarity TINYINT UNSIGNED NOT NULL,
    workload_rating TINYINT UNSIGNED NOT NULL,
    grading_fairness TINYINT UNSIGNED NOT NULL,
    overall_rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_hidden BOOLEAN NOT NULL DEFAULT FALSE,
    INDEX idx_student_evaluations_professor (professor_id),
    INDEX idx_student_evaluations_course (course_id),
    INDEX idx_student_evaluations_student_course (student_id, course_id),
    CONSTRAINT fk_student_evaluations_student
        FOREIGN KEY (student_id) REFERENCES users(user_id),
    CONSTRAINT fk_student_evaluations_course
        FOREIGN KEY (course_id) REFERENCES courses(course_id),
    CONSTRAINT fk_student_evaluations_section
        FOREIGN KEY (section_id) REFERENCES sections(section_id),
    CONSTRAINT fk_student_evaluations_professor
        FOREIGN KEY (professor_id) REFERENCES professors(professor_id),
    CONSTRAINT uq_student_evaluation
        UNIQUE (student_id, section_id),
    CONSTRAINT chk_student_clarity CHECK (teaching_clarity BETWEEN 1 AND 5),
    CONSTRAINT chk_student_workload CHECK (workload_rating BETWEEN 1 AND 5),
    CONSTRAINT chk_student_grading CHECK (grading_fairness BETWEEN 1 AND 5),
    CONSTRAINT chk_student_overall CHECK (overall_rating BETWEEN 1 AND 5)
) ENGINE = InnoDB;

CREATE TABLE professor_evaluations (
    evaluation_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    professor_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    section_id INT UNSIGNED NOT NULL,
    participation_rating TINYINT UNSIGNED NOT NULL,
    preparedness_rating TINYINT UNSIGNED NOT NULL,
    teamwork_rating TINYINT UNSIGNED NOT NULL,
    professionalism_rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_hidden BOOLEAN NOT NULL DEFAULT FALSE,
    CONSTRAINT fk_professor_evaluations_professor
        FOREIGN KEY (professor_id) REFERENCES users(user_id),
    CONSTRAINT fk_professor_evaluations_student
        FOREIGN KEY (student_id) REFERENCES users(user_id),
    CONSTRAINT fk_professor_evaluations_section
        FOREIGN KEY (section_id) REFERENCES sections(section_id),
    CONSTRAINT uq_professor_student_section
        UNIQUE (professor_id, student_id, section_id),
    CONSTRAINT chk_participation CHECK (participation_rating BETWEEN 1 AND 5),
    CONSTRAINT chk_preparedness CHECK (preparedness_rating BETWEEN 1 AND 5),
    CONSTRAINT chk_teamwork CHECK (teamwork_rating BETWEEN 1 AND 5),
    CONSTRAINT chk_professionalism CHECK (professionalism_rating BETWEEN 1 AND 5)
) ENGINE = InnoDB;

CREATE TABLE moderation_log (
    log_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    evaluation_type ENUM('student', 'professor') NOT NULL,
    evaluation_id INT UNSIGNED NOT NULL,
    action ENUM('hidden', 'restored', 'deleted') NOT NULL,
    reason VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_moderation_admin
        FOREIGN KEY (admin_id) REFERENCES users(user_id)
) ENGINE = InnoDB;

-- Sample student login: alex.chen@example.edu / ClassExp360!
-- Local-only demonstration accounts; all use the same test password.
INSERT INTO users
    (user_id, first_name, last_name, email, password_hash, role, class_year, is_active)
VALUES
    (1, 'Alex', 'Chen', 'alex.chen@example.edu', '$2y$12$Jar7kW7PwfsZt9LyTh4U9.esfDJLwr/jkf8U4Am0r671Zii90p0W6', 'student', 2027, TRUE),
    (2, 'Jordan', 'Lee', 'jordan.lee@example.edu', '$2y$12$Jar7kW7PwfsZt9LyTh4U9.esfDJLwr/jkf8U4Am0r671Zii90p0W6', 'student', 2026, TRUE),
    (3, 'Morgan', 'Patel', 'morgan.patel@example.edu', '$2y$12$Jar7kW7PwfsZt9LyTh4U9.esfDJLwr/jkf8U4Am0r671Zii90p0W6', 'student', 2028, TRUE),
    (4, 'Taylor', 'Brooks', 'taylor.brooks@example.edu', '$2y$12$Jar7kW7PwfsZt9LyTh4U9.esfDJLwr/jkf8U4Am0r671Zii90p0W6', 'student', 2027, TRUE),
    (5, 'Riley', 'Nguyen', 'riley.nguyen@example.edu', '$2y$12$Jar7kW7PwfsZt9LyTh4U9.esfDJLwr/jkf8U4Am0r671Zii90p0W6', 'student', 2026, TRUE),
    (6, 'Avery', 'Davis', 'avery.davis@example.edu', '$2y$12$Jar7kW7PwfsZt9LyTh4U9.esfDJLwr/jkf8U4Am0r671Zii90p0W6', 'admin', NULL, TRUE),
    (7, 'Casey', 'Wilson', 'casey.wilson@example.edu', '$2y$12$Jar7kW7PwfsZt9LyTh4U9.esfDJLwr/jkf8U4Am0r671Zii90p0W6', 'admin', NULL, TRUE),
    (8, 'Jonathan', 'Hoffman', 'jhoffman@gettysburg.edu', '', 'professor', NULL, FALSE),
    (9, 'Ivaylo', 'Ilinkin', 'iilinkin@gettysburg.edu', '', 'professor', NULL, FALSE),
    (10, 'Sunghee Sunny', 'Kim', 'skim@gettysburg.edu', '', 'professor', NULL, FALSE),
    (11, 'Charles', 'McGuffey', 'cmcguffe@gettysburg.edu', '', 'professor', NULL, FALSE),
    (12, 'Todd W.', 'Neller', 'tneller@gettysburg.edu', '', 'professor', NULL, FALSE),
    (13, 'Clif', 'Presser', 'cpresser@gettysburg.edu', '', 'professor', NULL, FALSE),
    (14, 'Daniel', 'White', 'dwhite@gettysburg.edu', '', 'professor', NULL, FALSE);

INSERT INTO courses
    (course_id, course_code, course_name, department, description)
VALUES
    (1, 'CS 103', 'Introduction to Computing', 'Computer Science', 'Liberal arts introduction to computer science and the use of computers in a variety of fields. Topics include a historical survey of technology, computer applications, software systems design, scripting, computer hardware, digital logic, and implications of computing. Laboratory-oriented with hands-on projects; tailored for non-majors. Concurrent registration with CS 107 or CS 111 is not allowed. Credit cannot be received after CS 107 or CS 111. Prerequisite: none.'),
    (2, 'CS 107', 'Introduction to Scientific Computation', 'Computer Science', 'Introduction to computer science using a scientific computation language such as MATLAB or Python. Emphasizes programming constructs, algorithmic thinking, problem-solving, data structures, and recursion. Projects include scientific computing challenges and data visualization; tailored for non-majors interested in mathematics or science. Concurrent registration with CS 103 or CS 111 is not allowed. Credit cannot be received after CS 111. Prerequisite: none.'),
    (3, 'CS 111', 'Computer Science I', 'Computer Science', 'Introduction to computer science emphasizing programming constructs, algorithmic thinking, problem-solving, fundamental data structures, and recursion. Students implement projects using Java. Usual beginning course for students planning a computer science major or minor. Prerequisite: none.'),
    (4, 'CS 112', 'Computer Science II', 'Computer Science', 'Second course in the introductory sequence for computer science majors and students interested in programming principles. Emphasizes object-oriented program design, algorithms, and elementary data structures. Prerequisite: CS 111.'),
    (5, 'CS 102', 'Security, Privacy, and Data', 'Computer Science', 'Introduction to cybersecurity and privacy and their intersection with data analysis. Topics include the CIA triad, authentication, cyberattacks, legal issues, intellectual property, anonymity, and data analysis using spreadsheets or programming languages.'),
    (6, 'CS 201', 'The Mathematics of Computation', 'Computer Science', 'Study of the mathematics underlying theoretical computer science: mathematical logic, set theory, induction, definitions and proofs, graph theory, and finite-state automata. Applications include digital circuits, algorithm analysis and correctness, automata, decidability, and efficient searching. Prerequisites: CS 107 or CS 111, and MATH 111.'),
    (7, 'CS 216', 'Data Structures and Algorithms', 'Computer Science', 'Introduction to major data structures and applications, including sets, queues, stacks, linked lists, string processing, trees, graphs, arrays, tables, files, and algorithm analysis. Prerequisite: CS 112.'),
    (8, 'CS 221', 'Computer Organization and Assembly Language Programming', 'Computer Science', 'Programming at the machine level, connecting basic computer components and systems programs. Topics include machine and assembly language, basic computer operations, data representation, hardware organization, systems software, and compilers. Prerequisite: CS 112.'),
    (9, 'CS 327', 'Parallel and Distributed Processing', 'Computer Science', 'Introduction to techniques for implementing multiprocessor problem-solving environments. Investigates SIMD, MIMD, and distributed workstation environments through implementations and algorithm design. Prerequisite: CS 216. Offered alternate years.'),
    (10, 'CS 392', 'Selected Topics', 'Computer Science', 'Selected topics in computer science. Specific topics vary by offering.'),
    (11, 'CS 391', 'Selected Topics', 'Computer Science', 'Selected topics in computer science. Specific topics vary by offering.'),
    (12, 'CS 374', 'Compilers', 'Computer Science', 'Introduction to translating high-level languages into machine code, including lexical scanning, parsing, abstract syntax trees, semantic analysis, intermediate code generation, and code generation. Includes a substantial compiler project. Prerequisite: CS 216. Offered alternate years.'),
    (13, 'CS 373', 'Computer Graphics', 'Computer Science', 'Study of graphical image construction, including windowing and input, two-dimensional graphics, curve drawing, three-dimensional modeling, lighting, shading, and rendering. Includes using graphics packages and implementing graphics algorithms. Prerequisite: CS 216. Offered alternate years.'),
    (14, 'CS 371', 'Introduction to Artificial Intelligence', 'Computer Science', 'Study of techniques for intelligent software, including search, constraint satisfaction, stochastic optimization, game trees, propositional and probabilistic reasoning, Bayesian networks, and robotics. Concludes with a class robotics project. Prerequisite: CS 216. Offered alternate years.'),
    (15, 'CS 360', 'Principles of Database Systems', 'Computer Science', 'Study of database fundamentals, including physical organization, indexing, and query processing. Covers Entity-Relationship and relational models. Class projects emphasize database design and implementation. Prerequisite: CS 216. Offered alternate years.'),
    (16, 'CS 341', 'Principles of Programming Languages', 'Computer Science', 'Study of programming language design, including BNF grammars, abstract syntax trees, variables, expressions, typing, scope, lexical addresses, procedures, data types, binding, and interpreters. Emphasizes implementing an interpreter in a functional language. Prerequisite: CS 216. Offered alternate years.'),
    (17, 'CS 324', 'Principles of Operating Systems', 'Computer Science', 'Study of operating system fundamentals, including sequential and concurrent processes, processor and memory management, scheduling, and computer security. Projects simulate major operating system components. Prerequisite: CS 216. Offered alternate years.'),
    (18, 'CS 322', 'Introduction to Computer Networks', 'Computer Science', 'Study of principles for analyzing and building computer networks, including communication, protocols, event integration, and formal protocol specification. Applies these principles to existing departmental networks. Prerequisite: CS 216. Offered alternate years.'),
    (19, 'CS 301', 'The Theory of Computation', 'Computer Science', 'Study of computational theory, including finite automata, regular expressions, context-free grammars, Turing machines, Church''s thesis, P and NP, the halting problem, computational complexity, and program verification. Prerequisite: CS 201 or MATH 215.'),
    (20, 'CS 440', 'Advanced Systems Design', 'Computer Science', 'Senior capstone on formal approaches to software project development. Teams develop a substantial project and study requirements, specifications, testing, communication, and user interfaces. Research option available with faculty sponsor and permission. Prerequisites: CS 216, two 300-level CS courses other than CS 301 (one may be concurrent), and senior status or permission.'),
    (21, 'CS 453', 'Individualized Study-Tutorial', 'Computer Science', 'Individualized tutorial not counting toward minimum major or minor requirements; graded S/U.'),
    (22, 'CS 477', 'Half Credit Internship', 'Computer Science', 'Half-credit internship; graded S/U.'),
    (23, 'CS 479', 'Quarter Credit Internship', 'Computer Science', 'Quarter-credit internship; graded S/U. Instructor consent required; declared CS majors only.');

INSERT INTO professors
    (professor_id, full_name, title, department, academic_focus, email, phone)
VALUES
    (8, 'Jonathan Hoffman', 'Adjunct Instructor', 'Computer Science', '', 'jhoffman@gettysburg.edu', '717-337-6630'),
    (9, 'Ivaylo Ilinkin', 'Professor', 'Computer Science', '', 'iilinkin@gettysburg.edu', '717-337-6641'),
    (10, 'Sunghee Sunny Kim', 'Professor', 'Computer Science', '', 'skim@gettysburg.edu', '717-337-6631'),
    (11, 'Charles McGuffey', 'Assistant Professor', 'Computer Science', '', 'cmcguffe@gettysburg.edu', '717-337-6630'),
    (12, 'Todd W. Neller', 'Professor', 'Computer Science', 'Artificial intelligence, game theory, and AI as it applies to the design and analysis of games and puzzles.', 'tneller@gettysburg.edu', '717-337-6643'),
    (13, 'Clif Presser', 'Associate Professor', 'Computer Science', '', 'cpresser@gettysburg.edu', '717-337-6639'),
    (14, 'Daniel White', 'Lecturer', 'Computer Science', '', 'dwhite@gettysburg.edu', '717-337-6642');

INSERT INTO terms
    (term_id, term_name, start_date, end_date)
VALUES
    (1, 'Fall 2025', '2025-08-25', '2025-12-12'),
    (2, 'Spring 2026', '2026-01-20', '2026-05-08'),
    (3, 'Summer 2026', '2026-05-18', '2026-07-10'),
    (4, 'Fall 2026', '2026-08-24', '2026-12-11'),
    (5, 'Winter 2027', '2027-01-04', '2027-01-22'),
    (6, 'Spring 2027', '2027-01-25', '2027-05-14'),
    (7, 'Summer 2027', '2027-05-24', '2027-07-16'),
    (8, 'Fall 2027', '2027-08-23', '2027-12-10');

INSERT INTO sections
    (section_id, course_id, term_id, section_number, schedule, room, professor_id)
VALUES
    (1, 3, 1, 'DEMO', 'Testing only', 'Online', NULL);

INSERT INTO enrollments
    (enrollment_id, student_id, section_id, status, completed_at)
VALUES
    (1, 1, 1, 'completed', '2025-12-12');

-- This completed section and enrollment are local fixtures, not a claim about
-- an actual CS 111 offering or professor assignment.
