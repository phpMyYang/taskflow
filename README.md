# TaskFlow Backend (API) 🚀

**TaskFlow** is a robust, API-first project management platform designed to streamline team collaboration using Kanban methodology. This repository contains the **Laravel 12** backend which handles authentication, real-time broadcasting, database management, and business logic.

---

## 🛠️ Tech Stack

-   **Framework:** Laravel 12
-   **Language:** PHP 8.2+
-   **Database:** MySQL
-   **Authentication:** Laravel Sanctum (API Tokens)
-   **Real-Time Engine:** Laravel Reverb (WebSockets)
-   **Mail Service:** PHPMailer (SMTP)
-   **Testing:** PHPUnit

---

## ✨ Key Features

-   **🔐 Secure Auth:** Registration, Login, Email Verification, and Password Reset.
-   **🛡️ Role Management:** Project Owners vs. Members permission system.
-   **📡 Real-Time Events:** Instant updates for task movement (Drag & Drop sync).
-   **📊 Analytics API:** Endpoints for user productivity graphs and charts.
-   **📝 Activity Logging:** Tracks creation, updates, and deletion of resources.
-   **👥 Team Collaboration:** Email invitation system with signed URL validation.

---

## ⚙️ Installation & Setup

### 1. Prerequisites

Ensure you have the following installed:

-   PHP >= 8.2
-   Composer
-   MySQL

### 2. Clone the Repository

```bash
git clone [https://github.com/your-username/taskflow.git](https://github.com/your-username/taskflow.git)
cd taskflow
```

# Install Dependencies

```bash
composer install
```

# Environment Configuration

```bash
#Copy the example environment file:
cp .env.example .env
```

## Update your .env file with the following configurations:

### Database:

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=taskflow_db
DB_USERNAME=root
DB_PASSWORD=

### Application URL (For Email Links):

APP_URL=[http://127.0.0.1:8000](http://127.0.0.1:8000)
APP_FRONTEND_URL=http://localhost:5173

### Email (SMTP for Invites & Verification):

MAIL_MAILER=smtp
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USERNAME=your-email@gmail.com
SMTP_PASSWORD=your-app-password
SMTP_ENCRYPTION=tls
SMTP_FROM_ADDRESS="no-reply@taskflow.com"

### Google ReCAPTCHA (Backend):

RECAPTCHA_SECRET_KEY=your-google-recaptcha-secret-key

### Key Generation & Storage Link

```bash
php artisan key:generate
php artisan storage:link
```

### Database Migration

```bash
php artisan migrate
```

### Start the Server

```bash
php artisan serve
```

## The API will be accessible at http://127.0.0.1:8000.

Method,Endpoint,Description,Access
POST,/api/register,Register new user (sends verification email),Public
POST,/api/login,Authenticate user & get token,Public
GET,/api/projects,List all user projects,Auth
POST,/api/projects,Create new project (Auto-creates boards),Auth
PUT,/api/tasks/{id}/move,Move task (Drag & Drop logic),Auth
POST,/api/projects/{id}/invite,Invite member via email,Owner Only
GET,/api/profile/stats,Get user analytics data,Auth
GET,/api/activity-logs,Get user history,Auth

## 🧪 Testing

```bash
# Run the automated feature tests to ensure stability:
php artisan test
```

### 📄 License

This project is open-sourced software licensed under the MIT license.
