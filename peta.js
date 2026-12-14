// Peta pengaduan (Leaflet + OpenStreetMap)
(function () {
  var tile = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
  var attr = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

  // ===== Peta pemilih lokasi (form pengaduan) =====
  var pick = document.getElementById('peta-pilih');
  if (pick) {
    var latEl = document.getElementById('lat'), lngEl = document.getElementById('lng');
    var info = document.getElementById('koordinat');
    var map = L.map(pick).setView([+pick.dataset.lat, +pick.dataset.lng], +pick.dataset.zoom);
    L.tileLayer(tile, { maxZoom: 19, attribution: attr }).addTo(map);
    var marker = null;

    function setPoint(lat, lng, pan) {
      lat = +lat; lng = +lng;
      if (!marker) {
        marker = L.marker([lat, lng], { draggable: true }).addTo(map);
        marker.on('dragend', function () { var p = marker.getLatLng(); setPoint(p.lat, p.lng, false); });
      } else marker.setLatLng([lat, lng]);
      latEl.value = lat.toFixed(6); lngEl.value = lng.toFixed(6);
      info.textContent = lat.toFixed(6) + ', ' + lng.toFixed(6);
      info.classList.remove('muted');
      if (pan) map.setView([lat, lng], Math.max(map.getZoom(), 16));
    }
    map.on('click', function (ev) { setPoint(ev.latlng.lat, ev.latlng.lng, false); });

    document.getElementById('btn-gps').addEventListener('click', function () {
      if (!navigator.geolocation) { alert('Peramban Anda tidak mendukung geolokasi.'); return; }
      navigator.geolocation.getCurrentPosition(
        function (p) { setPoint(p.coords.latitude, p.coords.longitude, true); },
        function () { alert('Tidak bisa mengambil lokasi. Izinkan akses lokasi atau tandai manual di peta.'); },
        { enableHighAccuracy: true, timeout: 10000 });
    });

    var cari = document.getElementById('cari-lokasi');
    function cariLokasi() {
      var q = cari.value.trim(); if (!q) return;
      fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(q))
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.length) { alert('Lokasi tidak ditemukan. Coba kata kunci lain.'); return; }
          setPoint(d[0].lat, d[0].lon, true);
        })
        .catch(function () { alert('Pencarian gagal. Tandai lokasi langsung di peta.'); });
    }
    document.getElementById('btn-cari').addEventListener('click', cariLokasi);
    cari.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); cariLokasi(); } });

    pick.closest('form').addEventListener('submit', function (ev) {
      if (!latEl.value || !lngEl.value) {
        ev.preventDefault();
        alert('Tandai titik lokasi masalah di peta terlebih dahulu.');
        pick.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
    setTimeout(function () { map.invalidateSize(); }, 200);
  }

  // ===== Peta tampilan saja (halaman pelacakan) =====
  var view = document.getElementById('peta-lihat');
  if (view) {
    var ll = [+view.dataset.lat, +view.dataset.lng];
    var m2 = L.map(view, { scrollWheelZoom: false }).setView(ll, 16);
    L.tileLayer(tile, { maxZoom: 19, attribution: attr }).addTo(m2);
    L.marker(ll).addTo(m2);
    setTimeout(function () { m2.invalidateSize(); }, 200);
  }
})();
