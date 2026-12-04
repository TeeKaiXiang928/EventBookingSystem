# Event Booking Management System (PHP + MySQL / XAMPP)

This is a new standalone project based on the supplied Data Dictionary. It uses a separate database named `eventmanagementsystem_new` so it will not overwrite the existing `eventmanagementsystem` database.

## Requirements
- XAMPP with Apache and MySQL
- PHP with PDO MySQL enabled
- Browser

## Install
1. Extract the `EventBookingSystem_New` folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Choose **Import**, select `database.sql`, and run it. It creates `eventmanagementsystem_new`.
5. Open `http://localhost/EventBookingSystem_New/setup.php` once to create valid demo account password hashes.
6. Log in using one of these demo accounts:
   - Admin: `admin@example.com` / `Password123!`
   - Student: `james12@gmail.com` / `Password123!`
7. Delete `setup.php` after setup is complete.

If your MySQL root account has a password, update `DB_PASS` in `config.php`.

## Included features
- Student registration and login
- Admin login
- Event create, view, edit, delete and search
- Event booking and seat availability handling
- Admin approval / rejection of pending bookings
- Payment status and demo payment recording
- Printable payment receipt
- Soft skill management
- Student soft skill requests and admin review
- Dashboard summary
- CSRF tokens, prepared statements, password hashing and role checks

## Important design decisions based on the Data Dictionary
- `BOOKING.Status` is used as `Pending`, `Approved`, or `Rejected`. The supplied example `Yes` is ambiguous for an approval workflow; this implementation uses clear booking workflow statuses within `VARCHAR(10)`.
- `PAYMENT.BookingID` is unique, so each booking can have at most one payment record.
- `STUDENT_SOFTSKILL.BookingID` is unique, so each booking can have at most one soft skill request.
- `SOFTSKILL.SoftSkillPoint` is kept in the SOFTSKILL table as listed in the Data Dictionary.
- `EVENT.AvailableSeats` is decreased when a booking is created, restored when a pending booking is cancelled or rejected, and recalculated when an event is edited.
- Payment is a demonstration only. It does not process real bank/card transactions.
- The SQL file drops/recreates tables inside the new database. Do not import it into your existing database if you want to preserve existing data.

## Table list
`STUDENT`, `ADMIN`, `SOFTSKILL`, `EVENT`, `BOOKING`, `PAYMENT`, `STUDENT_SOFTSKILL`.
