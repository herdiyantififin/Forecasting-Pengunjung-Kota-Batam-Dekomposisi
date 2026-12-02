<?php
include('db.php');

// Mengambil data forecasting
$sql = "SELECT waktu, pengunjung, MA, CMA, X, X2, XY, CMAT, CF, SI, Forecast, Error, ABSE, AF2 FROM forecasting";
$result = $conn->query($sql);

// Mengambil nilai untuk perhitungan total
$sql_sums = "SELECT SUM(pengunjung) AS total_pengunjung, SUM(X) AS total_X, 
    SUM(X2) AS total_X2, SUM(XY) AS total_XY, COUNT(*) AS total_data 
    FROM forecasting";
$sums_result = $conn->query($sql_sums);

// Periksa apakah query berhasil
if ($sums_result && $sums = $sums_result->fetch_assoc()) {
    $total_pengunjung = $sums['total_pengunjung'];
    $total_X = $sums['total_X'];
    $total_X2 = $sums['total_X2'];
    $total_XY = $sums['total_XY'];
    $total_data = $sums['total_data'];

    // Perhitungan nilai a dan b
    $denominator = ($total_data * $total_X2) - pow($total_X, 2);
    if ($denominator != 0) {
        $a = ($total_pengunjung * $total_X2 - $total_X * $total_XY) / $denominator;
        $b = ($total_data * $total_XY - $total_X * $total_pengunjung) / $denominator;
    } else {
        $a = 0;
        $b = 0;
        echo "Error: Pembagi bernilai nol. Periksa data di database.<br>";
    }

    // Query untuk menghitung total AF2 dan ABSE
    $sql_error = "SELECT SUM(AF2) AS total_af2, SUM(ABSE) AS total_abse FROM forecasting";
    $error_result = $conn->query($sql_error);
    if ($error_result && $error = $error_result->fetch_assoc()) {
        $total_af2 = $error['total_af2'];
        $total_abse = $error['total_abse'];

        // Perhitungan MSE dan MAPE
        $mse = $total_data > 0 ? $total_af2 / $total_data : 0;
        $mape = $total_data > 0 ? ($total_abse * 100) / $total_data : 0;
    } else {
        $total_af2 = $total_abse = $mse = $mape = 0;
    }
} else {
    echo "Tidak ada data untuk perhitungan.<br>";
    $a = $b = $total_data = $total_af2 = $total_abse = $mse = $mape = 0;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perhitungan Forecasting</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
    <style>
        .navbar { margin-bottom: 20px; background-color: #343a40; }
        .navbar .navbar-brand, .navbar .nav-link {
            color: white;
        }
        .navbar .nav-link:hover {
            color: #ccc;
        }
        .table th, .table td { text-align: center; }
        .table-container {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }
        .card {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <a class="navbar-brand" href="#">Forecasting</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ml-auto">
                <li class="nav-item">
                    <a class="nav-link" href="tambah_data.php">Tambah Data</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="forecasting.php">Lihat Peramalan</a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="container mt-5">
        <h2 class="text-center">Perhitungan Forecasting Pengunjung Kota Batam</h2>

        <!-- Menampilkan informasi perhitungan Total -->
        <div class="card">
            <div class="card-header">
                <h4>Informasi Data</h4>
            </div>
            <div class="card-body">
                <p><strong>Total Data:</strong> <?= $total_data ?></p>
                <p><strong>Total Pengunjung:</strong> <?= $total_pengunjung ?></p>
                <p><strong>Total X:</strong> <?= $total_X ?></p>
                <p><strong>Total X2:</strong> <?= $total_X2 ?></p>
                <p><strong>Total XY:</strong> <?= $total_XY ?></p>
            </div>
        </div>

        <!-- Menampilkan hasil perhitungan a dan b -->
        <div class="card">
            <div class="card-header">
                <h4>Perhitungan Nilai a dan b</h4>
            </div>
            <div class="card-body">
                <p><strong>a:</strong> <?= number_format($a, 4, '.', '') ?></p>
                <p><strong>b:</strong> <?= number_format($b, 4, '.', '') ?></p>
            </div>
        </div>

        <!-- Tabel Hasil Forecasting -->
        <h4 class="mt-4 text-center">Data Forecasting</h4>
        <div class="table-container">
            <table class="table table-bordered mt-4">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengunjung</th>
                        <th>MA</th>
                        <th>CMA</th>
                        <th>X</th>
                        <th>X2</th>
                        <th>XY</th>
                        <th>CMAT</th>
                        <th>CF</th>
                        <th>SI</th>
                        <th>Forecast</th>
                        <th>Error</th>
                        <th>ABSE</th>
                        <th>AF2</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()) { ?>
                        <tr>
                            <td><?= $row['waktu'] ?></td>
                            <td><?= number_format($row['pengunjung'], 4, '.', '') ?></td>
                            <td><?= number_format($row['MA'], 4, '.', '') ?></td>
                            <td><?= number_format($row['CMA'], 4, '.', '') ?></td>
                            <td><?= number_format($row['X'], 4, '.', '') ?></td>
                            <td><?= number_format($row['X2'], 4, '.', '') ?></td>
                            <td><?= number_format($row['XY'], 4, '.', '') ?></td>
                            <td><?= number_format($row['CMAT'], 4, '.', '') ?></td>
                            <td><?= number_format($row['CF'], 4, '.', '') ?></td>
                            <td><?= number_format($row['SI'], 4, '.', '') ?></td>
                            <td><?= number_format($row['Forecast'], 4, '.', '') ?></td>
                            <td><?= number_format($row['Error'], 4, '.', '') ?></td>
                            <td><?= number_format($row['ABSE'], 4, '.', '') ?></td>
                            <td><?= number_format($row['AF2'], 4, '.', '') ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <!-- Hasil Perhitungan Error -->
        <div class="card mt-4">
            <div class="card-header text-center">
                <h5>Hasil Perhitungan Error</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="alert alert-primary text-center">
                            <h6><strong>MSE</strong></h6>
                            <p class="mb-0"><?= number_format($mse, 4, '.', '') ?></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="alert alert-success text-center">
                            <h6><strong>MAPE</strong></h6>
                            <p class="mb-0"><?= number_format($mape, 4, '.', '') ?>%</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>

</body>
</html>

<?php $conn->close(); ?>
