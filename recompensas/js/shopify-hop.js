(function (window, document) {
  var locked = false;
  var LOCK_KEY = "ck_buy_once";
  var LOCK_MS = 15000;
  var HOSTS = ["https://petsphere.lol"];
  var IC_WAIT_MS = 350;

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

  function slugFromPath() {
    try {
      var m = location.pathname.match(/\/recompensas\/([a-z0-9-]+)\/?/i);
      return m ? m[1] : "";
    } catch (e) {
      return "";
    }
  }

  function toGoShop(cartUrl) {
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

  function fireInitiateCheckout() {
    try {
      if (typeof window.fbq === "function") window.fbq("track", "InitiateCheckout");
    } catch (e) {}
    try {
      if (window.ttq && typeof window.ttq.track === "function") window.ttq.track("InitiateCheckout");
    } catch (e2) {}
  }

  function goUrl(dest) {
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
  }

  // Fonte única: checkout-rotate.php (petsphere only + attributes)
  window.goPetsphereCheckout = function (raw) {
    if (locked || recentlyBought()) return;
    locked = true;
    markBought();

    var slug = slugFromPath();
    // Se raw for um slug direto
    if (raw && /^[a-z0-9-]+$/i.test(String(raw)) && String(raw).indexOf("http") !== 0) {
      slug = String(raw);
    }

    function fallbackFromRaw() {
      var url = String(raw || "");
      var variant =
        (url.match(/\/cart\/(\d+):1/) ||
          url.match(/[?&]variant=(\d+)/) ||
          url.match(/[?&]id=(\d+)/) ||
          [])[1];
      if (!variant) {
        locked = false;
        return;
      }
      var cart =
        "https://petsphere.lol/cart/" +
        variant +
        ":1?checkout&checkout[shipping_address][country]=MX";
      var dest = toGoShop(cart);
      if (!dest) {
        locked = false;
        return;
      }
      goUrl(dest);
    }

    if (!slug || slug === "recompensas") {
      fallbackFromRaw();
      return;
    }

    fetch("/recompensas/checkout-rotate.php?slug=" + encodeURIComponent(slug), {
      cache: "no-store",
      credentials: "same-origin",
    })
      .then(function (r) {
        if (!r.ok) throw new Error("http");
        return r.json();
      })
      .then(function (d) {
        if (d && d.url) {
          goUrl(d.url);
          return;
        }
        fallbackFromRaw();
      })
      .catch(function () {
        fallbackFromRaw();
      });
  };
})(window, document);
