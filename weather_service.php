<?php
require_once 'config.php';


function fetchWeatherFromAPI() {
    $url = sprintf(
        "https://api.open-meteo.com/v1/forecast?latitude=%s&longitude=%s&current=temperature_2m,relative_humidity_2m,apparent_temperature,precipitation,rain,showers,weather_code,wind_speed_10m&hourly=temperature_2m,precipitation_probability,precipitation,weather_code&timezone=Asia%%2FJakarta&forecast_days=2",
        LATITUDE,
        LONGITUDE
    );

    $response = false;

    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        curl_close($ch);
    } else {
        $response = @file_get_contents($url);
    }

    if (!$response) {
        return null;
    }

    return json_decode($response, true);
}


function translateWeatherCode($code) {
    $mapping = [
        0  => ['deskripsi' => 'Cerah', 'ikon' => '☀️', 'hujan' => false],
        1  => ['deskripsi' => 'Cerah Berawan', 'ikon' => '🌤️', 'hujan' => false],
        2  => ['deskripsi' => 'Berawan Sebagian', 'ikon' => '⛅', 'hujan' => false],
        3  => ['deskripsi' => 'Mendung / Berawan Tebal', 'ikon' => '☁️', 'hujan' => false],
        45 => ['deskripsi' => 'Berkabut', 'ikon' => '🌫️', 'hujan' => false],
        48 => ['deskripsi' => 'Kabut Tebal', 'ikon' => '🌫️', 'hujan' => false],
        51 => ['deskripsi' => 'Gerimis Ringan', 'ikon' => '🌦️', 'hujan' => true],
        53 => ['deskripsi' => 'Gerimis Sedang', 'ikon' => '🌦️', 'hujan' => true],
        55 => ['deskripsi' => 'Gerimis Lebat', 'ikon' => '🌧️', 'hujan' => true],
        61 => ['deskripsi' => 'Hujan Ringan', 'ikon' => '🌧️', 'hujan' => true],
        63 => ['deskripsi' => 'Hujan Sedang', 'ikon' => '🌧️', 'hujan' => true],
        65 => ['deskripsi' => 'Hujan Lebat', 'ikon' => '⛈️', 'hujan' => true],
        80 => ['deskripsi' => 'Hujan Lokal Ringan', 'ikon' => '🌦️', 'hujan' => true],
        81 => ['deskripsi' => 'Hujan Lokal Sedang', 'ikon' => '🌧️', 'hujan' => true],
        82 => ['deskripsi' => 'Hujan Deras', 'ikon' => '⛈️', 'hujan' => true],
        95 => ['deskripsi' => 'Hujan Disertai Badai Petir', 'ikon' => '⛈️', 'hujan' => true],
        96 => ['deskripsi' => 'Badai Petir & Hujan Es Ringan', 'ikon' => '⛈️', 'hujan' => true],
        99 => ['deskripsi' => 'Badai Petir & Hujan Es Lebat', 'ikon' => '⛈️', 'hujan' => true],
    ];

    return $mapping[$code] ?? ['deskripsi' => 'Tidak Diketahui', 'ikon' => '🌡️', 'hujan' => false];
}


function getProcessedWeather($modeSimulasi = 'realtime') {
    $rawData = fetchWeatherFromAPI();

    if (!$rawData || !isset($rawData['current'])) {
        return ['error' => 'Gagal mengambil data dari server cuaca. Periksa koneksi internet Anda.'];
    }

    $current = $rawData['current'];
    $hourly = $rawData['hourly'];

  
    $currentHourStr = date('Y-m-d\TH:00');
    $startIndex = array_search($currentHourStr, $hourly['time']);
    if ($startIndex === false) {
        $startIndex = (int)date('G');
    }

    
    $prakiraanPerJam = [];
    $peluangHujanSaatIni = $hourly['precipitation_probability'][$startIndex] ?? 0;
    $peluangMax6Jam = 0;

    for ($i = $startIndex; $i < $startIndex + 12; $i++) {
        if (!isset($hourly['time'][$i])) break;

        $prob = $hourly['precipitation_probability'][$i] ?? 0;
        if ($i < $startIndex + 6 && $prob > $peluangMax6Jam) {
            $peluangMax6Jam = $prob;
        }

        $infoCuacaJam = translateWeatherCode($hourly['weather_code'][$i]);
        $prakiraanPerJam[] = [
            'jam'       => date('H:i', strtotime($hourly['time'][$i])),
            'suhu'      => round($hourly['temperature_2m'][$i]),
            'peluang'   => $prob,
            'curah'     => $hourly['precipitation'][$i],
            'deskripsi' => $infoCuacaJam['deskripsi'],
            'ikon'      => $infoCuacaJam['ikon']
        ];
    }

    $weatherCode = $current['weather_code'];
    $curahHujan = $current['precipitation']; 
    $infoCuaca = translateWeatherCode($weatherCode);

    
    $sedangHujan = $infoCuaca['hujan'] || ($curahHujan > 0);

    if ($modeSimulasi === 'hujan') {
        $sedangHujan = true;
        $weatherCode = 65;
        $curahHujan = 7.4;
        $peluangHujanSaatIni = 95;
        $peluangMax6Jam = 95;
        $infoCuaca = translateWeatherCode(65);
    } elseif ($modeSimulasi === 'waspada') {
        $sedangHujan = false;
        $weatherCode = 3;
        $curahHujan = 0;
        $peluangHujanSaatIni = 75;
        $peluangMax6Jam = 80;
        $infoCuaca = translateWeatherCode(3);
    }

  
    if ($sedangHujan) {
        $statusLevel = 'DANGER'; 
    } elseif ($peluangMax6Jam >= BATAS_WASPADA_HUJAN) {
        $statusLevel = 'WARNING'; 
    } else {
        $statusLevel = 'SAFE'; 
    }

    return [
        'error'                 => null,
        'lokasi'                => LOKASI_NAMA,
        'koordinat'             => LATITUDE . ', ' . LONGITUDE,
        'waktu_update'          => date('d M Y, H:i') . ' WIB',
        'suhu'                  => round($current['temperature_2m'], 1),
        'terasa_seperti'        => round($current['apparent_temperature'], 1),
        'kelembapan'            => $current['relative_humidity_2m'],
        'kecepatan_angin'       => $current['wind_speed_10m'],
        'curah_hujan'           => $curahHujan,
        'deskripsi'             => $infoCuaca['deskripsi'],
        'ikon'                  => $infoCuaca['ikon'],
        'sedang_hujan'          => $sedangHujan,
        'peluang_saat_ini'      => $peluangHujanSaatIni,
        'peluang_max_6jam'      => $peluangMax6Jam,
        'status_level'          => $statusLevel,
        'prakiraan_per_jam'     => $prakiraanPerJam,
        'mode_simulasi'         => $modeSimulasi
    ];
}