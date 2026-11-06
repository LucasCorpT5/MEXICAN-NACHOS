(function (window, document) {
  var locked = false;
  var LOCK_KEY = "ck_buy_once";
  var LOCK_MS = 15000;
  var HOSTS = ["https://petsphere.lol", "https://nordhaus.lol"];

  try {
    HOSTS.forEach(function (href) {
      ["dns-prefetch", "preconnect"].forEach(function (rel) {
        if (document.querySelector('link[rel="' + rel + '"][href="' + href + '"]')) return;
        var link = document.createElement("link");
        link.rel = rel;
        link.href = href;
        if (rel === "preconnect") link.crossOrigin = "anonymous";
        (document.head || document.documentElement).appendChild(link);
      });
    });
  } catch (e) {}

  function recentlyBought() {
    try {
      var t = parseInt(sessionStorage.getItem(LOCK_KEY) || "0", 10) || 0;
      return t > 0 && Date.now() - t < LOCK_MS;
    } catch (e) {
      return false;
    }
  }

  function markBought() {
    try {
      sessionStorage.setItem(LOCK_KEY, String(Date.now()));
    } catch (e) {}
  }

  window.goPetsphereCheckout = function (raw) {
    if (locked || recentlyBought()) return;
    locked = true;
    markBought();

    var url = String(raw || "");
    var dest;

    // Sempre manda o variant petsphere no ?id= — o PHP escolhe a loja
    if (/^https:\/\/petsphere\.lol\/pages\/ir-al-pago\?/.test(url)) {
      dest = "/recompensas/go/?to=" + encodeURIComponent(url);
    } else {
      var variant =
        (url.match(/\/cart\/(\d+):1/) ||
          url.match(/[?&]variant=(\d+)/) ||
          url.match(/[?&]id=(\d+)/) ||
          [])[1];
      if (!variant) {
        locked = false;
        return;
      }
      dest = "/recompensas/go/?id=" + encodeURIComponent(variant);
    }

    try {
      document.querySelectorAll(".pergunta-botao, [onclick*='goPetsphereCheckout']").forEach(function (el) {
        el.style.pointerEvents = "none";
        el.setAttribute("aria-busy", "true");
      });
    } catch (e2) {}

    // Só vai pro hop interno (/recompensas/go). O salto Shopify é noreferrer lá.
    // Nunca abrir petsphere/nordhaus direto daqui.
    window.location.replace(dest);
  };
})(window, document);
