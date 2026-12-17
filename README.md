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
   (Import it again after pulling new changes: the file deletes and rebuilds the `restora` database.)
5. Open http://localhost/restora in your browser.

### Demo accounts (password for all: `123456`)

| Role | Email |
| --- | --- |
| Customer | customer@restora.com |
| Restaurant Manager | manager@restora.com |
| Admin | admin@restora.com |
| Blocked customer (login is refused) | blocked@restora.com |

The login page has buttons that fill these in for you.

## What each role can do

| Role | Pages |
| --- | --- |
| Visitor (not logged in) | Restaurant list with search (FR-3), restaurant page with menu (FR-4) |
| Customer | Check free tables and book (FR-5, FR-6), My Bookings with cancel (FR-7), pre-order or takeaway with Cash / bKash (FR-8, FR-9), My Orders with status (FR-10) |
| Restaurant Manager | Add restaurant (FR-11), Tables and slots (FR-12), Menu (FR-13), Bookings (FR-14), Orders (FR-15) |
| Admin | Approve restaurants (FR-16), block / unblock users (FR-17) |
| Everyone logged in | Profile and password (FR-2), notifications (the bell) |

## Design patterns

| Pattern | Where | What it does |
| --- | --- | --- |
| Singleton | `config/Database.php` | One shared database connection |
| Factory Method | `classes/UserFactory.php` | Abstract `UserCreator` with `factoryMethod()`; `CustomerCreator`, `ManagerCreator` and `AdminCreator` each make one kind of user. `UserFactory` keeps a role => creator list (no switch) |
| Facade | `classes/AuthFacade.php` | One simple call for register, login, logout |
| Proxy | `classes/DashboardProxy.php` | Checks the login before a protected page opens |
| Observer | `classes/Observer.php`, `classes/Observers.php` | Booking and Order tell their observers about every change: the customer or manager gets a notification, and a cash payment is marked paid when the order is completed |
| Strategy | `classes/Payment.php` | Cash and bKash are two classes with the same functions; `PaymentProcessor` uses whichever one the customer picks |

## Folder structure

```
restora/
├── index.php                  -> sends you to login or dashboard
├── login.php                  -> login page
├── register.php               -> sign-up page (customer or restaurant manager)
├── logout.php                 -> logs out
├── dashboard.php              -> home page after login (one page, 3 different dashboards)
├── profile.php                -> change name, phone, password (everyone)
├── notifications.php          -> messages saved by the observers (everyone)
│
├── restaurants.php            -> search restaurants (open to visitors)
├── restaurant.php             -> one restaurant: menu, free tables, book (open to visitors)
├── order.php                  -> cart + payment: pre-order or takeaway (customer)
├── my_bookings.php            -> customer's bookings, cancel
├── my_orders.php              -> customer's orders and their status
│
├── add_restaurant.php         -> manager adds a new restaurant (saved as pending)
├── manage_tables.php          -> manager: tables, opening hours, slot length
├── manage_menu.php            -> manager: menu items and prices
├── manage_bookings.php        -> manager: confirm / reject bookings by date
├── manage_orders.php          -> manager: move orders Pending > Preparing > Ready > Completed
│
├── restaurant_status.php      -> admin's Approve / Reject buttons go here
├── admin_restaurants.php      -> admin: all restaurants
├── admin_users.php            -> admin: block / unblock users
│
├── config/
│   └── Database.php           -> database connection        [SINGLETON]
├── classes/
│   ├── User.php               -> User + Customer, Manager, Admin classes
│   ├── UserFactory.php        -> UserCreator + Customer/Manager/AdminCreator [FACTORY METHOD]
│   ├── AuthFacade.php         -> register / login / logout / current user [FACADE]
│   ├── DashboardProxy.php     -> blocks protected pages for guests [PROXY]
│   ├── Observer.php           -> Observer interface + Subject base class [OBSERVER]
│   ├── Observers.php          -> CustomerNotifier, ManagerNotifier, CashPaymentObserver [OBSERVER]
│   ├── Payment.php            -> CashPayment, BkashPayment, PaymentProcessor [STRATEGY]
│   ├── Booking.php            -> book, cancel, confirm / reject (a Subject)
│   ├── Order.php              -> place, cancel, update status (a Subject)
│   ├── Restaurant.php         -> add, approve / reject, search, time slots, hours
│   ├── RestaurantTable.php    -> tables and free-table check
│   ├── MenuItem.php           -> menu items
│   ├── Account.php            -> profile, password, block / unblock
│   └── Notification.php       -> saves and reads notifications
├── includes/
│   ├── init.php               -> loaded by every page (session + classes + helpers)
│   ├── header.php, footer.php -> menu bar and page bottom
│   ├── flash.php              -> one-time green / red message
│   ├── restaurant_picker.php  -> "which restaurant" dropdown for managers
│   └── dashboard_customer.php, dashboard_manager.php, dashboard_admin.php
├── assets/
│   ├── bootstrap/             -> Bootstrap 5 (saved locally, works without internet)
│   ├── css/style.css          -> our own styles
│   └── js/                    -> login.js, theme.js (light / dark), order.js (cart total)
└── database/
    └── restora.sql            -> creates the 8 tables + notifications + sample data
```

## Notes

- **Double booking (NFR-5):** `bookings` has a UNIQUE rule on table, date, slot and `is_active`.
  Active bookings have `is_active = 1`; cancelled and rejected ones get `NULL`, so their slot can be booked again.
- **bKash** runs in test mode: the customer types a bKash number and transaction ID, no real money moves.
- A customer can cancel a booking up to 1 hour before the slot; a pending pre-order is cancelled with it.
- Opening hours and slot length can only be changed when the restaurant has no upcoming bookings.
