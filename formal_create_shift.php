<?php
// PHPスクリプトはHTMLの上部に配置
session_start(); // セッション開始
// ログインチェック (雇用主用)
if (!isset($_SESSION['login_ID']) || $_SESSION['login_ID'] !== 'testuser') { // 'testuser'は雇用主のIDを想定
    header("Location: login.html");
    exit();
}

$required_staff_file = 'required_staff.json'; // 必要人員数データ

// 必要人員数の保存処理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_required_staff') {
    $incoming_required_staff_data = json_decode($_POST['required_data'], true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("formal_create_shift.php: JSON Decode Error for incoming_required_staff_data: " . json_last_error_msg());
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON data received.']);
        exit();
    }

    $all_required_staff = [];
    if (file_exists($required_staff_file)) {
        $file_content = file_get_contents($required_staff_file);
        if ($file_content !== false && $file_content !== '') {
            $all_required_staff = json_decode($file_content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log("formal_create_shift.php: JSON Decode Error for existing required_staff_file: " . json_last_error_msg() . " Content: " . $file_content);
                $all_required_staff = [];
            }
        }
    }

    // 新しいデータで既存のデータを上書きまたはマージ
    foreach ($incoming_required_staff_data as $date => $count) {
        $all_required_staff[$date] = $count;
    }

    $fp = fopen($required_staff_file, 'c+');
    if ($fp) {
        if (flock($fp, LOCK_EX)) {
            ftruncate($fp, 0);
            fwrite($fp, json_encode($all_required_staff, JSON_PRETTY_PRINT));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);
    } else {
        error_log("formal_create_shift.php: CRITICAL: Failed to open required_staff_file for writing: " . $required_staff_file);
    }

    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'message' => '必要人員数を保存しました。']);
    exit();
}

