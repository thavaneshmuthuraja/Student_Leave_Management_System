# 📋 Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

---

## [Unreleased]

### Added
- `.gitignore` — prevents credentials, vendor files, and user uploads from being committed
- `config.example.php` — safe credential template for new contributors
- `LICENSE` — MIT License
- `CONTRIBUTING.md` — contributor setup guide
- `SECURITY.md` — security vulnerability reporting policy
- `CHANGELOG.md` — this file
- `assets/` directory structure (`css/`, `js/`, `images/`) for organized static files
- `archive/excel-import-dev/` — preserved historical development sandbox files
- `docs/samples/import_template.xlsx` — clean Excel import template
- `.gitkeep` files in all `uploads/` subdirectories to preserve folder structure

### Changed
- `add.php` — updated vendor autoload path from `vendor1/` to `vendor/`; removed debug status badge
- Reorganized `css/`, `js/`, `images/` into unified `assets/` directory

### Removed
- `vendor1/` — duplicate Composer vendor folder (use `vendor/` via `composer install`)
- `composer1.json`, `composer1.lock` — redundant, superseded by `composer.json`
- `diagnose.php` — debug diagnostic tool (security risk in public repository)
- `test_conversion/` — temporary debug artifact folder
- `excel-import/` development sandbox — moved to `archive/`
- `excel-import/CLEANED_STUDENTS.xlsx`, `excel-import/HACKATHON.xlsx` — PII data removed from repo
- All files in `uploads/` untracked from Git (user documents are runtime data, not source code)

---

## [1.0.0] — Initial Release

### Added
- Student leave application system (General, Pre-OD, Post-OD leave types)
- Role-based access: Student, Teacher, Admin/HOD
- Google OAuth sign-in integration
- Email OTP verification via PHPMailer (forgot password flow)
- Automated email notifications on leave status change
- PDF leave letter generation (mPDF / TCPDF)
- Real-time chat between students and teachers (Pusher)
- Excel bulk import for students and teachers (PhpSpreadsheet)
- Event/OD proof upload and QR-code claim verification
- Leave cancellation and full history tracking
- Attendance tracking view
- Advisor/HOD assignment and reassignment tools
