<?php
require_once 'weather_service.php';

// Cek apakah mode simulasi diaktifkan via URL (?simulasi=hujan / ?simulasi=waspada)
$modeSimulasi = $_GET['simulasi'] ?? 'realtime';
$data = getProcessedWeather($modeSimulasi);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="<?= AUTO_REFRESH_DETIK ?>">
    <title>My TA gwe cuy</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="<?= (!empty($data['sedang_hujan'])) ? 'bg-raining' : '' ?>">

<div class="container">
    
    <div class="header">
        <div>
            <h1> Weather Forecast Tembalang</h1>
            <div class="subtitle">Lokasi: <strong><?= LOKASI_NAMA ?></strong> (<?= LATITUDE ?>, <?= LONGITUDE ?>)</div>
        </div>
        <div class="subtitle" style="text-align: right;">
            Pembaruan terakhir:<br>
            <strong><?= $data['waktu_update'] ?? '-' ?></strong>
        </div>
    </div>

    <?php if (!empty($data['error'])): ?>
        <div class="alert-box alert-danger">
            <div class="alert-content">
                <h2> Gangguan Koneksi Data</h2>
                <p><?= htmlspecialchars($data['error']) ?></p>
            </div>
        </div>
    <?php else: ?>

     
        <?php if ($data['status_level'] === 'DANGER'): ?>
            <div class="alert-box alert-danger" id="rainWarningBanner">
                <div class="alert-content">
                    <h2> PERINGATAN HUJAN AKTIFF!</h2>
                    <p>Saat ini sedang turun <strong><?= strtolower($data['deskripsi']) ?></strong> di wilayah <strong>Tembalang, Semarang</strong> (Curah hujan: <?= $data['curah_hujan'] ?> mm). Segera amankan barang jemuran, tutup jendela, dan siapkan payung/jas hujan sebelum berkendara.</p>
                </div>
                <button class="btn-sound" onclick="bunyikanAlarm()">🔔 Bunyikan Sirine Peringatan</button>
            </div>
        <?php elseif ($data['status_level'] === 'WARNING'): ?>
            <div class="alert-box alert-warning">
                <div class="alert-content">
                    <h2> AWAS ADA POTENSI HUJANNN</h2>
                    <p>Saat ini belum hujan, namun peluang hujan di Tembalang dalam beberapa jam ke depan mencapai <strong><?= $data['peluang_max_6jam'] ?>%</strong>. Harap bersiap menghadapi potensi hujan.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="alert-box alert-safe">
                <div class="alert-content">
                    <h2> CUACA KONDUSIF AMAN CUY</h2>
                    <p>Tidak terdeteksi hujan di wilayah Tembalang, Semarang saat ini. Peluang hujan terpantau rendah (<?= $data['peluang_max_6jam'] ?>%).</p>
                </div>
            </div>
        <?php endif; ?>

       
        <div class="grid-main">
            <div class="card">
                <h3>Kondisi Cuaca Saat Ini</h3>
                <div class="weather-now">
                    <div class="weather-icon"><?= $data['ikon'] ?></div>
                    <div>
                        <div class="weather-temp"><?= $data['suhu'] ?>°C</div>
                        <div class="weather-desc"><?= $data['deskripsi'] ?></div>
                    </div>
                </div>
                <div class="metrics-list">
                    <div class="metric-item">
                        <span>Terasa Seperti</span>
                        <strong><?= $data['terasa_seperti'] ?>°C</strong>
                    </div>
                    <div class="metric-item">
                        <span>Kelembapan Udara</span>
                        <strong><?= $data['kelembapan'] ?>%</strong>
                    </div>
                    <div class="metric-item">
                        <span>Kecepatan Angin</span>
                        <strong><?= $data['kecepatan_angin'] ?> km/jam</strong>
                    </div>
                    <div class="metric-item">
                        <span>Curah Hujan</span>
                        <strong><?= $data['curah_hujan'] ?> mm</strong>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3>Analisis Kemungkinan Hujan</h3>

                <div class="prob-box">
                    <div class="prob-header">
                        <span>Kemungkinan Hujan Jam Ini</span>
                        <span><?= $data['peluang_saat_ini'] ?>%</span>
                    </div>
                    <div class="progress-bg">
                        <div class="progress-fill" style="width: <?= $data['peluang_saat_ini'] ?>%; background-color: <?= $data['peluang_saat_ini'] >= 50 ? '#dc2626' : '#2563eb' ?>;"></div>
                    </div>
                </div>

                <div class="prob-box">
                    <div class="prob-header">
                        <span>Peluang Tertinggi (6 Jam Ke Depan)</span>
                        <span><?= $data['peluang_max_6jam'] ?>%</span>
                    </div>
                    <div class="progress-bg">
                        <div class="progress-fill" style="width: <?= $data['peluang_max_6jam'] ?>%; background-color: <?= $data['peluang_max_6jam'] >= 50 ? '#f59e0b' : '#10b981' ?>;"></div>
                    </div>
                </div>

                <div class="metric-item" style="margin-top: 14px;">
                    <span>Status Deteksi Sistem</span>
                    <strong>
                        <?= $data['sedang_hujan'] ? 'UJANN' : 'Ga ujan coy' ?>
                    </strong>
                </div>
            </div>
        </div>

        <div class="card">
            <h3>Perkiraan cuaca hujan (12 Jam Ke Depan)</h3>
            <div class="hourly-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Waktu (WIB)</th>
                            <th>Kondisi Cuaca</th>
                            <th>Suhu</th>
                            <th>Kemungkinan Hujan</th>
                            <th>Curah Hujan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data['prakiraan_per_jam'] as $jam): ?>
                            <?php
                                $badgeClass = 'prob-low';
                                if ($jam['peluang'] >= 60) $badgeClass = 'prob-high';
                                elseif ($jam['peluang'] >= 30) $badgeClass = 'prob-med';
                            ?>
                            <tr>
                                <td><strong><?= $jam['jam'] ?></strong></td>
                                <td><?= $jam['ikon'] . ' ' . $jam['deskripsi'] ?></td>
                                <td><?= $jam['suhu'] ?>°C</td>
                                <td><span class="badge-prob <?= $badgeClass ?>"><?= $jam['peluang'] ?>%</span></td>
                                <td><?= $jam['curah'] ?> mm</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php endif; ?>

    <div class="simulasi-bar">
        <div>
            <strong>Mode Pengujian Sistem:</strong>
            <span>(simulasi demo(hanya atmin))</span>
        </div>
        <div class="simulasi-links">
            <a href="?simulasi=realtime" class="<?= $modeSimulasi === 'realtime' ? 'active' : '' ?>">Data Real-Time</a>
            <a href="?simulasi=waspada" class="<?= $modeSimulasi === 'waspada' ? 'active' : '' ?>">Simulasi Waspada</a>
            <a href="?simulasi=hujan" class="<?= $modeSimulasi === 'hujan' ? 'active' : '' ?>">Simulasi Hujan</a>
        </div>
    </div>
</div>

<script>
function bunyikanAlarm() {
    const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    const oscillator = audioCtx.createOscillator();
    const gainNode = audioCtx.createGain();

    oscillator.type = 'triangle';
    oscillator.frequency.setValueAtTime(880, audioCtx.currentTime); 
    oscillator.frequency.setValueAtTime(660, audioCtx.currentTime + 0.2); 
    oscillator.frequency.setValueAtTime(880, audioCtx.currentTime + 0.4);

    gainNode.gain.setValueAtTime(0.3, audioCtx.currentTime);
    oscillator.connect(gainNode);
    gainNode.connect(audioCtx.destination);

    oscillator.start();
    oscillator.stop(audioCtx.currentTime + 0.6);
}


<?php if (!empty($data['sedang_hujan'])): ?>
if ("Notification" in window) {
    if (Notification.permission === "granted") {
        new Notification("🚨 PERINGATAN HUJAN - TEMBALANG", {
            body: "Saat ini sedang turun <?= $data['deskripsi'] ?> di Tembalang, Semarang!"
        });
    } else if (Notification.permission !== "denied") {
        Notification.requestPermission();
    }
}
<?php endif; ?>
</script>

</body>
</html>