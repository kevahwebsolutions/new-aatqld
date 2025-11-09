@echo off
"C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS aat_booking_system;"
"C:\xampp\mysql\bin\mysql.exe" -u root aat_booking_system < database/schema.sql