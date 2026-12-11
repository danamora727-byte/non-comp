CREATE DATABASE student_compliance;
USE student_compliance;

CREATE TABLE students (
  student_id VARCHAR(20) PRIMARY KEY,
  first_name VARCHAR(50) NOT NULL,
  middle_name VARCHAR(50) NOT NULL DEFAULT '',
  last_name VARCHAR(50) NOT NULL,
  course VARCHAR(50) NOT NULL,
  year_level TINYINT NOT NULL,
  block TINYINT NOT NULL,
  email VARCHAR(100) NOT NULL
);

CREATE TABLE compliance_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  classification ENUM('Minor', 'Intermediate', 'Major') NOT NULL
);

CREATE TABLE records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR(20) NOT NULL,
  type_id INT NOT NULL,
  incident_date DATE NOT NULL,
  details TEXT,
  reported_by VARCHAR(50) NOT NULL,
  status ENUM('Active', 'Voided') NOT NULL DEFAULT 'Active',
  FOREIGN KEY (student_id) REFERENCES students(student_id),
  FOREIGN KEY (type_id) REFERENCES compliance_types(id)
);

-- Compliance types and their classification.
INSERT INTO compliance_types (name, classification) VALUES
  ('Not Wearing ID', 'Minor'),
  ('Improper Uniform', 'Minor'),
  ('Tardiness', 'Minor'),
  ('Using Phone in Class', 'Intermediate'),
  ('Cutting Classes', 'Intermediate'),
  ('Cheating on an Exam', 'Major'),
  ('Vandalism', 'Major');
