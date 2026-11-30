# Student Consultation Booking System (STIWK2014)

A web-based Student Consultation Booking System built with **PHP**, **MySQL**, and **Apache** implementing all 19 Use Cases (`UC-01` to `UC-19`) and compulsory code modifications (`D3` & `D4`).

## Setup Instructions (Apache / XAMPP / Laragon)
1. Extract the `consultation-system` folder into your Apache web root (`C:\xampp\htdocs\` or `www/`).
2. Start **Apache** and **MySQL** in your control panel.
3. Open `http://localhost/phpmyadmin` and import `database.sql`.
4. Open `http://localhost/consultation-system/` in your browser.

## Demo Accounts (Default Password: `password`)
| Role | Email | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin@uum.edu.my` | `password` |
| **Lecturer** | `ahmad@uum.edu.my` | `password` |
| **Lecturer** | `siti@uum.edu.my` | `password` |
| **Student** | `ali@student.uum.edu.my` | `password` |
| **Student** | `aina@student.uum.edu.my` | `password` |

## Use Case Implementation Matrix (`UC-01` to `UC-19`)
| Use Case ID | Use Case Name | Actor(s) | Implemented File(s) |
| :--- | :--- | :--- | :--- |
| **UC-01** | Log in | Student, Lecturer, Admin | `index.php`, `config/auth.php` |
| **UC-02** | Log out | Student, Lecturer, Admin | `logout.php`, `includes/navbar.php` |
| **UC-03** | View available slots | Student | `student_dashboard.php` |
| **UC-04** | Search / filter slots (`<<extend>>` UC-03) | Student | `student_dashboard.php` |
| **UC-05** | Request consultation | Student | `student_dashboard.php` |
| **UC-06** | Prevent double-booking (`<<include>>` UC-05) | Student (System) | `student_dashboard.php` (`FOR UPDATE` transaction lock) |
| **UC-07** | View my consultations | Student | `student_dashboard.php` |
| **UC-08** | Cancel consultation | Student | `student_dashboard.php` |
| **UC-09** | Create slot | Lecturer | `lecturer_dashboard.php` |
| **UC-10** | Edit / delete slot | Lecturer | `lecturer_dashboard.php`, `edit_slot.php` |
| **UC-11** | View requests | Lecturer | `lecturer_dashboard.php` |
| **UC-12** | Update status (`Pending -> Approved -> Completed`) | Lecturer | `lecturer_dashboard.php` |
| **UC-13** | Reject request (`<<extend>>` UC-12) | Lecturer | `lecturer_dashboard.php` |
| **UC-14** | Consultation type info (`Face-to-Face` / `Online`) | Lecturer | `lecturer_dashboard.php`, `edit_slot.php` |
| **UC-15** | Create user account | Administrator | `admin_dashboard.php` |
| **UC-16** | View / edit account | Administrator | `admin_dashboard.php`, `edit_user.php` |
| **UC-17** | Deactivate / reactivate | Administrator | `admin_dashboard.php`, `config/auth.php` |
| **UC-18** | Receive notifications | Student, Lecturer | `includes/notifications.php`, `student_dashboard.php`, `lecturer_dashboard.php` |
| **UC-19** | View dashboard | Lecturer (plus Student & Admin) | `lecturer_dashboard.php`, `student_dashboard.php`, `admin_dashboard.php` |
