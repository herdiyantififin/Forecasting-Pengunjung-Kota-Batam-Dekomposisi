<?php
include('db.php');

// Hitung nilai a dan b
$sql_sums = "SELECT SUM(pengunjung) AS total_pengunjung, SUM(X) AS total_X, SUM(X2) AS total_X2, SUM(XY) AS total_XY, COUNT(*) AS total_data FROM forecasting";
$sums_result = $conn->query($sql_sums);
$sums = $sums_result->fetch_assoc();

if ($sums['total_data'] > 0) {
    $denominator = ($sums['total_data'] * $sums['total_X2'] - pow($sums['total_X'], 2));
    if ($denominator != 0) {
        $a = ($sums['total_pengunjung'] * $sums['total_X2'] - $sums['total_X'] * $sums['total_XY']) / $denominator;
        $b = ($sums['total_data'] * $sums['total_XY'] - $sums['total_X'] * $sums['total_pengunjung']) / $denominator;
    } else {
        $a = $b = 0;
    }
} else {
    $a = $b = 0;
}

// Tambah Data Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_GET['edit'])) {
    $waktu = $_POST['waktu'];
    $pengunjung = $_POST['pengunjung'];

    $sql_last = "SELECT * FROM forecasting ORDER BY waktu DESC LIMIT 1";
    $last_result = $conn->query($sql_last);
    $last_data = $last_result->fetch_assoc();

    // Hitung nilai kolom lainnya
    $X = $last_data ? $last_data['X'] + 1 : 1;
    $X2 = pow($X, 2);
    $XY = $X * $pengunjung;

    // Hitung MA
    $sql_last_four = "SELECT pengunjung FROM forecasting ORDER BY waktu DESC LIMIT 4";
    $last_four_result = $conn->query($sql_last_four);
    $total_pengunjung = 0;
    $count = 0;
    while ($row = $last_four_result->fetch_assoc()) {
        $total_pengunjung += $row['pengunjung'];
        $count++;
    }
    $MA = ($count === 4) ? $total_pengunjung / 4 : 0;

    // CMA, CMAT, CF, Forecast
    $CMAT = $a + ($b * $X);
    $CMA = ($MA + ($last_data ? $last_data['MA'] : $MA)) / 2;
    $CF = ($CMA == 0) ? 0 : $CMA / $CMAT;

    // Nilai SI berdasarkan bulan
    $month = (int) date('n', strtotime($waktu));
    $nilai_si = [
        1 => 1.2437, 2 => 1.0580, 3 => 1.0139, 4 => 0.3639,
        5 => 0.7714, 6 => 1.1226, 7 => 0.5374, 8 => 1.0900,
        9 => 1.0944, 10 => 1.0208, 11 => 1.1233, 12 => 1.5607
    ];
    $SI = $nilai_si[$month] ?? 1;

    // Forecast, Error, ABSE, AF2
    $Forecast = $CMAT + $CF + $SI + 1;
    $Error = $pengunjung - $Forecast;
    $ABSE = abs($Error) / $pengunjung;
    $AF2 = pow($Error, 2);

    // Insert data ke database
    $sql_insert = "INSERT INTO forecasting (waktu, pengunjung, MA, CMA, X, X2, XY, CMAT, CF, SI, Forecast, Error, ABSE, AF2)
                   VALUES ('$waktu', '$pengunjung', '$MA', '$CMA', '$X', '$X2', '$XY', '$CMAT', '$CF', '$SI', '$Forecast', '$Error', '$ABSE', '$AF2')";
    if ($conn->query($sql_insert)) {
        echo "<div class='alert alert-success'>Data berhasil ditambahkan!</div>";
    } else {
        echo "<div class='alert alert-danger'>Gagal menambahkan data: " . $conn->error . "</div>";
    }
}

// Edit Data
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];

    // Ambil data untuk di-edit
    $sql_edit = "SELECT * FROM forecasting WHERE id = $id";
    $edit_result = $conn->query($sql_edit);
    $edit_data = $edit_result->fetch_assoc();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $waktu = $_POST['waktu'];
        $pengunjung = $_POST['pengunjung'];

        // Hitung nilai kolom lainnya setelah update
        $X = $edit_data['X'];
        $X2 = pow($X, 2);
        $XY = $X * $pengunjung;

        // Hitung ulang MA
        $sql_last_four = "SELECT pengunjung FROM forecasting WHERE id != $id ORDER BY waktu DESC LIMIT 4";
        $last_four_result = $conn->query($sql_last_four);
        $total_pengunjung = 0;
        $count = 0;
        while ($row = $last_four_result->fetch_assoc()) {
            $total_pengunjung += $row['pengunjung'];
            $count++;
        }
        $MA = ($count === 4) ? $total_pengunjung / 4 : 0;

        // CMA, CMAT, CF, Forecast
        $CMAT = $a + $b * $X;
        $CMA = ($MA + $edit_data['MA']) / 2;
        $CF = ($CMA == 0) ? 0 : $CMA / $CMAT;

        // Nilai SI berdasarkan bulan
        $month = (int) date('n', strtotime($waktu));
        $nilai_si = [
            1 => 1.2437, 2 => 1.0580, 3 => 1.0139, 4 => 0.3639,
            5 => 0.7714, 6 => 1.1226, 7 => 0.5374, 8 => 1.0900,
            9 => 1.0944, 10 => 1.0208, 11 => 1.1233, 12 => 1.5607
        ];
        $SI = $nilai_si[$month] ?? 1;

        // Forecast, Error, ABSE, AF2
        $Forecast = $CMAT + $CF + $SI + 1;
        $Error = $pengunjung - $Forecast;
        $ABSE = abs($Error) / $pengunjung;
        $AF2 = pow($Error, 2);

        // Update data
        $sql_update = "UPDATE forecasting SET waktu='$waktu', pengunjung='$pengunjung', MA='$MA', CMA='$CMA', X='$X', X2='$X2', XY='$XY', CMAT='$CMAT', CF='$CF', SI='$SI', Forecast='$Forecast', Error='$Error', ABSE='$ABSE', AF2='$AF2' WHERE id=$id";
        if ($conn->query($sql_update)) {
            echo "<div class='alert alert-success'>Data berhasil diupdate!</div>";
            header('Location: forecasting.php');  // Redirect setelah update
            exit;
        } else {
            echo "<div class='alert alert-danger'>Gagal mengupdate data: " . $conn->error . "</div>";
        }
    }
}

