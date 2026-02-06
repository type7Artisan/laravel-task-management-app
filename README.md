# Task Management System

A full-featured Task Management System built with Laravel to showcase comprehensive Laravel development skills.

## 🚀 Features

- **Multi-role Authentication** (Admin, Project Manager, Team Member)
- **Project Management** - Create, manage, and organize projects
- **Task Management** - Full CRUD with status tracking, priorities, and assignments
- **File Attachments** - Upload and manage task attachments
- **Comments System** - Add comments to tasks with activity tracking
- **Notifications** - Real-time database and email notifications
- **Search & Filtering** - Advanced search and filter capabilities
- **RESTful API** - Complete API with Laravel Sanctum authentication
- **Background Jobs** - Queue system for email processing
- **Dashboard** - Statistics and activity overview

## 📋 Requirements

- PHP >= 8.0
- Composer
- MySQL/MariaDB
- Node.js & NPM (for frontend assets)

## 🛠 Installation

1. **Clone the repository:**
   ```bash
   git clone <repository-url>
   cd Sample-project
   ```

2. **Install dependencies:**
   ```bash
   composer install
   npm install
   ```

3. **Environment setup:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configure database in `.env`:**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=task_management
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Run migrations:**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

6. **Build frontend assets:**
   ```bash
   npm run build
   # or for development
   npm run dev
   ```

7. **Start the server:**
   ```bash
   php artisan serve
   ```

## 👥 Default Users

After seeding, you can login with:
- **Admin**: admin@example.com / password
- **Project Manager**: manager@example.com / password
- **Team Member**: member@example.com / password

## 📚 Tech Stack

- **Laravel 11** - PHP Framework
- **MySQL** - Database
- **Laravel Sanctum** - API Authentication
- **Tailwind CSS** - Styling
- **Alpine.js** - JavaScript framework
- **Laravel Queue** - Background jobs

## 🧪 Testing

```bash
php artisan test
```

## 📖 API Documentation

API endpoints are available at `/api`. Authentication required via Bearer token.

## 📝 License

MIT License

## 👨‍💻 Author

Built to showcase Laravel development skills.
