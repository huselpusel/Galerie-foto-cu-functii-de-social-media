<?php
require "config.php";

$username = isset($_POST['username']) ? $_POST['username'] : "";
$email = isset($_POST['email']) ? $_POST['email'] : "";
$password = isset($_POST['password']) ? $_POST['password'] : "";
$confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : "";

if ($username == "" || $email == "" || $password == "" || $confirm_password == "") {
    header("Location: ../register.html?error=Completeaza+toate+campurile");
    exit();
}

if ($password !== $confirm_password) {
    header("Location: ../register.html?error=Parolele+nu+coincid");
    exit();
}

$hashedPassword = sha1($password);

$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    header("Location: ../register.html?error=Emailul+este+deja+folosit");
    exit();
}
$stmt->close();

$stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $username, $email, $hashedPassword);
if ($stmt->execute()) {
    header("Location: ../register.html?success=Contul+a+fost+creat+cu+succes");
    exit();
} else {
    header("Location: ../register.html?error=Eroare+la+înregistrare");
    exit();
}
$stmt->close();
$conn->close();
?>
