(function () {
  if (location.pathname.indexOf("/admin") === 0) return;

  var ATTR_KEY = "ck_attr_v1";
  var SID_KEY = "ck_sid";

  function keepAttrKey(key) {
    return /^(utm_|utm$|fbclid|gclid|ttclid|msclkid|wbraid|gbraid|twclid|tt_|wt_|_fbp|_fbc|cwr|cname|placement|adset|adname|ad_id|adid|campaign|campaign_id|adset_id|site|xid)/i.test(
      key
    );
  }

  function cookieGet(name) {
    try {
      var m = document.cookie.match(new RegExp("(?:^|; )" + name.replace(/[$()*+./?[\\\]^{|}-]/g, "\\$&") + "=([^;]*)"));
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

  function saveAndRestoreAttr() {
    var stored = {};
    try {
      stored = JSON.parse(localStorage.getItem(ATTR_KEY) || "{}") || {};
    } catch (e) {}
    try {
      new URLSearchParams(location.search || "").forEach(function (v, k) {
        if (keepAttrKey(k) && v) stored[k] = v;
      });
      localStorage.setItem(ATTR_KEY, JSON.stringify(stored));
      var url = new URL(location.href);
      var added = false;
      Object.keys(stored).forEach(function (k) {
        if (k.charAt(0) === "_") return;
        if (!url.searchParams.has(k) && stored[k]) {
          url.searchParams.set(k, stored[k]);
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
