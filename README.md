# GSMSERVER ENTERPRISE (V2.6)

**Enterprise-Grade License Management & Security SaaS Architecture**

Built with Laravel 12, PHP 8.4, and Livewire 4.2 (Volt API), GSMSERVER ENTERPRISE is a high-performance "Cyber-SaaS" platform designed for secure software distribution and automated seller management.

## 🚀 Core Architecture

### 1. Quad-Lock Security Protocol
Implemented via the `SentinelGuard` middleware, every API request is validated against four security tiers:
- **Domain Lock:** Origin verification ensures requests come from authorized hostnames.
- **License AES-256:** Cryptographic validation of `LIC-` keys.
- **API Secret (Bearer):** Secondary `SEC-` token validation for each node.
- **IP Lock:** Hardware-level IP pinning to prevent session hijacking.

### 2. Fraud Detection & Telegram Automation
Real-time breach monitoring powered by `FraudService`:
- **Auto-Suspension:** Mismatched credentials trigger immediate license termination.
- **Telegram Alerts:** High-priority notifications pushed to admins via `longman/telegram-bot`.
- **Administrative Control:** Inline buttons for [✅ Forgive] [❌ Ban] directly within Telegram.
- **Breach Logs:** Full header trace and Geo-IP data stored for forensic audit.

### 3. Automated SaaS Engine
- **Webhook Integration:** Seamless Stripe handlers for automated purchasing.
- **Key Generation:** Auto-generation of unique `LIC-` and `SEC-` keys upon payment.
- **Wallet Protocol:** Automated 70/30 seller balance distribution (Available vs Pending).
- **Email Dispatch:** Automated delivery of credentials via optimized security templates.

### 4. "Cyber-SaaS" Design System
High-fidelity frontend featuring:
- **Theme:** Ultra-dark mode (#050505) with Neon Red (#FF003C) accents.
- **Visuals:** Glassmorphism, 25px backdrop blurs, and neon-glow border states.
- **Layout:** 12x12 Bento Grid architecture for all dashboards.
- **Animations:** GSAP-powered parallax backgrounds and staggered element reveals.

## 🛠 Tech Stack

- **Backend:** Laravel 12, PHP 8.4 (Property Hooks, Asymmetric Visibility).
- **Frontend:** Livewire 4.2 (Volt, Islands), Tailwind CSS 4.0, GSAP 3.12.
- **Database:** PostgreSQL with optimized schema for balance segregation.
- **Security:** AES-256-CBC Encryption, Quad-Lock Middleware.

## 📦 Installation

1. **Clone & Environment:**
   ```bash
   composer install
   npm install
   cp .env.example .env
   ```

2. **Database Migration:**
   ```bash
   php artisan migrate --seed
   ```

3. **Asset Compilation:**
   ```bash
   npm run build
   ```

4. **Security Keys:**
   Ensure `TELEGRAM_BOT_TOKEN` and `TELEGRAM_ADMIN_CHAT_ID` are configured in `.env` for breach alerts.

## 🛡 Security Dashboard

- **Admin Panel:** Live Breach Terminal, Global Kill Switch, and Settlement Manager.
- **User Panel:** 30-Day Cooldown on Origin updates, Dynamic API Documentation (PHP, Python, Node).

---
© 2026 GSMSERVER ENTERPRISE • Hyper-Security Protocol Verified
