# Gupshup Restaurant Offline Installer

This folder builds a self-contained Windows installer bundle for the offline
`Gupshup Restaurant` desktop edition. The bundle contains:

- the Laravel application (production whitelist, without `.env`, tests,
  generated licenses or the operator private key),
- portable PHP 8.2 runtime,
- portable Apache 2.4 runtime,
- portable MariaDB/MySQL runtime (data directory is created on the client PC),
- `INSTALL.bat` + PowerShell installer scripts.

## Build

Run in PowerShell from the `feature/licensing` worktree:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\installer\build-bundle.ps1
```

Optional parameters:

```powershell
.\installer\build-bundle.ps1 -XamppDir "C:\xampp" -OutputDir "C:\build-out"
.\installer\build-bundle.ps1 -SkipZip
```

Outputs:

```
dist\Gupshup Restaurant\        (unpacked bundle for testing)
dist\Gupshup Restaurant.zip     (give this to the client)
```

The zip stores files at the archive root, so Windows "Extract All" creates one
clean `Gupshup Restaurant` folder (no double-nested folder). Clients should
extract the whole zip before running `INSTALL.bat`, never run it from the zip
preview window.

The build reads portable runtimes from `C:\xampp\php`, `C:\xampp\apache` and
`C:\xampp\mysql`. The operator private key (`storage/app/license-keys/private.pem`)
is never copied; the build fails if a `private.pem`, `.env` or `.lic` file is found
inside the bundle.

## Test an installation

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File ".\dist\Gupshup Restaurant\installer\install.ps1" `
  -InstallDir "C:\Gupshup Restaurant Test" -Silent -NoShortcuts -NoLaunch
```

The installer selects free local ports automatically (default web `8085`,
database `3307`), or pass `-WebPort` and `-DbPort` explicitly.

## What the installer does automatically

1. Copies app + runtimes to the chosen install folder (default `C:\Gupshup Restaurant`).
2. Generates random APP_KEY, database password, root password and Super Admin password.
3. Writes `.env` (`APP_NAME="Gupshup Restaurant"`, `LICENSE_MODE=file`, `LICENSE_ENABLED=true`), PHP, Apache and MySQL configs.
4. Initializes a private MySQL data directory on free localhost ports.
5. Runs `php artisan migrate --force` and `php artisan db:seed --force` automatically.
6. Starts MySQL + Apache, verifies `/license`, extracts the Machine ID.
7. Creates Desktop, Start Menu and Startup shortcuts (unless `-NoShortcuts`).
8. Shows the URL, admin credentials and Machine ID.

Re-running the installer against an existing install updates files and runs
migrations while keeping `.env`, database data, uploads and uploaded licenses.

## Start / stop / uninstall

Installed folder contains:

- `Start Gupshup Restaurant.vbs` - starts services and opens the app (Edge app mode if available)
- `Start Services (Background).vbs` - starts services silently (used by Startup shortcut)
- `Stop Gupshup Restaurant.vbs` - stops MySQL and Apache
- `Uninstall Gupshup Restaurant.bat` - stops services, removes shortcuts, optionally keeps data

## Building and publishing desktop software updates

Clients on an updater-enabled build can update in-app via **Settings → Software Update → Check for Updates → Install Update**. (Existing clients on older builds without the updater must run the full installer once to receive the updater.)

Release workflow:

1. Edit and test your code on `feature/licensing`.
2. Build the update zip and `latest.json` manifest:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\installer\build-update.ps1 `
  -Version 1.0.1 -BaseUrl "https://yourdomain.com/updates/desktop"
```

3. Upload the contents of `dist\updates\` (`Gupshup-Restaurant-1.0.1.zip` and `latest.json`) to `https://yourdomain.com/updates/desktop/`.
4. On the client PC, the admin opens **Settings → Software Update**, clicks **Check for Updates**, and clicks **Install Update**.

The updater verifies SHA-256, backs up the database (`backups\db-*.sql`) and code (`backups\code-*`), replaces only application code, runs `php artisan migrate --force`, restarts Apache/MySQL, and rolls back automatically if any step fails. `.env`, `data\mysql`, `public\uploads`, and `license.lic` are never overwritten.
