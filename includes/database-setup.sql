-- Nepal Tourism Management System Database Schema

CREATE DATABASE IF NOT EXISTS nepal_tourism_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE nepal_tourism_db;

-- Admin Table
CREATE TABLE IF NOT EXISTS admin (
  UserName varchar(100) NOT NULL,
  Password varchar(100) NOT NULL,
  PRIMARY KEY (UserName)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Users Table
CREATE TABLE IF NOT EXISTS tblusers (
  id int(11) NOT NULL AUTO_INCREMENT,
  FullName varchar(120) NOT NULL,
  EmailId varchar(100) NOT NULL UNIQUE,
  MobileNumber varchar(15) NOT NULL,
  Password varchar(100) NOT NULL,
  Address varchar(255),
  RegDate timestamp DEFAULT CURRENT_TIMESTAMP,
  UpdationDate timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tour Packages Table
CREATE TABLE IF NOT EXISTS tbltourpackages (
  PackageId int(11) NOT NULL AUTO_INCREMENT,
  PackageName varchar(200) NOT NULL,
  PackageType varchar(100) NOT NULL,
  PackageLocation varchar(150) NOT NULL,
  PackagePrice decimal(10,2) NOT NULL,
  DurationDays int(11) unsigned NOT NULL DEFAULT 1,
  MaxPeople int(11) unsigned NOT NULL DEFAULT 20,
  PackageFetures varchar(300),
  PackageDetails longtext,
  PackageImage varchar(255),
  VideoUrl varchar(255) DEFAULT NULL,
  Creationdate timestamp DEFAULT CURRENT_TIMESTAMP,
  UpdationDate timestamp NULL DEFAULT NULL,
  PRIMARY KEY (PackageId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Booking Table
CREATE TABLE IF NOT EXISTS tblbooking (
  BookingId int(11) NOT NULL AUTO_INCREMENT,
  PackageId int(11) NOT NULL,
  UserEmail varchar(100) NOT NULL,
  FromDate varchar(50) NOT NULL,
  ToDate varchar(50) NOT NULL,
  TotalPeople int(11) unsigned NOT NULL DEFAULT 1,
  Comment varchar(300),
  RegDate timestamp DEFAULT CURRENT_TIMESTAMP,
  status int(11) DEFAULT 0,
  CancelledBy varchar(50),
  UpdationDate timestamp NULL DEFAULT NULL,
  Mode varchar(50) DEFAULT 'Online',
  PaymentStatus varchar(20) NOT NULL DEFAULT 'unpaid',
  RefundStatus varchar(20) NOT NULL DEFAULT 'none',
  RefundReason varchar(255) DEFAULT NULL,
  amts decimal(10,2) DEFAULT 0,
  PRIMARY KEY (BookingId),
  INDEX idx_booking_package (PackageId),
  CONSTRAINT fk_booking_package
    FOREIGN KEY (PackageId)
    REFERENCES tbltourpackages(PackageId)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Enquiries Table
CREATE TABLE IF NOT EXISTS tblenquiry (
  id int(11) NOT NULL AUTO_INCREMENT,
  FullName varchar(120) NOT NULL,
  EmailId varchar(100) NOT NULL,
  MobileNumber varchar(15) NOT NULL,
  Subject varchar(200) NOT NULL,
  Description longtext,
  PostingDate timestamp DEFAULT CURRENT_TIMESTAMP,
  Status int(11) DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Issues/Tickets Table
CREATE TABLE IF NOT EXISTS tblissues (
  id int(11) NOT NULL AUTO_INCREMENT,
  UserEmail varchar(100) NOT NULL,
  Issue varchar(200) NOT NULL,
  Description longtext,
  PostingDate timestamp DEFAULT CURRENT_TIMESTAMP,
  AdminRemark longtext,
  AdminremarkDate timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  INDEX idx_issue_user (UserEmail),
  CONSTRAINT fk_issues_user
    FOREIGN KEY (UserEmail)
    REFERENCES tblusers(EmailId)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pages Table
CREATE TABLE IF NOT EXISTS tblpages (
  id int(11) NOT NULL AUTO_INCREMENT,
  type varchar(50) NOT NULL,
  detail longtext,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pages_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Wishlist Table
CREATE TABLE IF NOT EXISTS tblwishlist (
  id int(11) NOT NULL AUTO_INCREMENT,
  UserEmail varchar(100) NOT NULL,
  PackageId int(11) NOT NULL,
  CreatedAt timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wishlist_user_package (UserEmail, PackageId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Reviews Table
CREATE TABLE IF NOT EXISTS tblreviews (
  id int(11) NOT NULL AUTO_INCREMENT,
  PackageId int(11) NOT NULL,
  UserEmail varchar(100) NOT NULL,
  Rating tinyint(3) unsigned NOT NULL,
  ReviewText text,
  CreatedAt timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_review_user_package (UserEmail, PackageId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Blog Table
CREATE TABLE IF NOT EXISTS tblblog (
  id int(11) NOT NULL AUTO_INCREMENT,
  Title varchar(180) NOT NULL,
  Slug varchar(180) NOT NULL,
  Excerpt text,
  Content longtext,
  CoverImage varchar(255) DEFAULT NULL,
  Status tinyint(3) unsigned NOT NULL DEFAULT 1,
  CreatedAt timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_blog_slug (Slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin (idempotent)
INSERT IGNORE INTO admin (UserName, Password)
VALUES ('admin', MD5('admin123'));

-- Default pages (idempotent)
INSERT INTO tblpages (type, detail) VALUES
('terms', 'Terms and Conditions for Nepal Tourism'),
('privacy', 'Privacy Policy for protecting user data'),
('aboutus', 'Learn about our Nepal Tourism Management System'),
('contact', 'Contact us for more information')
ON DUPLICATE KEY UPDATE detail = VALUES(detail);

-- Default travel guide posts
INSERT IGNORE INTO tblblog (Title, Slug, Excerpt, Content, CoverImage, Status) VALUES
('Ultimate Everest Base Camp Preparation Guide', 'everest-base-camp-preparation-guide', 'Training tips, altitude planning, and packing essentials before your EBC trek.', 'Prepare for Everest Base Camp with gradual fitness training, proper acclimatization, and a reliable layered clothing plan. Start endurance work 8-12 weeks before travel and include day hikes with elevation gain.', NULL, 1),
('Top 7 Adventure Activities in Nepal', 'top-7-adventure-activities-nepal', 'From trekking to paragliding, discover adrenaline-filled activities in Nepal.', 'Nepal offers world-class trekking, white-water rafting, paragliding in Pokhara, jungle safaris, mountain biking, zip-lining, and bungee jumping. Choose activities by season and your experience level.', NULL, 1),
('Best Time to Visit Nepal by Region', 'best-time-to-visit-nepal-by-region', 'A seasonal breakdown for Himalayas, valleys, and jungle routes.', 'Autumn (Sep-Nov) is excellent for clear mountain views. Spring (Mar-May) is ideal for rhododendron blooms and moderate weather. Winter suits lower-altitude cultural tours, while monsoon is best for lush landscapes in rain-shadow regions.', NULL, 1);

-- Tour packages are intentionally not seeded.
-- Admin should create packages from the admin panel.
