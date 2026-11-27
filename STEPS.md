# MailMind: steps after unzipping

Everything you need to get MailMind running on your machine from the zip, in order. Allow about 20 minutes, most of it the Google step.

## 1. What you need

**Software**

| Tool | Version | Check with |
|---|---|---|
| PHP | 8.3 or newer, with `pdo_mysql`, `mbstring`, `openssl`, `curl`, `iconv` | `php -v` and `php -m` |
| Composer | 2.x | `composer -V` |
| MySQL | 8.x (MAMP, XAMPP, Laragon or a plain install all work) | `mysql --version` |
| A browser | any recent one | |

No Node or npm is needed. There is no frontend build step.

**Accounts**

| For | What | Cost |
|---|---|---|
| Gmail sync, reply, delete | A Google account with some mail in it, plus access to Google Cloud console with the same or another Google account | Free |
| AI summaries, drafts, assistant | An API key from one provider. Groq is the easiest: https://console.groq.com/keys | Free tier |

You can skip both accounts at first. The demo login in step 6 works without Google and without an AI key.

## 2. Unzip and install

```bash
unzip mailmind.zip -d mailmind
cd mailmind
composer install
```

## 3. Create the `.env` file

```bash
cp .env.example .env        # on Windows: copy .env.example .env
php artisan key:generate
```

Open `.env` and set the database lines to match your MySQL:

```
DB_HOST=127.0.0.1
DB_PORT=3306        # MAMP uses 8889
DB_DATABASE=mailmind
DB_USERNAME=root
DB_PASSWORD=        # MAMP uses root
```

Leave everything else as it is for now.

## 4. Create the databases

In phpMyAdmin, TablePlus or the MySQL shell:

```sql
CREATE DATABASE mailmind CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE mailmind_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

`mailmind_testing` is only used by the test suite.

## 5. Build the tables and demo data

```bash
php artisan migrate --seed
```

This creates all tables plus three accounts and 22 sample mails.

## 6. Start the app and look around

```bash
php artisan serve
```

Open http://localhost:8000 and log in. Every password is `password`.

| Email | Shows you |
|---|---|
| `demo@mailmind.test` | The inbox with 22 summarised sample mails: tabs, priority sort, open a mail, HTML view, the Ask MailMind assistant and its chips |
| `admin@mailmind.test` | The Users page, where you approve or revoke accounts |
| `pending@mailmind.test` | The "Pending approval" page a new sign up sees |

You can also sign up a new account, then approve it as admin.

Sync, reply and delete need a real Gmail connection, and the demo account will tell you so. That is the next step.

If port 8000 is taken, run `php artisan serve --port=8010` and change `APP_URL` in `.env` to `http://localhost:8010`. The Google redirect URI in step 7 must then use 8010 too.

## 7. Connect Google (for real Gmail)

At https://console.cloud.google.com:

1. Create a project, for example `MailMind`.
2. APIs & Services > Library > "Gmail API" > **Enable**.
3. Google Auth Platform (or OAuth consent screen):
   * Branding: app name and your email.
   * Audience: **External**, keep it in **Testing**, and add the Gmail address you will connect under **Test users**.
   * Data access: add the scope `https://www.googleapis.com/auth/gmail.modify`.
4. Clients > Create client > **Web application**. Add the authorised redirect URI `http://localhost:8000/gmail/callback`.
5. Copy the client ID and secret into `.env`:

```
GOOGLE_CLIENT_ID=xxxxxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-xxxxxxxx
```

`GOOGLE_REDIRECT_URI` is already set from `APP_URL`, so leave it.

## 8. Add an AI key

Two lines in `.env`:

```
AI_PROVIDER=groq
AI_API_KEY=gsk_xxxxxxxx
```

Other choices for `AI_PROVIDER` are `gemini`, `openai`, `grok` (xAI) and `openrouter`. Only the name and the key change. See the "AI provider" section of `README.md` for where to get each key.

After editing `.env`, always run:

```bash
php artisan config:clear
```

## 9. Try the full flow

1. Sign up with your own email (or log in as `admin@mailmind.test`). Put your address in `ADMIN_EMAILS` in `.env` if you want to be approved straight away.
2. Press **Connect Gmail**, choose the test user account, tick the Gmail permission. "Google hasn't verified this app" is expected: press Continue.
3. Pick a range (start with "Last month") and press **Sync**. Up to 200 mails come in per click and the newest 15 get an AI summary and score.
4. Open a mail, press **Generate with AI**, edit, **Send**. The reply lands in the same Gmail thread and the mail moves to the Replied tab.
5. Tick a few mails and press **Delete**. They go to Gmail Trash.
6. Press **Ask MailMind** and try "show mails about invoices" or one of the chips.

## 10. Run the tests (optional)

```bash
php artisan test
```

All tests should pass. They use `mailmind_testing` and fake every Gmail and AI call, so no keys are needed.

## If something goes wrong

| You see | Fix |
|---|---|
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL is not running, or `DB_PORT` is wrong (8889 for MAMP) |
| `Access denied for user 'root'` | `DB_PASSWORD` is wrong (`root` on MAMP, often empty on XAMPP) |
| `could not find driver` | Enable the `pdo_mysql` extension in your `php.ini` |
| `No application encryption key` | Run `php artisan key:generate` |
| Google says `redirect_uri_mismatch` | The URI in Google console must match `APP_URL` + `/gmail/callback` exactly, port included |
| Google says `access_denied` or "app not available" | Add that Gmail address under Test users |
| "MailMind needs access to Gmail" | The Gmail box was unticked on the Google screen. Connect again and tick it |
| "Reconnect Gmail" banner after a week | Normal for apps in testing mode. Press Reconnect Gmail |
| Rows show "New" and no summary | `AI_API_KEY` is empty or wrong. Set it, run `php artisan config:clear`, then sync again |
| AI errors about the model | The provider retired its default model. Set `AI_MODEL` in `.env` to a current one |
| Changes to `.env` do nothing | Run `php artisan config:clear` |

More detail on how things work, design decisions and known limits is in `README.md`.
