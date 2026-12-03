(function () {
  const MAX_DECIMALS = 2;

  function parse(str) {
    if (str === null || str === undefined) return 0;
    let s = String(str).replace(/[^\d,.-]/g, '');
    if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.');
    else if (/^\d{1,3}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, '');
    const n = parseFloat(s);
    return Number.isFinite(n) ? n : 0;
  }

  function format(num, decimals) {
    const d = decimals === undefined ? MAX_DECIMALS : decimals;
    return Number(num || 0).toLocaleString('id-ID', {
      minimumFractionDigits: d, maximumFractionDigits: d,
    });
  }

  function rupiah(num) { return 'Rp ' + format(num); }

  function mask(raw) {
    let s = String(raw).replace(/[^\d,]/g, '');
    const comma = s.indexOf(',');
    let intPart = comma === -1 ? s : s.slice(0, comma);
    let decPart = comma === -1 ? null : s.slice(comma + 1).replace(/,/g, '').slice(0, MAX_DECIMALS);
    intPart = intPart.replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return decPart === null ? intPart : intPart + ',' + decPart;
  }

  // capture phase: supaya Alpine x-model menerima nilai yang sudah rapi
  document.addEventListener('input', function (e) {
    const el = e.target;
    if (!el || !el.matches || !el.matches('input[data-money]')) return;
    const before = el.value;
    const caret = el.selectionStart;
    const digitsBeforeCaret = before.slice(0, caret).replace(/[^\d,]/g, '').length;
    const after = mask(before);
    if (after === before) return;
    el.value = after;
    let pos = 0, seen = 0;
    while (pos < after.length && seen < digitsBeforeCaret) {
      if (/[\d,]/.test(after[pos])) seen++;
      pos++;
    }
    try { el.setSelectionRange(pos, pos); } catch (_) {}
  }, true);

  document.addEventListener('focusout', function (e) {
    const el = e.target;
    if (!el || !el.matches || !el.matches('input[data-money]')) return;
    if (el.value.includes(',')) {
      const [i, d = ''] = el.value.split(',');
      el.value = i + ',' + d.padEnd(MAX_DECIMALS, '0');
      el.dispatchEvent(new Event('input', { bubbles: true }));
    }
  });

  window.Money = { parse, format, rupiah, mask };
})();