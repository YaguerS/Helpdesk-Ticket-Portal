# Deployment Guide

## 🧩 Overview

This document describes how to deploy the Helpdesk Ticket Portal in a real small-office IT environment.

The system is designed for:
- Internal IT support workflows
- Small infrastructure (single server or LAN host)
- Apache + PHP stack
- No database dependency (file-based storage)

---

## 🖥 System Requirements

### Server Environment
- Linux server (Ubuntu / Debian recommended)
- Apache2 (or Nginx + PHP-FPM)
- PHP 8.0 or higher
- Write permissions for ticket storage directory

### Recommended PHP Extensions
- curl
- json
- mbstring

---

## 📦 Installation

### 1. Clone repository

git clone https://github.com/<your-user>/Helpdesk-Ticket-Portal.git  
cd Helpdesk-Ticket-Portal  

---

### 2. Create production configuration

cp config.example.php config.php  

Edit configuration:

DISCORD_WEBHOOK_URL = "https://discord.com/api/webhooks/XXXXX/XXXXX"

⚠️ Important:
- config.php MUST NOT be committed to Git
- It contains sensitive integration data

---

## 🌐 Web Server Deployment (Apache)

### 3. Move project to web root

sudo mv Helpdesk-Ticket-Portal /var/www/helpdesk  

or:

sudo cp -r Helpdesk-Ticket-Portal /var/www/helpdesk  

---

### 4. Set permissions

sudo chown -R www-data:www-data /var/www/helpdesk  
sudo chmod -R 755 /var/www/helpdesk  

If storage requires write access:

sudo chmod -R 775 /var/www/helpdesk/storage  

---

### 5. Apache virtual host (recommended)

Create config file:

sudo nano /etc/apache2/sites-available/helpdesk.conf  

Example:

<VirtualHost *:80>
    ServerName helpdesk.local
    DocumentRoot /var/www/helpdesk

    <Directory /var/www/helpdesk>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/helpdesk_error.log
    CustomLog ${APACHE_LOG_DIR}/helpdesk_access.log combined
</VirtualHost>

Enable site:

sudo a2ensite helpdesk.conf  
sudo systemctl reload apache2  

---

## 🔄 Verification

1. Open browser:
http://server-ip/

2. Submit a test ticket

3. Confirm:
- Ticket saved in /storage
- Discord webhook triggered
- No Apache errors

Check logs:

sudo tail -f /var/log/apache2/helpdesk_error.log  

---

## 🔐 Security Considerations

### Mandatory
- Never expose config.php
- Add config files to .gitignore
- Disable directory listing:

Options -Indexes

---

### Recommended
- Enable HTTPS (Let’s Encrypt)
- Restrict access to internal network
- Validate all user input

---

## 🧠 Operational Notes

- File-based storage reduces system complexity
- Webhook provides real-time notifications
- No database simplifies deployment and recovery

---

## ⚠️ Known Failure Points

- Incorrect file permissions
- Misconfigured Apache vhost
- Invalid webhook URL
- Disk space exhaustion

---

## 🔧 Maintenance

### Logs
sudo journalctl -u apache2  

### Backup
tar -czf helpdesk-backup.tar.gz /var/www/helpdesk  

---

## 📌 Summary

This deployment is optimized for:
- reliability over complexity
- fast recovery
- small IT environments
- minimal maintenance overhead