// Hapus Data
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $sql_delete = "DELETE FROM forecasting WHERE id = $id";
    if ($conn->query($sql_delete)) {
        echo "<div class='alert alert-success'>Data berhasil dihapus!</div>";
    } else {
        echo "<div class='alert alert-danger'>Gagal menghapus data: " . $conn->error . "</div>";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forecasting</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background-color: #343a40;
        }
        .navbar .nav-link {
            color: #fff;
        }
        .navbar .nav-link:hover {
            color: #ccc;
        }
        .container {
            max-width: 900px;
            margin-top: 50px;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .table-container {
            max-width: 1100px;
            margin: 0 auto;
            margin-top: 30px;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .table {
            margin-bottom: 0;
        }
        .thead-dark th {
            background-color: #343a40;
            color: white;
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

    <!-- Formulir Tambah Data -->
    <div class="container">
        <h2 class="text-center">Tambah Data Pengunjung</h2>
        <p><strong>Nilai a:</strong> <?= $a ?></p>
        <p><strong>Nilai b:</strong> <?= $b ?></p>
        <form method="POST">
            <div class="form-group">
                <label for="waktu">Tanggal:</label>
                <input type="date" class="form-control" id="waktu" name="waktu" required>
            </div>
            <div class="form-group">
                <label for="pengunjung">Jumlah Pengunjung:</label>
                <input type="number" class="form-control" id="pengunjung" name="pengunjung" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Tambahkan</button>
        </form>
    </div>

    <!-- Form Edit Data -->
    <div class="container">
        <?php if (isset($_GET['edit'])): ?>
            <h2 class="text-center">Edit Data Pengunjung</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="waktu">Tanggal:</label>
                    <input type="date" class="form-control" id="waktu" name="waktu" value="<?= $edit_data['waktu'] ?>" required>
                </div>
                <div class="form-group">
                    <label for="pengunjung">Jumlah Pengunjung:</label>
                    <input type="number" class="form-control" id="pengunjung" name="pengunjung" value="<?= $edit_data['pengunjung'] ?>" required>
                </div>
                <button type="submit" class="btn btn-warning btn-block">Update Data</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Tabel Data -->
    <div class="table-container">
        <h3 class="text-center mb-4">Data Forecasting</h3>
        <div class="table-responsive">
            <table class="table table-bordered table-hover text-center">
                <thead class="thead-dark">
                    <tr>
                        <th>Tanggal</th>
                        <th>Jumlah Pengunjung</th>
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
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql_data = "SELECT * FROM forecasting";
                    $data_result = $conn->query($sql_data);
                    while ($row = $data_result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>{$row['waktu']}</td>";
                        echo "<td>{$row['pengunjung']}</td>";
                        echo "<td>{$row['MA']}</td>";
                        echo "<td>{$row['CMA']}</td>";
                        echo "<td>{$row['X']}</td>";
                        echo "<td>{$row['X2']}</td>";
                        echo "<td>{$row['XY']}</td>";
                        echo "<td>{$row['CMAT']}</td>";
                        echo "<td>{$row['CF']}</td>";
                        echo "<td>{$row['SI']}</td>";
                        echo "<td>{$row['Forecast']}</td>";
                        echo "<td>{$row['Error']}</td>";
                        echo "<td>{$row['ABSE']}</td>";
                        echo "<td>{$row['AF2']}</td>";
                        echo "<td>
                            <a href='?edit={$row['ID']}' class='btn btn-warning btn-sm'><i class='fas fa-edit'></i> Edit</a>
                            <a href='?hapus={$row['ID']}' class='btn btn-danger btn-sm' onclick='return confirm(\"Apakah Anda yakin ingin menghapus data ini?\")'><i class='fas fa-trash-alt'></i> Hapus</a>
                        </td>";
                        echo "</tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>