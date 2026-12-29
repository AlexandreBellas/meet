<h1 align="center">
    <br>
    <a href="https://meet.alebatistella.com">
        <img src="docs/images/logo.png" alt="meet" width="150">
    </a>
    <br>
    meet
    <br>
</h1>

<h4 align="center">
    A self-hosted page for scheduling meetings with Alexandre Batistella.
</h4>

<p align="center">
  <img alt="License" src="https://img.shields.io/github/license/AlexandreBellas/meet?style=for-the-badge">
  <a href="https://meet.alebatistella.com">
    <img alt="Live site" src="https://img.shields.io/badge/live-meet.alebatistella.com-4F46E5?style=for-the-badge">
  </a>
</p>

<p align="center">
  <a href="#about-this-fork">About this fork</a> •
  <a href="#features">Features</a> •
  <a href="#quick-start">Quick Start</a> •
  <a href="#installation">Installation</a> •
  <a href="#license">License</a>
</p>

---

This repository is a fork of [Easy!Appointments](https://github.com/alextselegidis/easyappointments), the open-source scheduler by [Alex Tselegidis](https://github.com/alextselegidis). The upstream project site is [https://easyappointments.org](https://easyappointments.org).

The live site is [https://meet.alebatistella.com](https://meet.alebatistella.com).

---

![Meeting types](docs/images/meeting-types.png)

![Time slots](docs/images/time-slots.png)

## About this fork

**meet** keeps the Easy!Appointments booking engine and changes the public booking flow for one host.

This fork adds:

- Redesigned Calendly-style public booking pages
- Google Calendar invitations sent to the guest by email
- Localized public page titles
- Booking abuse protection, including per-email, per-IP, and daily limits, request throttling, a REST API toggle, and login lockout
- Link previews that use the company logo
- Automated deploy to the live site

---

## ✨ Features

Built to support a wide range of scheduling needs:

- Appointment and customer management
- Service and provider organization
- Working plans and booking rules
- Google Calendar synchronization
- Email notification system
- Multi-language interface
- Self-hosted deployment
- Active open-source community

---

## ⚡ Quick Start (Development)

Clone and run the project locally using the provided Docker Compose environment:

```bash
# Clone the repository
git clone https://github.com/AlexandreBellas/meet.git

# Navigate into the project
cd meet

# Start the Docker environment
docker compose up
```

Then open a second terminal and enter the application container:

```bash
docker compose exec php-fpm bash
```

Inside the container, install dependencies:

```bash
npm install && composer install
```

Start the development watcher:

```bash
npm start
```

Build production assets:

```bash
npm run build
```

> Note: Works on Windows (WSL recommended), macOS, and Linux using Docker Compose.

---

## 🏗️ Installation (Production)

### Requirements

- Apache or Nginx
- PHP 8.3
- MySQL database

### Steps

1. Create a database (or use an existing one)
2. Upload the application files to your server
3. Ensure the `storage` directory is writable
4. Rename `config-sample.php` to `config.php`
5. Update configuration values
6. Open the application in your browser and follow the setup wizard

Once completed, the system is ready to use.

### Deploy

The live site is deployed by GitHub Actions. On every push to `main`, the workflow builds the app, runs PHPUnit, uploads one zip over SCP, and unpacks it over SSH on shared hosting. FTP is not used.

The workflow reads repository secrets by name: `DB_HOST`, `DB_NAME`, `DB_USERNAME`, `DB_PASSWORD`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `SSH_REMOTE_HOST`, `SSH_REMOTE_USER`, `SSH_REMOTE_PASSWORD`, `SSH_REMOTE_PORT`, `SSH_REMOTE_PATH`, and the optional `PHP_BIN`. Secret values are not stored in this repository.

After the new files are published, the same deploy runs database migrations. A failed migration fails the deploy job.

Google Calendar sync runs from cron every 10 minutes:

```bash
php index.php console sync
```

More detail is in [docs/deploy-hostinger.md](docs/deploy-hostinger.md).

---

## 📚 Resources

- Live site: [https://meet.alebatistella.com](https://meet.alebatistella.com)
- This repository: [https://github.com/AlexandreBellas/meet](https://github.com/AlexandreBellas/meet)
- Upstream project: [https://github.com/alextselegidis/easyappointments](https://github.com/alextselegidis/easyappointments)
- Upstream website: [https://easyappointments.org](https://easyappointments.org)
- Upstream issues: [https://github.com/alextselegidis/easyappointments/issues](https://github.com/alextselegidis/easyappointments/issues)
- Upstream support group: [https://groups.google.com/forum/#!forum/easy-appointments](https://groups.google.com/forum/#!forum/easy-appointments)
- Upstream Discord: [https://discord.com/invite/UeeSkaw](https://discord.com/invite/UeeSkaw)

---

## 📜 License

- Code: GPL v3.0
- Content: CC BY 3.0

Easy!Appointments is copyright Alex Tselegidis and is distributed under the GNU General Public License v3.0. This fork keeps that license.

---

## 👤 Author

Easy!Appointments was created by Alex Tselegidis.

- Website: [https://alextselegidis.com](https://alextselegidis.com)
- GitHub: [https://github.com/alextselegidis](https://github.com/alextselegidis)
- Twitter: [https://twitter.com/AlexTselegidis](https://twitter.com/AlexTselegidis)

---

## 🔥 More Projects

- [Plainpad · Self-Hosted Note Taking](https://github.com/alextselegidis/plainpad)
- [Clientverse · CRM Application](https://github.com/alextselegidis/clientverse)
- [Timecrack · Time Tracking](https://github.com/alextselegidis/timecrack)
