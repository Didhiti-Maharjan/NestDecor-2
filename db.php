<?php
$conn = mysqli_connect('localhost', 'root', '', 'nestdecor');
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>
