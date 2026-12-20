# non-comp

Student Compliance System (PHP + MySQL).

## Upgrading an existing database

1. Back up your database.
2. In phpMyAdmin, open the `student_compliance` database > SQL tab and run `migration_v2.sql`
   (safe to run more than once).
3. Copy the project files over your existing ones. Keep your `uploads/` folder and logo image.

New installs can import `student_compliance.sql` instead, which already includes the changes.

## What's new in this version

- Dashboard: records per course, records per month (last 6 months) and students with repeat offenses
  (`REPEAT_THRESHOLD` in `db.php` sets how many active records count as a repeat).
- Compliance Types page: add, edit, archive/restore and delete offense types.
- Resolved records can carry a resolution note and be reopened from History.
- Students can be removed from the Students list; removed students appear in History and can be restored.
