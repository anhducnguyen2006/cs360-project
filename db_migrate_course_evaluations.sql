-- Back up the database before running this one-time migration.
-- Adds course-level evaluations while preserving existing section evaluations.

ALTER TABLE student_evaluations
    ADD COLUMN course_id INT UNSIGNED NULL AFTER student_id;

UPDATE student_evaluations e
JOIN sections s ON s.section_id=e.section_id
SET e.course_id=s.course_id
WHERE e.course_id IS NULL;

ALTER TABLE student_evaluations
    DROP FOREIGN KEY fk_student_evaluations_section;

ALTER TABLE student_evaluations
    MODIFY course_id INT UNSIGNED NOT NULL,
    MODIFY section_id INT UNSIGNED NULL,
    ADD INDEX idx_student_evaluations_course (course_id),
    ADD INDEX idx_student_evaluations_student_course (student_id, course_id),
    ADD CONSTRAINT fk_student_evaluations_course
        FOREIGN KEY (course_id) REFERENCES courses(course_id),
    ADD CONSTRAINT fk_student_evaluations_section
        FOREIGN KEY (section_id) REFERENCES sections(section_id);
