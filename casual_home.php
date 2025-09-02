<?php
session_start();
if (!isset($_SESSION['login_ID'])) {
    header("Location: login.html");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>カジュアルホーム - シフト管理</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(135deg, #00704a, #004b36);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 16px;
            color: #fff;
        }

        .home-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            border-radius: 16px;
            width: 380px;
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.25);
            padding: 32px 24px;
            color: #003d2e;
        }

        h1 {
            margin-bottom: 32px;
            font-weight: 700;
            font-size: 1.8rem;
            text-align: center;
            color: #004b36;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 24px;
        }

        td {
            text-align: center;
        }

        button {
            width: 100%;
            padding: 14px 0;
            font-size: 1.2rem;
            font-weight: 700;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            box-shadow: 0 6px 12px rgba(0, 112, 74, 0.6);
            background: #00704a;
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            transition: background-color 0.3s ease, transform 0.15s ease;
            user-select: none;
        }

        button:hover,
        button:focus-visible {
            background: #004b36;
            outline: none;
            transform: scale(1.05);
        }

        .icon {
            font-size: 1.4rem;
            line-height: 1;
        }

        .logout-button {
            width: 100%;
            padding: 14px 0;
            font-size: 1.2rem;
            font-weight: 700;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            box-shadow: 0 6px 12px rgba(192, 57, 43, 0.6);
            background: #c0392b;
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            transition: background-color 0.3s ease, transform 0.15s ease;
            user-select: none;
            margin-top: 24px;
        }

        .logout-button:hover,
        .logout-button:focus-visible {
            background: #96281b;
            transform: scale(1.05);
        }

        #welcome {
            position: absolute;
            top: 20px;
            left: 20px;
            font-size: 1rem;
            color: #fff;
        }
    </style>
</head>

<body>
    <p id="welcome"></p>

    <main class="home-card" role="main" aria-label="ホーム-シフト管理ページ">
        <h1>シフト管理ホーム</h1>
        <table role="presentation">
            <tr>
                <td>
                    <button id="inputshift_button" aria-label="シフトを入力するボタン" type="button">
                        <span class="icon" aria-hidden="true">📝</span> シフトを入力する
                    </button>
                </td>
            </tr>
            <tr>
                <td>
                    <button id="checkshift_button" aria-label="シフトを確認するボタン" type="button">
                        <span class="icon" aria-hidden="true">📅</span> シフトを確認する
                    </button>
                </td>
            </tr>
        </table>

        <!-- 🔻 ログアウトボタン -->
        <div>
            <form action="logout.php" method="post">
                <button type="submit" class="logout-button">🚪 ログアウト</button>
            </form>
        </div>
    </main>

    <script>
        // PHPのセッション変数から取得して表示（またはlocalStorageを使う場合は切り替え）
        const phpName = "<?php echo htmlspecialchars($_SESSION['login_ID']); ?>";
        const username = phpName || localStorage.getItem("username");

        if (username) {
            document.getElementById("welcome").textContent = `${username} さん、ようこそ！`;
        }

        document.getElementById("inputshift_button").addEventListener("click", () => {
            window.location.href = "casual_input.php";
        });
        document.getElementById("checkshift_button").addEventListener("click", () => {
            window.location.href = "casual_shift.php";
        });
    </script>
</body>

</html>
