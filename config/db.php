<?php
// Edit these if your XAMPP MySQL root password is not empty.
const DB_HOST='localhost', DB_NAME='mediguard', DB_USER='root', DB_PASS='';
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self'");
try{
  $pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
}catch(PDOException $e){
  http_response_code(500);
  exit('Database unavailable. Start MySQL in XAMPP and import database/mediguard.sql in phpMyAdmin.');
}
