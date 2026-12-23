# Running UniCircle for real

This sets up the real server on your laptop, with a public HTTPS address, and puts the app on phones. No demo students, no test accounts.

Everything goes through one command, `deploy/unicircle`. On Windows, run it in **Git Bash**. Total time the first time: about 45 minutes, mostly waiting.

```
phone (4G or any Wi-Fi)
   │ HTTPS
   ▼
Tailscale Funnel ──► nginx ──► Laravel (PHP-FPM) ──► MySQL
                                   │    ▲
                                   ▼    └── scheduler (loans, reminders, badges, clean-up)
                              AI service (Flask + gunicorn)        backup (one a day)
```

Only nginx can be reached from outside, and only through the tunnel. MySQL and the AI service have no open port.

## Part 1: start the server (15 min)

1. Install **Docker Desktop** (docker.com), open it, wait until it says it is running.
2. Get the latest code: `git checkout main && git pull`
3. Run:

```sh
cd deploy
./unicircle setup
```

It creates secret keys in `deploy/.env`, builds everything, creates the database and loads the 113 real courses. The end should say `UniCircle is running on this computer`.

4. **Copy `deploy/.env` somewhere safe** (a password manager or USB stick). It is not on GitHub, on purpose. Without its `APP_KEY`, saved messages can never be read again.

## Part 2: email (10 min)

Students must confirm their university address, so the server has to send email. The simplest account is a Gmail made for the project.

1. In that Google account, turn on 2-Step Verification.
2. Create an app password at myaccount.google.com/apppasswords
3. Run `./unicircle email`, press Enter for the first two questions, then type the address and paste the app password.
4. Send the test email to your **@ua.edu.lb** address. If it lands in spam, tell students to look there.

## Part 3: public HTTPS address (10 min)

Tailscale Funnel gives a free, fixed address like `https://unicircle.your-name.ts.net`. It stays the same after a restart, which matters because the address is built into the app.

```sh
./unicircle online
```

1. Open the link it prints and sign in (a free account).
2. If it prints a second link, open it and approve Funnel.
3. It prints the public address, and sets the app to use it (`mobile/.env.local`).

A new address can take up to 10 minutes to work everywhere. Then check:

```sh
./unicircle status      # every line must say PASS
```

## Part 4: the app in Expo Go (5 min)

Good for you and for testing. The app now uses Expo SDK 58, because the Expo Go in the stores only opens the latest version.

```sh
cd mobile
npm install
npx expo start
```

Scan the QR code with a phone on the same Wi-Fi. If the university Wi-Fi blocks it, use a phone hotspot or `npx expo start --tunnel`. If Expo Go says the project is incompatible, update Expo Go in the store.

## Part 5: a real installed app

**Android (free).** One time only:

```sh
cd mobile
npx eas-cli@latest login        # free account at expo.dev
npx eas-cli@latest init
npx eas-cli@latest env:create --environment preview --name EXPO_PUBLIC_API_URL --value "https://YOUR-ADDRESS/api/v1" --visibility plaintext
```

Then, for every new version:

```sh
npx eas-cli@latest build -p android --profile preview
```

After the build it prints a link. Open it on any Android phone and install the APK. The build stops with a clear message if the server address is missing or not HTTPS.

**iPhone.** Apple does not allow installing an app freely:

| Way | Cost | Limits |
|---|---|---|
| Expo Go | Free | Needs `npx expo start` running on your laptop. Enough for the defense |
| Your Mac and Xcode: `npx expo run:ios --device --configuration Release` | Free | Your own iPhone only, and it stops opening after 7 days |
| Apple Developer Program, then an EAS build | $99 a year | Works for other students' iPhones |

## Every day

| Need | Command |
|---|---|
| Is it healthy? | `./unicircle status` |
| Start after pulling new code | `./unicircle start` |
| Something is wrong | `./unicircle logs` (or `logs app`, `logs scheduler`, `logs tunnel`) |
| Copy of the database now | `./unicircle backup` |
| Go back to a copy | `./unicircle restore FILE` |
| Test everything on a throwaway copy | `./unicircle check` |
| Load test on a throwaway copy | `./unicircle load 30 60` (30 students, 60 seconds) |
| Look at reports from students | `docker exec unicircle-app-1 php artisan reports:review` |
| Turn the public address off / stop everything | `./unicircle offline` / `./unicircle stop` |

`check` and `load` never touch the real data: they build a second copy, use it and delete it.

## The limits of a laptop

- **The app only works while the laptop is on, awake, online and Docker is running.** On a Mac, `caffeinate -dims` in a terminal keeps it awake while plugged in. In Docker Desktop, turn on "Start Docker Desktop when you sign in".
- The background jobs run every hour (not once a night), so a laptop that sleeps at night still catches up in the morning.
- Backups (the database, and the listing photos in `backups/photos`) are on the same laptop. Copy `deploy/backups` and `deploy/.env` somewhere else now and then.
- To move to a rented server later: install Docker there, copy the repo, `deploy/.env` and the last backup, run `./unicircle start`, then `./unicircle restore FILE` and `./unicircle online`. The code does not change, but the address does, so the app must be rebuilt.
