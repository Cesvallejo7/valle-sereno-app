<!doctype html>
<html lang="es">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Valle Sereno</title>
    <link rel="stylesheet" href="styles.css" />
  </head>
  <body>
    <main id="login-view" class="login-shell hidden">
      <section class="login-panel">
        <p class="eyebrow">Finca Valle Sereno</p>
        <h1>Control financiero</h1>
        <form id="login-form" class="stack">
          <label>
            Usuario
            <input name="username" autocomplete="username" required />
          </label>
          <label>
            Contraseña
            <input name="password" type="password" autocomplete="current-password" required />
          </label>
          <button type="submit">Entrar</button>
          <p id="login-error" class="error"></p>
        </form>
      </section>
    </main>

    <main id="app-view" class="app-shell hidden">
      <header class="topbar">
        <div>
          <p class="eyebrow">Finca Valle Sereno</p>
          <h1>Ingresos y egresos</h1>
        </div>
        <div class="topbar-actions">
          <select id="year-select" aria-label="Año">
            <option value="2026">2026</option>
          </select>
          <select id="month-select" aria-label="Mes">
            <option value="all">Todos los meses</option>
            <option value="1">Enero</option>
            <option value="2">Febrero</option>
            <option value="3">Marzo</option>
            <option value="4">Abril</option>
            <option value="5">Mayo</option>
            <option value="6">Junio</option>
            <option value="7">Julio</option>
            <option value="8">Agosto</option>
            <option value="9">Septiembre</option>
            <option value="10">Octubre</option>
            <option value="11">Noviembre</option>
            <option value="12">Diciembre</option>
          </select>
          <a id="export-link" class="secondary-button" href="api.php?action=export&year=2026&month=all">Exportar CSV</a>
          <button id="logout-button" class="ghost-button">Salir</button>
        </div>
      </header>

      <section class="kpi-grid">
        <article class="kpi income"><span>Ingresos</span><strong id="kpi-income">$0</strong></article>
        <article class="kpi expense"><span>Egresos</span><strong id="kpi-expense">$0</strong></article>
        <article class="kpi net"><span>Utilidad neta</span><strong id="kpi-net">$0</strong></article>
        <article class="kpi avocado"><span>Kg aguacate</span><strong id="kpi-kg">0</strong></article>
      </section>

      <section class="content-grid">
        <article class="panel form-panel">
          <div class="panel-heading">
            <h2>Nuevo movimiento</h2>
            <p>Registra ingresos, egresos o ventas de aguacate.</p>
          </div>
          <form id="transaction-form" class="transaction-form">
            <label>Tipo<select name="type" id="type-field"><option value="income">Ingreso</option><option value="expense">Egreso</option></select></label>
            <label>Fecha<input name="date" type="date" required /></label>
            <label>Fuente<select name="source" id="source-field"></select></label>
            <label>Categoria<select name="category" id="category-field" required></select></label>
            <label>Valor<input name="amount" inputmode="decimal" placeholder="0" required /></label>
            <label>Kg<input name="quantity_kg" inputmode="decimal" placeholder="Solo si aplica" /></label>
            <label>Precio/kg<input name="unit_price" inputmode="decimal" placeholder="Solo si aplica" /></label>
            <label>Variedad<select name="variety" id="variety-field"></select></label>
            <label class="wide">Descripción<input name="description" placeholder="Detalle, proveedor, nota o comprobante" /></label>
            <button type="submit" class="wide">Guardar movimiento</button>
            <p id="form-message" class="form-message wide"></p>
          </form>
        </article>

        <article class="panel">
          <div class="panel-heading">
            <h2>Resumen mensual</h2>
            <p>Ingresos, egresos y utilidad por mes.</p>
          </div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Mes</th><th>Ingresos</th><th>Egresos</th><th>Neto</th></tr></thead>
              <tbody id="monthly-body"></tbody>
            </table>
          </div>
        </article>
      </section>

      <section class="content-grid">
        <article class="panel">
          <div class="panel-heading"><h2>Ingresos por fuente</h2><p>Aguacate, cafe, hospedaje y otros.</p></div>
          <div id="income-breakdown" class="breakdown"></div>
        </article>
        <article class="panel">
          <div class="panel-heading"><h2>Egresos por categoria</h2><p>Sueldos, facturas, aseo y demas.</p></div>
          <div id="expense-breakdown" class="breakdown"></div>
        </article>
      </section>

      <section class="panel">
        <div class="panel-heading"><h2>Ingresos vs egresos</h2><p>Comparativo mensual del año seleccionado.</p></div>
        <div id="line-chart" class="line-chart" aria-label="Grafico de linea de ingresos y egresos"></div>
      </section>

      <section class="panel">
        <div class="panel-heading row-heading">
          <div><h2>Movimientos recientes</h2><p>Ultimos registros del filtro seleccionado.</p></div>
          <button id="refresh-button" class="secondary-button">Actualizar</button>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Fecha</th><th>Tipo</th><th>Fuente/Categoria</th><th>Detalle</th><th>Kg</th><th>Valor</th></tr></thead>
            <tbody id="recent-body"></tbody>
          </table>
        </div>
      </section>
    </main>

    <script src="app.js"></script>
  </body>
</html>
