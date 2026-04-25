<?php
// nearby.php - Nearby Services page with map and location list
// No active PHP logic needed besides includes; data remains client-side via JSON.
// Set proper content type
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Nearby Services - Sahaay-Setu</title>
    <!-- Google Fonts & Font Awesome -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Leaflet CSS for map -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <style>
        /* additional inline style for map container and list */
        #map { height: 400px; border-radius: 1rem; margin-bottom: 1.5rem; box-shadow: var(--shadow-sm); }
        .locations-list { display: flex; flex-direction: column; gap: 0.75rem; margin-top: 1rem; }
        .loc-item { background: white; padding: 1rem; border-radius: 1rem; display: flex; align-items: center; gap: 0.8rem; box-shadow: var(--shadow-sm); transition: 0.2s; }
        .loc-item i { color: var(--primary); font-size: 1.3rem; }
        .loc-item:hover { transform: translateX(5px); background: var(--primary-light); }
        .section-header { margin-bottom: 1.5rem; }
    </style>
</head>
<body>
    <!-- PHP include for navbar -->
    <?php include '../components/navbar.php'; ?>

    <main>
        <div class="container">
            <div class="section-header">
                <h2><i class="fas fa-map-marked-alt"></i> Essential Services Near You</h2>
                <p>Government offices, CSC centers, ration shops, and help desks – all in one place</p>
            </div>

            <!-- Map will be rendered by Leaflet -->
            <div id="map"></div>

            <!-- List of locations -->
            <h3><i class="fas fa-list-ul"></i> Service Centers & Offices</h3>
            <div id="locations-list" class="locations-list">
                <div class="loc-item"><i class="fas fa-spinner fa-pulse"></i> Loading nearby centers...</div>
            </div>
        </div>
    </main>

    <!-- PHP include for footer -->
    <?php include '../components/footer.php'; ?>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <!-- Custom Scripts -->
    <script src="../js/main.js"></script>
    <script src="../js/map.js"></script>
    <script>
        // Initialize map and locations after DOM ready
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof initNearbyMap === 'function') {
                initNearbyMap();
            } else {
                console.warn("initNearbyMap not found, check map.js");
                document.getElementById('locations-list').innerHTML = '<div class="loc-item"><i class="fas fa-exclamation-triangle"></i> Map service temporarily unavailable.</div>';
            }
        });
    </script>
</body>
</html>