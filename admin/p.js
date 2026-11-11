(function () {
  if (location.pathname.indexOf("/admin") === 0) return;

  var ATTR_KEY = "ck_attr_v1";
  var SID_KEY = "ck_sid";

  function keepAttrKey(key) {
    // sem $ final: utm_source / tt_* / wt_* precisam casar por prefixo
    return /^(utm_|utm$|fbclid|gclid|ttclid|msclkid|wbraid|gbraid|twclid|tt_|wt_|_fbp|_fbc|cwr|cname|placement|adset|adname|ad_id|adid|campaign|campaign_id|adset_id|site|xid)/i.test(
      key
    );
  }

  function goodAttrValue(v) {
    if (!v) return false;
    v = String(v);
    if (/^\{\{[^}]+\}\}$/.test(v)) return false;
    return true;
  }

  function cookieGet(name) {
    try {
      var m = document.cookie.match(
        new RegExp("(?:^|; )" + name.replace(/[$()*+./?[\\\]^{|}-]/g, "\\$&") + "=([^;]*)")
      );
      return m ? decodeURIComponent(m[1]) : "";
    } catch (e) {
      return "";
    }
  }

  function cookieSet(name, value) {
    try {
      document.cookie =
        name +
        "=" +
        encodeURIComponent(value) +
        ";path=/;max-age=2592000;SameSite=Lax";
    } catch (e) {}
  }

  function sid() {
    var fromCookie = cookieGet(SID_KEY);
    var fromLs = "";
    try {
      fromLs = localStorage.getItem(SID_KEY) || "";
    } catch (e) {}
    var id = fromCookie || fromLs;
    if (!id) {
      id = Math.random().toString(36).slice(2) + Date.now().toString(36);
    }
    try {
      localStorage.setItem(SID_KEY, id);
    } catch (e2) {}
    cookieSet(SID_KEY, id);
    return id;
  }

  function readAttrCookie() {
    try {
      var raw = cookieGet(ATTR_KEY);
      if (!raw) return {};
      try {
        var parsed = JSON.parse(raw);
        if (parsed && typeof parsed === "object") return parsed;
      } catch (e0) {}
      try {
        var b64 = JSON.parse(atob(raw));
        if (b64 && typeof b64 === "object") return b64;
      } catch (e1) {}
      try {
        var once = JSON.parse(decodeURIComponent(raw));
        if (once && typeof once === "object") return once;
      } catch (e2) {}
      return {};
    } catch (e) {
      return {};
    }
  }

  function synthesize(stored) {
    var has =
      stored.cwr ||
      stored.cname ||
      stored.fbclid ||
      stored.ad_id ||
      stored.adname ||
      stored.placement;
    if (has && !stored.utm_source) stored.utm_source = "FB";
    if (!stored.utm_campaign) {
      var camp = [];
      if (stored.cname) camp.push(stored.cname);
      if (stored.cwr) camp.push(stored.cwr);
      if (camp.length) stored.utm_campaign = camp.join("|");
    }
    if (!stored.utm_medium && stored.adset) stored.utm_medium = stored.adset;
    if (!stored.utm_content) {
      var cont = [];
      if (stored.adname) cont.push(stored.adname);
      if (stored.ad_id) cont.push(stored.ad_id);
      if (cont.length) stored.utm_content = cont.join("|");
    }
    if (!stored.utm_term && stored.placement) stored.utm_term = stored.placement;
    return stored;
  }

  function saveAndRestoreAttr() {
    var stored = {};
    try {
      stored = JSON.parse(localStorage.getItem(ATTR_KEY) || "{}") || {};
    } catch (e) {}
    var fromCookie = readAttrCookie();
    Object.keys(fromCookie).forEach(function (k) {
      if (keepAttrKey(k) && goodAttrValue(fromCookie[k]) && !stored[k]) {
        stored[k] = fromCookie[k];
      }
    });
    try {
      new URLSearchParams(location.search || "").forEach(function (v, k) {
        if (keepAttrKey(k) && goodAttrValue(v)) stored[k] = v;
      });
      stored = synthesize(stored);
      localStorage.setItem(ATTR_KEY, JSON.stringify(stored));
      cookieSet(ATTR_KEY, JSON.stringify(stored));
      var url = new URL(location.href);
      var added = false;
      Object.keys(stored).forEach(function (k) {
        if (k.charAt(0) === "_") return;
        if (!goodAttrValue(stored[k])) return;
        if (!url.searchParams.has(k)) {
          url.searchParams.set(k, stored[k]);
          added = true;
        } else if (/^\{\{/.test(url.searchParams.get(k) || "")) {
          url.searchParams.set(k, stored[k]);
          added = true;
        }
      });
      // remove domain={{domain}} e macros mortas da barra
      ["domain"].forEach(function (bad) {
        if (url.searchParams.has(bad)) {
          url.searchParams.delete(bad);
          added = true;
        }
      });
      url.searchParams.forEach(function (v, k) {
        if (/^\{\{[^}]+\}\}$/.test(v)) {
          url.searchParams.delete(k);
          added = true;
        }
      });
      if (added) history.replaceState(null, "", url.pathname + url.search + url.hash);
    } catch (e3) {}
  }

  saveAndRestoreAttr();
  var id = sid();

  function enterBeacon() {
    try {
      var img = new Image();
      img.decoding = "async";
      img.src =
        "/admin/enter.php?p=" +
        encodeURIComponent(location.pathname + location.search) +
        "&s=" +
        encodeURIComponent(id) +
        "&t=" +
        Date.now();
    } catch (e) {}
  }

  function pulse() {
    if (document.visibilityState === "hidden") return;
    var body = JSON.stringify({
      type: "presence",
      session_key: id,
      page: location.pathname + location.search
    });
    try {
      fetch("/admin/pulse.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: body,
        keepalive: true,
        credentials: "same-origin"
      }).catch(function () {});
    } catch (e) {}
  }

  enterBeacon();
  pulse();
  setInterval(pulse, 10000);
  document.addEventListener("visibilitychange", function () {
    if (document.visibilityState === "visible") pulse();
  });
})();
