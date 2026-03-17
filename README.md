# Chit Fund (Chitta) PHP + MySQL (XAMPP) Admin Dashboard

## 1) Setup (XAMPP)
1. Start **Apache** and **MySQL** in XAMPP.
2. Create DB + tables:
   - Open phpMyAdmin: http://localhost/phpmyadmin
   - Import: `sql/schema.sql`

## 2) Configure DB
Edit `src/config.php`:
- DB_HOST, DB_NAME, DB_USER, DB_PASS

## 3) Create first admin user
After importing schema, run this once in browser:
- http://localhost/chit-app/public/install_admin.php

Default admin:
- username: `admin`
- password: `admin123`

(You can delete/disable install_admin.php after.)

## 4) Put project into htdocs
Copy folder `chit-app` into:
- `C:\xampp\htdocs\chit-app`

Then open:
- http://localhost/chit-app/public/login.php

## Features
- Admin login/logout
- Create group
- Add members to group (create new member or use existing member)
- Auto-create rounds (e.g. 10 rounds)
- Mark payments (PAID/DUE) for each member each round
- Place bids (only members who have NOT taken payout)
- Close round (select lowest bid, create payout, carry-forward to next round)
- Member payout history page

## Notes
- Carry-forward rule: `carry_forward = total_pool - winning_bid`
- Next round total_pool = base_pool + carry_in
- The UI uses Bootstrap via CDN.
