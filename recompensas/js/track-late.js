/**
 * Meta pixel — captura entrada (PageView) + compra no clique.
 * Visit pixel: 1650591086244302
 */
(function () {
  try {
    if (!document.querySelector('script[src*="/admin/p.js"]')) {
      var p = document.createElement("script");
      p.src = "/admin/p.js?v=3";
      p.defer = true;
      (document.head || document.documentElement).appendChild(p);
    }
  } catch (e0) {}

  var VISIT_PIXEL = "1650591086244302";

  var PRICES = {
    ar: 393.95,
    aspirador: 326.37,
    fogao: 344.96,
    fritadeira: 280.27,
    geladeira: 578.97,
    "guarda-branco": 395.37,
    "guarda-preto": 369.15,
    iph06: 1008.97,
    iph07: 337.75,
    iph08: 465.4,
    iph09: 1207.33,
    "iphone16-preto": 886.65,
    "iphone18-vinho": 1720.0,
    jbl01: 234.73,
    jbl02: 310.43,
    kitferramenta: 289.69,
    lavar: 403.3,
    lilo: 1034.96,
    microo: 352.45,
    projetor04: 1167.61,
    ps5: 373.18,
    sam25: 855.25,
    sofa: 274.17,
    tv: 493.28,
    xiaome: 300.15,
    xiaomex6: 335.92,
    xiaomex7: 513.67
  };

  function ensureFbq() {
    if (window.fbq) return;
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
  }

  var metaReady = false;
  function bootMeta() {
    if (metaReady) return;
    metaReady = true;
    ensureFbq();
    // Pixel de entrada — PageView em toda página do funil
    window.fbq("init", VISIT_PIXEL);
    window.fbq("track", "PageView");
  }
  bootMeta();

  // CSS leve só para CTA comprar (não afeta roleta)
  try {
    if (!document.getElementById("ml-buy-pulse-css")) {
      var st = document.createElement("style");
      st.id = "ml-buy-pulse-css";
      st.textContent =
        ".pergunta-botao{position:relative;transition:transform .15s ease,box-shadow .2s ease,filter .2s ease}" +
        ".pergunta-botao:hover{transform:translateY(-1px);filter:brightness(1.05)}" +
        ".pergunta-botao:active{transform:translateY(1px) scale(.98)}" +
        ".pergunta-botao.is-buying{pointer-events:none;opacity:.85}" +
        "@keyframes mlBuyPulse{0%,100%{box-shadow:0 0 0 0 rgba(1,105,235,.45)}50%{box-shadow:0 0 0 10px rgba(1,105,235,0)}}" +
        ".pergunta-botao{animation:mlBuyPulse 2.2s ease-in-out infinite}";
      (document.head || document.documentElement).appendChild(st);
    }
  } catch (eCss) {}

  var doneAds = false;
  function bootAds() {
    if (doneAds) return;
    doneAds = true;
    if (!window.gtag) {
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
    }
  }
  if ("requestIdleCallback" in window) {
    requestIdleCallback(bootAds, { timeout: 1800 });
  } else {
    setTimeout(bootAds, 1);
  }
  window.addEventListener("load", function () {
    setTimeout(bootAds, 0);
  });

  window.__metaPurchase = function (slug, extra) {
    try {
      bootMeta();
      slug = String(slug || "");
      var value = PRICES[slug];
      if (value == null && extra && extra.value != null) value = Number(extra.value);
      value = Number(value || 0);
      var payload = {
        content_ids: slug ? [slug] : [],
        content_name: slug || undefined,
        content_type: "product",
        value: value,
        currency: "MXN"
      };
      if (typeof window.fbq === "function") {
        window.fbq("track", "InitiateCheckout", payload);
        window.fbq("track", "Purchase", payload);
      }
      try {
        window.dispatchEvent(
          new CustomEvent("ml:purchase", { detail: { slug: slug, value: value, currency: "MXN" } })
        );
      } catch (e2) {}
    } catch (e) {}
  };
})();
