(function () {
  var container = document.getElementById("painel-escanteios");
  if (!container) return;

  var modo = container.getAttribute("data-modo") || "times";
  var fonte = container.getAttribute("data-fonte") || "";
  var statusEl = document.getElementById("esc-status");
  var conteudoEl = document.getElementById("esc-conteudo");

  function esc(v) {
    return String(v == null ? "" : v)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function renderTimes(data) {
    var alta = data.alta_tendencia || data.over || [];
    var baixa = data.baixa_tendencia || data.under || [];
    var html = "";

    function tabela(titulo, lista, cor) {
      if (!lista || !lista.length) return "";
      var linhas = lista.map(function (item, i) {
        var time = esc(item.time || item.equipe || item.team || "-");
        var liga = esc(item.liga || item.league || "-");
        var jogos = esc(item.jogos || item.matches || "-");
        var media = Number(item.media_total_escanteios || item.media_total || item.media || 0).toFixed(2);
        return (
          "<tr>" +
            "<td>" + (i + 1) + ". " + time + "</td>" +
            "<td>" + liga + "</td>" +
            "<td style='text-align:center'>" + jogos + "</td>" +
            "<td style='text-align:right;color:" + cor + ";font-weight:700'>" + media + "</td>" +
          "</tr>"
        );
      }).join("");

      return (
        "<div class='s21-bloco'>" +
          "<h3>" + esc(titulo) + "</h3>" +
          "<div class='s21-scroll'><table class='s21-tbl'><thead><tr>" +
            "<th>Time</th><th>Liga</th><th style='text-align:center'>Jogos</th><th style='text-align:right'>Média escanteio</th>" +
          "</tr></thead><tbody>" + linhas + "</tbody></table></div>" +
        "</div>"
      );
    }

    html += tabela("Alta tendência de escanteios (Over)", alta, "#4ade80");
    html += tabela("Baixa tendência de escanteios (Under)", baixa, "#f87171");
    conteudoEl.innerHTML = html || "<p>Sem dados de times nesta atualização.</p>";
  }

  function renderLigas(data) {
    var ligas = Array.isArray(data.ligas) ? data.ligas : (Array.isArray(data) ? data : []);
    if (!ligas.length) {
      conteudoEl.innerHTML = "<p>Nenhuma liga encontrada no JSON.</p>";
      return;
    }

    var linhas = ligas.map(function (item) {
      var liga = esc(item.liga || item.nome || "-");
      var pais = esc(item.pais || "-");
      var jogos = esc(item.jogos || "-");
      var media = Number(item.media_total || 0).toFixed(2);
      var casa = Number(item.media_casa || 0).toFixed(2);
      var fora = Number(item.media_fora || 0).toFixed(2);
      var over95 = item.over_95_pct != null ? esc(item.over_95_pct) + "%" : "-";
      return (
        "<tr>" +
          "<td><strong>" + liga + "</strong></td>" +
          "<td>" + pais + "</td>" +
          "<td style='text-align:center'>" + jogos + "</td>" +
          "<td style='text-align:right;font-weight:700;color:#4ade80'>" + media + "</td>" +
          "<td style='text-align:right'>" + casa + "</td>" +
          "<td style='text-align:right'>" + fora + "</td>" +
          "<td style='text-align:right'>" + over95 + "</td>" +
        "</tr>"
      );
    }).join("");

    conteudoEl.innerHTML =
      "<div class='s21-scroll'><table class='s21-tbl'><thead><tr>" +
        "<th>Liga</th><th>País</th><th style='text-align:center'>Jogos</th>" +
        "<th style='text-align:right'>Média escanteio</th><th style='text-align:right'>Casa</th>" +
        "<th style='text-align:right'>Fora</th><th style='text-align:right'>Over 9.5</th>" +
      "</tr></thead><tbody>" + linhas + "</tbody></table></div>";
  }

  if (!fonte) {
    if (statusEl) statusEl.textContent = "Fonte JSON não informada.";
    return;
  }

  fetch(fonte + (fonte.indexOf("?") > -1 ? "&" : "?") + "t=" + Date.now(), { cache: "no-store" })
    .then(function (r) {
      if (!r.ok) throw new Error("HTTP " + r.status);
      return r.json();
    })
    .then(function (data) {
      if (statusEl) {
        var dt = data.atualizado_em ? new Date(data.atualizado_em).toLocaleString("pt-BR") : "";
        statusEl.textContent = dt ? "Atualizado em: " + dt : "Dados carregados.";
      }
      if (modo === "ligas") renderLigas(data);
      else renderTimes(data);
    })
    .catch(function (err) {
      if (statusEl) statusEl.textContent = "Falha ao carregar dados (" + err.message + ").";
    });
})();
