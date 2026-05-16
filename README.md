# Secure Online Voting System

A professional, secure, and fully-featured digital voting application built with PHP, MySQL, and JavaScript. This project strictly implements the architectural designs, functional requirements, and task matrices outlined in the `.kiro/specs/` directory to deliver a production-ready election platform.

---

## 🚀 Key Features

* **Structural Anonymity:** Uses a "Fail-Closed" architectural split. The system records *that* a voter voted to prevent double-voting, but completely separates the ballot data. There is zero cryptographic or relational link between a voter's identity and the candidate they selected.
* **Administrator Portal:** A completely isolated dashboard for election officials to manage the lifecycle of elections, add candidates (with symbol images), and approve or reject voter registrations.
* **Real-time Live Polling:** The administrator dashboard and public results pages utilize AJAX and Chart.js to continuously poll the MySQL database and visualize election turnouts and vote distributions in real-time.
* **Cryptographic Security:** Features rigorous security paradigms including Bcrypt password hashing (Cost 10), PDO Prepared Statements (SQLi prevention), HTML Entity Encoding (XSS prevention), strict session management, and HTTP Security Headers.
* **Immutable Audit Logging:** Every critical action (logins, vote casts, election status changes, user approvals) is permanently recorded in the `audit_logs` table for administrative review.
* **Modern Interface:** A clean, spacious, and responsive UI system leveraging CSS Grid/Flexbox and standardized design tokens for an intuitive user experience.

---

## 🏗️ Project Architecture & Tech Stack

The application relies on a lightweight, dependency-free vanilla stack to ensure maximum security auditing and performance.

* **Backend Environment:** PHP 8.1+
* **Database Management:** MySQL 8.0+ (utilizing strictly Typed PDO)
* **Frontend Logic:** Vanilla JavaScript (ES6+), HTML5 Semantic markup
* **Styling:** Custom Vanilla CSS Design System (Tailwind/Bootstrap inspired)
* **Data Visualization:** Chart.js integration for real-time polling charts.

### The "Fail-Closed" Security Model
The entire backend uses a "Fail-Closed" exception model. Specifically, the `AuditModule` sits at the top of the execution chain. If an event fails to log to the `audit_logs` database due to a disconnect, the parent transaction (such as a login or a vote cast) will immediately throw a `RuntimeException` and abort the process. **Data integrity is prioritized over uptime.**

---

## 📂 Directory Structure

The project directory is architected into specific domains to prevent public traversal of sensitive logic:

```text
/
├── cron/               # Automated background scripts (Backups, Status updates)
├── database/           # Core MySQL schema definitions
├── logs/               # Local server error logs
├── public/             # THE ONLY PUBLICLY ACCESSIBLE ROOT
│   ├── admin/          # Isolated administrator views and AJAX endpoints
│   ├── assets/         # CSS styles and JavaScript polling logic
│   ├── .htaccess       # Security routing (forces HTTPS, denies directory viewing)
│   └── *.php           # Public-facing views (login, register, ballot)
├── src/                # Core Application Logic (Protected from Web)
│   ├── config/         # System constants, Database connections
│   ├── helpers/        # Validation, Mailing, Image Processing utilities
│   ├── middleware/     # Authentication & CSRF/Captcha checks
│   └── modules/        # Primary Business Logic (Voting, Admin, Audits)
└── uploads/            # Secure storage for candidate symbols
```

---

## 🗄️ Database Schema Design
The project utilizes 9 normalized tables. The defining feature of the schema is the **Voting Transaction Split**:

1. **`vote_records` Table:** Tracks `voter_id` and `election_id`. Proves the voter participated.
2. **`votes` Table:** Tracks `election_id` and `candidate_id`. Proves a candidate received a vote.
*(There is intentionally no relationship linking these two tables, ensuring cryptographically permanent anonymity).*

Other tables include: `voters`, `admins`, `elections`, `candidates`, `password_resets`, `sessions`, and `audit_logs`.

---

## 🔄 System Workflow

```mermaid
sequenceDiagram
    actor Voter
    actor Administrator
    participant System as Voting Platform
    participant DB as MySQL Database
    
    %% Setup Phase
    Administrator->>System: Logs into Admin Dashboard
    Administrator->>System: Creates Election & Adds Candidates
    System->>DB: Stores Election (Scheduled)
    
    %% Registration Phase
    Voter->>System: Submits Registration (Name, ID, Email)
    System->>DB: Stores Voter (Pending)
    Administrator->>System: Reviews & Approves Voter
    System->>DB: Updates Voter Status to Approved
    
    %% Voting Phase
    Administrator->>System: Activates Election
    System->>DB: Updates Election to Active
    Voter->>System: Logs into Voter Portal
    System->>Voter: Renders Ballot
    Voter->>System: Selects Candidate & Casts Vote
    
    %% Anonymity Split
    rect rgb(240, 248, 255)
    Note over System, DB: Transactional Anonymity Split
    System->>DB: Record 1: Marks Voter as "Voted" (vote_records)
    System->>DB: Record 2: Adds +1 to Candidate (votes)
    end
    
    %% Results Phase
    System->>Voter: Redirects to Confirmation
    Administrator->>System: Closes Election
    System->>DB: Updates Election to Closed
    Voter->>System: Views Live Results Page
    System-->>Voter: Renders Chart.js Tally
```

---

## 🛠️ How to Run the Project

1. **Start your MySQL Server**
   Ensure your local MySQL service (e.g., via XAMPP, WAMP, or standalone) is running.

2. **Configure Database Credentials**
   If your MySQL `root` user requires a password, open `src/config/database.php` (Line 12) and `public/setup_database.php` (Line 6) and type your password inside the `$pass = '';` variable.

3. **Start the PHP Local Server**
   Open your terminal, navigate to the `public/` directory of the project, and start the built-in PHP server on port 8000:
   ```bash
   cd "public"
   php -S localhost:8000
   ```

4. **Initialize the Database**
   Open your web browser and navigate to:
   **[http://localhost:8000/setup_database.php](http://localhost:8000/setup_database.php)**
   This script will automatically create the `secure_voting_system` database, import all required tables, and generate your default administrator account.
   *(Note: Delete this file after successful execution for security!)*

---

## ⏱️ Background Jobs (CRON)
The system includes two standalone PHP scripts inside the `/cron/` directory meant to be executed automatically by server schedulers (like Linux Cron or Windows Task Scheduler).
1. `election_status_updater.php`: Analyzes the current UTC time and automatically transitions Elections from "Scheduled" to "Active" to "Closed".
2. `db_backup.php`: Triggers a `mysqldump` command to generate an emergency `.sql` replica of the database, storing it securely.

---

## 🔐 Administrator Access

To manage elections and approve voters, you must use the separate Administrator Portal. 

* **Admin Login URL:** [http://localhost:8000/admin/login.php](http://localhost:8000/admin/login.php)
* **Default Username:** `admin`
* **Default Password:** `Password123!`

### Admin Responsibilities:
1. **Approve Voters**: By default, any new voter that registers at `localhost:8000/register.php` is placed in a "Pending" state. You must log into the Admin portal, go to "Manage Voters", and click **Approve** before they are allowed to log in and cast their ballot.
2. **Manage Elections**: Create an election and set it to "Active" so voters can see it on their ballot screen.
3. **Manage Candidates**: Add candidates and their corresponding party symbols to your scheduled elections.
4. **Monitor Security**: Regularly check the "Audit Logs" tab to view real-time tracking of IP addresses, login failures, and status modifications.
