# 🛒 Smart Supermarket Management System

A web-based supermarket management system built with PHP 8.0, MySQL 8.0, and Docker.

**Student:** MUGABO Edson | **ID:** 27502  
**Course:** Best Programming Practices and Design Patterns  
**Institution:** Adventist University of Central Africa (AUCA)

---

## 🚀 Features

- **Authentication** — Role-based login (Admin, Manager, Cashier)
- **Dashboard** — KPIs, low-stock alerts, daily sales summary
- **POS Terminal** — Product search, cart, payments (Cash/Card/Mobile Money)
- **Inventory** — Product and category management with stock tracking
- **Purchase Orders** — Supplier restocking with automatic stock updates
- **Sales History** — Transaction records with filtering
- **Customers** — Profile management and loyalty points
- **Suppliers** — Supplier CRUD with product linkage
- **Reports** — Daily sales and product performance analytics
- **User Management** — Admin control over staff accounts

---

## 🛠️ Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 8.0 |
| Database | MySQL 8.0 |
| Web Server | Apache 2.4 |
| Frontend | HTML5, CSS3, JavaScript |
| Containerization | Docker + Docker Compose |

---

## ⚙️ Getting Started

### Prerequisites
- Docker Desktop installed
- WSL2 (Ubuntu) on Windows

### Run the Project

```bash
# Clone the repository
git clone https://github.com/YOUR_USERNAME/smart_supermarket.git
cd smart_supermarket

# Start all containers
sudo docker compose up -d

# Open in browser
http://localhost:8080
```

### Default Login
| Role | Email | Password |
|------|-------|----------|
| Admin | admin@smartmarket.com | password |

---

## 📁 Project Structure

```
smart_supermarket/
├── admin/          # Admin dashboard
├── cashier/        # POS terminal
├── categories/     # Category management
├── config/         # DB connection & auth helpers
├── customers/      # Customer management
├── docker/         # Docker MySQL init scripts
├── manager/        # Manager dashboard
├── products/       # Product management
├── purchase_orders/# Restocking orders
├── reports/        # Sales reports
├── sales/          # Sales history
├── suppliers/      # Supplier management
├── users/          # User management
├── Dockerfile      # PHP + Apache container
├── docker-compose.yml
├── login.php
└── logout.php
```

---

## 🎨 Design Patterns Used

- **Repository Pattern** — Centralized database access via `getDB()`
- **Singleton Pattern** — Single PDO connection per request

## 🔒 Security Features

- bcrypt password hashing
- PDO prepared statements (SQL injection prevention)
- Role-based access control
- Session fixation prevention
- XSS protection with `htmlspecialchars()`

---

## 👤 Author

**MUGABO Edson** — Student ID: 27502  
Adventist University of Central Africa
