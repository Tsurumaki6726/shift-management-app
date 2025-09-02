<?php
session_start();

if (!isset($_SESSION['login_ID'])) {
    header("Location: login.html");
    exit();
}

// ログインIDとロールの確認 (testuserが雇用主)
$login_ID = $_SESSION['login_ID'];
if ($login_ID !== 'testuser') {
    // 雇用主以外はアクセスできないようにリダイレクト
    header("Location: casual_home.php");
    exit();
}

$formal_shift_file = 'formal_shifts.json';
$casual_shift_file = 'shifts.txt';
$required_staff_file = 'required_staff.json';

// バイト名のリスト (login.phpと同期)
$names = [
    "tanaka",
    "suzuki",
    "yamada"
];

// JSONデータの読み込み関数
function loadJsonData($file) {
    if (file_exists($file) && filesize($file) > 0) {
        $content = file_get_contents($file);
        $data = json_decode($content, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
            return $data;
        }
    }
    return [];
}

// JSONデータの保存関数
function saveJsonData($file, $data) {
    $fp = fopen($file, 'c+');
    if ($fp) {
        if (flock($fp, LOCK_EX)) {
            ftruncate($fp, 0);
            fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            fflush($fp);
            flock($fp, LOCK_UN);
            fclose($fp);
            return true;
        }
        fclose($fp);
    }
    return false;
}

// 確定シフトデータの読み込み (生のデータとして読み込む)
$formal_shift_data_raw = loadJsonData($formal_shift_file); 
// 必要人員数の読み込み (生のデータとして読み込む)
$required_staff_raw = loadJsonData($required_staff_file); 
// 希望シフトデータの読み込み
$hope_shifts = [];
if (file_exists($casual_shift_file)) {
    $lines = file($casual_shift_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '-') !== false) {
            list($user_id, $data_string) = explode('-', $line, 2);
            $entries = explode('/', $data_string);
            
            $user_hope_for_day = [];
            foreach ($entries as $entry) {
                if (trim($entry) === '') continue;

                $parts = explode(',', $entry);
                if (count($parts) === 4) {
                    list($year, $month, $day, $status_code) = $parts;
                    $date = sprintf("%04d-%02d-%02d", intval($year), intval($month), intval($day));

                    $actual_iso_date = $date;

                    $status = ($status_code === '1') ? 'work' : 'off';
                    $user_hope_for_day[$actual_iso_date] = $status;
                }
            }
            $hope_shifts[$user_id] = $user_hope_for_day;
        }
    }
}


// POSTリクエスト処理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'save_formal_shifts') { // ラジオボタン手動変更時の保存アクション
            $incoming_formal_data = json_decode($_POST['formal_data'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid JSON data received for formal shifts.']);
                exit();
            }
            if (saveJsonData($formal_shift_file, $incoming_formal_data)) {
                echo json_encode(['status' => 'success', 'message' => '確定シフトを保存しました。']);
            } else {
                echo json_encode(['status' => 'error', 'message' => '確定シフトの保存に失敗しました。']);
            }
            exit();
        } elseif ($_POST['action'] === 'assign_shifts') { // 人員割り当てボタン押下時のアクション
            $target_week_start_iso = $_POST['currentWeekStart'];

            $all_required_staff_for_assignment = $required_staff_raw; 

            // 割り当てロジック
            $new_assignments_for_target_week = [];
            $current_date_obj = new DateTime($target_week_start_iso);

            for ($d = 0; $d < 7; $d++) {
                $iso_date = $current_date_obj->format('Y-m-d');
                $total_required_for_day = $all_required_staff_for_assignment[$iso_date] ?? 0;
                
                $hopeful_staff_for_day = [];
                foreach ($names as $name) {
                    if (isset($hope_shifts[$name][$iso_date]) && $hope_shifts[$name][$iso_date] === 'work') {
                        $hopeful_staff_for_day[] = $name;
                    }
                }

                // --- 修正箇所 ---
                $current_assigned_names = [];
                foreach ($hopeful_staff_for_day as $assigned_name_candidate) {
                    $current_assigned_names[] = $assigned_name_candidate;
                }
                // --- 修正ここまで ---
                
                foreach ($names as $name) {
                    if (in_array($name, $current_assigned_names)) {
                        $new_assignments_for_target_week[$name][$iso_date] = 'work';
                    } else {
                        $new_assignments_for_target_week[$name][$iso_date] = 'off';
                    }
                }
                $current_date_obj->modify('+1 day');
            }

            $existing_formal_shifts = loadJsonData($formal_shift_file);

            foreach ($names as $name) {
                if (!isset($existing_formal_shifts[$name])) {
                    $existing_formal_shifts[$name] = [];
                }
                $temp_date_obj = new DateTime($target_week_start_iso);
                for ($d = 0; $d < 7; $d++) {
                    $iso_date_to_update = $temp_date_obj->format('Y-m-d');
                    if (isset($new_assignments_for_target_week[$name][$iso_date_to_update])) {
                        $existing_formal_shifts[$name][$iso_date_to_update] = $new_assignments_for_target_week[$name][$iso_date_to_update];
                    } else {
                        $existing_formal_shifts[$name][$iso_date_to_update] = 'off'; 
                    }
                    $temp_date_obj->modify('+1 day');
                }
                if (empty($existing_formal_shifts[$name])) {
                    unset($existing_formal_shifts[$name]);
                }
            }

            if (saveJsonData($formal_shift_file, $existing_formal_shifts)) {
                echo json_encode(['status' => 'success', 'message' => 'シフトを自動割り当てしました。']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'シフトの自動割り当てに失敗しました。']);
            }
            exit();
        }
    }
}

