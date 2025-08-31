<?php
session_start();
require "config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $loginInput = isset($_POST['login_identifier']) ? $_POST['login_identifier'] : "";
    $password = isset($_POST['password']) ? $_POST['password'] : "";
    $remember = isset($_POST['remember']);

    if ($loginInput == "" || $password == "") {
        header("Location: ../login.html?error=Completeaza+toate+campurile");
        exit();
    }

    $stmt = $conn->prepare("SELECT id, username, email, password FROM users WHERE email = ? OR username = ? LIMIT 1");
    $stmt->bind_param("ss", $loginInput, $loginInput);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();

        if ($user['password'] === sha1($password)) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];

            if ($remember) {
                setcookie("user_id", $user['id'], time() + 60*60*24*30, "/");
                setcookie("username", $user['username'], time() + 60*60*24*30, "/");
            }

            header("Location: ../gallery.html");
            exit();
        } else {
            header("Location: ../login.html?error=Parolă+incorectă");
            exit();
        }
    } else {
        header("Location: ../login.html?error=Username/email+sau+parolă+incorecte");
        exit();
    }

    $stmt->close();
}
?>
