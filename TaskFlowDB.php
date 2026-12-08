<?php
// Shared database connection; credentials are provided by the web-server environment.
$servername = getenv('TASKFLOW_DB_HOST') ?: 'localhost';
$username = getenv('TASKFLOW_DB_USER');
$password = getenv('TASKFLOW_DB_PASSWORD');
$database = getenv('TASKFLOW_DB_NAME') ?: 'taskflow';

if ($username === false || $username === '' || $password === false || $password === '') {
    throw new RuntimeException(
        'Database credentials are not configured. Set TASKFLOW_DB_USER and TASKFLOW_DB_PASSWORD.'
    );
}

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    throw new RuntimeException('Database connection failed: ' . $conn->connect_error);
}
?>
