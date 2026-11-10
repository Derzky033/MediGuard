# MediGuard
### Healthcare Information Security and Patient Records Management System

MediGuard is a web-based healthcare information system designed to help manage patient records and protect sensitive healthcare information. It provides an organized platform for healthcare personnel to access and manage medical information based on their assigned roles.

---

## Project Overview

| Information | Details |
|---|---|
| Project Name | MediGuard |
| Project Type | Web-Based System |
| Subject | IAS 1 Final Project |
| Database | MySQL / MariaDB |
| Local Server | Apache (XAMPP) |

## Features

- Patient Record Management
- Secure User Authentication
- Role-Based Access Control
- User Account Management
- Medical Information Management
- Secure Session Management
- Password Protection
- Every users can change their password

## Technologies Used

### Use this command in terminal to commit and push

##### cd ~/Desktop/mediguard-repo
##### git checkout v2
##### HT=/Applications/XAMPP/xamppfiles/htdocs
##### rsync -av --exclude='.git' --exclude='.DS_Store' \
##### --exclude='config/db.php' --exclude='config/mail.php' \
##### --exclude='uploads/avatars/*' --exclude='storage/*' \
#####  "$HT/mediguard_v2/" ./
##### git status
##### git add -A
##### git commit -m "Add profile picture, recovery email verification, forgot password, role management, activity charts, audit bulk delete"
##### git push origin v2



## Technologies Used

- PHP
- MySQL / MariaDB
- HTML5
- CSS3
- JavaScript
- Apache
- XAMPP

## System Users

| User Role | Access |
|---|---|
| Administrator | System management |
| Doctor | Medical information |
| Nurse | Patient information |
| Medical Records Officer | Patient records |
| Patient | Authorized patient services |

## Installation Guide

1. Install [XAMPP](https://www.apachefriends.org/).
2. Copy the MediGuard folder into the `htdocs` directory.
3. Start Apache and MySQL.
4. Open phpMyAdmin.
5. Import `database/migration_v2.sql`.
6. Configure the database connection in `config/db.php`.
7. Open your browser and visit:

   `http://localhost/mediguard_v2/`

## Project Purpose

The project aims to demonstrate how information security principles can be applied to healthcare systems through authentication, access control, and organized patient record management.

## Developers

###  Leader: Morales, Derick
### Member: Magallanes, Jeannekim
###         Ponayo, Lemeul
###         Salinel, Reneboy
###         Rosqueta, Vince
###         Recto, Jeo Paul
###         Samar, Micheal


**MediGuard – IAS 1 Final Project**

Developed for academic purposes.

##### Proff. Kyle Almenanza
---
