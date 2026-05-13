<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/cities.php';

requireLogin();

$tab    = $_GET['tab'] ?? 'donors';
$radius = intval($_GET['radius'] ?? 10);
$bg_filter = $_GET['bg'] ?? '';

// Clamp radius
if (!in_array($radius, [5, 10, 15, 20, 30])) $radius = 10;

// Get searcher's location from session/DB
$search_lat = null;
$search_lng = null;

if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $loc = $conn->prepare("SELECT latitude, longitude, city FROM users WHERE id = ?");
    $loc->bind_param("i", $uid);
    $loc->execute();
    $lrow = $loc->get_result()->fetch_assoc();
    $search_lat = $lrow['latitude'] ?? null;
    $search_lng = $lrow['longitude'] ?? null;
    $session_city = $lrow['city'] ?? ($_SESSION['city'] ?? '');
}

// If location provided via GET (browser geolocation on this page)
if (!empty($_GET['lat']) && !empty($_GET['lng'])) {
    $search_lat = floatval($_GET['lat']);
    $search_lng = floatval($_GET['lng']);
    // Save to user profile for future
    if (isset($_SESSION['user_id'])) {
        $sv = $conn->prepare("UPDATE users SET latitude = ?, longitude = ? WHERE id = ? AND (latitude IS NULL OR latitude = 0)");
        $sv->bind_param("ddi", $search_lat, $search_lng, $_SESSION['user_id']);
        $sv->execute();
    }
}

$has_location = ($search_lat !== null && $search_lng !== null && $search_lat != 0);

$donors    = [];
$hospitals = [];
$banks     = [];

// Haversine distance formula in SQL
$haversine = "(6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))";

