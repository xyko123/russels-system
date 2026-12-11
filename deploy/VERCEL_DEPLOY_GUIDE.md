# Deploying to Vercel (PHP 8 + External MySQL)

> [!IMPORTANT]
> Vercel does **not** include a MySQL database, so you must connect it to a free external cloud MySQL database (such as **Aiven for MySQL** or **TiDB Cloud**) and import `database/russels_db_infinityfree.sql` there first.

### Step 1: Create a Free Cloud MySQL Database
1. Sign up free at **Aiven** (`aiven.io`) or **TiDB Cloud** (`tidbcloud.com`) and create a free MySQL service.
2. Import `database/russels_db_infinityfree.sql` into that database.
3. Copy your cloud MySQL `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS`.

### Step 2: Deploy to Vercel
1. Push this folder to GitHub (or install Vercel CLI: `npm i -g vercel` and run `vercel login`).
2. Import the project in [vercel.com/new](https://vercel.com/new) (Vercel will automatically detect `vercel.json` and `api/index.php`).
3. In **Vercel Project Settings → Environment Variables**, add:
   - `DB_HOST`
   - `DB_PORT`
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`
   - *(Optional)* `PAYMONGO_SECRET_KEY`, `PAYMONGO_PUBLIC_KEY`, `PAYMONGO_WEBHOOK_SECRET`, `APP_PUBLIC_URL`
4. Click **Deploy**.
