<?php
$host = "localhost";
$port = "5432";
$dbname = "parkir";
$user = "postgres";
$password = "lOIs.ad87";

$conn = pg_connect("host=$host port=$port dbname=$dbname user=$user password=$password");
if (!$conn) {
    die("Koneksi database gagal.");
}