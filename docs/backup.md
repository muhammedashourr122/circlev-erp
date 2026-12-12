# Backup and restore

- **Nightly at 03:00** (`php artisan schedule:work` must be running). Manual: the "النسخ الاحتياطي" screen, or `php artisan shop:backup`.
- Each backup is **encrypted** (libsodium) with `BACKUP_KEY` and **checked by reading it back** before it counts as OK. A wrong key, a damaged or a truncated file is detected.
- The dashboard shows "last good backup" and turns red after 36 hours. It also warns while `BACKUP_COPY_PATH` (the copy off the laptop) is not set.
- Old files are removed after `BACKUP_KEEP_DAYS` (30).
- The format is database-independent: a PostgreSQL backup can be restored into SQLite and back (tested).

## Restore on a new machine (do this once as a rehearsal before go-live, then monthly)
1. Install the app, put the same `BACKUP_KEY` in `.env`.
2. `php artisan migrate` (fresh, empty database; the app version must match the backup's migrations).
3. `php artisan shop:restore path/to/shop-YYYYMMDD-HHMMSS.shopbak`
4. It refuses a non-empty database and changes nothing if anything fails (single transaction, row counts verified).

`php artisan shop:backup-verify [file]` checks a file without touching the database.

**If BACKUP_KEY is lost the backups are unreadable.** Store it in two places away from the laptop.
