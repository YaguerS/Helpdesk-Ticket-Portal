# Helpdesk Ticket Portal

## 📌 Overview

Helpdesk Ticket Portal is a lightweight internal incident management system developed during a real IT technician internship at UGT Castilla-La Mancha.

It was designed to replace informal support requests (walk-ins, messages, verbal reports) with a structured ticket logging system for a small office environment (~10 users, ~30 PCs).

The system allows users to submit incident reports through a web interface, which are then stored locally and forwarded to a Discord channel via webhook for fast technician notification.

---

## 🎯 Problem

Before this system existed:

- Support requests were untracked and inconsistent
- No centralized history of incidents
- No visibility on recurring issues
- No audit trail for IT interventions
- Slow response coordination between users and IT support

This created operational inefficiency in daily IT support tasks.

---

## 💡 Solution

A lightweight PHP-based ticketing system:

- Web-based ticket submission form
- Local storage of incidents
- Discord webhook integration for real-time alerts
- Simple file-based architecture (no database dependency)

Focus:
- fast deployment
- minimal infrastructure
- reliability in small office environments

---

## 🧱 Architecture

See: [`docs/Architecture.md`](docs/Architecture.md)

---

## 🛠 Tech Stack

- PHP
- Apache
- HTML / CSS
- JavaScript
- File-based storage
- Discord Webhooks

---

## 🚀 Setup Instructions

See: [`docs/Deployment.md`](docs/Deployment.md)

---

## 🔐 Security Considerations

- Webhook URL is NOT hardcoded
- Uses config.example.php for safe configuration
- Separation of configuration and logic
- No secrets committed to repo

---

## 📚 Lessons Learned

See: [`docs/Lessons-Learned.md`](docs/Lessons-Learned.md)

---

## 📌 Status

✔ Functional  
✔ Real-world usage  
🟡 Portfolio optimization in progress
