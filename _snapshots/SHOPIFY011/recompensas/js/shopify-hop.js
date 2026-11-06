(function (window) {
  window.goPetsphereCheckout = function (raw) {
    var url = String(raw || '');
    var dest;
    if (/^https:\/\/petsphere\.lol\/pages\/ir-al-pago\?/.test(url)) {
      dest = '/recompensas/go/?to=' + encodeURIComponent(url);
    } else {
      var variant = (url.match(/\/cart\/(\d+):1/) || url.match(/[?&]variant=(\d+)/) || [])[1];
      if (!variant) return;
      dest = '/recompensas/go/?id=' + encodeURIComponent(variant);
    }
    window.location.replace(dest);
  };
})(window);
