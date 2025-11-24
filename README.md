# TaskFlow (Collaborative Kanban System) 🚀

**TaskFlow** is a modern, API-first backend for a Kanban-style project management application. Built with **Laravel 12**, it features secure authentication, real-time collaboration, and a robust drag-and-drop logic system using UUIDs.

## ✨ Key Features

-   **🔐 Secure Authentication:** API Token-based authentication using Laravel Sanctum.
-   **🆔 UUID System:** Uses Universally Unique Identifiers (UUID) for all primary keys to prevent ID enumeration attacks.
-   **📋 Workspace Management:** Create projects, invite team members via email, and manage roles (Admin/Member).
-   **📊 Automatic Board Setup:** Automatically generates standard Kanban columns ("To Do", "In Progress", "Done") upon project creation.
-   **🔄 Smart Task Movement:** Backend logic handles task reordering and board switching updates efficiently.
-   **📡 Real-Time Broadcasting:** Built-in Event Broadcasting (Laravel Reverb) to sync task movements across team members' screens instantly.
-   **🛡️ Automated Testing:** Includes a full suite of Feature Tests to ensure system stability.

## 🛠️ Technical Stack

-   **Framework:** Laravel 12
-   **Language:** PHP 8.2+
-   **Database:** MySQL / MariaDB
-   **API Security:** Laravel Sanctum
-   **Real-Time Engine:** Laravel Reverb (WebSockets)
-   **Dependency Manager:** Composer

## ⚙️ Installation & Setup

Follow these steps to set up the backend locally:

### 1. Prerequisites

Ensure you have the following installed:

-   PHP >= 8.2
-   Composer
-   MySQL (via XAMPP/Laragon/Docker)

### 2. Clone the Repository

```bash
git clone [https://github.com/your-username/taskflow.git](https://github.com/your-username/taskflow.git)
cd taskflow

# Install Dependencies :
composer install

# Configure Environment
# Copy the example environment file and configure your database credentials:
cp .env.example .env

# Open .env and update your database settings:
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=taskflow_db
DB_USERNAME=root
DB_PASSWORD=

# Generate Application Key
php artisan migrate

# Run Migrations
# Create the database tables:
php artisan migrate

# Start the Server
php artisan serve

# 🧪 Running Tests
# This project comes with automated feature tests for Authentication, Project Logic, and Task Movement.
php artisan test

# 📚 API Documentation
# Base URL: http://127.0.0.1:8000/api Headers Required: Accept: application/json
Method,Endpoint,Description,Auth Required
POST,/register,Register a new user account.,❌
POST,/login,Log in and receive an API Token.,❌
POST,/logout,Revoke current token.,✅
GET,/user,Get authenticated user details.,✅

# 1. Login Body:
{
    "email": "user@example.com",
    "password": "password"
}

# 2. Projects & Teams
Method,Endpoint,Description,Auth Required
GET,/projects,List projects where user is Owner or Member.,✅
POST,/projects,Create a new project (Auto-creates boards).,✅
GET,/projects/{id},"View project, boards, and tasks.",✅
POST,/projects/{id}/invite,Invite a user by email.,✅

# Create Project Body:
{
    "title": "New Web App",
    "description": "Project description..."
}

# 3. Tasks & Kanban Logic
Method,Endpoint,Description,Auth Required
POST,/tasks,Create a new task card.,✅
PUT,/tasks/{id}/move,Move task to new board or position.,✅
DELETE,/tasks/{id},Soft delete a task.,✅

# Create Task Body:
{
    "title": "Fix Login Bug",
    "description": "Details here...",
    "board_id": "uuid-of-the-board"
}

# Move Task (Drag & Drop) Body:
{
    "board_id": "uuid-of-destination-board",
    "position": 0
}
# (Note: position: 0 places the task at the top of the column).

# 📡 Real-Time Events (Broadcasting)
# The backend broadcasts events to allow the frontend to update without refreshing.

-   **Channel Type:** Private Channel
-   **Channel Name:** project.{project_uuid}
-   **Event Name:** task.moved
-   **Payload:** Contains the updated task object and its new board_id.

# To enable real-time logs locally, set BROADCAST_CONNECTION=log in .env. To use WebSockets, set BROADCAST_CONNECTION=reverb and start the server:
php artisan reverb:start

# 📄 License
# This project is open-sourced software licensed under the MIT license.
```
