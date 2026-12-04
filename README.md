# Online Blood Donor Finder System

LifeDrop is a beginner-friendly PHP and MySQL college project for connecting people looking for blood with registered, willing donors in their community. Donors control their availability and must approve a contact request before their phone number or email is shown to the requester.

> **Medical notice:** This platform does not verify blood compatibility or medical eligibility. It is not a substitute for professional medical advice. Confirm compatibility, eligibility and treatment decisions with qualified healthcare professionals.

## Features

- Donor registration, sign-in, profile editing and availability controls.
- Search by blood group and city, with donor contact details kept private.
- Donor-approved contact requests and a blood request form.
- Advanced blood requests with patient age, purpose, hospital, priority, required date, contact and request tracking.
- Optional, consent-based donor medical details and secure private upload of donor clearance and patient supporting documents.
- Donor dashboard with request progress, medical/document status and contact-request notifications.
- Separate administrator login, first-run admin setup, donor management, request filters, document verification and audit history.
- Prepared SQL statements, password hashing, session ID regeneration, CSRF tokens, output escaping and server-side validation.
- Responsive interface, mobile navigation, password visibility toggle and deletion confirmations.

Medical information and uploaded documents are private. Medical information is optional and is available only to authorized administrators; it is not used to determine donor eligibility. Uploaded documents are limited to 5 MB, MIME-checked, stored outside the public web directory and accessed through authenticated authorization checks. This system does not verify blood compatibility or medical eligibility.

## Technologies

- HTML5, CSS3 and vanilla JavaScript
- PHP 8.0+ (PDO MySQL extension enabled)
- MySQL 5.7+ or MariaDB 10.4+
- XAMPP, phpMyAdmin and Visual Studio Code

Font Awesome icons and the optional web fonts are loaded from CDNs; the core application has no JavaScript framework dependencies.

## Installation with XAMPP

1. Install and start Apache and MySQL using the XAMPP Control Panel.
2. Copy the complete `blood_donor_finder` folder into XAMPP's `htdocs` directory. For example:
   `C:\xampp\htdocs\blood_donor_finder`
3. Open `http://localhost/phpmyadmin/`.
4. Choose **Import**, select `blood_donor_finder/database/blood_donor_db.sql`, and choose **Import**. The SQL creates and selects the `blood_donor_db` database and all required donor, request, contact, admin, medical-information, document and audit tables. Alternatively, open the SQL file in phpMyAdmin's SQL tab and run it.
5. If your local MySQL details differ from XAMPP defaults, configure the database environment variables before starting Apache:
   - `BDF_DB_HOST` (default `127.0.0.1`)
   - `BDF_DB_NAME` (default `blood_donor_db`)
   - `BDF_DB_USER` (default `root`)
   - `BDF_DB_PASS` (default blank)

   For a standard XAMPP setup (`root` with an empty password), no changes are needed. For credentials set as Windows environment variables, restart Apache after setting them. Do not use the empty-password XAMPP defaults on an internet-facing server.
6. Open the project at `http://localhost/blood_donor_finder/`.
7. Private uploads are stored by default in `blood_donor_private_storage` beside (not inside) the project folder. Ensure the account running Apache can create and write to this directory. To choose another private path, set `BDF_PRIVATE_STORAGE` to a directory outside Apache's document root and restart Apache. The application refuses to use a path inside the document root.

### Upgrading an existing installation

Back up the existing database first. In phpMyAdmin, select the existing `blood_donor_db` database, open its **Import** tab, select `database/migrate_advanced_requests_and_documents.sql`, and run it once. The migration adds the advanced request fields and private document/medical tables while retaining donor, request, contact-request and admin records. Do not run this one-time migration against a database that already has the added columns; a fresh installation should use `database/blood_donor_db.sql` instead.

## First administrator account

There is no bundled or public default admin password. After importing the database, open `http://localhost/blood_donor_finder/admin/setup.php` on your trusted local machine and create a username and unique password (at least 12 characters). The setup page is available only while the admin table is empty; it stops accepting setup after the first account is created. Then sign in at `http://localhost/blood_donor_finder/admin/login.php`.

Do not expose first-run setup to an untrusted network. For a deployed production instance, disable or remove `admin/setup.php` after establishing the initial administrator, configure HTTPS and use a least-privilege database account.

