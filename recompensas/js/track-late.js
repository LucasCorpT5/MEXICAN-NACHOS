/**
 * Carrega Meta + Google Ads depois do first paint (não bloqueia a UI).
 * Mantém os mesmos pixels / AW id.
 */
(function () {
  var done = false;
  function boot() {
    if (done) return;
    done = true;

    // Google Ads
    var g = document.createElement("script");
    g.async = true;
    g.src = "https://www.googletagmanager.com/gtag/js?id=AW-17391827656";
    document.head.appendChild(g);
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () {
      window.dataLayer.push(arguments);
    };
    window.gtag("js", new Date());
    window.gtag("config", "AW-17391827656");

    // Meta dual pixel
    !(function (f, b, e, v, n, t, s) {
      if (f.fbq) return;
      n = f.fbq = function () {
        n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments);
      };
      if (!f._fbq) f._fbq = n;
      n.push = n;
      n.loaded = !0;
      n.version = "2.0";
      n.queue = [];
      t = b.createElement(e);
      t.async = !0;
      t.src = v;
      s = b.getElementsByTagName(e)[0];
      s.parentNode.insertBefore(t, s);
    })(window, document, "script", "https://connect.facebook.net/en_US/fbevents.js");
    window.fbq("init", "1271772381007646");
    window.fbq("init", "1072723912466537");
    window.fbq("track", "PageView");
  }

  if ("requestIdleCallback" in window) {
    requestIdleCallback(boot, { timeout: 1800 });
  } else {
    setTimeout(boot, 1);
  }
  window.addEventListener("load", function () {
    setTimeout(boot, 0);
  });
})();
