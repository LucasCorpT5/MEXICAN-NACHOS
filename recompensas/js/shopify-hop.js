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

  function toGoShop(cartUrl) {
    // base64url encode petsphere cart → go-shop hop (no-referrer)
    try {
      var b64 = btoa(unescape(encodeURIComponent(cartUrl)))
        .replace(/\+/g, "-")
        .replace(/\//g, "_")
        .replace(/=+$/g, "");
      return "/recompensas/go-shop.php?u=" + b64;
    } catch (e) {
      return "";
    }
  }

  function normalizePetsphereCart(raw) {
    var url = String(raw || "");
    if (!url) return "";
    // Already petsphere cart
    if (/^https:\/\/(www\.)?petsphere\.lol\/cart\//i.test(url)) {
      if (url.indexOf("checkout[shipping_address][country]=MX") === -1) {
        url += (url.indexOf("?") >= 0 ? "&" : "?") + "checkout[shipping_address][country]=MX";
      }
      return url;
    }
    // variant id only / other forms → build petsphere cart
    var variant =
      (url.match(/\/cart\/(\d+):1/) ||
        url.match(/[?&]variant=(\d+)/) ||
        url.match(/[?&]id=(\d+)/) ||
        url.match(/^(\d{8,})$/) ||
        [])[1];
    if (!variant) return "";
    return (
      "https://petsphere.lol/cart/" +
      variant +
      ":1?checkout[shipping_address][country]=MX"
    );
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
  }

  window.goPetsphereCheckout = function (raw) {
    if (locked || recentlyBought()) return;
    locked = true;
    markBought();

    var cart = normalizePetsphereCart(raw);
    if (!cart || cart.indexOf("petsphere.lol") === -1) {
      locked = false;
      return;
    }

    var dest = toGoShop(cart);
    if (!dest) {
      locked = false;
      return;
    }
    dest = appendAttr(dest);

    try {
      document.querySelectorAll(".pergunta-botao, [onclick*='goPetsphereCheckout']").forEach(function (el) {
        el.style.pointerEvents = "none";
        el.setAttribute("aria-busy", "true");
      });
    } catch (e2) {}

    fireInitiateCheckout();

    setTimeout(function () {
      window.location.replace(dest);
    }, IC_WAIT_MS);
  };
})(window, document);
