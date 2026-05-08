<?php
$data = http_build_query([
    'layanan' => 'Rental / Carter Mobil',
    'nama' => 'Test User',
    'whatsapp' => '081234567890',
    'tanggal' => '2026-05-10',
    'jam' => '10:00',
    'lokasiJemput' => 'Medan',
    'tujuan' => 'Balige',
    'jumlahPenumpang' => '4',
    'jenisMobil' => 'Avanza / Xenia',
    'durasi' => '1 hari',
    'catatan' => 'Test booking'
]);

$opts = [
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded\r\n',
        'content' => $data,
        'ignore_errors' => true
    ]
];

$context = stream_context_create($opts);
$result = file_get_contents('http://127.0.0.1/narasaonTravel/booking.php', false, $context);

echo "Response:\n";
echo $result;
echo "\n\n";

if (strpos($result, 'Booking berhasil disimpan') !== false) {
    echo 'Booking insert successful\n';
} else {
    echo 'Booking insert failed\n';
}
?>