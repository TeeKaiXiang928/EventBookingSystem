CREATE DATABASE IF NOT EXISTS eventmanagementsystem_new
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eventmanagementsystem_new;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS STUDENT_SOFTSKILL;
DROP TABLE IF EXISTS PAYMENT;
DROP TABLE IF EXISTS BOOKING;
DROP TABLE IF EXISTS EVENT;
DROP TABLE IF EXISTS SOFTSKILL;
DROP TABLE IF EXISTS STUDENT;
DROP TABLE IF EXISTS ADMIN;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE STUDENT (
    StudentID VARCHAR(10) NOT NULL,
    StudentName VARCHAR(100) NOT NULL,
    Email VARCHAR(100) NOT NULL UNIQUE,
    ContactNumber VARCHAR(15) NULL,
    DateOfBirth DATE NULL,
    Password VARCHAR(255) NOT NULL,
    PRIMARY KEY (StudentID)
) ENGINE=InnoDB;

CREATE TABLE ADMIN (
    AdminID VARCHAR(10) NOT NULL,
    AdminName VARCHAR(100) NOT NULL,
    Email VARCHAR(100) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL,
    PRIMARY KEY (AdminID)
) ENGINE=InnoDB;

CREATE TABLE SOFTSKILL (
    SoftskillID VARCHAR(10) NOT NULL,
    SoftskillName VARCHAR(100) NOT NULL,
    SoftSkillPoint INT NOT NULL DEFAULT 0,
    Description VARCHAR(200) NULL,
    PRIMARY KEY (SoftskillID)
) ENGINE=InnoDB;

CREATE TABLE EVENT (
    EventID VARCHAR(10) NOT NULL,
    EventName VARCHAR(100) NOT NULL,
    StartDate DATE NOT NULL,
    EndDate DATE NOT NULL,
    StartTime TIME NOT NULL,
    EndTime TIME NOT NULL,
    Venue VARCHAR(100) NOT NULL,
    Description TEXT NULL,
    TotalSeats INT NOT NULL,
    AvailableSeats INT NOT NULL,
    RegFee DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    EventStatus VARCHAR(20) NOT NULL DEFAULT 'Upcoming',
    SoftskillID VARCHAR(10) NULL,
    PRIMARY KEY (EventID),
    CONSTRAINT fk_event_softskill FOREIGN KEY (SoftskillID)
        REFERENCES SOFTSKILL(SoftskillID)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_event_seats CHECK (TotalSeats >= 0 AND AvailableSeats >= 0 AND AvailableSeats <= TotalSeats),
    CONSTRAINT chk_event_fee CHECK (RegFee >= 0)
) ENGINE=InnoDB;

CREATE TABLE BOOKING (
    BookingID VARCHAR(10) NOT NULL,
    StudentID VARCHAR(10) NOT NULL,
    EventID VARCHAR(10) NOT NULL,
    BookingDate DATE NOT NULL,
    Status VARCHAR(10) NOT NULL DEFAULT 'Pending',
    PRIMARY KEY (BookingID),
    CONSTRAINT fk_booking_student FOREIGN KEY (StudentID)
        REFERENCES STUDENT(StudentID) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_booking_event FOREIGN KEY (EventID)
        REFERENCES EVENT(EventID) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT uq_student_event UNIQUE (StudentID, EventID)
) ENGINE=InnoDB;

CREATE TABLE PAYMENT (
    PaymentID VARCHAR(10) NOT NULL,
    BookingID VARCHAR(10) NOT NULL UNIQUE,
    Amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    PaymentDate DATE NOT NULL,
    PaymentStatus VARCHAR(20) NOT NULL DEFAULT 'Pending',
    PRIMARY KEY (PaymentID),
    CONSTRAINT fk_payment_booking FOREIGN KEY (BookingID)
        REFERENCES BOOKING(BookingID) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE STUDENT_SOFTSKILL (
    Student_SoftskillID VARCHAR(10) NOT NULL,
    BookingID VARCHAR(10) NOT NULL UNIQUE,
    AdminID VARCHAR(10) NULL,
    RequestDate DATE NOT NULL,
    ApproveStatus VARCHAR(20) NOT NULL DEFAULT 'Pending',
    ReviewDate DATE NULL,
    PRIMARY KEY (Student_SoftskillID),
    CONSTRAINT fk_ss_booking FOREIGN KEY (BookingID)
        REFERENCES BOOKING(BookingID) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_ss_admin FOREIGN KEY (AdminID)
        REFERENCES ADMIN(AdminID) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Admin and Student accounts are inserted by setup.php with valid password hashes.
INSERT INTO SOFTSKILL (SoftskillID, SoftskillName, SoftSkillPoint, Description) VALUES
('SS0001', 'Leadership', 2, 'Ability to lead and guide a team'),
('SS0002', 'Communication', 2, 'Ability to share ideas clearly and listen to others'),
('SS0003', 'Teamwork', 2, 'Ability to work effectively with other people');

INSERT INTO EVENT (EventID, EventName, StartDate, EndDate, StartTime, EndTime, Venue, Description, TotalSeats, AvailableSeats, RegFee, EventStatus, SoftskillID) VALUES
('E0001', 'TARCIAN RUN 2026', '2026-12-15', '2026-12-15', '08:00:00', '14:00:00', 'TAR UMT', 'Annual charity run for students.', 500, 500, 25.00, 'Upcoming', 'SS0003'),
('E0002', 'Leadership Workshop', '2026-12-05', '2026-12-05', '14:00:00', '18:00:00', 'TAR UMT', 'A workshop to develop leadership skills.', 60, 60, 10.00, 'Upcoming', 'SS0001'),
('E0003', 'Public Speaking Talk', '2026-12-06', '2026-12-06', '10:00:00', '12:00:00', 'TAR UMT', 'A talk on public speaking and communication.', 100, 100, 0.00, 'Upcoming', 'SS0002');

-- Do not add sample bookings/payments by default so seat counts begin consistently.
