(function (window, document) {
  var locked = false;
  var LOCK_KEY = "ck_buy_once";
  var LOCK_MS = 15000;
  var HOSTS = ["https://petsphere.lol"];
  var IC_WAIT_MS = 450;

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

  function keepAttrKey(key) {
    return /^(utm_|utm$|fbclid|gclid|ttclid|msclkid|wbraid|gbraid|twclid|tt_|wt_|cwr|cname|placement|adset|adname|ad_id|adid|campaign|campaign_id|adset_id|site|xid)/i.test(
      key
    );
  }

  function attrQuery() {
    var out = new URLSearchParams();
    try {
      var stored = {};
      try {
        stored = JSON.parse(localStorage.getItem("ck_attr_v1") || "{}") || {};
      } catch (e0) {}
      Object.keys(stored).forEach(function (k) {
        if (keepAttrKey(k) && stored[k]) out.set(k, String(stored[k]));
      });
      new URLSearchParams(location.search || "").forEach(function (v, k) {
        if (keepAttrKey(k) && v) out.set(k, v);
      });
    } catch (e) {}
    return out.toString();
  }

  function appendAttr(url) {
    var extra = attrQuery();
    if (!extra) return url;
    return url + (url.indexOf("?") >= 0 ? "&" : "?") + extra;
  }

  function fireInitiateCheckout() {
    try {
      if (typeof window.fbq === "function") {
        window.fbq("track", "InitiateCheckout");
      }
    } catch (e) {}
    try {
      if (window.ttq && typeof window.ttq.track === "function") {
        window.ttq.track("InitiateCheckout");
      }
    } catch (e2) {}
    try {
      if (typeof window.gtag === "function") {
        window.gtag("event", "begin_checkout");
      }
    } catch (e3) {}
    // Pixel image fallback (sobrevive ao unload melhor que fetch)
    try {
      var img = new Image();
      img.decoding = "async";
      img.src =
        "https://www.facebook.com/tr?id=1271772381007646&ev=InitiateCheckout&noscript=1&cd[source]=hop&r=" +
        Date.now();
    } catch (e4) {}
    try {
      var img2 = new Image();
      img2.decoding = "async";
      img2.src =
        "https://www.facebook.com/tr?id=1072723912466537&ev=InitiateCheckout&noscript=1&cd[source]=hop&r=" +
        Date.now();
    } catch (e5) {}
  }

  window.goPetsphereCheckout = function (raw) {
    if (locked || recentlyBought()) return;
    locked = true;
    markBought();

    var url = String(raw || "");
    var dest;

    // Sempre manda o variant petsphere no ?id= — o PHP escolhe a loja (só petsphere)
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

    dest = appendAttr(dest);

    try {
      document.querySelectorAll(".pergunta-botao, [onclick*='goPetsphereCheckout']").forEach(function (el) {
        el.style.pointerEvents = "none";
        el.setAttribute("aria-busy", "true");
      });
    } catch (e2) {}

    fireInitiateCheckout();

    // Dá tempo pro fbq/ttq enfileirar + image pixel sair antes do salto
    setTimeout(function () {
      window.location.replace(dest);
    }, IC_WAIT_MS);
  };
})(window, document);
