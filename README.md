# Restora: Online Restaurant Table Booking and Food Ordering

Course project website. It runs offline on one computer with **XAMPP**
(Apache + PHP + MySQL).

## How to run it

1. Install **XAMPP** from https://www.apachefriends.org (choose PHP 8.x).
2. Copy the whole `restora` folder into XAMPP's `htdocs` folder:
   - Windows: `C:\xampp\htdocs\restora`
   - Mac: `/Applications/XAMPP/htdocs/restora`
3. Open the **XAMPP Control Panel** and press **Start** next to **Apache** and **MySQL**.
4. Open http://localhost/phpmyadmin, click **Import**, choose `database/restora.sql`, and press **Import/Go**.
5. Open http://localhost/restora in your browser.

### Demo accounts (password for all: `123456`)

| Role | Email |
| --- | --- |
| Customer | customer@restora.com |
| Restaurant Manager | manager@restora.com |
| Admin | admin@restora.com |
| Blocked customer (login is refused) | blocked@restora.com |

The login page has buttons that fill these in for you.

## Folder structure

```
restora/
├── index.php                  -> sends you to login or dashboard
├── login.php                  -> login page
├── register.php               -> sign-up page (customer or restaurant manager)
├── add_restaurant.php         -> manager adds a new restaurant (saved as pending)
├── restaurant_status.php      -> admin's Approve / Reject buttons go here
├── logout.php                 -> logs out
├── dashboard.php              -> home page after login (one page, 3 different dashboards)
├── config/
│   └── Database.php           -> database connection        [SINGLETON]
├── classes/
│   ├── User.php               -> User + Customer, Manager, Admin classes
│   ├── UserFactory.php        -> creates the right user object [FACTORY]
│   ├── AuthFacade.php         -> register / login / logout / current user [FACADE]
│   ├── Restaurant.php         -> add a restaurant, approve / reject it
│   └── DashboardProxy.php     -> blocks the dashboard for guests [PROXY]
├── includes/
│   ├── init.php               -> loaded by every page (session + classes + helpers)
│   ├── header.php, footer.php -> menu bar and page bottom
│   └── dashboard_customer.php, dashboard_manager.php, dashboard_admin.php
├── assets/
│   ├── bootstrap/             -> Bootstrap 5 (saved locally, works without internet)
│   ├── css/style.css          -> our own styles
│   └── js/login.js            -> show/hide password, demo buttons, form check
└── database/
    └── restora.sql            -> creates all 8 tables + sample data
```
