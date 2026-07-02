CREATE DATABASE IF NOT EXISTS `hirebridge` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `hirebridge`;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(191) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'company', 'admin') NOT NULL,
  `status` ENUM('active', 'inactive', 'pending') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `students`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNIQUE NOT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `resume_path` VARCHAR(255) DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `skills` TEXT DEFAULT NULL, -- Comma-separated list of skills
  `education` VARCHAR(255) DEFAULT NULL,
  `experience` TEXT DEFAULT NULL,
  `graduation_year` INT DEFAULT NULL,
  `profile_picture` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_students_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `companies`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `companies` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNIQUE NOT NULL,
  `company_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `website` VARCHAR(255) DEFAULT NULL,
  `industry` VARCHAR(100) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `location` VARCHAR(150) DEFAULT NULL,
  `logo_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_companies_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `jobs`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `requirements` TEXT DEFAULT NULL,
  `type` ENUM('Full-time', 'Part-time', 'Internship', 'Contract') NOT NULL,
  `location` VARCHAR(150) NOT NULL,
  `salary` VARCHAR(100) DEFAULT NULL,
  `experience_level` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('active', 'filled', 'expired') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_jobs_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `applications`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `applications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `job_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `resume_path` VARCHAR(255) NOT NULL, -- Path to resume snapshot at application time
  `status` ENUM('applied', 'shortlisted', 'rejected', 'scheduled', 'selected') DEFAULT 'applied',
  `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_apply` (`job_id`, `student_id`),
  CONSTRAINT `fk_applications_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_applications_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `interviews`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `interviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `application_id` INT NOT NULL,
  `interview_date` DATETIME NOT NULL,
  `interview_type` ENUM('online', 'offline') NOT NULL,
  `location_link` VARCHAR(255) NOT NULL, -- Physical address or Zoom/Meet URL
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_interviews_application` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `notifications`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- --------------------------------------------------------
-- Seed Mock Data
-- Passwords for seed users are 'password123' (hashed using password_hash with DEFAULT)
-- Hash: $2y$10$U52EwUq0.dI5bU9hL9tC6.eC3V1WnJkO33l5oG7Nn.3xN9pZg4Wl2
-- --------------------------------------------------------

-- Seed Admins
INSERT INTO `users` (`id`, `email`, `password`, `role`, `status`) VALUES
(1, 'admin@hirebridge.com', '$2y$10$U52EwUq0.dI5bU9hL9tC6.eC3V1WnJkO33l5oG7Nn.3xN9pZg4Wl2', 'admin', 'active');

-- Seed Companies (Note: User IDs 2, 3)
INSERT INTO `users` (`id`, `email`, `password`, `role`, `status`) VALUES
(2, 'careers@techcorp.com', '$2y$10$U52EwUq0.dI5bU9hL9tC6.eC3V1WnJkO33l5oG7Nn.3xN9pZg4Wl2', 'company', 'active'),
(3, 'hr@innovatesoft.com', '$2y$10$U52EwUq0.dI5bU9hL9tC6.eC3V1WnJkO33l5oG7Nn.3xN9pZg4Wl2', 'company', 'active'),
(4, 'recruit@globalfinance.com', '$2y$10$U52EwUq0.dI5bU9hL9tC6.eC3V1WnJkO33l5oG7Nn.3xN9pZg4Wl2', 'company', 'active');

INSERT INTO `companies` (`id`, `user_id`, `company_name`, `phone`, `website`, `industry`, `description`, `location`, `status`) VALUES
(1, 2, 'TechCorp Solutions', '+1234567890', 'https://techcorp.com', 'Information Technology', 'Leading global provider of cloud enterprise software services.', 'San Francisco, CA', 'approved'),
(2, 3, 'InnovateSoft', '+1987654321', 'https://innovatesoft.co', 'Software Engineering', 'Building state of the art artificial intelligence products for logistics.', 'Boston, MA', 'approved'),
(3, 4, 'Global Finance Group', '+1122334455', 'https://globalfinance.corp', 'Financial Services', 'Fintech solutions and assets management company.', 'New York, NY', 'pending');

-- Seed Students (Note: User IDs 5, 6, 7)
INSERT INTO `users` (`id`, `email`, `password`, `role`, `status`) VALUES
(5, 'john.doe@university.edu', '$2y$10$U52EwUq0.dI5bU9hL9tC6.eC3V1WnJkO33l5oG7Nn.3xN9pZg4Wl2', 'student', 'active'),
(6, 'jane.smith@university.edu', '$2y$10$U52EwUq0.dI5bU9hL9tC6.eC3V1WnJkO33l5oG7Nn.3xN9pZg4Wl2', 'student', 'active'),
(7, 'alex.jones@university.edu', '$2y$10$U52EwUq0.dI5bU9hL9tC6.eC3V1WnJkO33l5oG7Nn.3xN9pZg4Wl2', 'student', 'active');

INSERT INTO `students` (`id`, `user_id`, `first_name`, `last_name`, `phone`, `resume_path`, `bio`, `skills`, `education`, `experience`, `graduation_year`) VALUES
(1, 5, 'John', 'Doe', '555-0199', 'uploads/resumes/john_doe_resume.pdf', 'Passionate computer science senior with experience in PHP, Javascript, and Python.', 'PHP, JavaScript, SQL, jQuery, HTML5, CSS3', 'B.S. in Computer Science, University of Technology', 'Software Developer Intern at CodeLabs (3 months)', 2026),
(2, 6, 'Jane', 'Smith', '555-0211', NULL, 'Enthusiastic web designer and frontend developer specializing in responsive styles.', 'HTML5, CSS3, Tailwind CSS, Bootstrap, Figma, UI/UX', 'B.S. in Information Systems, State College', 'Frontend Intern at DesignHub (6 months)', 2026),
(3, 7, 'Alex', 'Jones', '555-0322', NULL, 'Detail-oriented systems analyst looking to pivot into fullstack engineering.', 'Java, SQL, Git, Linux, MySQL', 'B.S. in Software Engineering, Apex University', 'Technical Support Analyst (Part-time)', 2025);

-- Seed Jobs
INSERT INTO `jobs` (`id`, `company_id`, `title`, `description`, `requirements`, `type`, `location`, `salary`, `experience_level`, `status`) VALUES
(1, 1, 'Junior PHP Developer', 'We are looking for a Junior PHP Developer to join our growing engineering team. You will assist in writing clean code, building database queries, and integrating frontend components.', '1. Basic knowledge of Core PHP & MySQL\n2. HTML/CSS/JavaScript experience\n3. Familiarity with Git version control', 'Full-time', 'San Francisco, CA', '$75,000 - $90,000', 'Entry Level (0-2 years)', 'active'),
(2, 1, 'Software Engineering Intern', 'Join our engineering team for a 6-month internship program. You will participate in daily standups, write code under senior guidance, and deploy features to staging.', '1. Currently pursuing a B.S. in Computer Science or related field\n2. Knowledge of at least one programming language (PHP, JS, Python, Java)\n3. Strong problem-solving skills', 'Internship', 'Remote', '$30 - $40 / hour', 'Internship', 'active'),
(3, 2, 'Frontend Developer (Tailwind & React)', 'InnovateSoft is hiring a frontend developer who loves styling and beautiful responsive design. You will work on the core dashboard products and marketing landing pages.', '1. Strong expertise in HTML5, CSS3, and Tailwind CSS\n2. JavaScript and jQuery/React expertise\n3. High attention to detail for mobile layouts', 'Full-time', 'Boston, MA', '$95,000 - $110,000', 'Associate (1-3 years)', 'active');

-- Seed Applications
INSERT INTO `applications` (`id`, `job_id`, `student_id`, `resume_path`, `status`) VALUES
(1, 1, 1, 'uploads/resumes/john_doe_resume.pdf', 'applied'),
(2, 2, 1, 'uploads/resumes/john_doe_resume.pdf', 'shortlisted');

-- Seed Notifications
INSERT INTO `notifications` (`user_id`, `message`, `is_read`) VALUES
(5, 'Your application to "Software Engineering Intern" at TechCorp Solutions has been shortlisted!', 0),
(2, 'New application received for Junior PHP Developer from John Doe.', 0);