$all_formal_shift_data = $formal_shift_data_raw; 
$formal_shift_data_json = json_encode($all_formal_shift_data);

$hope_shifts_json = json_encode($hope_shifts);

$all_required_staff_data = $required_staff_raw;
$all_required_staff_data_json = json_encode($all_required_staff_data);

$names_json = json_encode($names);

?>
<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>フォーマルシフト管理 - カジュアルシフトシステム</title>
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

    #createShiftButton,
    #returnLoginButton,
    #assignShiftsButton {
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

    #createShiftButton:hover,
    #createShiftButton:focus-visible,
    #returnLoginButton:hover,
    #returnLoginButton:focus-visible,
    #assignShiftsButton:hover,
    #assignShiftsButton:focus-visible {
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
      min-width: 900px;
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

    .radiobutton-container {
      display: flex;
      gap: 12px;
      justify-content: center;
      align-items: center;
    }

    input[type="radio"] {
      accent-color: #00704a;
      width: 16px;
      height: 16px;
      cursor: pointer;
    }

    label.radio-label {
      cursor: pointer;
      user-select: none;
      font-weight: 500;
      color: #004b36;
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
  <header role="banner" aria-label="フォーマルシフト管理">
    <button id="returnLoginButton" aria-label="ログイン画面へ戻るボタン" type="button">
      <span class="icon" aria-hidden="true">⤺</span> ログイン画面へ戻る
    </button>
    <div id="weekTitle">2025/01/01 ～ 2025/01/07 のシフト</div>
    <button id="createShiftButton" aria-label="シフト表の作成ボタン" type="button">
      <span class="icon" aria-hidden="true">＋</span> シフト表の作成
    </button>
    <button id="assignShiftsButton" aria-label="人員割り当てボタン" type="button">
      <span class="icon" aria-hidden="true">✨</span> 人員割り当て
    </button>
  </header>
  <main role="main" aria-label="フォーマルシフトテーブル">
    <table>
      <thead>
        <tr>
          <th scope="col">名前</th>
          </tr>
      </thead>
      <tbody id="tableBody">
        </tbody>
    </table>
  </main>
  <nav class="week-nav" aria-label="週ナビゲーション">
    </nav>

  <script>
    (() => {
      const names = JSON.parse('<?php echo $names_json; ?>');

      const WEEKDAYS_JP = ['日', '月', '火', '水', '木', '金', '土'];
      const weekTitle = document.getElementById('weekTitle');
      const tableBody = document.getElementById('tableBody');
      const theadRow = document.querySelector('thead tr');
      const returnLoginButton = document.getElementById('returnLoginButton');
      const createShiftButton = document.getElementById('createShiftButton');
      const assignShiftsButton = document.getElementById('assignShiftsButton');

      const initialFormalShiftData = JSON.parse('<?php echo $formal_shift_data_json; ?>');
      const initialCasualShiftData = JSON.parse('<?php echo $hope_shifts_json; ?>');
      const initialRequiredStaffData = JSON.parse('<?php echo $all_required_staff_data_json; ?>');


      let currentWeekStart = getStartOfWeek(new Date());

      function getAssignmentWeekStart() {
          const assignmentWeekStart = getStartOfWeek(new Date());
          assignmentWeekStart.setDate(assignmentWeekStart.getDate() + 7);
          return assignmentWeekStart;
      }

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

      async function saveFormalShiftDataToServer(dataToSave) {
        const response = await fetch(window.location.href, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: `action=save_formal_shifts&formal_data=${encodeURIComponent(JSON.stringify(dataToSave))}`
        });

        if (!response.ok) {
          throw new Error('Network response was not ok');
        }
        return response.json();
      }

      function clearTable() {
        while (theadRow.children.length > 1) {
          theadRow.removeChild(theadRow.lastChild);
        }
        tableBody.innerHTML = '';
      }

      function renderHeaderDates(startDate) {
        for (let i = 0; i < 7; i++) {
          const date = new Date(startDate);
          date.setDate(startDate.getDate() + i);
          let th = document.createElement('th');
          th.scope = 'col';
          th.textContent = formatDateWithWeekday(date);
          theadRow.appendChild(th);
        }
      }

      function renderRows(startDate, formalShiftData, casualShiftData, requiredStaffData) {
        for (let i = 0; i < names.length; i++) {
          let tr = document.createElement('tr');

          let tdName = document.createElement('td');
          tdName.textContent = names[i];
          tr.appendChild(tdName);

          for (let j = 0; j < 7; j++) {
            let td = document.createElement('td');
            td.setAttribute('role', 'gridcell');

            const dateForCell = new Date(startDate);
            dateForCell.setDate(startDate.getDate() + j);
            const isoDateForCell = dateForCell.toISOString().slice(0, 10);

            const casualUserDailyStatus = casualShiftData[names[i]] && casualShiftData[names[i]][isoDateForCell] ?
                                         casualShiftData[names[i]][isoDateForCell] : 'off';

            let container = document.createElement('div');
            container.className = 'radiobutton-container';
            if (casualUserDailyStatus === 'work') {
                container.style.border = '2px solid #FFD700';
                container.title = `${names[i]}さんがこの日の勤務を希望しています。`;
                container.style.borderRadius = '10px';
                container.style.padding = '5px';
            }


            let workRadioId = `work_${i}_${j}`;
            let noWorkRadioId = `nowork_${i}_${j}`;

            let workInput = document.createElement('input');
            workInput.type = 'radio';
            workInput.name = `attendance_${i}_${j}`;
            workInput.id = workRadioId;
            workInput.value = 'work';
            workInput.setAttribute('aria-label', `${names[i]}さんの${formatDateWithWeekday(dateForCell)}の出勤`);

            let workLabel = document.createElement('label');
            workLabel.htmlFor = workRadioId;
            workLabel.className = 'radio-label';
            workLabel.textContent = '出勤';

            let noWorkInput = document.createElement('input');
            noWorkInput.type = 'radio';
            noWorkInput.name = `attendance_${i}_${j}`;
            noWorkInput.id = noWorkRadioId;
            noWorkInput.value = 'off';
            noWorkInput.setAttribute('aria-label', `${names[i]}さんの${formatDateWithWeekday(dateForCell)}の出勤不可`);

            let noWorkLabel = document.createElement('label');
            noWorkLabel.htmlFor = noWorkRadioId;
            noWorkLabel.className = 'radio-label';
            noWorkLabel.textContent = '出勤不可';

            const formalUserDailyStatus = formalShiftData[names[i]] && formalShiftData[names[i]][isoDateForCell]
                                          ? formalShiftData[names[i]][isoDateForCell] : 'off';

            if (formalUserDailyStatus === 'work') {
              workInput.checked = true;
            } else {
              noWorkInput.checked = true;
            }

            workInput.addEventListener('change', saveCurrentWeekSelection);
            noWorkInput.addEventListener('change', saveCurrentWeekSelection);

            const requiredCount = requiredStaffData[isoDateForCell] !== undefined ? requiredStaffData[isoDateForCell] : 0;
            const requiredSpan = document.createElement('span');
            requiredSpan.textContent = `必要: ${requiredCount}人`;
            requiredSpan.style.fontSize = '0.75em';
            requiredSpan.style.color = '#004b36';
            requiredSpan.style.display = 'block';


            container.appendChild(workInput);
            container.appendChild(workLabel);
            container.appendChild(noWorkInput);
            container.appendChild(noWorkLabel);
            td.appendChild(requiredSpan);
            td.appendChild(container);
            tr.appendChild(td);
          }
          tableBody.appendChild(tr);
        }
      }

      function updateWeekTitle(startDate) {
        let endDate = new Date(startDate);
        endDate.setDate(startDate.getDate() + 6);
        weekTitle.textContent = `${formatDate(startDate)} ～ ${formatDate(endDate)} のシフト`;
      }

      async function saveCurrentWeekSelection() {
        let formalData = initialFormalShiftData;

        for (let i = 0; i < names.length; i++) {
          const name = names[i];
          if (!formalData[name]) {
            formalData[name] = {};
          }

          for (let j = 0; j < 7; j++) {
            const dateForCell = new Date(currentWeekStart);
            dateForCell.setDate(currentWeekStart.getDate() + j);
            const isoDate = dateForCell.toISOString().slice(0, 10);

            const selectedRadio = document.querySelector(`input[name="attendance_${i}_${j}"]:checked`);

            if (selectedRadio) {
                formalData[name][isoDate] = selectedRadio.value;
            } else {
                formalData[name][isoDate] = 'off';
            }
          }
          let allOffForThisWeek = true;
          for(let k=0; k<7; k++){
              const dCell = new Date(currentWeekStart);
              dCell.setDate(currentWeekStart.getDate() + k);
              const isoD = dCell.toISOString().slice(0,10);
              if(formalData[name][isoD] === 'work'){
                  allOffForThisWeek = false;
                  break;
              }
          }
          if(allOffForThisWeek){
              for(let k=0; k<7; k++){
                  const dCell = new Date(currentWeekStart);
                  dCell.setDate(currentWeekStart.getDate() + k);
                  const isoD = dCell.toISOString().slice(0,10);
                  if(formalData[name][isoD] !== undefined){
                      delete formalData[name][isoD];
                  }
              }
          }


          if (Object.keys(formalData[name]).length === 0) {
            delete formalData[name];
          }
        }
        try {
          await saveFormalShiftDataToServer(formalData);
          console.log('確定シフトをサーバーに保存しました。');
        } catch (error) {
          console.error('確定シフトの保存に失敗しました:', error);
          alert('確定シフトの保存に失敗しました。');
        }
      }

      function renderPage() {
        clearTable();
        renderHeaderDates(currentWeekStart);
        renderRows(currentWeekStart, initialFormalShiftData, initialCasualShiftData, initialRequiredStaffData);
        updateWeekTitle(currentWeekStart);
      }

      returnLoginButton.addEventListener('click', async () => {
        if (confirm('現在のシフトの変更を保存してログアウトしますか？')) {
          await saveCurrentWeekSelection();
        }
        window.location.href = 'logout.php';
      });

      createShiftButton.addEventListener('click', async () => {
        await saveCurrentWeekSelection();
        window.location.href = 'formal_create_shift.php';
      });

      assignShiftsButton.addEventListener('click', async () => {
        if (!confirm('来週のシフトを自動割り当てします。よろしいですか？\n（既存の確定シフトは上書きされます）')) {
            return;
        }

        const assignmentTargetWeekStart = getAssignmentWeekStart();

        try {
            const response = await fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=assign_shifts&currentWeekStart=${assignmentTargetWeekStart.toISOString().slice(0, 10)}`
            });

            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            const result = await response.json();
            alert(result.message);
            window.location.reload();
        } catch (error) {
            console.error('シフト割り当てエラー:', error);
            alert('シフトの自動割り当てに失敗しました。');
        }
      });

      renderPage();

    })();
  </script>

</body>

</html>