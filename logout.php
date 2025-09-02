<?php
session_start();

// セッション変数をすべて解除
$_SESSION = [];

// セッションIDを削除（ログアウト）
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// セッションを完全に破棄
session_destroy();

// ログインページにリダイレクト
header("Location: login.html");
exit();
