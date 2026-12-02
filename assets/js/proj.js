/* Lat/lng -> world map units. Same math as d3 geoEqualEarth used to build assets/maps/world.json.
 * Add-ons with other maps may wrap window.spotthemesProject. */
(function (g) {
  var R = Math.PI / 180;
  function ee(P, lng, lat) {
    var A1 = 1.340264, A2 = -0.081106, A3 = 0.000893, A4 = 0.003796, M = Math.sqrt(3) / 2;
    var lam = lng * R, l = Math.asin(M * Math.sin(lat * R)), l2 = l * l, l6 = l2 * l2 * l2;
    var x = lam * Math.cos(l) / (M * (A1 + 3 * A2 * l2 + l6 * (7 * A3 + 9 * A4 * l2)));
    var y = l * (A1 + A2 * l2 + l6 * (A3 + A4 * l2));
    return [P.t[0] + P.k * x, P.t[1] - P.k * y];
  }
  g.spotthemesProject = function (P, lng, lat) {
    lng = +lng; lat = +lat;
    if (!isFinite(lng) || !isFinite(lat) || lat < -90 || lat > 90 || lng < -180 || lng > 180) return null;
    var xy = ee(P, lng, lat);
    return [Math.round(xy[0] * 10) / 10, Math.round(xy[1] * 10) / 10];
  };
})(typeof window !== 'undefined' ? window : globalThis);
