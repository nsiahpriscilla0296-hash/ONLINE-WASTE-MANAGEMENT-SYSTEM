<?php
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

require_once '../includes/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bin_type = $_POST['bin_type'] ?? '';
    $region = $_POST['region'] ?? '';
    $city = $_POST['city'] ?? '';
    $latitude = $_POST['latitude'] ?? '';
    $longitude = $_POST['longitude'] ?? '';
    
    if (empty($bin_type)) {
        $error = "Please select a bin type!";
    } elseif (!in_array($bin_type, ['medium', 'large'])) {
        $error = "Invalid bin type selected!";
    } elseif (empty($region) || empty($city) || empty($latitude) || empty($longitude)) {
        $error = "Please provide your location details!";
    } else {
        try {
            $full_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
            
            $stmt = $pdo->prepare("INSERT INTO bin_requests 
                                 (name, bin_type, region, city, latitude, longitude, status, date) 
                                 VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
            $stmt->execute([
                $full_name, 
                $bin_type,
                $region,
                $city,
                $latitude,
                $longitude
            ]);
            
            // Store data in session for payment page
            $_SESSION['payment_details'] = [
                'service_type' => 'bin_request',
                'amount' => ($bin_type === 'medium') ? 50 : 70, // 50 for medium, 70 for large
                'description' => ucfirst($bin_type) . " bin request",
                'reference_id' => $pdo->lastInsertId()
            ];
            
            // Redirect to payment page
            header("Location: payment.php");
            exit();
            
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Request Bin | WMS</title>
  <link rel="stylesheet" href="../assets/css/admin dashboard.css">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Toastr CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />
  <link rel="shortcut icon" type="image/jpg" href="../assets/images/medium bin.jpg"/>
  <style>
    /* Custom styles to match admin dashboard */
    body {
      font-size: 14px;
    }
    .sidebar {
      width: 220px;
    }
    h1 {
      font-size: 1.8rem;
      margin-bottom: 1.5rem;
    }
    h2 {
      font-size: 1.4rem;
      margin-bottom: 1rem;
    }
    h5 {
      font-size: 1.1rem;
    }
    .card {
      font-size: 0.9rem;
      border: none;
      box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
    }
    .card-body {
      padding: 1.25rem;
    }
    
    /* Bin request specific styles */
    .bin-header {
      background-color: #2e7d32;
      color: white;
      padding: 15px 20px;
      margin-bottom: 0;
    }
    .bin-card {
      border-radius: 8px;
      overflow: hidden;
      margin-bottom: 2rem;
    }
    .form-label {
      font-weight: 500;
      color: #2e7d32;
      margin-bottom: 1rem;
    }
    .bin-option {
      border: 1px solid #dee2e6;
      border-radius: 6px;
      padding: 1.5rem;
      margin-bottom: 1rem;
      cursor: pointer;
      transition: all 0.2s ease;
    }
    .bin-option:hover {
      border-color: #2e7d32;
      background-color: #f8f9fa;
    }
    .bin-option.selected {
      border-color: #2e7d32;
      background-color: #e8f5e9;
    }
    .bin-option input[type="radio"] {
      display: none;
    }
    .bin-price {
      font-weight: bold;
      color: #2e7d32;
      font-size: 1.1rem;
    }
    .bin-description {
      color: #6c757d;
      margin-top: 0.5rem;
    }
    .btn-request {
      background-color: #2e7d32;
      border: none;
      padding: 0.5rem 1.5rem;
      font-weight: 500;
    }
    .btn-request:hover {
      background-color: #256428;
    }
    .map {
      height: 300px;
      width: 100%;
      border-radius: 6px;
      border: 1px solid #dee2e6;
      margin: 1rem 0;
    }
    .location-controls {
      display: flex;
      gap: 1rem;
      margin: 1rem 0;
    }
    .manual-location-fields {
      background: #f8f9fa;
      padding: 1rem;
      border-radius: 6px;
      margin: 1rem 0;
    }
    .btn-current-location {
      white-space: nowrap;
      background-color: #2e7d32;
      color: white;
      border: none;
    }
    .btn-current-location:hover {
      background-color: #256428;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <h1>♻️ WMS</h1>
    <h2>Resident</h2>
    <ul>
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="requestbin.php" class="active">Request Bin</a></li>
      <li><a href="pickup.php">Schedule Pickup</a></li>
      <li><a href="complaints.php">Submit Complaint</a></li>
      <li><a href="profile.php">Manage Account</a></li>
      <li><a href="../logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <h1>Request a Bin</h1>
    <p class="text-muted">Choose your preferred bin type and delivery location</p>

    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="card bin-card">
          <div class="bin-header">
            <h5 class="mb-0">Bin Request Details</h5>
          </div>
          <div class="card-body">
            <form method="POST" action="requestbin.php">
              <div class="mb-4">
                <h5 class="form-label">Available Bin Types</h5>
                <p class="text-muted mb-3">Select your preferred bin type:</p>
                
                <label class="bin-option d-block" for="medium">
                  <input type="radio" id="medium" name="bin_type" value="medium" required>
                  <div class="d-flex justify-content-between align-items-center">
                    <div>
                      <h6 class="mb-0">Medium Bin</h6>
                      <p class="mb-0 bin-description">Perfect for small households (50-80L capacity)</p>
                    </div>
                    <span class="bin-price">₵50</span>
                  </div>
                </label>
                
                <label class="bin-option d-block" for="large">
                  <input type="radio" id="large" name="bin_type" value="large" required>
                  <div class="d-flex justify-content-between align-items-center">
                    <div>
                      <h6 class="mb-0">Large Bin</h6>
                      <p class="mb-0 bin-description">Ideal for large families or businesses (100-120L capacity)</p>
                    </div>
                    <span class="bin-price">₵70</span>
                  </div>
                </label>
              </div>
              
              <div class="mb-3">
                <label for="region" class="form-label">Region</label>
                <select class="form-control" id="region" name="region" required>
                  <option value="">Select Region</option>
                  <option value="Ashanti">Ashanti</option>
                  <option value="Greater Accra">Greater Accra</option>
                  <option value="Western">Western</option>
                  <option value="Central">Central</option>
                  <option value="Eastern">Eastern</option>
                  <option value="Northern">Northern</option>
                  <option value="Upper East">Upper East</option>
                  <option value="Upper West">Upper West</option>
                  <option value="Bono">Bono</option>
                  <option value="Bono East">Bono East</option>
                  <option value="Ahafo">Ahafo</option>
                  <option value="Savannah">Savannah</option>
                  <option value="North East">North East</option>
                  <option value="Oti">Oti</option>
                  <option value="Volta">Volta</option>
                  <option value="Western North">Western North</option>
                </select>
              </div>
              
              <div class="mb-3">
                <label for="city" class="form-label">Town/City</label>
                <input type="text" class="form-control" id="city" name="city" required>
              </div>
              
              <div class="mb-3">
                <label class="form-label">Delivery Location</label>
                <div class="location-controls">
                  <input type="text" id="location-search" class="form-control" placeholder="Search location...">
                  <button type="button" class="btn btn-current-location" onclick="useCurrentLocation()">
                    Current Location
                  </button>
                </div>
                <div id="map" class="map"></div>
                <p class="text-muted small">Please zoom in and place the marker precisely on your location</p>
                
                <div class="manual-location-fields" id="manual-fields" style="display:none">
                  <div class="row">
                    <div class="col-md-8">
                      <input type="text" class="form-control mb-2" id="manual-address" placeholder="Street Address">
                    </div>
                    <div class="col-md-4">
                      <button type="button" class="btn btn-request text-white w-100" onclick="updateFromManual()">
                        Update Location
                      </button>
                    </div>
                  </div>
                </div>
                <a href="#" class="small" onclick="toggleManualFields()" id="toggle-manual">
                  Enter address manually
                </a>
                
                <input type="hidden" id="latitude" name="latitude" required>
                <input type="hidden" id="longitude" name="longitude" required>
              </div>
              
              <div class="d-grid">
                <button type="submit" class="btn btn-request text-white">Submit Request</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS Bundle with Popper -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
  <!-- Toastr JS -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
  <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
  <script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>
  
  <script>
    // Enhanced Location Handling with Reliable Town Detection
    let map, marker, geocoder;
    const defaultLat = 5.6037, defaultLng = -0.1870;

    $(document).ready(function() {
        initMap();
        initSearch();
        
        // Toastr options
        toastr.options = {
          "closeButton": true,
          "debug": false,
          "newestOnTop": true,
          "progressBar": true,
          "positionClass": "toast-top-right",
          "preventDuplicates": false,
          "onclick": null,
          "showDuration": "300",
          "hideDuration": "1000",
          "timeOut": "5000",
          "extendedTimeOut": "1000",
          "showEasing": "swing",
          "hideEasing": "linear",
          "showMethod": "fadeIn",
          "hideMethod": "fadeOut"
        };

        // Show toast messages if they exist
        <?php if ($error): ?>
          toastr.error('<?= addslashes($error) ?>');
        <?php endif; ?>
        
        <?php if ($success): ?>
          toastr.success('<?= addslashes($success) ?>');
        <?php endif; ?>

        // Enhance radio button selection
        $('.bin-option').click(function() {
            $('.bin-option').removeClass('selected');
            $(this).addClass('selected');
            $(this).find('input[type="radio"]').prop('checked', true);
        });
    });

    function initMap() {
        map = L.map('map', {
            center: [defaultLat, defaultLng],
            zoom: 14,
            zoomControl: true
        });
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        marker = L.marker([defaultLat, defaultLng], {
            draggable: true,
            autoPan: true
        }).addTo(map);

        marker.on('dragend', async function(e) {
            const {lat, lng} = e.target.getLatLng();
            await updateLocationDetails(lat, lng);
        });
    }

    function initSearch() {
        geocoder = L.Control.geocoder({
            defaultMarkGeocode: false,
            geocoder: L.Control.Geocoder.nominatim({
                geocodingQueryParams: {countrycodes: 'gh'}
            })
        }).on('markgeocode', function(e) {
            const {center, name} = e.geocode;
            map.setView(center, 16);
            updateMarkerPosition(center.lat, center.lng);
            updateLocationDetails(center.lat, center.lng);
            extractAddressComponents(name);
        }).addTo(map);

        $('#location-search').keypress(function(e) {
            if (e.which === 13) {
                e.preventDefault();
                geocoder.geocode($(this).val());
            }
        });
    }

    function useCurrentLocation() {
        if (!navigator.geolocation) {
            toastr.error("Geolocation is not supported by your browser");
            return;
        }

        toastr.info("Detecting your location...", "", {timeOut: 2000, closeButton: true});
        
        navigator.geolocation.getCurrentPosition(
            async (position) => {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                
                // Ghana boundaries check
                if (lat > 4.7 && lat < 11.2 && lng > -3.3 && lng < 1.3) {
                    updateMarkerPosition(lat, lng);
                    await updateLocationDetails(lat, lng);
                    toastr.success("Location detected! Town/City has been filled.", "", {timeOut: 3000});
                } else {
                    toastr.warning("Location outside Ghana. Please select manually.", "", {timeOut: 4000});
                }
            },
            (error) => {
                handleGeolocationError(error);
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            }
        );
    }

    async function updateLocationDetails(lat, lng) {
        $('#latitude').val(lat.toFixed(6));
        $('#longitude').val(lng.toFixed(6));
        
        try {
            const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`);
            const data = await response.json();
            
            if (data.address) {
                const addr = data.address;
                // Enhanced town/city detection with multiple fallbacks
                const town = detectTownName(addr);
                
                // Update form fields
                $('#city').val(town || 'Current Location');
                updateRegionField(addr.state || addr.region);
                
                // Update manual address fields if visible
                if ($('#manual-fields').is(':visible')) {
                    $('#manual-address').val(
                        [addr.road, addr.house_number].filter(Boolean).join(' ') || ''
                    );
                }
            }
        } catch (error) {
            console.error("Geocoding error:", error);
            toastr.warning("Couldn't determine address details. Please verify manually.", "", {timeOut: 4000});
        }
    }

    function detectTownName(address) {
        // Priority order for town name detection
        return address.city || address.town || address.village || 
               address.suburb || address.hamlet || address.county || '';
    }

    function updateRegionField(region) {
        if (!region) return;
        
        const regionSelect = $('#region');
        const options = regionSelect.find('option');
        const regionLower = region.toLowerCase();
        
        options.each(function() {
            if ($(this).val().toLowerCase() === regionLower) {
                regionSelect.val($(this).val());
                return false; // Break loop
            }
        });
    }

    function updateMarkerPosition(lat, lng) {
        marker.setLatLng([lat, lng]);
        map.setView([lat, lng], 16); // Zoom level 16 for precision
    }

    function handleGeolocationError(error) {
        let message = "Location error: ";
        switch(error.code) {
            case error.PERMISSION_DENIED:
                message += "Please enable location permissions in your browser settings.";
                break;
            case error.POSITION_UNAVAILABLE:
                message += "Location information is currently unavailable.";
                break;
            case error.TIMEOUT:
                message += "The request to get your location timed out.";
                break;
            default:
                message += "An unknown error occurred.";
        }
        toastr.error(message, "", {timeOut: 5000});
    }

    function extractAddressComponents(fullAddress) {
        const parts = fullAddress.split(', ');
        if (parts.length > 1) {
            $('#city').val(parts[0]);
            updateRegionField(parts[parts.length-1]);
        }
    }

    function toggleManualFields() {
        $('#manual-fields').toggle();
        $('#toggle-manual').html(
            $('#manual-fields').is(':visible') ? 
            'Hide manual entry' : 
            'Enter address manually'
        );
    }

    function updateFromManual() {
        const address = $('#manual-address').val();
        if (!address) {
            toastr.warning("Please enter an address");
            return;
        }
        
        fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address + ', Ghana')}&limit=1`)
            .then(r => r.json())
            .then(data => {
                if (data.length > 0) {
                    const {lat, lon} = data[0];
                    updateMarkerPosition(lat, lon);
                    updateLocationDetails(lat, lon);
                    toastr.success("Location updated");
                } else {
                    toastr.error("Location not found");
                }
            })
            .catch(err => {
                console.error("Search error:", err);
                toastr.error("Search failed");
            });
    }
  </script>
</body>
</html>