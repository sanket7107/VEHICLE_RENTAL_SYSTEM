<?php
  session_start();
  include 'includes/config.php';
  
  if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
  }
  
  // Get user location from session or request
  $user_location = $_SESSION['user_location'] ?? $_GET['location'] ?? null;
  $current_hub = $_SESSION['current_hub'] ?? null;
  
  // Get nearby hubs if location is set
  $nearby_hubs = [];
  if ($current_hub) {
    $hub_query = $conn->query("SELECT hub_name, region FROM hubs ORDER BY hub_name LIMIT 5");
    if ($hub_query) {
      $nearby_hubs = $hub_query->fetch_all(MYSQLI_ASSOC);
    }
  }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>ZHOOMiGO - Location Based Booking</title>
  <meta charset="utf-8">
  <meta name="author" content="pixelhint.com">
  <meta name="description" content="Find and book vehicles near you with location-based search"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0" />

  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: Arial, sans-serif;
      background: url('img/car-bg.jpg') no-repeat center center fixed;
      background-size: cover;
      color: #333;
      line-height: 1.6;
    }

    header {
      background: rgba(28, 54, 85, 0.9);
      color: #fff;
      padding: 20px 0;
    }

    .wrapper {
      width: 90%;
      max-width: 1100px;
      margin: auto;
    }

    .logo {
      font-size: 28px;
      font-weight: bold;
    }

    nav ul {
      list-style: none;
      display: flex;
      justify-content: flex-end;
      gap: 20px;
    }

    nav ul li a {
      color: #fff;
      text-decoration: none;
      font-weight: 500;
      transition: color 0.3s;
    }

    nav ul li a:hover {
      color: #a0c3e5;
    }

    .caption {
      padding: 20px 0;
      color: white;
      text-align: center;
      font-size: 26px;
      background-color: rgba(28, 54, 85, 0.7);
    }

    .profile-bar {
      background-color: rgba(255, 255, 255, 0.95);
      padding: 20px;
      margin: 20px auto;
      border-radius: 10px;
      display: flex;
      align-items: center;
      gap: 15px;
      width: 90%;
      max-width: 1100px;
    }

    .profile-bar img {
      width: 60px;
      height: 60px;
      border-radius: 50%;
      border: 2px solid #1c3655;
    }

    .profile-bar .welcome {
      font-size: 18px;
      font-weight: bold;
      color: #1c3655;
    }

    /* Vehicle Showcase Tabs */

