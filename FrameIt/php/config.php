<?php

$host     = "localhost";    
$username = "root";         
$password = "";             
$db_name  = "frameit_db";   

$conn = new mysqli($host, $username, $password, $db_name);

if ($conn->connect_error) {
    die("Conexiunea la baza de date a eșuat: " . $conn->connect_error);
}

$conn->set_charset("utf8");
?>
