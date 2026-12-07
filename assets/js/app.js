/* FICHEIRO: assets/js/app.js
 * vigiar(url, ms): ATUALIZAÇÃO AUTOMÁTICA (polling).
 * 1) pede ao servidor um "hash" do estado (api/estado.php ou api/painel.php)
 * 2) compara com o anterior  3) se mudou -> location.reload()
 * Evita WebSockets: simples, funciona em qualquer alojamento PHP. */
// Vigia um endpoint JSON {h: "..."} e recarrega a página quando o valor muda
function vigiar(url, ms) {
    var ultimo = null;
    function verificar() {
        fetch(url, { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (ultimo === null) { ultimo = d.h; }
                else if (ultimo !== d.h) { location.reload(); }
            })
            .catch(function () {});
    }
    verificar();
    setInterval(verificar, ms || 15000);
}
