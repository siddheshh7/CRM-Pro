# CRM Pro

![CRM Pro Dashboard](https://via.placeholder.com/1000x500.png?text=CRM+Pro+Dashboard)

**CRM Pro** is a modern, minimalist Customer Relationship Management (CRM) system built with PHP, MySQL, HTML, CSS, and vanilla JavaScript. It features a clean, spatial UI design and provides essential tools for managing customers, tasks, and invoices.

## 🚀 Features

*   **Role-Based Access Control:** Separate portals for `Admin` and `User` roles.
*   **Minimalist Spatial UI:** A beautiful, clean interface prioritizing usability and aesthetics.
*   **Customer Management:** Track customer details (including email, phone, company, status) and assign them to specific users. Add interactive notes for each customer.
*   **Task Management:** Create, assign, and track tasks with priorities and due dates. Includes inline status updates.
*   **Invoicing System:** Generate professional invoices with dynamic line items, automated tax calculations, and status tracking (Draft/Sent/Paid).
*   **Print to PDF:** Built-in print styles allow for easy PDF export of invoices.
*   **Dashboard Analytics:** At-a-glance statistics for total users, customers, pending tasks, and revenue.

## 🛠️ Tech Stack

*   **Frontend:** HTML5, CSS3 (Custom Minimalist Framework), Vanilla JavaScript
*   **Backend:** PHP 8+ (PDO for secure database interactions)
*   **Database:** MySQL
*   **Environment:** Designed to run on XAMPP/MAMP/LAMP stacks

## ⚙️ Installation Guide

This project is built to run on a local server environment like XAMPP.

1.  **Clone or Download:**
    Clone this repository or download the ZIP file and extract it.

2.  **Move to Web Root:**
    Move the `crm-pro` folder into your local server's web directory:
    *   **XAMPP (Windows):** `C:\xampp\htdocs\crm-pro\`
    *   **XAMPP (Mac):** `/Applications/XAMPP/xamppfiles/htdocs/crm-pro/`

3.  **Start Services:**
    Open the XAMPP Control Panel and start **Apache** and **MySQL**.

4.  **Database Setup:**
    *   Go to `http://localhost/phpmyadmin` in your browser.
    *   Click the **Import** tab.
    *   Choose the file located at `crm-pro/sql/crm_pro.sql` and click **Go**.
    *   This will create the `crm_pro` database, build the necessary tables, and insert demo data.

5.  **Access the Application:**
    Open your browser and navigate to: `http://localhost/crm-pro/`

## 🔑 Demo Credentials

After importing the database, use these credentials to log in:

*   **Admin Login:**
    *   Email: `admin@crmpro.com`
    *   Password: `password`

*   **User Login:**
    *   Email: `john@crmpro.com`
    *   Password: `password`

*(Important: Change these default passwords immediately in a production environment!)*

## 📁 Project Structure

```
crm-pro/
├── index.php              # Login page
├── logout.php             # Logout handler
├── config/
│   └── db.php             # Database connection configuration
├── sql/
│   └── crm_pro.sql        # Database schema and seed data
├── assets/
│   ├── css/style.css      # Global UI styles
│   └── js/app.js          # Interactive scripts (modals, invoices)
├── admin/                 # Admin Portal
│   ├── dashboard.php
│   ├── users.php
│   ├── customers.php
│   ├── tasks.php
│   ├── invoices.php
│   └── invoice_print.php  # Printable invoice template
└── user/                  # User Portal
    ├── dashboard.php
    ├── customers.php
    ├── tasks.php
    └── invoices.php
```

## 📝 License

This project is open-source and available under the [MIT License](LICENSE).
