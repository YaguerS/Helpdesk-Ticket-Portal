# Architecture Overview

## 🧩 Type

Monolithic PHP application for internal IT support.

---

## 🧱 Components

### Frontend
- HTML ticket form
- Basic validation

### Backend (PHP)
- Ticket processing
- Input validation
- File storage handling
- Webhook trigger

### Storage
- File-based (JSON/text)
- No database dependency

### Notifications
- Discord webhook integration

---

## 🔄 Flow

User → Web Form → PHP Handler → Storage → Discord Webhook

---

## 🔐 Security

- No hardcoded secrets
- External config file
- Input validation required

---

## 📌 Design Philosophy

- Simplicity over complexity
- Maintainability over scale
- Real-world usability
