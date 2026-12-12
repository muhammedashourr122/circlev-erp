# Windows laptop setup (Phase 0 checklist — NOT yet tested on the real laptop)

Assumption: treat the laptop as the lowest-spec case (4 GB RAM, weak CPU). Prefer the lightest option at each choice; SQLite becomes the likely database.

Goal: the app runs as a Windows service on the warehouse laptop (4 GB RAM, no Docker), starts by itself after a power cut, and is reached from the Mac through Radmin VPN.

## Decisions to verify on the real laptop
- [ ] PHP 8.3 (NTS, x64) with extensions: pdo_pgsql, pgsql, pdo_sqlite, sqlite3, mbstring, intl, zip, curl, openssl, fileinfo.
- [ ] PostgreSQL 16 as a Windows service, tuned for low RAM (`shared_buffers=128MB`, `work_mem=4MB`, `max_connections=20`). Fallback: SQLite (decide after measuring RAM use).
- [ ] Web server: Caddy + php-cgi, or `php artisan serve` wrapped as a service with NSSM. Pick whichever uses less RAM and survives restarts.
- [ ] Node is NOT needed on the laptop: front-end assets are built on the Mac (`npm run build`) and shipped in the release zip.
- [ ] Scheduler: `php artisan schedule:work` as a second service (not Task Scheduler/cron).
- [ ] Windows power settings: never sleep, auto-restart after power loss (BIOS "AC power recovery = On"), Radmin starts with Windows.
- [x] Scanner (USB, keyboard wedge): confirmed by the owner — types digits and presses Enter (same as on Sahl). Still check numeric barcodes under the Arabic layout.
- [ ] Printer Honeywell PC42d on USB: print one 50x30 mm test label from the browser using the standard Windows driver.
- [ ] Nightly backup lands off the laptop; one restore test on another machine.

## Exit criteria for Phase 0
The app starts after a reboot with nobody logged in, a scan fills an input field, a label prints, and idle RAM use is comfortably under 1.5 GB.
