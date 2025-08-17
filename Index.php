<!-- save as index.php -->
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>PHP Calculator</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main class="app">
    <div class="card">
      <header class="card-header">
        <div>
          <h1>Calculator</h1>
          <div class="mode">PHP + AJAX</div>
        </div>
        <div class="header-actions">
          <button id="themeToggle" class="chip" aria-pressed="false" title="Toggle dark mode">🌙</button>
          <button id="showHistory" class="chip" title="Show history">🕘</button>
        </div>
      </header>

      <div class="display" id="display" role="status" aria-live="polite">0</div>

      <div class="controls">
        <div class="row">
          <button class="btn btn-ac" data-action="clear">AC</button>
          <button class="btn" data-action="plusminus">±</button>
          <button class="btn" data-action="percent">%</button>
          <button class="btn btn-op" data-op="/">÷</button>
        </div>

        <div class="row">
          <button class="btn" data-digit="7">7</button>
          <button class="btn" data-digit="8">8</button>
          <button class="btn" data-digit="9">9</button>
          <button class="btn btn-op" data-op="*">×</button>
        </div>

        <div class="row">
          <button class="btn" data-digit="4">4</button>
          <button class="btn" data-digit="5">5</button>
          <button class="btn" data-digit="6">6</button>
          <button class="btn btn-op" data-op="-">−</button>
        </div>

        <div class="row">
          <button class="btn" data-digit="1">1</button>
          <button class="btn" data-digit="2">2</button>
          <button class="btn" data-digit="3">3</button>
          <button class="btn btn-op" data-op="+">+</button>
        </div>

        <div class="row">
          <button class="btn wide" data-digit="0">0</button>
          <button class="btn" data-digit=".">.</button>
          <button class="btn btn-eq" data-action="equals">=</button>
        </div>
      </div>

      <div class="status" id="status" aria-live="polite"></div>
    </div>

    <!-- History panel (hidden by default) -->
    <aside class="history-panel" id="historyPanel" aria-hidden="true">
      <div class="history-header">
        <h2>History</h2>
        <div>
          <button id="clearHistory" class="chip">Clear</button>
          <button id="closeHistory" class="chip">Close</button>
        </div>
      </div>
      <ul id="historyList" class="history-list" aria-label="Calculation history"></ul>
      <div class="history-footer">Click an item to load its result</div>
    </aside>
  </main>

<script>
/* Calculator with Dark Mode & Local History
   - History stored in localStorage under 'calc-history' (array of {expr, result, ts})
   - Theme stored in localStorage under 'calc-theme' ('dark'|'light')
*/

