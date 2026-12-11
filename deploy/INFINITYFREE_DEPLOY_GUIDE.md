# Free InfinityFree Deployment Guide
**System:** Russel's Glass, Wood & Metals — Order, Inventory & Job Management System  
**Cost:** \$0 (Free PHP 8 + MySQL hosting, no credit card required)

---

### Step 1: Create Free Account & Hosting
1. Go to [infinityfree.com](https://www.infinityfree.com/) and sign up (free).
2. Click **Create Account** → choose a free subdomain (e.g., `russelsfabrication.rf.gd`) → click **Create Account**.
3. Open **Control Panel** (vPanel).

### Step 2: Create & Import Your MySQL Database
1. In InfinityFree Control Panel, open **MySQL Databases**.
2. Create a database (e.g., `russels_db` → InfinityFree names it `if0_XXXXXXXX_russels_db`).
3. Note your 4 database details shown on that page:
   - **MySQL Host Name:** e.g. `sql123.infinityfree.com`
   - **MySQL User Name:** e.g. `if0_XXXXXXXX`
   - **MySQL Password:** *(your vPanel/hosting password)*
   - **MySQL Database Name:** e.g. `if0_XXXXXXXX_russels_db`
4. Click **phpMyAdmin** next to your new database → **Import** → select **`database/russels_db_infinityfree.sql`** → click **Go**.
   *(Use `russels_db_infinityfree.sql`, NOT `russels_db.sql`, because InfinityFree blocks `CREATE DATABASE` statements.)*

### Step 3: Upload Your System Files (No `git push` Needed)
1. Open **File Manager** in InfinityFree (or connect via FileZilla FTP).
2. Open the **`htdocs`** folder.
3. Upload **`deploy/russels_system_infinityfree.zip`** and extract it directly inside **`htdocs/`** (or upload the extracted files into `htdocs/`).

### Step 4: Connect Database Credentials
1. In `htdocs/`, create/rename `.env` (from `.env.example`) and fill in your 4 InfinityFree MySQL values:
   ```env
   DB_HOST=sql123.infinityfree.com
   DB_PORT=3306
   DB_NAME=if0_XXXXXXXX_russels_db
   DB_USER=if0_XXXXXXXX
   DB_PASS=your_hosting_password
   ```
2. Open your live site URL (e.g., `https://russelsfabrication.rf.gd/`) and sign in with `admin` / `admin123`!

> [!NOTE]
> **PayMongo Note:** InfinityFree's free tier has a browser-JS anti-bot check on incoming server-to-server requests, which can block external PayMongo webhooks from reaching `api/payments/webhook.php`. For live PayMongo webhooks, use Railway/Hostinger or LocalTunnel during your demo, while InfinityFree is great for showcasing the full web app, orders, inventory, and reports online for free.