// 必要人員数の読み込み
$all_required_staff_data = [];
if (file_exists($required_staff_file)) {
    $file_content = file_get_contents($required_staff_file);
    if ($file_content !== false && $file_content !== '') {
        $all_required_staff_data = json_decode($file_content, true);
        if (json_last_error() !== JSON_ERROR_NONE) $all_required_staff_data = [];
    }
}
$all_required_staff_data_json = json_encode($all_required_staff_data);
?>
<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>必要人員数設定 - カジュアルシフトシステム</title>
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
      user-select: none;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
    }

    #saveButton,
    #returnButton {
      background: #00704a;
      color: white;
      border: none;
      border-radius: 12px;
      padding: 10px 18px;
      font-weight: 700;
      font-size: 1rem;
      cursor: pointer;
      box-shadow: 0 6px 12px rgba(0, 112, 74, 0.6);
      display: flex;
      align-items: center;
      gap: 6px;
      transition: background-color 0.3s ease, transform 0.15s ease;
      white-space: nowrap;
      user-select: none;
    }

    #saveButton:hover,
    #saveButton:focus-visible,
    #returnButton:hover,
    #returnButton:focus-visible {
      background: #004b36;
      outline: none;
      transform: scale(1.05);
    }

    .icon {
      font-size: 1rem;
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
    }

    table {
      border-collapse: collapse;
      width: 100%;
      min-width: 600px; /* 最小幅を調整 */
      user-select: none;
    }

    thead tr {
      background: #00704a;
      color: #ffffff;
    }

    th,
    td {
      border: 1px solid #004b36;
      padding: 12px 10px;
      text-align: center;
      vertical-align: middle;
      font-weight: 600;
      font-size: 0.9rem;
    }

    thead th:first-child,
    tbody td:first-child {
      text-align: left;
      padding-left: 20px;
    }

    tbody tr:nth-child(even) {
      background: rgba(0, 112, 74, 0.1);
    }

    tbody tr:nth-child(odd) {
      background: rgba(0, 112, 74, 0.05);
    }

    input[type="number"] {
      width: 60px; /* 入力フィールドの幅を調整 */
      padding: 8px;
      border: 1px solid #004b36;
      border-radius: 8px;
      text-align: center;
      font-size: 0.9rem;
      color: #003d2e;
      background-color: rgba(255, 255, 255, 0.7);
      -moz-appearance: textfield; /* Firefoxの矢印を非表示 */
    }

    input[type="number"]::-webkit-outer-spin-button,
    input[type="number"]::-webkit-inner-spin-button {
      -webkit-appearance: none; /* Chrome, Safariの矢印を非表示 */
      margin: 0;
    }

    .week-nav {
      max-width: 1200px;
      margin: 20px auto 0 auto;
      display: flex;
      justify-content: space-between;
      gap: 16px;
      user-select: none;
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
  </style>
</head>

<body>
  <header role="banner" aria-label="必要人員数設定">
    <button id="returnButton" aria-label="シフト管理画面へ戻るボタン" type="button">
      <span class="icon" aria-hidden="true">⤺</span> シフト管理画面へ戻る
    </button>
    <div id="weekTitle">2025/01/01 ～ 2025/01/07 の必要人員数</div>
    <button id="saveButton" aria-label="必要人員数を保存ボタン" type="button">
      <span class="icon" aria-hidden="true">💾</span> 保存
    </button>
  </header>
  <main role="main" aria-label="必要人員数設定テーブル">
    <table>
      <thead>
        <tr>
          <th scope="col">日付</th>
          <th scope="col">必要人員数</th>
        </tr>
      </thead>
      <tbody id="tableBody">
        </tbody>
    </table>
  </main>
  <nav class="week-nav" aria-label="週ナビゲーション">
    <button id="prevWeekButton" aria-label="前の週へ">
      <span class="icon" aria-hidden="true">←</span> 前の週
    </button>
    <button id="nextWeekButton" aria-label="次の週へ">
      次の週 <span class="icon" aria-hidden="true">→</span>
    </button>
  </nav>

  <script>
    (() => {
      const WEEKDAYS_JP = ['日', '月', '火', '水', '木', '金', '土'];
      const weekTitle = document.getElementById('weekTitle');
      const tableBody = document.getElementById('tableBody');
      const saveButton = document.getElementById('saveButton');
      const returnButton = document.getElementById('returnButton');

      // PHPから初期データを取得
      const initialRequiredStaffData = JSON.parse('<?php echo $all_required_staff_data_json; ?>');

      let currentWeekStart = getStartOfWeek(new Date());
      currentWeekStart.setDate(currentWeekStart.getDate() + 7); // デフォルトで来週を表示

      // Utility functions
      function getStartOfWeek(date) {
        let d = new Date(date);
        const day = d.getDay();
        d.setDate(d.getDate() - day);
        d.setHours(0, 0, 0, 0);
        return d;
      }

      function formatDate(date) {
        const y = date.getFullYear();
        const m = (date.getMonth() + 1).toString().padStart(2, '0');
        const d = date.getDate().toString().padStart(2, '0');
        return `${y}/${m}/${d}`;
      }

      function formatDateWithWeekday(date) {
        return `${formatDate(date)} (${WEEKDAYS_JP[date.getDay()]})`;
      }

      // テーブルのクリア
      function clearTable() {
        tableBody.innerHTML = '';
      }

      // 行のレンダリング（日ごとの必要人員数入力）
      function renderRows(startDate, requiredStaffData) {
        for (let i = 0; i < 7; i++) {
          let tr = document.createElement('tr');
          const dateForCell = new Date(startDate);
          dateForCell.setDate(startDate.getDate() + i);
          const isoDateForCell = dateForCell.toISOString().slice(0, 10);

          // 日付列
          let tdDate = document.createElement('td');
          tdDate.textContent = formatDateWithWeekday(dateForCell);
          tr.appendChild(tdDate);

          // 必要人員数入力列
          let tdInput = document.createElement('td');
          let input = document.createElement('input');
          input.type = 'number';
          input.min = '0';
          // ★変更点: 読み込み時に -1 day して表示するロジックを削除 (正規日付で読み込むため)
          input.value = requiredStaffData[isoDateForCell] !== undefined ? requiredStaffData[isoDateForCell] : 0; 
          input.id = `required_${isoDateForCell}`; // 例: required_2025-07-16
          input.setAttribute('aria-label', `${formatDateWithWeekday(dateForCell)}の必要人員数`);
          tdInput.appendChild(input);
          tr.appendChild(tdInput);

          tableBody.appendChild(tr);
        }
      }

      function updateWeekTitle(startDate) {
        let endDate = new Date(startDate);
        endDate.setDate(startDate.getDate() + 6);
        weekTitle.textContent = `${formatDate(startDate)} ～ ${formatDate(endDate)} の必要人員数`;
      }

      // 現在の週の入力値を収集してサーバーに保存
      async function saveCurrentWeekRequiredStaff() {
        let dataToSave = {};
        for (let i = 0; i < 7; i++) {
          const dateForCell = new Date(currentWeekStart);
          dateForCell.setDate(currentWeekStart.getDate() + i);
          const isoDate = dateForCell.toISOString().slice(0, 10); // 表示されている日付

          const inputElement = document.getElementById(`required_${isoDate}`);
          if (inputElement) {
            // ★変更点: 保存する日付を +1 day するロジックを削除
            // const dateForSave = new Date(isoDate); 
            // dateForSave.setDate(dateForSave.getDate() + 1); 
            // const isoDateForSave = dateForSave.toISOString().slice(0, 10); 

            dataToSave[isoDate] = parseInt(inputElement.value, 10); // 表示されている正規の日付で保存
            if (isNaN(dataToSave[isoDate])) {
                dataToSave[isoDate] = 0; // 数字でない場合は0を保存
            }
          }
        }

        try {
          const response = await fetch(window.location.href, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=save_required_staff&required_data=${encodeURIComponent(JSON.stringify(dataToSave))}`
          });

          if (!response.ok) {
            throw new Error('Network response was not ok');
          }
          const result = await response.json();
          alert(result.message);
          // 保存後、ページをリロードして最新のデータを反映
          window.location.reload(); 
        } catch (error) {
          console.error('必要人員数の保存に失敗しました:', error);
          alert('必要人員数の保存に失敗しました。');
        }
      }

      // ページ全体のレンダリング
      function renderPage() {
        clearTable();
        // ★変更点: 読み込み時に -1 day して表示するロジックを削除
        let displayRequiredStaffData = initialRequiredStaffData; // 生データをそのまま使う

        renderRows(currentWeekStart, displayRequiredStaffData);
        updateWeekTitle(currentWeekStart);
      }

      // Event Listeners
      document.getElementById('prevWeekButton').addEventListener('click', () => {
        currentWeekStart.setDate(currentWeekStart.getDate() - 7);
        renderPage(); // ページリロードなしで表示を更新
      });

      document.getElementById('nextWeekButton').addEventListener('click', () => {
        currentWeekStart.setDate(currentWeekStart.getDate() + 7);
        renderPage(); // ページリロードなしで表示を更新
      });

      saveButton.addEventListener('click', saveCurrentWeekRequiredStaff);

      returnButton.addEventListener('click', () => {
        window.location.href = 'formal_shift.php'; // シフト管理画面へ戻る
      });

      // Initial render
      renderPage();
    })();
  </script>
</body>

</html>