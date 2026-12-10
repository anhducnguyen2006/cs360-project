ClassExp - CS360 Final Project (Project 3)

Team
----
- Anh Duc Nguyen
- Nhan X. Nguyen
- John Shenasky

Completely implemented functionality and contributors
------------------------------------------------------
- General account sign-up, sign-in/sign-out, course evaluations, and
  evaluation history, editing, and deletion - Anh Duc Nguyen.
- Landing page, course/professor search, and browse experience - Nhan
  X. Nguyen.
- Course/professor browse cards, rating summaries, and anonymous comments -
  Nhan X. Nguyen and John Shenasky.
- Database schema, course catalog, professor directory records, and seed
  data - John Shenasky.

New accounts use the database's student role internally. Enrollment is not
verified when submitting an evaluation. Professor-specific and administrator
workflows are not enabled.

Partial implementations
------------------------
- Professor dashboard: a placeholder only; no professor authentication or
  student-evaluation workflow. Owner: Nhan X. Nguyen.
- Administrator course/section management and review moderation: placeholders
  only; not connected to the database. Owner: John Shenasky.

Planned, not implemented
------------------------
- Professor accounts and workflows for evaluating students.
- Administrator authentication, course/section management, and moderation.
- Analytics charts and AI-generated evaluation summaries.

Database and installation
-------------------------
- The live site uses Anh Duc Nguyen's assigned member database
  (f26_nguyan06), not a shared group database. The MySQL server is
  cray.cs.gettysburg.edu.
- The database/ folder contains the current SQL schema and sample data for a
  fresh test install. The application does not run SQL files during normal use.
- Import database/fresh_install_schema_and_data.sql into an empty test
  database. It drops and recreates project tables; never import it into a
  database containing data to preserve.
- Configure database settings on the server using .htaccess.example as a
  template. Keep the completed .htaccess private; it contains the database
  password and must not be committed or included in the submission archive.
- Required application files: README.txt, index.php, dashboard.php, util.php,
  db_connect.php, style.css, both image files, .htaccess.example, and the
  SQL schema-and-data export in database/.

Testing
-------
- Current working test site:
  https://cs.gettysburg.edu/~nguyan06/cs360/final-project/
- index.php redirects to dashboard.php?op=home.
- General account: create one using Sign up. In the disposable SQL backup,
  alex.chen@example.edu / ClassExp360! is a sample account.
- Administrator: no administrator-specific functionality is implemented.
  The disposable backup includes avery.davis@example.edu /
  ClassExp360!, which opens the general account experience only.
- Professor: professor login is not implemented; directory records are not
  usable as sign-in accounts.

Submission notes
----------------
- Submit the application from one team member's cs360/proj3 directory, as
  required by the course. The current test site above is deployed in
  cs360/final-project; copy the finished project to proj3 before submission.
- Include all required application assets and the SQL schema/data export.
  Exclude .git, .DS_Store, and the private .htaccess from the archive.
- The PHP, HTML, CSS, and JavaScript source files identify the authors at the
  top of each file. JavaScript for the dialogs is inline in dashboard.php.
