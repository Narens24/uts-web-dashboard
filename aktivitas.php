<?php
INCLUDE 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$session_id = session_id();
$halaman = basename($_SERVER['PHP_SELF']);

$stmt = mysqli_prepare(
    $koneksi,
    "INSERT INTO aktivitas (session_id, halaman)
    VALUES (?, ?)"
);

mysqli_stmt_bind_param($stmt, "ss", $session_id, $halaman);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);
?>