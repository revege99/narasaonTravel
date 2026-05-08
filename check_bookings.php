<?php
include 'config/db.php';
$result = $conn->query('SELECT COUNT(*) AS cnt FROM bookings');
$row = $result->fetch_assoc();
echo 'Bookings count: ' . $row['cnt'] . "\n";
$result = $conn->query('SELECT kode_booking, layanan, nama, whatsapp, tanggal, jam, jenis_mobil FROM bookings ORDER BY id DESC LIMIT 5');
while ($row = $result->fetch_assoc()) {
    echo implode(' | ', [$row['kode_booking'], $row['layanan'], $row['nama'], $row['whatsapp'], $row['tanggal'], $row['jam'], $row['jenis_mobil']]) . "\n";
}
?>