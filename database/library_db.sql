-- Library Management System database
-- phpMyAdmin > Import > choose this file > Import. Safe on a new setup.
CREATE DATABASE IF NOT EXISTS library_db CHARACTER SET utf8mb4;
USE library_db;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(254) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','lib_director','librarian','member') NOT NULL DEFAULT 'member',
  status ENUM('active','blocked') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

CREATE TABLE books (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  author VARCHAR(150) NOT NULL,
  isbn CHAR(13) NOT NULL UNIQUE,
  category VARCHAR(100) NOT NULL,
  total_copies INT UNSIGNED NOT NULL,
  available_copies INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE loans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  book_id INT NOT NULL,
  user_id INT NOT NULL,
  loan_date DATE NOT NULL,
  due_date DATE NOT NULL,
  return_date DATE NULL,
  status ENUM('active','returned','overdue') NOT NULL DEFAULT 'active',
  FOREIGN KEY (book_id) REFERENCES books(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE fines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  loan_id INT NOT NULL UNIQUE,
  user_id INT NOT NULL,
  amount DECIMAL(8,2) NOT NULL,
  status ENUM('unpaid','paid','waived') NOT NULL DEFAULT 'unpaid',
  FOREIGN KEY (loan_id) REFERENCES loans(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  book_id INT NOT NULL,
  user_id INT NOT NULL,
  reserved_on DATE NOT NULL,
  status ENUM('waiting','ready','cancelled','fulfilled') NOT NULL DEFAULT 'waiting',
  FOREIGN KEY (book_id) REFERENCES books(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE interlibrary_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  partner_library VARCHAR(200) NOT NULL,
  requested_on DATE NOT NULL,
  status ENUM('pending','approved','received','rejected') NOT NULL DEFAULT 'pending',
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- Self-referencing: parent_id points to another row in this same table
CREATE TABLE menu_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parent_id INT NULL,
  role ENUM('admin','lib_director','librarian','member') NOT NULL,
  label VARCHAR(100) NOT NULL,
  url VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (parent_id) REFERENCES menu_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Sample data (password for all accounts: 1234)
INSERT INTO users (id,name,email,password_hash,role,status) VALUES
(1,'Sara Admin','admin@library.test','$2y$10$NK/iea2f2mrOKHrjxD6UReiZXT/kW8.mv4/dTHKmZMaJAyjcv92Hq','admin','active'),
(2,'Omar Librarian','librarian@library.test','$2y$10$NK/iea2f2mrOKHrjxD6UReiZXT/kW8.mv4/dTHKmZMaJAyjcv92Hq','librarian','active'),
(3,'Mona Member','member@library.test','$2y$10$NK/iea2f2mrOKHrjxD6UReiZXT/kW8.mv4/dTHKmZMaJAyjcv92Hq','member','active'),
(4,'Khaled Hassan','khaled@library.test','$2y$10$NK/iea2f2mrOKHrjxD6UReiZXT/kW8.mv4/dTHKmZMaJAyjcv92Hq','member','active'),
(5,'Laila Youssef','laila@library.test','$2y$10$NK/iea2f2mrOKHrjxD6UReiZXT/kW8.mv4/dTHKmZMaJAyjcv92Hq','member','blocked'),
(6,'Library Director','director@library.test','$2y$10$NK/iea2f2mrOKHrjxD6UReiZXT/kW8.mv4/dTHKmZMaJAyjcv92Hq','lib_director','active');

INSERT INTO books VALUES
(1,'Clean Code','Robert C. Martin','9780132350884','Programming',5,3),
(2,'Introduction to Algorithms','Thomas H. Cormen','9780262046305','Computer Science',4,0),
(3,'Software Engineering','Ian Sommerville','9780133943030','Software Engineering',6,4),
(4,'Database System Concepts','Abraham Silberschatz','9780078022159','Databases',3,1),
(5,'Learning PHP, MySQL & JavaScript','Robin Nixon','9781491978917','Web Development',4,2),
(6,'The Pragmatic Programmer','Andrew Hunt','9780135957059','Programming',2,0);

INSERT INTO loans VALUES
(1,1,3,'2026-10-01','2026-10-15',NULL,'overdue'),
(2,3,3,'2026-10-10','2026-10-24',NULL,'active'),
(3,4,4,'2026-10-05','2026-10-19',NULL,'active'),
(4,2,4,'2026-09-20','2026-10-04','2026-10-09','returned'),
(5,6,5,'2026-09-28','2026-10-12',NULL,'overdue');

INSERT INTO fines VALUES (1,1,3,6,'unpaid'),(2,4,4,5,'paid'),(3,5,5,15,'unpaid');

INSERT INTO reservations VALUES
(1,2,3,'2026-10-12','waiting'),(2,6,4,'2026-10-14','waiting'),(3,4,3,'2026-10-15','ready');

INSERT INTO interlibrary_requests VALUES
(1,3,'Compilers: Principles and Techniques','Cairo University Library','2026-10-08','pending'),
(2,4,'Operating System Concepts','AUC Library','2026-10-03','approved'),
(3,3,'Computer Networks','Ain Shams Library','2026-09-25','received');

INSERT INTO menu_items (id,parent_id,role,label,url,sort_order) VALUES
(1,NULL,'admin','Dashboard','dashboard.php',1),
(2,NULL,'admin','Management',NULL,2),
(3,2,'admin','Manage books','books.php',1),
(4,2,'admin','Manage users','manage_users.php',2),
(5,2,'admin','Manage fines','fines.php',3),
(6,NULL,'admin','Activity',NULL,3),
(7,6,'admin','Reports','reports.php',1),
(8,6,'admin','All loans','all_loans.php',2),
(9,NULL,'librarian','Dashboard','dashboard.php',1),
(10,NULL,'librarian','Circulation',NULL,2),
(11,10,'librarian','Checkout','checkout.php',1),
(12,10,'librarian','Return','return.php',2),
(13,10,'librarian','All loans','all_loans.php',3),
(14,NULL,'librarian','Services',NULL,3),
(15,14,'librarian','Reservations','reservations.php',1),
(16,14,'librarian','Search (assist)','search.php',2),
(17,14,'librarian','Inter-library loans','interlibrary.php',3),
(18,NULL,'member','Dashboard','dashboard.php',1),
(19,NULL,'member','Books',NULL,2),
(20,19,'member','Search catalog','search.php',1),
(21,19,'member','Reserve','reservations.php',2),
(22,NULL,'member','My library',NULL,3),
(23,22,'member','My loans','my_loans.php',1),
(24,22,'member','Renew','renew.php',2),
(25,22,'member','Pay fines','fines.php',3),
(26,22,'member','My account','my_account.php',4);
