-- Apply this once to an existing library_db database to add the Library Director demo role/account.
USE library_db;

ALTER TABLE users
  MODIFY role ENUM('admin','lib_director','librarian','member') NOT NULL DEFAULT 'member';

ALTER TABLE menu_items
  MODIFY role ENUM('admin','lib_director','librarian','member') NOT NULL;

ALTER TABLE reservations
  MODIFY status ENUM('waiting','ready','cancelled','fulfilled') NOT NULL DEFAULT 'waiting';

-- Demo password: 1234. Do not replace an account that already uses this email.
INSERT INTO users (name, email, password_hash, role, status)
SELECT 'Library Director', 'director@library.test',
       '$2y$10$NK/iea2f2mrOKHrjxD6UReiZXT/kW8.mv4/dTHKmZMaJAyjcv92Hq',
       'lib_director', 'active'
WHERE NOT EXISTS (
  SELECT 1 FROM users WHERE email = 'director@library.test'
);
