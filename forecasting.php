<?php
include('db.php');

// Ambil nilai a dan b dari database
$sql_sums = "SELECT SUM(pengunjung) AS total_pengunjung, SUM(X) AS total_X, SUM(X2) AS total_X2, SUM(XY) AS total_XY, COUNT(*) AS total_data FROM forecasting";
$sums_result = $conn->query($sql_sums);
$sums = $sums_result->fetch_assoc();

if ($sums['total_data'] > 0) {
    $denominator = ($sums['total_data'] * $sums['total_X2'] - pow($sums['total_X'], 2));
    if ($denominator != 0) {
        $a = ($sums['total_pengunjung'] * $sums['total_X2'] - $sums['total_X'] * $sums['total_XY']) / $denominator;
        $b = ($sums['total_data'] * $sums['total_XY'] - $sums['total_X'] * $sums['total_pengunjung']) / $denominator;
    } else {
        $a = $b = 0; // Default jika tidak bisa dihitung
    }
} else {
    echo "Tidak ada data untuk perhitungan nilai a dan b.";
    exit();
}

// Ambil data terakhir untuk memulai perhitungan forecasting
$sql_last = "SELECT * FROM forecasting ORDER BY waktu DESC LIMIT 1";
$last_result = $conn->query($sql_last);
if ($last_result->num_rows == 0) {
    echo "Tidak ada data untuk melakukan forecasting.";
    exit();
}
$last_data = $last_result->fetch_assoc();

// Variabel untuk hasil forecasting
$forecast_results = [];
$total_forecast_months = 12; // Jumlah bulan untuk forecasting (diubah menjadi 12 bulan)

// Mulai perhitungan forecasting untuk 12 bulan ke depan
for ($i = 1; $i <= $total_forecast_months; $i++) {
    $waktu_baru = date('Y-m-d', strtotime("+{$i} month", strtotime($last_data['waktu'])));

    // Hitung nilai X, X2, XY
    $X = $last_data['X'] + $i;
    $X2 = pow($X, 2);
    $XY = $X * $last_data['pengunjung'];

    // Hitung nilai SI berdasarkan bulan
    $month = (int) date('n', strtotime($waktu_baru));
    switch ($month) {
        case 1: $SI = 1.2437; break; // Januari
        case 2: $SI = 1.0580; break; // Februari
        case 3: $SI = 1.0139; break; // Maret
        case 4: $SI = 0.3639; break; // April
        case 5: $SI = 0.7714; break; // Mei
        case 6: $SI = 1.1226; break; // Juni
        case 7: $SI = 0.5374; break; // Juli
        case 8: $SI = 1.0900; break; // Agustus
        case 9: $SI = 1.0944; break; // September
        case 10: $SI = 1.0208; break; // Oktober
        case 11: $SI = 1.1233; break; // November
        case 12: $SI = 1.5607; break; // Desember
        default: $SI = 1; break;  // Nilai default
    }

    // Hitung nilai CMAT, CMA, CF, Forecast
    $CMAT = $a + ($b * $X);
    $CMA = ($last_data['MA'] + $CMAT) / 2;
    $CF = ($CMA == 0) ? 0 : $CMA / $CMAT; // Hindari pembagian nol
    $Forecast = $CMAT + $CF + $SI + 1;

    // Simpan hasil ke array
    $forecast_results[] = [
        'waktu' => $waktu_baru,
        'pengunjung' => null, // Tidak ada data pengunjung
        'MA' => $last_data['MA'], 
        'CMA' => $CMA,
        'X' => $X,
        'X2' => $X2,
        'XY' => $XY,
        'CMAT' => $CMAT,
        'CF' => $CF,
        'SI' => $SI,
        'Forecast' => $Forecast,
        'Error' => null,
        'ABSE' => null,
        'AF2' => null
    ];
}

// Data untuk grafik
$chart_labels = [];
$chart_actual = [];
$chart_forecast_labels = [];
$chart_forecast = [];

// Data dari database untuk grafik (data pengunjung aktual)
$sql_chart = "SELECT waktu, pengunjung FROM forecasting ORDER BY waktu";
$chart_result = $conn->query($sql_chart);
if ($chart_result->num_rows > 0) {
    while ($row = $chart_result->fetch_assoc()) {
        $chart_labels[] = $row['waktu'];  // Waktu dari data pengunjung aktual
        $chart_actual[] = $row['pengunjung'];  // Data pengunjung aktual
    }
}

// Tambahkan hasil forecasting ke grafik (sesuai waktu forecasting)
foreach ($forecast_results as $result) {
    $chart_forecast_labels[] = $result['waktu'];  // Waktu dari hasil forecast
    $chart_forecast[] = $result['Forecast'];  // Nilai forecast
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peramalan Forecasting Pengunjung Kota Batam</title>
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
            justify-content: center; /* Center the table horizontally */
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
                    <a class="nav-link" href="index.php">Lihat Data</a>
                </li>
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
        <h2 class="text-center">Hasil Forecasting Pengunjung Kota Batam</h2>

        <!-- Tabel Hasil Perhitungan Lengkap -->
        <div class="table-container">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>MA</th>
                        <th>CMA</th>
                        <th>X</th>
                        <th>X2</th>
                        <th>XY</th>
                        <th>CMAT</th>
                        <th>CF</th>
                        <th>SI</th>
                        <th>Forecast</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    foreach ($forecast_results as $result) {
                        echo "<tr>
                            <td>{$result['waktu']}</td>
                            <td>{$result['MA']}</td>
                            <td>{$result['CMA']}</td>
                            <td>{$result['X']}</td>
                            <td>{$result['X2']}</td>
                            <td>{$result['XY']}</td>
                            <td>{$result['CMAT']}</td>
                            <td>{$result['CF']}</td>
                            <td>{$result['SI']}</td>
                            <td>{$result['Forecast']}</td>
                        </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <!-- Tabel Hasil Forecast Sederhana -->
        <div class="table-container">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Forecast</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    foreach ($forecast_results as $result) {
                        echo "<tr><td>{$result['waktu']}</td><td>{$result['Forecast']}</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <!-- Grafik Forecasting -->
        <h4 class="text-center mt-5">Grafik Data Pengunjung dan Forecasting</h4>
        <div class="chart-container">
            <canvas id="forecastChart"></canvas>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const ctx = document.getElementById('forecastChart').getContext('2d');
        const forecastChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_merge($chart_labels, $chart_forecast_labels)) ?>,  // Gabungkan waktu aktual dan waktu forecasting
                datasets: [
                    {
                        label: 'Data Pengunjung Aktual',
                        data: <?= json_encode($chart_actual) ?>,  // Data pengunjung aktual
                        borderColor: 'rgba(75, 192, 192, 1)',
                        backgroundColor: 'rgba(75, 192, 192, 0.2)',
                        borderWidth: 2,
                        fill: false,
                        tension: 0.4
                    },
                    {
                        label: 'Data Forecasting',
                        data: <?= json_encode(array_pad([], count($chart_labels), null)) ?>.concat(<?= json_encode($chart_forecast) ?>),
                        borderColor: 'rgba(255, 99, 132, 1)',
                        backgroundColor: 'rgba(255, 99, 132, 0.2)',
                        borderWidth: 2,
                        fill: false,
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' }
                },
                scales: {
                    x: {
                        title: { display: true, text: 'Waktu' }
                    },
                    y: {
                        title: { display: true, text: 'Jumlah Pengunjung' }
                    }
                }
            }
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>