ClassExp - CS360 Final Project (Project 3)

Team
----
- Anh Duc Nguyen
- Nhan X. Nguyen
- John Shenasky

The application keeps the class-example structure: dashboard.php handles
op-based routing, util.php contains page and database functions, and style.css
contains the presentation.

Completely implemented
----------------------
- Landing page and database-backed course/professor search - Nhan X. Nguyen.
- Course cards with ratings and recent anonymous comments in a modal - Nhan
  X. Nguyen and John Shenasky.
- Professor directory cards with ratings and recent anonymous comments in a
  modal - Nhan X. Nguyen and John Shenasky.
- General account sign-up/sign-in and course ratings - Anh
  Duc Nguyen.
- Evaluation history, editing, and deletion, scoped to the signed-in account
  - Anh Duc Nguyen.
- Database schema and supplied course/professor directory records - John
  Shenasky.

Ratings and public comments come only from submitted evaluations. New accounts
are stored with the database's student role for now; professor-specific
accounts and workflows remain future work. Users choose any catalog course
and a professor. Enrollment is not verified in this MVP. Users can submit
one evaluation per course; existing section-linked evaluations are preserved.

Partially implemented
---------------------
- Professor dashboard for evaluating students: placeholder only; no
  authentication or database-backed workflow - planned for Nhan X. Nguyen.
- Administrator course/section management and review moderation: not
  connected to the database - planned for John Shenasky.
- Staff accounts are not enabled for application sign-in.

Planned but not implemented
---------------------------
- Production professor workflows for evaluating students.
- Production administrator workflows for managing course offerings and
  moderating reviews.
- Graphs and AI-generated evaluation summaries.

Database
--------
- db_backup_proj3.sql is a complete MySQL schema-and-data backup for a
  disposable local/test database. It drops and recreates the project tables;
  do not import it into a database containing data you need to keep.
- Existing databases based on the Project 3 schema need the one-time
  db_migrate_course_evaluations.sql migration. Back up the database first; the
  migration adds a course link to existing evaluations and allows new ones
  without a section. Do not import the disposable backup into the live database.
- The live database must have the professors table, student_evaluations.professor_id,
  and the supplied course catalog before applying the migration.
- db_connect.php defaults to the account-specific f26_nguyan06 database.
  Copy .htaccess.example to .htaccess on the server and replace the password
  placeholder there. Do not commit or share the completed .htaccess file.
  The password is deliberately not stored in the PHP source.
- Import db_backup_proj3.sql into the disposable f26_nguyan06 database using
  phpMyAdmin's Import tab. This backup drops and recreates the project tables.

Main landing page
-----------------
Current project directory:
https://cs.gettysburg.edu/~nguyan06/cs360/final-project/
index.php redirects the directory URL to dashboard.php?op=home. Back up the
database, run the migration once, and upload the updated application files
before testing the live site.

Local test accounts
-------------------
- Student: alex.chen@example.edu / ClassExp360!
- The database backup includes one demo course section; course evaluations
  use the course catalog and do not require enrollment records.
- The SQL backup does not enable professor or administrator sign-in.

Submission checklist
--------------------
- Include the PHP, CSS, image, and other application files in the submission
  archive.
- Export the database structure and required test data in MySQL SQL format.
- Each PHP, HTML, CSS, and JavaScript file should identify its authors in a
  comment at the top.
