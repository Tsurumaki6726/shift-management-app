<?php
session_start();

$users = [
    'tanaka' => 'pass123',
    'suzuki' => 'apple987',
    'yamada' => 'orange456',
    'testuser' => 'testpass'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = strtolower(trim($_POST['name']));
    $pass = $_POST['pass'];

    if (isset($users[$name]) && $users[$name] === $pass) {
        $_SESSION['login_ID'] = $name;
        // ロールによって遷移先を分ける
        if (in_array($name, ['tanaka', 'suzuki', 'yamada'])) {
            header('Location: casual_home.php');
        } else {
            header('Location: formal_shift.php');
        }
        exit();
    } else {
        header('Location: error.html');
        exit();
    }
}

?>