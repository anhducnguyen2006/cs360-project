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
- Course cards with expandable ratings and recent anonymous comments - Nhan
  X. Nguyen and John Shenasky.
- Professor directory cards with expandable ratings and recent anonymous
  comments - Nhan X. Nguyen and John Shenasky.
- General account sign-up/sign-in and ratings for completed sections - Anh
  Duc Nguyen.
- Evaluation history, editing, and deletion, scoped to the signed-in account
  - Anh Duc Nguyen.
- Database schema and supplied course/professor directory records - John
  Shenasky.

Ratings and public comments come only from submitted evaluations. New accounts
are stored with the database's student role for now; professor-specific
accounts and workflows remain future work. Users choose a completed course
section and the professor they had. Enrollment is not verified in this MVP.
When a section has a recorded instructor, the server checks that selection
against it.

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
- Its completed CS 111 section and enrollment are local test fixtures, not a
  claim about a real class offering or professor assignment.
- To test the live site, export and back up the shared database first, then
  apply an appropriate schema/data update so it includes the professors table,
  student_evaluations.professor_id, the supplied course catalog, and real
  section records. Do not replace real enrollment data with the
  local test fixture.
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
index.php redirects the directory URL to dashboard.php?op=home. Upload the
updated project files, create the server-side .htaccess from the example, and
import the SQL backup before testing the live application.

Local test accounts
-------------------
- Student: alex.chen@example.edu / ClassExp360!
- The student account has one completed demo enrollment to exercise posting.
- The SQL backup does not enable professor or administrator sign-in.

Submission checklist
--------------------
- Include the PHP, CSS, image, and other application files in the submission
  archive.
- Export the database structure and required test data in MySQL SQL format.
- Each PHP, HTML, CSS, and JavaScript file should identify its authors in a
  comment at the top.