## Main URLs

- Homepage: `http://localhost/blood_donor_finder/`
- Donor registration: `http://localhost/blood_donor_finder/register.php`
- Donor login: `http://localhost/blood_donor_finder/login.php`
- Donor dashboard: `http://localhost/blood_donor_finder/donor_dashboard.php` (requires donor sign-in)
- Find donors: `http://localhost/blood_donor_finder/search.php`
- Submit a blood request: `http://localhost/blood_donor_finder/request.php` (requires donor sign-in)
- Admin setup (first account only): `http://localhost/blood_donor_finder/admin/setup.php`
- Admin login: `http://localhost/blood_donor_finder/admin/login.php`
- Admin dashboard: `http://localhost/blood_donor_finder/admin/dashboard.php` (requires admin sign-in)
- Blood request management: `http://localhost/blood_donor_finder/admin/requests.php` (requires admin sign-in)
- Patient/donor document review: `http://localhost/blood_donor_finder/admin/documents.php?type=patient` or `?type=donor` (requires admin sign-in)
- Donor medical information review: `http://localhost/blood_donor_finder/admin/medical.php` (requires admin sign-in)

## Feature test checklist

- [ ] Load the homepage and check the navigation, responsive layout and informational sections.
- [ ] Register a donor with valid details; verify that under-18 ages, mismatched passwords, malformed email/phone and duplicate email/phone are rejected.
- [ ] Sign out and sign in with the donor credentials; verify an incorrect password is rejected and private dashboard pages redirect when signed out.
- [ ] Edit the donor profile and toggle donor availability. Confirm unavailable donors disappear from the default search but appear when searching all donors.
- [ ] Create a second donor, then sign in as the first donor and search by blood group/city. Confirm donor phone and email are not shown on public search cards.
- [ ] Send a contact request. As the receiving donor, approve it and confirm contact information becomes visible only in the requesting donor's dashboard. Repeat with decline and confirm no contact details are revealed.
- [ ] Submit a blood request and confirm it appears in the submitting donor's dashboard.
- [ ] Submit requests with each purpose, an "Other" description and both priorities; verify invalid ages, unit counts, dates and contact numbers are rejected. Advance the request through statuses and confirm the donor timeline updates.
- [ ] Upload valid PDF/JPG/JPEG/PNG supporting documents under 5 MB. Verify oversized, invalid-MIME and executable files are rejected and uploads are not reachable through a direct public URL.
- [ ] As the request owner, download an uploaded document through its authenticated link; verify another donor cannot access it and an administrator can.
- [ ] Add optional medical details only after giving consent; verify medical information and clearance documents are absent from public donor search/profile views.
- [ ] Create the first admin through the setup URL. Confirm setup is no longer available once an admin exists and an incorrect admin password is rejected.
- [ ] Use admin pages to search donors, update availability, filter requests by blood group/purpose/city/priority, review emergency cases, and update request status.
- [ ] As an administrator, review patient and donor documents, set verification statuses, inspect audit history, and delete a test document. Confirm its private file is also removed.
- [ ] Request deletion of donor medical data from the profile; process it as an administrator and verify medical details and clearance files are removed.
- [ ] Check dashboard totals for donors, requests, requested units, pending/completed requests and verified/unverified documents. Delete test donor/request records and confirm related private files are removed.
- [ ] Check that form submissions without a valid CSRF token are rejected.

## Project structure

```text
blood_donor_finder/
├── index.php
├── register.php
├── login.php
├── logout.php
├── search.php
├── request.php
├── donor_dashboard.php
├── profile.php
├── availability.php
├── admin/
│   ├── setup.php
│   ├── login.php
│   ├── dashboard.php
│   ├── donors.php
│   ├── requests.php
│   ├── documents.php
│   ├── medical.php
│   ├── manage_donors.php
│   └── logout.php
├── config/db.php
├── includes/
│   ├── header.php
│   ├── footer.php
│   ├── navbar.php
│   ├── auth.php
│   ├── functions.php
│   ├── medical.php
│   └── documents.php
├── document.php
├── css/
│   ├── style.css
│   ├── dashboard.css
│   └── responsive.css
├── js/script.js
└── database/
    ├── blood_donor_db.sql
    └── migrate_advanced_requests_and_documents.sql
```