// ---- Search Donors ----
if ($tab === 'donors') {
    if ($has_location) {
        $sql = "SELECT name, blood_group, city, phone, donor_status, latitude, longitude,
                $haversine AS distance_km
                FROM users
                WHERE role = 'donor' AND donor_status = 'available'
                AND latitude IS NOT NULL AND latitude != 0
                AND (last_donated IS NULL OR last_donated <= DATE_SUB(NOW(), INTERVAL 90 DAY))";
        $params = [$search_lat, $search_lng, $search_lat];
        $types  = "ddd";
        if (!empty($bg_filter)) { $sql .= " AND blood_group = ?"; $types .= 's'; $params[] = $bg_filter; }
        $sql .= " HAVING distance_km <= ? ORDER BY distance_km";
        $types .= 'i'; $params[] = $radius;
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $donors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        // Fallback: city-based
        $sql = "SELECT name, blood_group, city, phone, donor_status, latitude, longitude, 0 as distance_km FROM users WHERE role = 'donor' AND donor_status = 'available' AND (last_donated IS NULL OR last_donated <= DATE_SUB(NOW(), INTERVAL 90 DAY))";
        $params = []; $types = '';
        if (!empty($bg_filter)) { $sql .= " AND blood_group = ?"; $types .= 's'; $params[] = $bg_filter; }
        if (!empty($session_city)) { $sql .= " AND city = ?"; $types .= 's'; $params[] = $session_city; }
        $sql .= " ORDER BY name";
        $stmt = $conn->prepare($sql);
        if (!empty($params)) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $donors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

// ---- Search Hospitals ----
if ($tab === 'hospitals') {
    if ($has_location) {
        $sql = "SELECT h.name, h.city, h.phone, h.latitude, h.longitude,
                $haversine AS distance_km,
                GROUP_CONCAT(s.blood_group, ':', s.units SEPARATOR ',') as stock_str
                FROM hospitals h
                LEFT JOIN hospital_blood_stock s ON h.id = s.hospital_id
                WHERE h.status = 'approved' AND h.latitude IS NOT NULL AND h.latitude != 0
                GROUP BY h.id HAVING distance_km <= ? ORDER BY distance_km";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("dddi", $search_lat, $search_lng, $search_lat, $radius);
    } else {
        $sql = "SELECT h.name, h.city, h.phone, h.latitude, h.longitude, 0 as distance_km,
                GROUP_CONCAT(s.blood_group, ':', s.units SEPARATOR ',') as stock_str
                FROM hospitals h
                LEFT JOIN hospital_blood_stock s ON h.id = s.hospital_id
                WHERE h.status = 'approved'
                GROUP BY h.id ORDER BY h.name";
        $stmt = $conn->prepare($sql);
    }
    $stmt->execute();
    $raw = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($raw as $r) {
        $stock = [];
        if ($r['stock_str']) {
            foreach (explode(',', $r['stock_str']) as $s) {
                $parts = explode(':', $s);
                if (count($parts) === 2) $stock[$parts[0]] = intval($parts[1]);
            }
        }
        $hospitals[] = array_merge($r, ['stock' => $stock]);
    }
}

// ---- Search Blood Banks ----
if ($tab === 'banks') {
    if ($has_location) {
        $sql = "SELECT b.name, b.city, b.phone, b.latitude, b.longitude,
                $haversine AS distance_km,
                GROUP_CONCAT(s.blood_group, ':', s.units SEPARATOR ',') as stock_str
                FROM blood_banks b
                LEFT JOIN blood_bank_stock s ON b.id = s.blood_bank_id
                WHERE b.status = 'approved' AND b.latitude IS NOT NULL AND b.latitude != 0
                GROUP BY b.id HAVING distance_km <= ? ORDER BY distance_km";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("dddi", $search_lat, $search_lng, $search_lat, $radius);
    } else {
        $sql = "SELECT b.name, b.city, b.phone, b.latitude, b.longitude, 0 as distance_km,
                GROUP_CONCAT(s.blood_group, ':', s.units SEPARATOR ',') as stock_str
                FROM blood_banks b
                LEFT JOIN blood_bank_stock s ON b.id = s.blood_bank_id
                WHERE b.status = 'approved'
                GROUP BY b.id ORDER BY b.name";
        $stmt = $conn->prepare($sql);
    }
    $stmt->execute();
    $raw2 = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($raw2 as $r) {
        $stock = [];
        if ($r['stock_str']) {
            foreach (explode(',', $r['stock_str']) as $s) {
                $parts = explode(':', $s);
                if (count($parts) === 2) $stock[$parts[0]] = intval($parts[1]);
            }
        }
        $banks[] = array_merge($r, ['stock' => $stock]);
    }
}

$name = $_SESSION['name'] ?? 'User';

// Build markers JSON for map
$all_markers = [];
if ($tab === 'donors') {
    foreach ($donors as $d) {
        if ($d['latitude'] && $d['longitude']) {
            $all_markers[] = [
                'type' => 'donor', 'lat' => $d['latitude'], 'lng' => $d['longitude'],
                'name' => $d['name'], 'info' => $d['blood_group'],
                'phone' => $d['phone'], 'dist' => round($d['distance_km'], 1)
            ];
        }
    }
}
if ($tab === 'hospitals') {
    foreach ($hospitals as $h) {
        if ($h['latitude'] && $h['longitude']) {
            $all_markers[] = [
                'type' => 'hospital', 'lat' => $h['latitude'], 'lng' => $h['longitude'],
                'name' => $h['name'], 'phone' => $h['phone'], 'dist' => round($h['distance_km'], 1)
            ];
        }
    }
}
if ($tab === 'banks') {
    foreach ($banks as $b) {
        if ($b['latitude'] && $b['longitude']) {
            $all_markers[] = [
                'type' => 'bank', 'lat' => $b['latitude'], 'lng' => $b['longitude'],
                'name' => $b['name'], 'phone' => $b['phone'], 'dist' => round($b['distance_km'], 1)
            ];
        }
    }
}
$markers_json = json_encode($all_markers);
$user_lat = $search_lat ?? 20.5937;
$user_lng = $search_lng ?? 78.9629;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search - VitaDrop</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <style>
        #map { height: 280px; width: 100%; border-radius: 12px; margin-bottom: 16px; z-index: 1; }
        .leaflet-popup-content { font-family: Poppins, sans-serif; font-size: 13px; min-width: 160px; }
        .popup-name { font-weight: 700; font-size: 14px; margin-bottom: 4px; }
        .popup-info { color: #6b7280; margin-bottom: 4px; }
        .popup-call { display:inline-block; background:#DC2626; color:white; padding:6px 14px; border-radius:6px; text-decoration:none; font-weight:600; font-size:12px; margin-top:6px; }
        .dist-badge { background:#f3f4f6; color:#374151; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:600; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="navbar-brand">
        <a href="dashboard.php" style="color:white;text-decoration:none;">← </a>&nbsp;
        <img src="assets/img/Logo123.png" alt="VitaDrop" style="width:24px;height:24px;object-fit:contain;vertical-align:middle;margin-right:4px;">
        Search
    </div>
    <div class="navbar-right"><a href="profile.php" class="avatar-circle" style="text-decoration:none;"><?= getInitials($name) ?></a></div>
</nav>

<div class="page-wrap">
<div class="container" style="padding-top:16px;">

    <?php if (!$has_location): ?>
    <div class="alert alert-info" id="locationAlert" style="background:#dbeafe;color:#1e40af;">
        📍 <strong>Enable location</strong> for accurate distance search.
        <button onclick="requestLocation()" style="background:#3b82f6;color:white;border:none;padding:6px 12px;border-radius:6px;cursor:pointer;font-size:12px;margin-left:8px;">Allow Location</button>
    </div>
    <?php else: ?>
    <div style="background:#f0fdf4;border-radius:8px;padding:10px 14px;margin-bottom:12px;font-size:13px;color:#166534;">
        📍 Searching within <strong><?= $radius ?>km</strong> of your location
    </div>
    <?php endif; ?>

    <!-- Map -->
    <div id="map"></div>

    <!-- Tab Switcher -->
    <div style="display:flex;gap:8px;margin-bottom:16px;background:white;padding:6px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
        <?php $tabs = ['donors' => '🩸 Donors', 'hospitals' => '🏥 Hospitals', 'banks' => '🏦 Blood Banks']; ?>
        <?php foreach ($tabs as $t => $label): ?>
        <a href="search.php?tab=<?= $t ?>&radius=<?= $radius ?>&bg=<?= urlencode($bg_filter) ?>&lat=<?= $search_lat ?>&lng=<?= $search_lng ?>"
           style="flex:1;text-align:center;padding:10px 6px;border-radius:8px;font-size:12px;font-weight:600;
                  background:<?= $tab === $t ? '#DC2626' : 'transparent' ?>;
                  color:<?= $tab === $t ? 'white' : '#6b7280' ?>;">
            <?= $label ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Filters -->
    <form method="GET" action="search.php" id="searchForm" class="filter-card" style="padding:16px;margin-bottom:16px;">
        <input type="hidden" name="tab" value="<?= $tab ?>">
        <input type="hidden" name="lat" id="form_lat" value="<?= $search_lat ?>">
        <input type="hidden" name="lng" id="form_lng" value="<?= $search_lng ?>">

        <div class="filter-grid">
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Blood Group</label>
                <select name="bg" class="form-control">
                    <option value="">All Groups</option>
                    <?php foreach (getBloodGroups() as $bg): ?>
                        <option value="<?= $bg ?>" <?= $bg_filter === $bg ? 'selected' : '' ?>><?= $bg ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Search Radius</label>
                <select name="radius" class="form-control">
                    <?php foreach ([5,10,15,20,30] as $r): ?>
                        <option value="<?= $r ?>" <?= $radius === $r ? 'selected' : '' ?>><?= $r ?> km</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary" style="margin-top:12px;">🔍 Search</button>
    </form>

    <!-- Results -->
    <?php if ($tab === 'donors'): ?>
        <?php if (count($donors) === 0): ?>
            <div class="empty-state">
                <div class="empty-icon">😕</div>
                <div class="empty-title">No Donors Found</div>
                <div class="empty-msg">Try increasing the search radius or change blood group filter.</div>
            </div>
        <?php else: ?>
            <div style="font-size:13px;color:#9ca3af;margin-bottom:12px;">
                <?= count($donors) ?> available donor<?= count($donors) > 1 ? 's' : '' ?> found
            </div>
        <?php foreach ($donors as $d): ?>
            <div class="donor-card fade-in">
                <div class="donor-avatar"><?= getInitials($d['name']) ?></div>
                <div class="donor-info">
                    <div class="donor-name"><?= htmlspecialchars($d['name']) ?></div>
                    <div class="donor-meta">📍 <?= htmlspecialchars($d['city']) ?>
                        <?php if ($d['distance_km'] > 0): ?>
                            &nbsp;<span class="dist-badge"><?= round($d['distance_km'], 1) ?> km away</span>
                        <?php endif; ?>
                    </div>
                    <span class="badge badge-available" style="margin-top:6px;">🟢 Available</span>
                </div>
                <div style="text-align:right; display:flex; flex-direction:column; align-items:flex-end;">
                    <div class="donor-blood"><?= htmlspecialchars($d['blood_group']) ?></div>
                    <div style="display:flex; gap:6px; margin-top:8px;">
                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?= $d['latitude'] ?>,<?= $d['longitude'] ?>" target="_blank"
                           style="display:inline-block;background:#3b82f6;color:white;padding:8px 12px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;">
                            🗺️ Map
                        </a>
                        <a href="tel:<?= htmlspecialchars($d['phone']) ?>"
                           style="display:inline-block;background:#DC2626;color:white;padding:8px 12px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;">
                            📞 Call
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
<?php endif; ?>

    <?php if ($tab === 'hospitals'): ?>
        <?php if (count($hospitals) === 0): ?>
            <div class="empty-state"><div class="empty-icon">🏥</div><div class="empty-title">No Hospitals Found</div><div class="empty-msg">Increase the search radius.</div></div>
        <?php else: ?>
            <?php foreach ($hospitals as $h): ?>
            <div class="card fade-in" style="margin-bottom:12px;">
                <div class="card-body">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;">
                        <div>
                            <div style="font-weight:700;font-size:15px;">🏥 <?= htmlspecialchars($h['name']) ?></div>
                            <div style="font-size:13px;color:#6b7280;">📍 <?= htmlspecialchars($h['city']) ?>
                                <?php if ($h['distance_km'] > 0): ?>&nbsp;<span class="dist-badge"><?= round($h['distance_km'],1) ?> km</span><?php endif; ?></div>
                        </div>
                        <div style="display:flex;gap:6px;">
                            <a href="https://www.google.com/maps/dir/?api=1&destination=<?= $h['latitude'] ?>,<?= $h['longitude'] ?>" target="_blank" style="background:#3b82f6;color:white;padding:8px 14px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;">🗺️ Map</a>
                            <a href="tel:<?= htmlspecialchars($h['phone']) ?>" style="background:#DC2626;color:white;padding:8px 14px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;">📞 Call</a>
                        </div>
                    </div>
                    <?php if (!empty($h['stock'])): ?>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        <?php foreach ($h['stock'] as $bg => $units): ?>
                            <span style="background:<?= $units > 0 ? '#d1fae5' : '#f3f4f6' ?>;color:<?= $units > 0 ? '#065f46' : '#9ca3af' ?>;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;"><?= $bg ?>: <?= $units ?> units</span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($tab === 'banks'): ?>
        <?php if (count($banks) === 0): ?>
            <div class="empty-state"><div class="empty-icon">🏦</div><div class="empty-title">No Blood Banks Found</div><div class="empty-msg">Increase the search radius.</div></div>
        <?php else: ?>
            <?php foreach ($banks as $b): ?>
            <div class="card fade-in" style="margin-bottom:12px;">
                <div class="card-body">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;">
                        <div>
                            <div style="font-weight:700;font-size:15px;">🏦 <?= htmlspecialchars($b['name']) ?></div>
                            <div style="font-size:13px;color:#6b7280;">📍 <?= htmlspecialchars($b['city']) ?>
                                <?php if ($b['distance_km'] > 0): ?>&nbsp;<span class="dist-badge"><?= round($b['distance_km'],1) ?> km</span><?php endif; ?></div>
                        </div>
                        <div style="display:flex;gap:6px;">
                            <a href="https://www.google.com/maps/dir/?api=1&destination=<?= $b['latitude'] ?>,<?= $b['longitude'] ?>" target="_blank" style="background:#3b82f6;color:white;padding:8px 14px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;">🗺️ Map</a>
                            <a href="tel:<?= htmlspecialchars($b['phone']) ?>" style="background:#DC2626;color:white;padding:8px 14px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;">📞 Call</a>
                        </div>
                    </div>
                    <?php if (!empty($b['stock'])): ?>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        <?php foreach ($b['stock'] as $bg => $units): ?>
                            <span style="background:<?= $units > 0 ? '#d1fae5' : '#f3f4f6' ?>;color:<?= $units > 0 ? '#065f46' : '#9ca3af' ?>;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;"><?= $bg ?>: <?= $units ?> units</span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>

</div>
</div>

<nav class="bottom-nav">
    <a href="dashboard.php"><span>🏠</span><span>Home</span></a>
    <a href="search.php" class="active"><span>🔍</span><span>Search</span></a>
    <a href="request_blood.php"><span>🩸</span><span>Request</span></a>
    <a href="notifications.php"><span>🔔</span><span>Alerts</span></a>
    <a href="logout.php"><span>🚪</span><span>Logout</span></a>
</nav>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/main.js"></script>
<script>
// Init Leaflet Map
const map = L.map('map').setView([<?= $user_lat ?>, <?= $user_lng ?>], 12);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors', maxZoom: 18
}).addTo(map);

// User location marker
<?php if ($has_location): ?>
const userIcon = L.divIcon({
    html: '<div style="background:#3b82f6;width:16px;height:16px;border-radius:50%;border:3px solid white;box-shadow:0 0 0 3px rgba(59,130,246,0.4);"></div>',
    iconSize: [16,16], iconAnchor: [8,8]
});
L.marker([<?= $user_lat ?>, <?= $user_lng ?>], {icon: userIcon}).addTo(map)
    .bindPopup('<div class="popup-name">📍 Your Location</div>').openPopup();
<?php endif; ?>

// Plot all markers
const markers = <?= $markers_json ?>;
markers.forEach(m => {
    const colors = {donor: '#DC2626', hospital: '#10b981', bank: '#f59e0b'};
    const icons = {donor: '🩸', hospital: '🏥', bank: '🏦'};
    const color = colors[m.type] || '#DC2626';
    const icon = L.divIcon({
        html: `<div style="background:${color};width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:14px;border:2px solid white;box-shadow:0 2px 6px rgba(0,0,0,0.3);">${icons[m.type]||'📍'}</div>`,
        iconSize: [32,32], iconAnchor: [16,16]
    });
    const dist = m.dist > 0 ? `<br><span class="dist-badge">${m.dist} km away</span>` : '';
    const popup = `<div class="popup-name">${m.name}</div>
        <div class="popup-info">${m.info || ''}${dist}</div>
        <div style="display:flex;gap:6px;margin-top:8px;">
            <a href="https://www.google.com/maps/dir/?api=1&destination=${m.lat},${m.lng}" target="_blank" class="popup-call" style="background:#3b82f6;flex:1;text-align:center;margin-top:0;">🗺️ Navigate</a>
            <a href="tel:${m.phone}" class="popup-call" style="flex:1;text-align:center;margin-top:0;">📞 Call</a>
        </div>`;
    L.marker([m.lat, m.lng], {icon}).addTo(map).bindPopup(popup);
});

// Fit map to markers if any
<?php if ($has_location && count($all_markers) > 0): ?>
const allPoints = [[<?= $user_lat ?>, <?= $user_lng ?>],
    ...markers.filter(m => m.lat && m.lng).map(m => [m.lat, m.lng])];
if (allPoints.length > 1) map.fitBounds(allPoints, {padding: [30,30]});
<?php endif; ?>

// Request location button
function requestLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(pos => {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;
            document.getElementById('form_lat').value = lat;
            document.getElementById('form_lng').value = lng;
            // Update URL and reload
            const url = new URL(window.location);
            url.searchParams.set('lat', lat);
            url.searchParams.set('lng', lng);
            window.location = url.toString();
        }, err => {
            alert('Location access denied. Please allow location in browser settings.');
        });
    }
}
</script>
</body>
</html>
