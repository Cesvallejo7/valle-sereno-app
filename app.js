const loginView = document.querySelector("#login-view");
const appView = document.querySelector("#app-view");
const loginForm = document.querySelector("#login-form");
const loginError = document.querySelector("#login-error");
const logoutButton = document.querySelector("#logout-button");
const yearSelect = document.querySelector("#year-select");
const monthSelect = document.querySelector("#month-select");
const exportLink = document.querySelector("#export-link");
const transactionForm = document.querySelector("#transaction-form");
const typeField = document.querySelector("#type-field");
const sourceField = document.querySelector("#source-field");
const categoryField = document.querySelector("#category-field");
const varietyField = document.querySelector("#variety-field");
const formMessage = document.querySelector("#form-message");
const refreshButton = document.querySelector("#refresh-button");

let optionState = {
  incomeSources: [],
  expenseCategories: [],
  avocadoVarieties: [],
};

const incomeCategoryBySource = {
  Aguacate: "Venta aguacate",
  Cafe: "Venta cafe",
  Hospedaje: "Hospedaje",
  Frijol: "Venta frijol",
  Maiz: "Venta maiz",
  Otros: "Otros ingresos",
};

const displayLabels = {
  Cafe: "Café",
  Maiz: "Maíz",
};

const money = new Intl.NumberFormat("es-CO", {
  style: "currency",
  currency: "COP",
  maximumFractionDigits: 0,
});

const number = new Intl.NumberFormat("es-CO", {
  maximumFractionDigits: 1,
});

function today() {
  return new Date().toISOString().slice(0, 10);
}

function setVisible(view) {
  loginView.classList.toggle("hidden", view !== "login");
  appView.classList.toggle("hidden", view !== "app");
}

async function api(path, options = {}) {
  const response = await fetch(apiUrl(path), {
    credentials: "same-origin",
    headers: {
      "Content-Type": "application/json",
      ...(options.headers || {}),
    },
    ...options,
  });
  const text = await response.text();
  const payload = text ? JSON.parse(text) : {};
  if (!response.ok) {
    throw new Error(payload.error || "No se pudo completar la accion.");
  }
  return payload;
}

