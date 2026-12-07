(function () {
  var BATAS = 8;
  var aktif = null;

  var cocokkan = function (t) {
    return (t || '').toLowerCase().replace(/[.\-_()\/]/g, '');
  };

  var layak = function (el) {
    return el && el.tagName === 'SELECT' && !el.multiple && el.size <= 1 && !el.disabled &&
      !el.hasAttribute('data-tanpa-cari') && el.options.length > (/ruang|barang/i.test(el.name) ? 2 : BATAS);
  };

  var tutup = function (fokus) {
    if (!aktif) return;
    var a = aktif;
    aktif = null;
    a.panel.remove();
    if (a.posisiLama !== null) a.wadah.style.position = a.posisiLama;
    if (fokus) a.select.focus();
  };

  var buka = function (select) {
    if (aktif && aktif.select === select) { tutup(true); return; }
    tutup(false);

    var wadah = select.parentNode;
    if (wadah.tagName === 'LABEL') wadah = wadah.parentNode;
    var posisiLama = null;
    if (getComputedStyle(wadah).position === 'static') {
      posisiLama = wadah.style.position;
      wadah.style.position = 'relative';
    }

    var panel = document.createElement('div');
    panel.className = 'pilih-cari no-cetak';
    var cari = document.createElement('input');
    cari.type = 'search';
    cari.className = 'pilih-cari-kotak';
    cari.placeholder = 'Ketik untuk mencari...';
    cari.autocomplete = 'off';
    cari.setAttribute('aria-label', 'Cari pilihan');
    var daftar = document.createElement('div');
    daftar.className = 'pilih-cari-daftar';
    daftar.setAttribute('role', 'listbox');
    var jumlah = document.createElement('div');
    jumlah.className = 'pilih-cari-jumlah';
    panel.appendChild(cari);
    panel.appendChild(daftar);
    panel.appendChild(jumlah);

    var tampil = [];
    var sorot = 0;

    var pilih = function (i) {
      var berubah = select.selectedIndex !== i;
      select.selectedIndex = i;
      tutup(true);
      if (berubah) {
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
      }
    };

    var tandai = function (n) {
      if (!tampil.length) return;
      sorot = Math.max(0, Math.min(tampil.length - 1, n));
      tampil.forEach(function (b, i) { b.classList.toggle('sorot', i === sorot); });
      var b = tampil[sorot];
      if (b.offsetTop < daftar.scrollTop) daftar.scrollTop = b.offsetTop;
      else if (b.offsetTop + b.offsetHeight > daftar.scrollTop + daftar.clientHeight) daftar.scrollTop = b.offsetTop + b.offsetHeight - daftar.clientHeight;
    };

    var isi = function () {
      var kata = cocokkan(cari.value).split(/\s+/).filter(Boolean);
      daftar.textContent = '';
      tampil = [];
      var grupLama = null;
      var awal = 0;
      Array.prototype.forEach.call(select.options, function (o, i) {
        if (o.disabled || o.hidden) return;
        var grup = o.parentNode.tagName === 'OPTGROUP' ? o.parentNode.label : '';
        var teks = cocokkan(o.text + ' ' + grup);
        if (kata.some(function (k) { return teks.indexOf(k) === -1; })) return;
        if (grup && grup !== grupLama) {
          var g = document.createElement('div');
          g.className = 'pilih-cari-grup';
          g.textContent = grup;
          daftar.appendChild(g);
        }
        grupLama = grup;
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'pilih-cari-butir' + (i === select.selectedIndex ? ' terpilih' : '');
        b.setAttribute('role', 'option');
        b.textContent = o.text;
        b.addEventListener('click', function () { pilih(i); });
        b.pilihanKe = i;
        if (i === select.selectedIndex) awal = tampil.length;
        daftar.appendChild(b);
        tampil.push(b);
      });
      if (!tampil.length) {
        var kosong = document.createElement('div');
        kosong.className = 'pilih-cari-kosong';
        kosong.textContent = 'Tidak ada yang cocok';
        daftar.appendChild(kosong);
      }
      jumlah.textContent = tampil.length + ' pilihan';
      tandai(kata.length ? 0 : awal);
    };

    cari.addEventListener('input', function (ev) { ev.stopPropagation(); isi(); });
    cari.addEventListener('change', function (ev) { ev.stopPropagation(); });
    cari.addEventListener('keydown', function (ev) {
      if (ev.key === 'ArrowDown') { ev.preventDefault(); tandai(sorot + 1); }
      else if (ev.key === 'ArrowUp') { ev.preventDefault(); tandai(sorot - 1); }
      else if (ev.key === 'Enter') { ev.preventDefault(); ev.stopPropagation(); if (tampil[sorot]) pilih(tampil[sorot].pilihanKe); }
      else if (ev.key === 'Escape') { ev.preventDefault(); ev.stopPropagation(); tutup(true); }
      else if (ev.key === 'Tab') { tutup(true); }
    });

    wadah.appendChild(panel);
    panel.style.left = select.offsetLeft + 'px';
    panel.style.top = (select.offsetTop + select.offsetHeight + 4) + 'px';
    panel.style.width = Math.max(select.offsetWidth, 240) + 'px';
    aktif = { select: select, panel: panel, wadah: wadah, posisiLama: posisiLama };
    isi();
    cari.focus({ preventScroll: true });
    if (panel.scrollIntoView) panel.scrollIntoView({ block: 'nearest' });
    tandai(sorot);
  };

  document.addEventListener('mousedown', function (ev) {
    if (aktif && aktif.panel.contains(ev.target)) return;
    if (ev.button === 0 && layak(ev.target)) {
      ev.preventDefault();
      buka(ev.target);
      return;
    }
    tutup(false);
  }, true);

  var geser = 0;
  document.addEventListener('touchstart', function (ev) { geser = ev.touches[0].clientY; }, { passive: true, capture: true });
  document.addEventListener('touchend', function (ev) {
    if (!layak(ev.target)) return;
    if (Math.abs(ev.changedTouches[0].clientY - geser) > 8) return;
    ev.preventDefault();
    buka(ev.target);
  }, { passive: false, capture: true });

  document.addEventListener('keydown', function (ev) {
    if (!layak(ev.target)) return;
    var huruf = ev.key.length === 1 && !ev.ctrlKey && !ev.metaKey && !ev.altKey;
    if (ev.key === 'Enter' || ev.key === 'ArrowDown' || ev.key === 'ArrowUp' || huruf) {
      ev.preventDefault();
      buka(ev.target);
    }
  }, true);

  document.addEventListener('click', function (ev) {
    if (aktif && aktif.panel.contains(ev.target)) ev.preventDefault();
  });

  document.addEventListener('focusin', function (ev) {
    if (aktif && !aktif.panel.contains(ev.target) && ev.target !== aktif.select) tutup(false);
  });
})();
