# Full Store Production Deployment Checklist
**Russel's Glass, Wood & Metals — Order, Inventory & Job Management System**

Follow these steps when switching from **Demo / Capstone Mode** (`APP_ENV=demo`) to **Live Store Production Mode** (`APP_ENV=production`).

## 1. Change All Default Staff Passwords First
Before enabling `APP_ENV=production`, log in as Owner (`admin`) and change every account's password to a strong unique password:
- `Users & Role Privileges` → edit password for `admin`, `secretary`, `cashier`, `fabricator`, `installer`, and deactivate unused demo accounts (like `sales`).
- Make sure every active user has a valid `email` address saved (required for production 2FA OTP delivery).

## 2. Switch to Production Mode (`APP_ENV=production`)
Set the following environment variables on **Render** (`Environment`), **Vercel** (`Settings → Environment Variables`), or your local XAMPP `.env` file:

```env
APP_ENV=production
ALLOW_DEMO_LOGIN_FALLBACK=false
SHOW_DEMO_OTP=false
OTP_FROM_EMAIL=no-reply@russelsfabrication.com
```

What this automatically enforces in code ([config.php](../config/config.php), [login.php](../modules/auth/login.php), [verify_2fa.php](../modules/auth/verify_2fa.php)):
- **Disabled:** Hardcoded seed password fallbacks (`admin123`, `cashier123`, etc.). Only bcrypt/Argon2 hashed passwords in MySQL are accepted.
- **Disabled:** On-screen `demo_otp` code display.
- **Enabled:** Strictly username-only login, 5-attempt lockout, 30-second OTP resend cooldown, and email OTP dispatch (`mail()`).
  - *Tip for Render/Cloud:* Configure an SMTP/API email provider (e.g., Resend, Brevo, or Gmail SMTP) or SMS gateway (e.g., Semaphore PH) if your host does not provide PHP `mail()`.

## 3. Enable Live PayMongo Online Payments
In your host environment variables (or `.env`), replace placeholder keys with your **live** PayMongo credentials from [dashboard.paymongo.com](https://dashboard.paymongo.com/):

```env
PAYMONGO_SECRET_KEY=sk_live_...
PAYMONGO_PUBLIC_KEY=pk_live_...
PAYMONGO_WEBHOOK_SECRET=whsec_...
APP_PUBLIC_URL=https://russels-system.onrender.com
```

Register this webhook URL in **PayMongo Dashboard → Developers → Webhooks**:
- `https://russels-system.onrender.com/api/payments/webhook.php`
- Events: `checkout_session.payment.paid`, `checkout_session.payment.expired`, `payment.failed`

## 4. Clear Demo Records Before Real Store Encoding
1. Take one final backup first (see Step 5).
2. Log in as **Owner** → **Users & Role Privileges** → **More ▾** → **Reset System Data**.
3. Type `RESET` to clear sample customers, orders, job orders, payments, and logs while keeping **Users, Roles, Suppliers, and Materials Catalog** intact.
4. Encode real opening stock counts and active customer balances.

## 5. Schedule Daily Automated Backups
On the store's local XAMPP PC, run [scripts/backup_db.ps1](../scripts/backup_db.ps1) daily via **Windows Task Scheduler** (recommended: 6:00 PM daily):
- Program: `powershell.exe`
- Arguments: `-ExecutionPolicy Bypass -File "c:\Users\ASUS\Downloads\SIR ED SIA\russel system\scripts\backup_db.ps1" -UsbDrive "E:\russels_backups"`
- Verify a test restore onto a temporary schema once per month.

## 6. Store Hardware, Hosting & BIR Compliance
- **Fast Counter Loading:** Render's Free plan sleeps after inactivity (~30–50s first load). For daily counter use, run the local XAMPP server (`http://localhost:8080/russels_system/`) or upgrade Render to an always-on plan.
- **2-Week Parallel Run:** Run the system alongside your manual notebooks and BIR ledgers for 2 weeks and reconcile daily totals (`0.00` variance) before retiring manual notebooks.
- **BIR Compliance:** Continue issuing physical **BIR triplicate Official Receipts** and enter the OR# inside the system as a cross-reference. System printouts are internal Job Order Copies / Statements of Account, not BIR-accredited computerized ORs.