function apiUrl(path) {
  const [route, query = ""] = path.split("?");
  const action = route.replace(/^\/api\//, "");
  const params = new URLSearchParams(query);
  const actionMap = {
    "export.csv": "export",
  };
  params.set("action", actionMap[action] || action);
  return `api.php?${params.toString()}`;
}

function formatMoney(value) {
  return money.format(Math.round(Number(value || 0)));
}

function formatKg(value) {
  return number.format(Number(value || 0));
}

function formatMillionsAxis(value) {
  if (!value) return "0";
  return `${Math.round(value / 1000000)}m`;
}

function chartStepFor(maxValue) {
  if (maxValue <= 0) return 20000000;
  if (maxValue <= 60000000) return 20000000;
  if (maxValue <= 150000000) return 50000000;
  return 100000000;
}

function setDefaultFormValues() {
  transactionForm.elements.date.value = today();
  sourceField.value = "Aguacate";
  categoryField.value = "Venta aguacate";
  varietyField.value = "Hass";
}

function syncTypeFields() {
  const isIncome = typeField.value === "income";
  sourceField.disabled = !isIncome;
  if (isIncome && !sourceField.value) {
    sourceField.value = "Aguacate";
  }
  renderCategoryOptions();
  syncVarietyField();
}

function syncVarietyField() {
  const isAvocadoIncome = typeField.value === "income" && sourceField.value === "Aguacate";
  varietyField.disabled = !isAvocadoIncome;
  if (isAvocadoIncome && !varietyField.value) {
    varietyField.value = "Hass";
  }
  if (!isAvocadoIncome) {
    varietyField.value = "";
  }
}

function renderSelect(select, values, selectedValue = "") {
  select.innerHTML = values
    .map((value) => {
      const selected = value === selectedValue ? " selected" : "";
      return `<option value="${escapeHtml(value)}"${selected}>${escapeHtml(displayLabels[value] || value)}</option>`;
    })
    .join("");
}

function renderCategoryOptions() {
  const isIncome = typeField.value === "income";
  if (isIncome) {
    const source = sourceField.value || "Aguacate";
    const category = incomeCategoryBySource[source] || "Otros ingresos";
    renderSelect(categoryField, [category], category);
    return;
  }
  const selected = optionState.expenseCategories.includes(categoryField.value)
    ? categoryField.value
    : "Sueldos";
  renderSelect(categoryField, optionState.expenseCategories, selected);
}

function escapeHtml(value) {
  return String(value ?? "")
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;");
}

function renderMonthly(rows) {
  const body = document.querySelector("#monthly-body");
  body.innerHTML = rows
    .map((row) => {
      const netClass = row.net >= 0 ? "positive" : "negative";
      return `
        <tr>
          <td>${row.label}</td>
          <td class="number">${formatMoney(row.income)}</td>
          <td class="number">${formatMoney(row.expense)}</td>
          <td class="number ${netClass}">${formatMoney(row.net)}</td>
        </tr>
      `;
    })
    .join("");
}

function renderLineChart(rows, selectedMonth) {
  const container = document.querySelector("#line-chart");
  const width = 960;
  const height = 300;
  const padding = { top: 24, right: 28, bottom: 44, left: 76 };
  const plotWidth = width - padding.left - padding.right;
  const plotHeight = height - padding.top - padding.bottom;
  const maxValue = Math.max(...rows.flatMap((row) => [row.income, row.expense]), 0);
  const step = chartStepFor(maxValue);
  const axisMax = Math.max(step, Math.ceil(maxValue / step) * step);
  const x = (index) => padding.left + (plotWidth * index) / Math.max(rows.length - 1, 1);
  const y = (value) => padding.top + plotHeight - (Number(value || 0) / axisMax) * plotHeight;
  const incomePoints = rows.map((row, index) => `${x(index)},${y(row.income)}`).join(" ");
  const expensePoints = rows.map((row, index) => `${x(index)},${y(row.expense)}`).join(" ");
  const gridValues = [];
  for (let value = axisMax; value >= 0; value -= step) {
    gridValues.push(value);
  }
  const selected = Number(selectedMonth || 0);

  container.innerHTML = `
    <svg viewBox="0 0 ${width} ${height}" role="img">
      <title>Ingresos y egresos por mes</title>
      ${gridValues
        .map((value) => {
          const lineY = y(value);
          return `
            <line class="chart-grid" x1="${padding.left}" y1="${lineY}" x2="${width - padding.right}" y2="${lineY}"></line>
            <text class="chart-axis-label" x="${padding.left - 10}" y="${lineY + 4}" text-anchor="end">${formatMillionsAxis(value)}</text>
          `;
        })
        .join("")}
      <polyline class="chart-line income-line" points="${incomePoints}"></polyline>
      <polyline class="chart-line expense-line" points="${expensePoints}"></polyline>
      ${rows
        .map((row, index) => {
          const isSelected = selected === row.month;
          return `
            <g class="${isSelected ? "selected-month" : ""}">
              <circle class="income-dot" cx="${x(index)}" cy="${y(row.income)}" r="${isSelected ? 5 : 3}"></circle>
              <circle class="expense-dot" cx="${x(index)}" cy="${y(row.expense)}" r="${isSelected ? 5 : 3}"></circle>
              <text class="chart-month" x="${x(index)}" y="${height - 16}" text-anchor="middle">${escapeHtml(row.label.slice(0, 3))}</text>
            </g>
          `;
        })
        .join("")}
    </svg>
    <div class="chart-legend">
      <span><i class="legend-income"></i>Ingresos</span>
      <span><i class="legend-expense"></i>Egresos</span>
    </div>
  `;
}

function renderBreakdown(selector, rows) {
  const container = document.querySelector(selector);
  if (!rows.length) {
    container.innerHTML = `<p class="muted-empty">Sin datos para este año.</p>`;
    return;
  }
  const max = Math.max(...rows.map((row) => Number(row.total || 0)), 1);
  container.innerHTML = rows
    .map((row) => {
      const width = Math.max(3, Math.round((Number(row.total || 0) / max) * 100));
      return `
        <div class="breakdown-row">
          <strong>${escapeHtml(row.label)}</strong>
          <span>${formatMoney(row.total)}</span>
          <div class="bar"><span style="width: ${width}%"></span></div>
        </div>
      `;
    })
    .join("");
}

function renderRecent(rows) {
  const body = document.querySelector("#recent-body");
  if (!rows.length) {
    body.innerHTML = `<tr><td colspan="6" class="muted-empty">Sin movimientos.</td></tr>`;
    return;
  }
  body.innerHTML = rows
    .map((row) => {
      const type = row.type === "income" ? "Ingreso" : "Egreso";
      const label = row.type === "income" ? row.source || row.category : row.category;
      const detail = [row.description, row.variety].filter(Boolean).join(" · ");
      return `
        <tr>
          <td>${escapeHtml(row.date)}</td>
          <td>${type}</td>
          <td>${escapeHtml(label)}</td>
          <td>${escapeHtml(detail || "-")}</td>
          <td class="number">${row.quantity_kg ? formatKg(row.quantity_kg) : "-"}</td>
          <td class="number">${formatMoney(row.amount)}</td>
        </tr>
      `;
    })
    .join("");
}

function renderSummary(summary) {
  document.querySelector("#kpi-income").textContent = formatMoney(summary.totals.income);
  document.querySelector("#kpi-expense").textContent = formatMoney(summary.totals.expense);
  document.querySelector("#kpi-net").textContent = formatMoney(summary.totals.net);
  document.querySelector("#kpi-kg").textContent = formatKg(summary.totals.avocadoKg);
  renderMonthly(summary.monthly);
  renderLineChart(summary.monthly, summary.month);
  renderBreakdown("#income-breakdown", summary.incomeBySource);
  renderBreakdown("#expense-breakdown", summary.expenseByCategory);
  renderRecent(summary.recent);
}

async function loadCategories() {
  const categories = await api("/api/categories");
  optionState = categories;
  renderSelect(sourceField, categories.incomeSources, sourceField.value || "Aguacate");
  renderSelect(varietyField, ["", ...categories.avocadoVarieties], varietyField.value || "Hass");
  syncTypeFields();
}

async function loadSummary() {
  const year = yearSelect.value;
  const month = monthSelect.value;
  const params = new URLSearchParams({ year, month });
  const exportParams = new URLSearchParams(params);
  exportParams.set("action", "export");
  exportLink.href = `api.php?${exportParams.toString()}`;
  const summary = await api(`/api/summary?${params.toString()}`);
  renderSummary(summary);
}

loginForm.addEventListener("submit", async (event) => {
  event.preventDefault();
  loginError.textContent = "";
  const formData = new FormData(loginForm);
  try {
    await api("/api/login", {
      method: "POST",
      body: JSON.stringify(Object.fromEntries(formData.entries())),
    });
    setVisible("app");
    await Promise.all([loadCategories(), loadSummary()]);
  } catch (error) {
    loginError.textContent = error.message;
  }
});

logoutButton.addEventListener("click", async () => {
  await api("/api/logout", { method: "POST", body: "{}" });
  setVisible("login");
});

typeField.addEventListener("change", syncTypeFields);
sourceField.addEventListener("change", () => {
  renderCategoryOptions();
  syncVarietyField();
});
yearSelect.addEventListener("change", loadSummary);
monthSelect.addEventListener("change", loadSummary);
refreshButton.addEventListener("click", loadSummary);

transactionForm.addEventListener("submit", async (event) => {
  event.preventDefault();
  formMessage.textContent = "";
  formMessage.classList.remove("success");
  const data = Object.fromEntries(new FormData(transactionForm).entries());
  if (data.type === "expense") {
    data.source = "";
  }
  try {
    await api("/api/transactions", {
      method: "POST",
      body: JSON.stringify(data),
    });
    formMessage.textContent = "Movimiento guardado.";
    formMessage.classList.add("success");
    transactionForm.reset();
    setDefaultFormValues();
    syncTypeFields();
    await Promise.all([loadCategories(), loadSummary()]);
  } catch (error) {
    formMessage.textContent = error.message;
  }
});

async function boot() {
  setDefaultFormValues();
  syncTypeFields();
  try {
    await api("/api/me");
    setVisible("app");
    await Promise.all([loadCategories(), loadSummary()]);
  } catch {
    setVisible("login");
  }
}

boot();
