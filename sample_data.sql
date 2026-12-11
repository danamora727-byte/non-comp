-- Run once, after schema.sql. Sample data only: delete or replace it with real data later.
USE student_compliance;

INSERT INTO students (student_id, first_name, last_name, course, year_level, block, email) VALUES
  ('2023-00142', 'Angelica', 'Reyes',   'BSIT', 3, 1, 'angelica.reyes@goldenlink.ph'),
  ('2022-01877', 'Daniel',   'Cruz',    'BSBA', 4, 2, 'daniel.cruz@goldenlink.ph'),
  ('2024-00311', 'Bianca',   'Lim',     'BSEd', 2, 1, 'bianca.lim@goldenlink.ph'),
  ('2021-00958', 'Joshua',   'Garcia',  'BSIT', 4, 3, 'joshua.garcia@goldenlink.ph'),
  ('2023-00577', 'Katrina',  'Aquino',  'BSBA', 3, 2, 'katrina.aquino@goldenlink.ph'),
  ('2022-00690', 'Miguel',   'Torres',  'BSEd', 4, 1, 'miguel.torres@goldenlink.ph'),
  ('2024-00045', 'Sofia',    'Ramos',   'BSIT', 2, 2, 'sofia.ramos@goldenlink.ph'),
  ('2023-01203', 'Paolo',    'Navarro', 'BSBA', 3, 3, 'paolo.navarro@goldenlink.ph');

INSERT INTO records (student_id, type_id, incident_date, details, reported_by, status) VALUES
  ('2023-00142', (SELECT id FROM compliance_types WHERE name = 'Not Wearing ID'),       '2026-11-26', 'Entered the campus without an ID.', 'Rules Committee', 'Active'),
  ('2022-01877', (SELECT id FROM compliance_types WHERE name = 'Using Phone in Class'), '2026-11-26', 'Used a phone during a lecture after a warning.', 'SAO', 'Active'),
  ('2024-00311', (SELECT id FROM compliance_types WHERE name = 'Improper Uniform'),     '2026-11-25', 'Wore non-uniform pants.', 'Rules Committee', 'Active'),
  ('2021-00958', (SELECT id FROM compliance_types WHERE name = 'Cheating on an Exam'),  '2026-11-25', 'Caught copying answers during the midterm exam.', 'SAO', 'Active'),
  ('2023-00577', (SELECT id FROM compliance_types WHERE name = 'Tardiness'),            '2026-11-24', 'Arrived 20 minutes late.', 'Rules Committee', 'Active'),
  ('2022-00690', (SELECT id FROM compliance_types WHERE name = 'Cutting Classes'),      '2026-11-24', 'Absent from the afternoon class without an excuse.', 'SAO', 'Active'),
  ('2024-00045', (SELECT id FROM compliance_types WHERE name = 'Not Wearing ID'),       '2026-11-21', 'Did not bring an ID.', 'Rules Committee', 'Active'),
  ('2023-01203', (SELECT id FROM compliance_types WHERE name = 'Vandalism'),            '2026-11-21', 'Wrote on a classroom wall.', 'SAO', 'Active'),
  ('2023-00142', (SELECT id FROM compliance_types WHERE name = 'Tardiness'),            '2026-11-18', 'Late for the first class.', 'Rules Committee', 'Active'),
  ('2022-01877', (SELECT id FROM compliance_types WHERE name = 'Cutting Classes'),      '2026-11-12', 'Left campus during class hours.', 'SAO', 'Active'),
  ('2024-00311', (SELECT id FROM compliance_types WHERE name = 'Tardiness'),            '2026-11-10', 'Entered by mistake; voided.', 'Rules Committee', 'Voided');
