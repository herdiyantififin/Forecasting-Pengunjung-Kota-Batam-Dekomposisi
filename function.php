<?php

// Fungsi untuk menghubungkan ke database
function getDatabaseConnection() {
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "forecasting";

    // Membuat koneksi
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Mengecek koneksi
    if ($conn->connect_error) {
        die("Koneksi gagal: " . $conn->connect_error);
    }
    return $conn;
}

// Fungsi untuk menghitung nilai 'a' dan 'b'
function calculateAandB($sums) {
    // Menghitung pembagi untuk 'a' dan 'b'
    $denominator_a = ($sums['total_data'] * $sums['total_X2'] - pow($sums['total_X'], 2));
    $denominator_b = ($sums['total_data'] * $sums['total_X2'] - pow($sums['total_X'], 2));

    // Cek apakah pembagi tidak nol
    if ($denominator_a != 0 && $denominator_b != 0) {
        $a = ($sums['total_pengunjung'] * $sums['total_X2'] - $sums['total_X'] * $sums['total_XY']) / $denominator_a;
        $b = ($sums['total_data'] * $sums['total_XY'] - $sums['total_X'] * $sums['total_pengunjung']) / $denominator_b;
        return ['a' => $a, 'b' => $b];
    } else {
        // Tampilkan pesan error jika pembagi nol
        return ['a' => 0, 'b' => 0];
    }
}

// Fungsi untuk mengambil data dari database
function getDataFromDatabase($conn) {
    $sql = "SELECT * FROM forecasting";
    $result = $conn->query($sql);
    return $result;
}

// Fungsi untuk mengambil hasil perhitungan forecasting berdasarkan data
function getForecastingData($conn) {
    $sql = "SELECT * FROM forecasting ORDER BY waktu DESC LIMIT 4";
    $result = $conn->query($sql);
    return $result;
}