(() => {
  const display = document.getElementById('display');
  const status = document.getElementById('status');
  const historyPanel = document.getElementById('historyPanel');
  const historyList = document.getElementById('historyList');
  const themeToggle = document.getElementById('themeToggle');
  const showHistoryBtn = document.getElementById('showHistory');
  const closeHistoryBtn = document.getElementById('closeHistory');
  const clearHistoryBtn = document.getElementById('clearHistory');

  // state
  let current = '0';
  let previous = null;
  let operator = null;
  let waitingForNew = false;

  const HISTORY_KEY = 'calc-history';
  const THEME_KEY = 'calc-theme';
  const HISTORY_LIMIT = 30;

  // Theme
  function applyTheme(theme) {
    if (theme === 'dark') document.documentElement.classList.add('dark');
    else document.documentElement.classList.remove('dark');
    themeToggle.setAttribute('aria-pressed', theme === 'dark');
    themeToggle.textContent = theme === 'dark' ? '☀️' : '🌙';
    localStorage.setItem(THEME_KEY, theme);
  }
  themeToggle.addEventListener('click', () => {
    const cur = localStorage.getItem(THEME_KEY) === 'dark' ? 'light' : 'dark';
    applyTheme(cur);
  });
  // initialize theme
  const savedTheme = localStorage.getItem(THEME_KEY) || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  applyTheme(savedTheme);

  // History management
  function loadHistory() {
    try {
      const raw = localStorage.getItem(HISTORY_KEY);
      return raw ? JSON.parse(raw) : [];
    } catch (e) {
      return [];
    }
  }
  function saveHistory(arr) {
    localStorage.setItem(HISTORY_KEY, JSON.stringify(arr.slice(0, HISTORY_LIMIT)));
  }
  function pushHistory(expr, result) {
    const arr = loadHistory();
    arr.unshift({ expr, result, ts: Date.now() });
    saveHistory(arr);
    renderHistory();
  }
  function clearHistory() {
    localStorage.removeItem(HISTORY_KEY);
    renderHistory();
  }
  function renderHistory() {
    const arr = loadHistory();
    historyList.innerHTML = '';
    if (arr.length === 0) {
      const li = document.createElement('li');
      li.className = 'history-empty';
      li.textContent = 'No history yet';
      historyList.appendChild(li);
      return;
    }
    arr.forEach((h, idx) => {
      const li = document.createElement('li');
      li.className = 'history-item';
      li.innerHTML = `<div class="expr">${h.expr}</div><div class="res">= ${h.result}</div>`;
      li.addEventListener('click', () => {
        current = String(h.result);
        previous = null;
        operator = null;
        waitingForNew = true;
        updateDisplay();
        historyPanelClose();
      });
      historyList.appendChild(li);
    });
  }

  // history panel controls
  function historyPanelOpen() {
    renderHistory();
    historyPanel.classList.add('open');
    historyPanel.setAttribute('aria-hidden', 'false');
  }
  function historyPanelClose() {
    historyPanel.classList.remove('open');
    historyPanel.setAttribute('aria-hidden', 'true');
  }
  showHistoryBtn.addEventListener('click', historyPanelOpen);
  closeHistoryBtn.addEventListener('click', historyPanelClose);
  clearHistoryBtn.addEventListener('click', () => { clearHistory(); status.textContent = 'History cleared'; });

  // display
  function updateDisplay() {
    if (current.length > 18) display.textContent = Number(current).toExponential(8);
    else display.textContent = current;
  }

  function clearAll() {
    current = '0'; previous = null; operator = null; waitingForNew = false;
    status.textContent = '';
    updateDisplay();
  }

  function inputDigit(d) {
    if (waitingForNew) {
      current = (d === '.') ? '0.' : d;
      waitingForNew = false;
    } else {
      if (d === '.' && current.includes('.')) return;
      current = (current === '0' && d !== '.') ? d : current + d;
    }
    updateDisplay();
  }

  function togglePlusMinus() {
    if (current === '0') return;
    current = current.startsWith('-') ? current.slice(1) : '-' + current;
    updateDisplay();
  }

  function percent() {
    current = (Number(current) / 100).toString();
    updateDisplay();
  }

  function chooseOperator(op) {
    if (operator && !waitingForNew) {
      computeResult();
    }
    previous = current;
    operator = op;
    waitingForNew = true;
    status.textContent = `${previous} ${op}`;
  }

  async function computeResult() {
    if (!operator || previous === null) return;
    const payload = new URLSearchParams();
    payload.append('num1', previous);
    payload.append('num2', current);
    payload.append('operator', operator);

    try {
      const res = await fetch('calculate.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: payload.toString()
      });
      if (!res.ok) throw new Error('Network response not OK');

      const data = await res.json();
      if (data.success) {
        const expr = `${previous} ${operator} ${current}`;
        current = String(data.result);
        previous = null;
        operator = null;
        waitingForNew = true;
        status.textContent = '';
        updateDisplay();
        pushHistory(expr, current);
      } else {
        status.textContent = data.error || 'Calculation error';
      }
    } catch (err) {
      status.textContent = 'Request failed: ' + err.message;
    }
  }

  // Button handling
  document.querySelectorAll('.btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const digit = btn.dataset.digit;
      const action = btn.dataset.action;
      const op = btn.dataset.op;

      if (digit !== undefined) inputDigit(digit);
      else if (action === 'clear') clearAll();
      else if (action === 'plusminus') togglePlusMinus();
      else if (action === 'percent') percent();
      else if (action === 'equals') computeResult();
      else if (op !== undefined) chooseOperator(op);
    });
  });

  // keyboard support
  window.addEventListener('keydown', (e) => {
    if ((e.key >= '0' && e.key <= '9') || e.key === '.') {
      inputDigit(e.key);
    } else if (e.key === 'Backspace') {
      current = current.slice(0, -1) || '0';
      updateDisplay();
    } else if (e.key === 'Escape') {
      clearAll();
    } else if (['+','-','*','/'].includes(e.key)) {
      chooseOperator(e.key);
    } else if (e.key === 'Enter' || e.key === '=') {
      computeResult();
    }
  });

  // init
  clearAll();
  renderHistory();
})();
</script>
</body>
</html>