.vehicle-tabs {
  display: flex;
  justify-content: center;  /* centers cards horizontally */
  align-items: center;
  gap: 30px;
  flex-wrap: wrap;          /* responsive on mobile */
  margin: 60px auto;
  max-width: 1200px;
}

   .vehicle-card {
  text-align: center;
  background: linear-gradient(145deg, #ffffff, #f1f6fb);
  border-radius: 16px;
  box-shadow: 0 6px 15px rgba(0,0,0,0.1);
  transition: all 0.35s ease;
  padding: 25px 20px;
  width: 200px;
  min-height: 260px; /* ensures all cards are same height */
  cursor: pointer;
  position: relative;
  overflow: hidden;
  flex-shrink: 0;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  text-decoration: none; /* remove underline if wrapped in <a> */
  color: inherit;        /* inherit text color */
}

.vehicle-card img {
  width: 120px;
  height: 120px;
  object-fit: cover;  /* ensures all images fill same space */
  display: block;
  margin: 0 auto 20px auto; /* centers the image and adds bottom spacing */
  border-radius: 8px;        /* optional: rounded corners for images */
  transition: transform 0.3s ease;
}

.vehicle-card:hover img {
  transform: scale(1.1);
}

.vehicle-card .vehicle-btn {
  display: inline-block;
  background: linear-gradient(135deg, #007bff, #0056b3);
  color: white;
  padding: 12px 24px;
  border-radius: 30px;
  font-weight: 600;
  font-size: 15px;
  transition: all 0.3s ease;
  box-shadow: 0 4px 12px rgba(0,123,255,0.3);
}

.vehicle-card:hover .vehicle-btn {
  background: linear-gradient(135deg, #0056b3, #004090);
  box-shadow: 0 6px 18px rgba(0,86,179,0.4);
}

/* special styling for recommendation card */
.vehicle-card.recommend-card {
  background: linear-gradient(145deg, #ffe3b3, #ffd194);
  border: 2px solid #ff9800;
}
.vehicle-card.recommend-card .vehicle-btn {
  background: linear-gradient(135deg, #ff9800, #f57c00);
  box-shadow: 0 6px 18px rgba(255,152,0,0.4);
}
.vehicle-card.recommend-card:hover .vehicle-btn {
  background: linear-gradient(135deg, #f57c00, #e65100);

}

    /* Full-width footer */
    footer {
      width: 100%;
      background-color: #1c3655;
      color: #fff;
      padding: 30px 0;
      text-align: center;
      font-size: 16px;
      margin-top: 50px;
    }

    footer a {
      color: #a0c3e5;
      text-decoration: none;
      margin: 0 10px;
      transition: color 0.3s;
    }

    footer a:hover {
      color: #fff;
    }


/* FORCE horizontal layout for recommendation card */
.vehicle-card.recommend-card {
  display: flex !important;
  flex-direction: row !important;
  align-items: center !important;
  justify-content: space-between !important;
  width: 500px !important;
  min-height: 150px !important;
  padding: 20px !important;
}

/* Fix image spacing */
.vehicle-card.recommend-card img {
  margin: 0 !important;
  width: 150px !important;
  height: 100px !important;
}

/* Make button align properly */
.vehicle-card.recommend-card .vehicle-btn {
  margin-left: auto;
}

/* Location Finder Section */
.location-finder {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  padding: 40px 20px;
  margin: 20px auto;
  border-radius: 15px;
  max-width: 1100px;
  width: 90%;
  color: white;
  box-shadow: 0 8px 20px rgba(0,0,0,0.2);
}

.location-finder h2 {
  text-align: center;
  margin-bottom: 30px;
  font-size: 28px;
}

.location-options {
  display: flex;
  gap: 15px;
  justify-content: center;
  flex-wrap: wrap;
  margin-bottom: 20px;
}

.location-btn {
  padding: 12px 25px;
  border: 2px solid white;
  background: transparent;
  color: white;
  border-radius: 25px;
  cursor: pointer;
  font-size: 14px;
  font-weight: bold;
  transition: all 0.3s ease;
}

.location-btn:hover,
.location-btn.active {
  background: white;
  color: #667eea;
}

.location-input-group {
  display: flex;
  gap: 10px;
  max-width: 500px;
  margin: 20px auto;
  flex-wrap: wrap;
  justify-content: center;
}

.location-input-group input {
  padding: 12px 15px;
  border: none;
  border-radius: 8px;
  width: 250px;
  font-size: 14px;
}

.location-input-group button {
  padding: 12px 25px;
  background: white;
  color: #667eea;
  border: none;
  border-radius: 8px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.3s ease;
}

.location-input-group button:hover {
  background: #f0f0f0;
}

.nearby-hubs {
  margin-top: 30px;
}

.hubs-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 15px;
  margin-top: 15px;
}

.hub-card {
  background: rgba(255,255,255,0.15);
  padding: 15px;
  border-radius: 10px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
  border: 2px solid rgba(255,255,255,0.3);
}

.hub-card:hover {
  background: white;
  color: #667eea;
  transform: translateY(-5px);
}

.hub-card-title {
  font-weight: bold;
  margin-bottom: 5px;
}

.hub-card-region {
  font-size: 12px;
  opacity: 0.9;
}

#location-status {
  text-align: center;
  margin: 15px 0;
  font-size: 14px;
  min-height: 20px;
}

  </style>

  <script type="text/javascript" src="js/jquery.js"></script>
  <script type="text/javascript" src="js/main.js"></script>
</head>
<body>
  <?php include 'header.php'; ?>

  <section>
    <!-- Profile bar -->
    <div class="profile-bar">
      <img src="img/icon.webp" alt="User Icon">
      <div class="welcome">Welcome, <?php echo $_SESSION['email']; ?>!</div>
      <div style="margin-left: auto;">
        <a href="notifications.php" style="padding: 8px 15px; background: #1c3655; color: #fff; text-decoration: none; border-radius: 6px; font-size: 14px;">
          📬 Notifications
        </a>
      </div>
    </div>

    <section class="caption">
      <h2><i>FOR YOUR DREAM CAR ? WE ARE HERE !</i></h2>
    </section>

    <!-- Location Finder Section -->
    <div class="location-finder">
      <h2>🎯 Find Vehicles Near You</h2>
      
      <div class="location-options">
        <button class="location-btn" id="gps-btn" onclick="getGPSLocation()">📍 Use Current Location</button>
        <button class="location-btn" id="manual-btn" onclick="toggleManualInput()">✏️ Enter Location</button>
      </div>

      <div class="location-input-group" id="manual-input" style="display: none;">
        <input type="text" id="location-input" placeholder="Enter city name (e.g., Mumbai, Delhi, Bangalore)..." list="hub-suggestions">
        <button onclick="searchByCity()">Search</button>
        <datalist id="hub-suggestions">
          <?php 
          $hubs = $conn->query("SELECT hub_name FROM hubs ORDER BY hub_name");
          if ($hubs) {
            while ($hub = $hubs->fetch_assoc()) {
              echo '<option value="' . htmlspecialchars($hub['hub_name']) . '">';
            }
          }
          ?>
        </datalist>
      </div>

      <div id="location-status">
        <?php if ($current_hub): ?>
          <strong style="font-size: 16px;">📍 Current Hub: <?php echo htmlspecialchars($current_hub); ?></strong>
        <?php else: ?>
          <span style="opacity: 0.8;">Click "Use Current Location" or enter a city to get started</span>
        <?php endif; ?>
      </div>

      <!-- Nearby Hubs -->
      <?php if (!empty($nearby_hubs)): ?>
      <div class="nearby-hubs">
        <h3 style="text-align: center; margin-bottom: 15px;">Nearby Hubs</h3>
        <div class="hubs-grid">
          <?php foreach ($nearby_hubs as $hub): ?>
          <div class="hub-card" onclick="selectHub('<?php echo htmlspecialchars($hub['hub_name']); ?>')">
            <div class="hub-card-title"><?php echo htmlspecialchars($hub['hub_name']); ?></div>
            <div class="hub-card-region"><?php echo htmlspecialchars($hub['region']); ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="listings">
    <div class="wrapper">
      <ul class="properties_list">
      </ul>

      <div class="vehicle-tabs">

  <a href="cars.php" class="vehicle-card">
    <img src="img/car.webp" alt="Cars">
    <div class="vehicle-btn">Cars</div>
  </a>

  <a href="bikes.php" class="vehicle-card">
    <img src="img/bike.jpg" alt="Bikes">
    <div class="vehicle-btn">Bikes</div>
  </a>

  <a href="trucks.php" class="vehicle-card">
    <img src="img/truck.jpg" alt="Trucks">
    <div class="vehicle-btn">Trucks</div>
  </a>

  <a href="bus.php" class="vehicle-card">
    <img src="img/bus.webp" alt="Bus">
    <div class="vehicle-btn">Bus</div>
  </a>

  <a href="boats.php" class="vehicle-card">
    <img src="img/boat.webp" alt="Boats">
    <div class="vehicle-btn">Boats</div>
  </a>

  <a href="recommendations.php" class="vehicle-card recommend-card">
    <img src="img/recommendation.png" alt="Smart Recommendations">
    <div class="vehicle-btn">Smart Suggestion ⭐</div>
  </a>

</div>

  </section>
<!-- Botpress Chat Widget for Customer Support chatbot -->
    <script src="https://cdn.botpress.cloud/webchat/v3.5/inject.js"></script>
<script src="https://files.bpcontent.cloud/2026/01/03/05/20260103054851-527DKN07.js" defer></script>

<script>
// Location-based booking functions

// Toggle manual input
function toggleManualInput() {
  const manualInput = document.getElementById('manual-input');
  const gpsBtn = document.getElementById('gps-btn');
  const manualBtn = document.getElementById('manual-btn');
  
  if (manualInput.style.display === 'none') {
    manualInput.style.display = 'flex';
    manualBtn.classList.add('active');
    gpsBtn.classList.remove('active');
  } else {
    manualInput.style.display = 'none';
    manualBtn.classList.remove('active');
  }
}

// Get GPS Location
function getGPSLocation() {
  const statusDiv = document.getElementById('location-status');
  
  if (!navigator.geolocation) {
    statusDiv.innerHTML = '<span style="color: #ffb6c1;">❌ GPS not available on your device</span>';
    return;
  }
  
  statusDiv.innerHTML = '<span style="color: #fff;">⏳ Getting your location...</span>';
  
  navigator.geolocation.getCurrentPosition(
    function(position) {
      const lat = position.coords.latitude;
      const lon = position.coords.longitude;
      
      // Find nearest hub
      fetch('includes/find_nearest_hub.php?lat=' + lat + '&lon=' + lon)
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            selectHub(data.hub_name);
            statusDiv.innerHTML = '<strong style="font-size: 16px;">📍 Nearest Hub: ' + data.hub_name + '</strong><br><small>Distance: ' + data.distance.toFixed(1) + ' km away</small>';
          } else {
            statusDiv.innerHTML = '<span style="color: #ffb6c1;">❌ Could not find nearby hubs</span>';
          }
        })
        .catch(error => {
          console.error('Error:', error);
          statusDiv.innerHTML = '<span style="color: #ffb6c1;">❌ Error finding location</span>';
        });
    },
    function(error) {
      statusDiv.innerHTML = '<span style="color: #ffb6c1;">❌ Location access denied. Please enter city manually.</span>';
    }
  );
}

// Search by city name
function searchByCity() {
  const cityInput = document.getElementById('location-input');
  const city = cityInput.value.trim();
  
  if (!city) {
    alert('Please enter a city name');
    return;
  }
  
  selectHub(city);
}

// Select and store hub
function selectHub(hubName) {
  const statusDiv = document.getElementById('location-status');
  
  // Store in session via AJAX
  fetch('includes/set_location.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: 'hub=' + encodeURIComponent(hubName)
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      statusDiv.innerHTML = '<strong style="font-size: 16px;">✅ Location Selected: ' + hubName + '</strong>';
      
      // Redirect to vehicles page with location filter
      setTimeout(() => {
        window.location.href = 'cars.php?location=' + encodeURIComponent(hubName);
      }, 1000);
    } else {
      statusDiv.innerHTML = '<span style="color: #ffb6c1;">❌ Invalid location. Please try again.</span>';
    }
  })
  .catch(error => {
    console.error('Error:', error);
    statusDiv.innerHTML = '<span style="color: #ffb6c1;">❌ Error setting location</span>';
  });
}

// Handle location input on Enter key
document.getElementById('location-input')?.addEventListener('keypress', function(e) {
  if (e.key === 'Enter') {
    searchByCity();
  }
});
</script>

  <?php include 'footer.php'; ?>
</body>
</html>
