<?php
// db_connect.php — Secure SQL Server connection
// !! In production, move credentials to a .env file or environment variables !!

$serverName = "DESKTOP-LN70SB9\\SQLEXPRESS"; // Your SQL Server instance
$database   = "movie_db";
$uid        = "";          // Windows Auth: leave blank. SQL Auth: add username
$pwd        = "";          // Windows Auth: leave blank. SQL Auth: add password

try {
    $dsn = "sqlsrv:Server=$serverName;Database=$database;TrustServerCertificate=true";
    $pdo = new PDO($dsn, $uid ?: null, $pwd ?: null);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Log error server-side; never expose details to the browser
    error_log('[CineVerse DB Error] ' . $e->getMessage());
    http_response_code(503);
    // Show a clean error page instead of raw exception
    include_once 'error.php';
    exit;
}