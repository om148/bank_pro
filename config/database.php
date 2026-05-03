<?php

$host = "localhost";
$user = "root";
$password = "";   // default WAMP password is empty
$database = "nb_secure_bank";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

?>
