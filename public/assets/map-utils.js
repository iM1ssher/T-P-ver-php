/**
 * map-utils.js — 共用 Leaflet 地圖函式
 * 所有頁面透過 <script defer> 載入，請確保 Leaflet JS 已先載入。
 */

/**
 * 跳脫 HTML 特殊字元（XSS 防護）
 * @param {string} text
 * @returns {string}
 */
function escapeHtml(text) {
  const div = document.createElement('div');
  div.appendChild(document.createTextNode(text));
  return div.innerHTML;
}

/**
 * 初始化 Leaflet 地圖
 * @param {string} containerId - 地圖容器元素 ID
 * @param {number[]} [center=[25.033, 121.565]] - 初始中心 [lat, lng]
 * @param {number} [zoom=8] - 初始縮放層級
 * @returns {L.Map}
 */
function initMap(containerId, center, zoom) {
  center = center || [25.033, 121.565];
  zoom = zoom || 8;
  const map = L.map(containerId).setView(center, zoom);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 18,
  }).addTo(map);
  return map;
}

/**
 * 新增行程藍色 marker
 * @param {L.Map} map
 * @param {object} trip - { id, title, lat, lng }
 */
function addTripMarker(map, trip) {
  const lat = parseFloat(trip.lat);
  const lng = parseFloat(trip.lng);
  const marker = L.marker([lat, lng]).addTo(map);
  const link = '/trip.php?id=' + encodeURIComponent(trip.id);
  let ratingHtml;
  if (trip.average_rating != null && trip.average_rating !== '') {
    ratingHtml = '<br>\u2606 ' + parseFloat(trip.average_rating).toFixed(1) + ' / 5';
  } else {
    ratingHtml = '<br><span style="color:#64748b">\u5c1a\u7121\u8a55\u5206</span>';
  }
  marker.bindPopup(
    '<strong>' + escapeHtml(trip.title) + '</strong>' + ratingHtml + '<br><a href="' + link + '">\u67e5\u770b\u884c\u7a0b</a>'
  );
  return marker;
}

/**
 * 新增足跡綠色圓形 marker
 * @param {L.Map} map
 * @param {object} fp - { location_name, lat, lng, note? }
 */
function addFootprintMarker(map, fp) {
  const lat = parseFloat(fp.lat);
  const lng = parseFloat(fp.lng);
  const marker = L.circleMarker([lat, lng], {
    radius: 8,
    fillColor: '#10b981',
    color: '#059669',
    weight: 2,
    fillOpacity: 0.8,
  }).addTo(map);
  let html = '<strong>' + escapeHtml(fp.location_name) + '</strong>';
  if (fp.note) {
    html += '<br>' + escapeHtml(fp.note);
  }
  marker.bindPopup(html);
  return marker;
}

/**
 * 自動縮放地圖以容納所有 markers
 * @param {L.Map} map
 * @param {L.Layer[]} markers
 */
function fitAllMarkers(map, markers) {
  if (!markers || markers.length === 0) return;
  const group = L.featureGroup(markers);
  map.fitBounds(group.getBounds().pad(0.15));
}
