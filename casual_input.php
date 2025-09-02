<?php
// セッション開始とログインIDの取得
session_start();
$login_ID = isset($_SESSION['login_ID']) ? $_SESSION['login_ID'] : 'guest';

// シフトデータファイルパス
$shifts_file = 'shifts.txt';
//シフトの保存処理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['shift_data'])) {
    $incoming_shift_data = json_decode($_POST['shift_data'], true);

$parts = [];
foreach ($incoming_shift_data as $date => $status) {
    $dateObj = new DateTime($date);
    $parts[] = sprintf(
        "%04d,%02d,%02d,%s",
        intval($dateObj->format('Y')),
        intval($dateObj->format('m')),
        intval($dateObj->format('d')),
        $status
    );
}
    $formatted = $login_ID . '-' . implode('/', $parts) . '/';
    $existing = file_exists($shifts_file) ? file($shifts_file, FILE_IGNORE_NEW_LINES) : [];
    $updated_lines = [];
    $found = false;
    foreach ($existing as $line) {
        if (str_starts_with($line, $login_ID . '-')) {
            $updated_lines[] = $formatted;
            $found = true;
        } else {
            $updated_lines[] = $line;
        }
    }
    if (!$found) {
        $updated_lines[] = $formatted;
    }

    file_put_contents($shifts_file, implode(PHP_EOL, $updated_lines));

    header('Location: casual_home.php');
    exit();
}
//データ読み込み
$user_shift_data_json = '{}';
if (file_exists($shifts_file)) {
    $lines = file($shifts_file, FILE_IGNORE_NEW_LINES);
    foreach ($lines as $line) {
        if (str_starts_with($line, $login_ID . '-')) {
            $raw_data = substr($line, strlen($login_ID) + 1);
            $entries = explode('/', $raw_data);

            $shift_data = [];
            foreach ($entries as $entry) {
                if (trim($entry) === '') continue;

                list($year, $month, $day, $time_or_off) = explode(',', $entry);
                $date = sprintf("%04d-%02d-%02d", intval($year), intval($month), intval($day));

                $actual_iso_date = $date;
                $status = $time_or_off;
                
                $shift_data[$actual_iso_date] = $status;
            }

            $user_shift_data_json = json_encode($shift_data);
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>シフト入力 - カジュアルシフトシステム</title>
  <style>
    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Helvetica Neue", Arial, sans-serif;
      background: linear-gradient(135deg, #00704a, #004b36);
      color: #fff;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      padding: 16px;
    }

    header {
      background: rgba(255, 255, 255, 0.85);
      backdrop-filter: blur(12px);
      border-radius: 16px;
      padding: 20px 24px;
      color: #003d2e;
      box-shadow: 0 12px 24px rgba(0, 0, 0, 0.25);
      max-width: 940px;
      margin: 0 auto 32px auto;
      text-align: center;
      font-weight: 700;
      font-size: 1.4rem;
      user-select: none;
    }

    .container {
      flex-grow: 1;
      max-width: 940px;
      margin: 0 auto;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: rgba(255, 255, 255, 0.85);
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 12px 24px rgba(0, 0, 0, 0.25);
      user-select: none;
    }

    thead tr {
      background: #00704a;
      color: white;
      font-weight: 700;
      font-size: 0.95rem;
    }

    thead th,
    tbody td {
      border: 1px solid #004b36;
      padding: 8px;
      text-align: center;
      vertical-align: middle;
      min-width: 120px;
    }

    tbody td button {
      background: #00704a;
      border: none;
      border-radius: 12px;
      color: white;
      font-weight: 700;
      padding: 6px 12px;
      cursor: pointer;
      box-shadow: 0 4px 8px rgba(0, 112, 74, 0.6);
      transition: background-color 0.3s ease, transform 0.15s ease;
      white-space: nowrap;
      font-size: 0.9rem;
    }

    tbody td button.selected {
      background: #004b36;
    }

    tbody td button:hover,
    tbody td button:focus-visible {
      background: #004b36;
      outline: none;
      transform: scale(1.05);
    }

    tfoot tr td {
      padding: 24px 0 0 0;
      text-align: center;
      background: transparent;
      border: none;
    }

    .footer-buttons {
      max-width: 940px;
      margin: 32px auto 0 auto;
      display: flex;
      justify-content: center;
      gap: 32px;
      user-select: none;
    }

    .footer-buttons button {
      background: #00704a;
      border: none;
      border-radius: 12px;
      color: white;
      font-weight: 700;
      padding: 14px 32px;
      cursor: pointer;
      box-shadow: 0 6px 12px rgba(0, 112, 74, 0.6);
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 1.1rem;
      transition: background-color 0.3s ease, transform 0.15s ease;
    }

    .footer-buttons button:hover,
    .footer-buttons button:focus-visible {
      background: #004b36;
      outline: none;
      transform: scale(1.05);
    }

    .icon {
      font-size: 1.3rem;
      line-height: 1;
    }
    
    label.radio-label {
      cursor: pointer;
      user-select: none;
      font-weight: 500;
      color: #004b36;
    }

    tbody td:first-child {
      color: #003d2e;
      font-weight: 700;
      background: rgba(255, 255, 255, 0.9);
    }
  </style>
</head>

<body>
  <header>
    <div id="dateDisplay"></div>
    <div style="margin-top: 8px;">ログインユーザー： <?php echo htmlspecialchars($login_ID); ?></div>
  </header>

  <main class="container">
    <table>
      <thead>
        <tr>
          <th>日付</th>
          <th>出勤可/不可</th>
        </tr>
      </thead>
      <tbody id="shiftTableBody"></tbody>
    </table>
  </main>

  <nav class="footer-buttons">
    <button id="check_button" type="button"><span class="icon">✅</span> シフト提出を行う</button>
    <button id="back_button" type="button"><span class="icon">🔙</span> 戻る</button>
  </nav>

  <script>
    const dateDisplay = document.getElementById("dateDisplay");
    const now = new Date();

    // 来月の月と年を取得
    let nextMonth = now.getMonth() + 1;
    let nextYear = now.getFullYear();
    if (nextMonth > 11) { // 12月の場合、年を更新
        nextMonth = 0; // JavaScriptの月は0から始まる
        nextYear++;
    }

    // シフト期間の開始日と終了日を決定（来月21日〜再来月20日）
    const startDay = new Date(nextYear, nextMonth, 21);
    const endDay = new Date(nextYear, nextMonth + 1, 20);

    // 期間の日数を計算
    const diffTime = Math.abs(endDay - startDay);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;

    // ヘッダーの表示を変更
    dateDisplay.textContent = `${startDay.getFullYear()}年${startDay.getMonth() + 1}月${startDay.getDate()}日 〜 ${endDay.getMonth() + 1}月${endDay.getDate()}日`;

    const weekdaysJP = ['日', '月', '火', '水', '木', '金', '土'];
    const tbody = document.getElementById("shiftTableBody");

    const shiftSelections = {};
    const currentUserShift = JSON.parse('<?php echo $user_shift_data_json; ?>');

    const timeOptions = [
        '16:00', '16:15', '16:30', '16:45',
        '17:00', '17:15', '17:30', '17:45',
        '18:00', '18:15', '18:30'
    ];


for (let i = 0; i < diffDays; i++) {
  const tr = document.createElement('tr');
  const day = new Date(startDay);
  day.setDate(startDay.getDate() + i);
  const iso = day.toISOString().slice(0, 10);

  const tdDate = document.createElement('td');
  tdDate.textContent = `${day.getFullYear()}年${day.getMonth() + 1}月${day.getDate()}日（${weekdaysJP[day.getDay()]}）`;
  tr.appendChild(tdDate);

  const tdChoice = document.createElement('td');
  const select = document.createElement('select');
  select.name = `shift_${iso}`;
  select.style.padding = '8px';
  select.style.fontSize = '14px';

  // 「出勤不可」のオプション
  const offOption = document.createElement('option');
  offOption.value = 'off';
  offOption.textContent = '出勤不可';
  select.appendChild(offOption);

  // 出勤時間のオプションを追加
  timeOptions.forEach(time => {
    const option = document.createElement('option');
    option.value = time;
    option.textContent = time + ' 出勤';
    select.appendChild(option);
  });

  // 既存データに基づいて選択
  if (currentUserShift[iso] && currentUserShift[iso] !== 'off') {
    select.value = currentUserShift[iso];
  } else {
    select.value = 'off';
  }

  // ドロップダウンの変更イベントでshiftSelectionsを更新
  select.addEventListener('change', function() {
      shiftSelections[iso] = this.value;
  });


  tdChoice.appendChild(select);
  tr.appendChild(tdChoice);
  tbody.appendChild(tr);
}

    document.getElementById("check_button").addEventListener("click", () => {
for (let i = 0; i < diffDays; i++) {
    const day = new Date(startDay);
    day.setDate(startDay.getDate() + i);
    const iso = day.toISOString().slice(0, 10);

    const select = document.getElementsByName(`shift_${iso}`)[0];
    if (select) {
        shiftSelections[iso] = select.value;
    }
  }

  const form = document.createElement('form');
  form.method = 'POST';
  form.action = 'casual_input.php';

  const input = document.createElement('input');
  input.type = 'hidden';
  input.name = 'shift_data';
  input.value = JSON.stringify(shiftSelections);

  form.appendChild(input);
  document.body.appendChild(form);
  form.submit();
});

    document.getElementById("back_button").addEventListener("click", () => {
      window.location.href = "casual_home.php";
    });
  </script>
</body>

</html>