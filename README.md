# 🎯 Opportunity Management Platform

A role-based web application built for web development companies to manage project opportunities through a structured, transparent, and multi-stage approval pipeline.

---

## 📖 Overview

The platform connects four key actors — **HR**, **Admin**, **Tech Team**, and **Financial Team** — in a fully governed workflow. HR managers can browse available opportunities, fill out and submit a project proposal form, and track its progress through the approval chain. Every action on the platform is fully visible to the administrator at all times.

---

## ⚙️ How It Works

1. 👤 **HR Manager** selects a project opportunity and fills out a structured proposal form, then submits it for review.
2. 🛡️ **Admin** receives the submission and either **✅ approves** or **❌ denies** it. The HR manager is notified of the decision either way.
3. 📨 If approved, the **Admin** forwards the proposal to both the **Technical Team** and the **Financial Team** for their independent evaluations.
4. 🔍 Each team reviews the proposal and responds with an **approval** or **denial**.
5. 👁️ Throughout the entire process, the **Admin** has full visibility over every action, response, and status update across all roles.

---

## ✨ Key Features

- 🔐 Role-based access control (HR, Admin, Tech Team, Financial Team)
- 📋 Dynamic project proposal form creation and submission
- 🔄 Multi-stage approval workflow with real-time status tracking
- 🔔 Automated notifications at each decision milestone
- 📊 Centralized admin dashboard with full pipeline visibility
- 🚫 Clear deny/approve responses returned to the relevant role at each stage

---

## 🛠️ Tech Stack

| Layer | Technology |
|---|---|
| 🖥️ Backend | [Symfony](https://symfony.com/) (PHP Framework) |
| 🗄️ Database | [MariaDB](https://mariadb.org/) |
| 🎨 Frontend | HTML / CSS / JavaScript |

---

## 🚀 Getting Started

### Prerequisites

- PHP >= 8.1
- Composer
- MariaDB
- Symfony CLI *(optional but recommended)*

### Installation

```bash
# 1. Clone the repository
git clone link 
cd -repo-name

# 2. Install PHP dependencies
composer install

# 3. Configure your environment
cp .env .env.local
# Edit .env.local and set your DATABASE_URL

# 4. Create the database and run migrations
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate

# 5. Start the development server
symfony server:start
```

---

## 👥 User Roles

| Role | Permissions |
|---|---|
| 👤 HR Manager | Browse opportunities, create & submit proposal forms, receive admin feedback |
| 🛡️ Admin | Approve/deny proposals, forward to teams, monitor all actions |
| 💻 Tech Team | Review forwarded proposals, approve or deny |
| 💰 Financial Team | Review forwarded proposals, approve or deny |

---

## 📁 Project Structure

```
├── src/
│   ├── Controller/        # Symfony controllers for each role
│   ├── Entity/            # Doctrine entities (User, Opportunity, Form, Decision...)
│   ├── Repository/        # Database query repositories
│   └── Form/              # Symfony form types
├── templates/             # Twig HTML templates
├── public/                # CSS, JS, and static assets
├── migrations/            # Database migration files
└── config/                # Symfony configuration
```

---

## 📄 License

This project is licensed under the [MIT License](LICENSE).

---

> 💡 *Built to eliminate scattered communication and bring structure, clarity, and accountability to every project decision.*
