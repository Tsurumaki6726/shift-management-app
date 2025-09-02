<?php
session_start();

// ログインチェック
if (!isset($_SESSION['login_ID'])) {
    header("Location: login.html");
    exit();
}

$login_ID = $_SESSION['login_ID'];
$formal_shift_file = 'formal_shifts.json'; // 確定シフトデータ

// 確定シフトデータの読み込み
$all_formal_shift_data = [];
if (file_exists($formal_shift_file)) {
    $file_content = file_get_contents($formal_shift_file);
    if ($file_content !== false && $file_content !== '') {
        $all_formal_shift_data = json_decode($file_content, true);
        if (json_last_error() !== JSON_ERROR_NONE) $all_formal_shift_data = [];
    }
}
// JavaScriptに渡す確定シフトデータは、全員分を渡す
$all_formal_shift_data_json = json_encode($all_formal_shift_data);

// formal_shift.phpの$names配列と同じものをここで定義し、JSに渡す
$names = [
    "tanaka",
    "suzuki",
    "yamada"
];
$names_json = json_encode($names); // JSに渡すためにJSONエンコード
?>
<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>カジュアルシフト確認 - カジュアルシフトシステム</title>
  <style>
    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Helvetica Neue", Arial, sans-serif;
      background: linear-gradient(135deg, #004b36, #00704a);
      color: #fff;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      padding: 16px;
      user-select: none;
    }

    header {
      max-width: 1200px;
      margin: 0 auto 20px auto;
      color: #cfe7dc;
      font-weight: 700;
      text-align: center;
      font-size: 1.6rem;
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
    }

    main {
      max-width: 1200px;
      margin: 0 auto;
      background: rgba(255, 255, 255, 0.85);
      backdrop-filter: blur(12px);
      border-radius: 16px;
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.25);
      color: #003d2e;
      overflow-x: auto;
      padding: 20px; /* mainにもパディングを追加 */
    }

    /* タブ関連のスタイルを削除 */
    /*
    .tab-container { display: flex; justify-content: center; margin-bottom: 20px; gap: 10px; }
    .tab-button { background: #00704a; color: white; border: none; border-radius: 8px; padding: 10px 20px; font-weight: 700; font-size: 1.1rem; cursor: pointer; box-shadow: 0 4px 8px rgba(0, 112, 74, 0.4); transition: background-color 0.3s ease, transform 0.15s ease; }
    .tab-button:hover { background: #004b36; transform: scale(1.03); }
    .tab-button.active { background: #003d2e; color: white; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3); transform: scale(1.05); }
    .tab-content { display: none; }
    .tab-content.active { display: block; }
    */

    .week-title { /* 週表示用タイトル (復活) */
        text-align: center;
        font-size: 1.3rem;
        font-weight: 700;
        color: #004b36;
        margin-bottom: 15px;
    }

    table {
      border-collapse: collapse;
      width: 100%;
      min-width: 900px; /* 最小幅を戻す */
      margin-bottom: 20px;
    }

    thead tr {
      background: #00704a;
      color: #ffffff;
    }

    th,
    td {
      border: 1px solid #004b36;
      padding: 12px 10px; /* パディングを戻す */
      text-align: center;
      vertical-align: middle;
      font-weight: 600;
      font-size: 0.9rem; /* フォントサイズを戻す */
    }

    thead th:first-child,
    tbody td:first-child {
      text-align: left;
      padding-left: 20px; /* パディングを戻す */
    }

    tbody tr:nth-child(even) {
      background: rgba(0, 112, 74, 0.1);
    }

    tbody tr:nth-child(odd) {
      background: rgba(0, 112, 74, 0.05);
    }

    .status-container {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 10px; /* ギャップを戻す */
      font-weight: 600;
      font-size: 0.9rem;
    }

    .status-work {
      color: #00704a;
      font-weight: bold;
    }

    .status-off {
      color: #c13a3a;
    }

    .week-nav {
      max-width: 1200px;
      margin: 20px auto 0 auto;
      display: flex;
      justify-content: space-between; /* 両端寄せに戻す */
      gap: 16px;
      flex-wrap: wrap;
    }

    .week-nav button {
      background: #00704a;
      border: none;
      border-radius: 12px;
      color: white;
      padding: 14px 24px;
      font-weight: 700;
      font-size: 1rem;
      cursor: pointer;
      box-shadow: 0 6px 12px rgba(0, 112, 74, 0.6);
      transition: background-color 0.3s ease, transform 0.15s ease;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .week-nav button:hover,
    .week-nav button:focus-visible {
      background: #004b36;
      outline: none;
      transform: scale(1.05);
    }

    .icon {
      font-size: 1.2rem;
    }
  </style>
</head>

<body>
  <header role="banner" aria-label="カジュアルシフト確認">
    <div id="mainWeekTitle"></div> </header>

  <main role="main" aria-label="カジュアルシフト確認テーブル">
    <div id="currentWeekContent" class="week-container"> <div class="week-title" id="currentWeekTableTitle"></div> <table>
            <thead>
                <tr id="tableHeaderRow"> <th scope="col">名前</th>
                </tr>
            </thead>
            <tbody id="tableBody"> </tbody>
        </table>
    </div>

    </main>

  <nav class="week-nav" aria-label="週ナビゲーション"> <button id="prevWeekButton" aria-label="前の週へ"> <span class="icon" aria-hidden="true">←</span> 前の週
    </button>
    <button id="nextWeekButton" aria-label="次の週へ"> 次の週 <span class="icon" aria-hidden="true">→</span>
    </button>
    <button id="backToHomeButton" aria-label="ホームへ戻るボタン" type="button">
      <span class="icon" aria-hidden="true">🏠</span> ホームへ戻る
    </button>
  </nav>

  <script>
    (() => {
      const allFormalShiftData = JSON.parse('<?php echo $all_formal_shift_data_json; ?>');
      const names = JSON.parse('<?php echo $names_json; ?>');
      const login_ID = "<?php echo htmlspecialchars($login_ID); ?>";

      const WEEKDAYS_JP = ['日', '月', '火', '水', '木', '金', '土'];
      
      const mainWeekTitle = document.getElementById('mainWeekTitle'); // メインタイトル要素
      const tableHeaderRow = document.getElementById('tableHeaderRow'); // 修正されたヘッダー行ID
      const tableBody = document.getElementById('tableBody'); // 修正されたテーブルボディID

      const prevWeekButton = document.getElementById('prevWeekButton'); // 週送りボタンを復活
      const nextWeekButton = document.getElementById('nextWeekButton'); // 週送りボタンを復活
      const backToHomeButton = document.getElementById('backToHomeButton');

      let currentWeekStart = getStartOfWeek(new Date()); // 初期表示は「今週」

      function getStartOfWeek(date) {
        const d = new Date(date);
        d.setDate(d.getDate() - d.getDay()); // 日曜日に設定
        d.setHours(0, 0, 0, 0);
        return d;
      }

      function formatDate(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}/${m}/${d}`;
      }

      function formatDateWithWeekday(date) {
        return `${formatDate(date)} (${WEEKDAYS_JP[date.getDay()]})`;
      }

      // ★変更: ヘッダーとボディをクリアする単一の関数
      function clearTableContent() {
        while (tableHeaderRow.children.length > 1) { // <th>名前</th>を残す
          tableHeaderRow.removeChild(tableHeaderRow.lastChild);
        }
        tableBody.innerHTML = ''; // テーブルボディを完全にクリア
      }

      // ★変更: ヘッダー行をレンダリングする関数
      function renderHeaderDates(startDate) {
        for (let i = 0; i < 7; i++) {
          const date = new Date(startDate);
          date.setDate(startDate.getDate() + i);
          const th = document.createElement('th');
          th.scope = 'col';
          th.textContent = formatDateWithWeekday(date);
          tableHeaderRow.appendChild(th);
        }
      }

      // ★変更: 全員の行をレンダリングする関数
      function renderAllRows(startDate, allFormalShiftData, namesList) {
        namesList.forEach(name => {
          let tr = document.createElement('tr');
          const tdName = document.createElement('td');
          tdName.textContent = name;
          if (name === login_ID) {
              tdName.style.fontWeight = 'bold';
              tdName.style.backgroundColor = 'rgba(255, 255, 255, 0.9)';
          }
          tr.appendChild(tdName);

          for (let j = 0; j < 7; j++) {
            const td = document.createElement('td');
            td.setAttribute('role', 'gridcell');

            const dateForCell = new Date(startDate);
            dateForCell.setDate(dateForCell.getDate() + j);
            const isoDateForCell = dateForCell.toISOString().slice(0, 10);

            const statusDiv = document.createElement('div');
            statusDiv.className = 'status-container';

            const formalUserDailyStatus = allFormalShiftData[name] && allFormalShiftData[name][isoDateForCell]
                                          ? allFormalShiftData[name][isoDateForCell] : 'off';

            const span = document.createElement('span');
            if (formalUserDailyStatus === 'work') {
              span.textContent = '出勤';
              span.className = 'status-work';
              span.setAttribute('aria-label', `${name}さんの${formatDateWithWeekday(dateForCell)}の確定出勤`);
            } else {
              span.textContent = 'シフトなし';
              span.className = 'status-off';
              span.setAttribute('aria-label', `${name}さんの${formatDateWithWeekday(dateForCell)}のシフトなし`);
            }
            statusDiv.appendChild(span);
            td.appendChild(statusDiv);
            tr.appendChild(td);
          }
          tableBody.appendChild(tr);
        });
      }

      // ★変更: メインのレンダリング関数をシンプルにする
      function renderPage() {
        clearTableContent(); // まずテーブル内容をクリア
        renderHeaderDates(currentWeekStart); // ヘッダーをレンダリング
        renderAllRows(currentWeekStart, allFormalShiftData, names); // 全員の行をレンダリング
        
        // メインタイトルを更新
        const endDate = new Date(currentWeekStart);
        endDate.setDate(currentWeekStart.getDate() + 6);
        mainWeekTitle.textContent = `${formatDate(currentWeekStart)} ～ ${formatDate(endDate)} の確定シフト`;
      }

      // 週送りボタンのイベントリスナー (復活)
      prevWeekButton.addEventListener('click', () => {
        currentWeekStart.setDate(currentWeekStart.getDate() - 7);
        renderPage(); // ページを再レンダリング
      });
      nextWeekButton.addEventListener('click', () => {
        currentWeekStart.setDate(currentWeekStart.getDate() + 7);
        renderPage(); // ページを再レンダリング
      });

      backToHomeButton.addEventListener('click', () => {
        window.location.href = 'casual_home.php';
      });

      // 初期レンダリング
      renderPage();
    })();
  </script>
</body>

</html>