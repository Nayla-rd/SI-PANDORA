<?php
$conn = mysqli_connect("localhost", "root", "", "si_pandora");
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>