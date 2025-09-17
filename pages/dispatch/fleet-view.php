<?php include 'includes/sidebar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Fleet View</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Fonts + Bootstrap + Icons -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

  <!-- Leaflet -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
  <style>
    body { font-family: 'Inter', Arial, sans-serif; background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%); min-height: 100vh; margin: 0; display: flex; }
    .sidebar { min-height: 120vh; background: #232946; color: #fff; padding: 2rem 1rem 1rem 1rem; box-shadow: 2px 0 16px rgba(35, 41, 70, 0.08); border-top-right-radius: 32px; border-bottom-right-radius: 32px; display: flex; flex-direction: column; }
    .sidebar .sidebar-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 2.5rem; color: #eebbc3; letter-spacing: 1px; }
    .sidebar .nav-link { color: #b8c1ec; font-weight: 500; margin-bottom: 1.2rem; border-radius: 12px; transition: background 0.2s, color 0.2s; font-size: 1.1rem; padding: 0.75rem 1rem; display: flex; align-items: center; gap: 0.75rem; }
    .sidebar .nav-link.active, .sidebar .nav-link:hover { background: linear-gradient(90deg, #eebbc3 0%, #a3cef1 100%); color: #232946; }
    .sidebar .nav-link i { min-width: 22px; text-align: center; }

    /* Fleet panel inside sidebar */
 .fleet-panel { 
  width: 320px;   /* wider inner fleet sidebar */
  margin-top: 1rem; 
  overflow-y: auto; 
  background: rgba(255,255,255,0.05); 
  border-radius: 12px; 
  padding: 0.75rem 1rem; 
  color: #fff; /* make sure text is white */
}
    .fleet-item { padding: 0.75rem 1rem; margin-bottom: 0.5rem; border-radius: 10px; background: rgba(255,255,255,0.08); cursor: pointer; transition: background 0.2s; }
    .fleet-item:hover { background: rgba(255,255,255,0.2); }
    .fleet-item div { color: #fff; font-size: 0.95rem; margin-bottom: 2px; }

    .main-content { flex: 1; display: flex; flex-direction: column; padding: 2rem; }
    .page-header { font-size: 2rem; font-weight: 700; color: #232946; margin-bottom: 1.5rem; }
    .map-area { flex: 1; display: flex; flex-direction: column; }
    #map { flex: 1; width: 100%; height: calc(100vh - 150px); border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.1); overflow: hidden; }
  </style>
</head>
<body>

  <!-- Sidebar -->
  <div class="sidebar">
    <div class="sidebar-title">Dispatch Panel</div>

    <!-- Fleet Panel -->
    <div class="fleet-panel" id="fleetPanel">
      <p class="text-muted px-2">Loading vehicles...</p>
    </div>
  </div>

  <!-- Main Content -->
  <div class="main-content">
    <div class="page-header">Fleet View</div>
    <div class="map-area">
      <div id="map"></div>
    </div>
  </div>

  <!-- Scripts -->
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
  const usBounds = [[24.396308, -125.0],[49.384358, -66.93457]];
  const map = L.map('map', { minZoom:3, maxZoom:18, maxBounds:usBounds, maxBoundsViscosity:1.0 }).setView([37.8,-96],4);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{ attribution:'© OpenStreetMap' }).addTo(map);

  const fleetPanel = document.getElementById("fleetPanel");

  fetch('api/motive.php')
    .then(res => res.json())
    .then(data => {
      // 👀 Step 1: Handle auth requirement
      if (data.error === "auth_required" && data.auth_url) {
        window.location.href = data.auth_url; // send user to Motive login
        return;
      }

      // 👀 Step 2: Handle API errors
      if (data.error) {
        console.error("Motive API error:", data);
        fleetPanel.innerHTML = "<p class='text-danger px-2'>Error: " + (data.error || "Unknown") + "</p>";
        return;
      }

      // 👀 Step 3: Vehicles data
      if (data.vehicles && data.vehicles.length > 0) {
        data.vehicles.forEach(vehicle => {
          if (vehicle.latitude && vehicle.longitude) {
            const statusColor = vehicle.status === 'online' ? 'green' : 'red';

            const marker = L.circleMarker([vehicle.latitude, vehicle.longitude], {
              radius:8, fillColor:statusColor, color:'#fff', weight:2, opacity:1, fillOpacity:0.9
            }).addTo(map);

            marker.bindPopup(`
              <strong>${vehicle.license_plate || 'N/A'}</strong><br>
              Driver Name: ${vehicle.driver_name || 'N/A'}<br>
              Location: ${vehicle.location || 'N/A'}
            `);

            const div = document.createElement("div");
            div.className = "fleet-item";
            div.innerHTML = `
              <div><strong>License Plate:</strong> ${vehicle.license_plate || 'N/A'}</div>
              <div><strong>Driver Name:</strong> ${vehicle.driver_name || 'N/A'}</div>
              <div><strong>Location:</strong> ${vehicle.location || 'N/A'}</div>
            `;
            div.onclick = () => { map.setView([vehicle.latitude, vehicle.longitude], 12); marker.openPopup(); };
            fleetPanel.appendChild(div);
          }
        });
      } else {
        fleetPanel.innerHTML = "<p class='text-muted px-2'>No vehicles found.</p>";
      }
    })
    .catch(err => {
      console.error('Error fetching fleet data:', err);
      fleetPanel.innerHTML = "<p class='text-danger px-2'>Error loading vehicles.</p>";
    });
</script>

<!-- Audio element for notification sound -->
<audio id="message-notification-sound" preload="auto">
    <source src="tone/messenger.mp3" type="audio/mpeg">
</audio>

<!-- Message Notification System -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const notificationSound = document.getElementById('message-notification-sound');
        let lastMessageCount = 0;
        let messageNotificationInterval;
        let audioContext = null;
        let audioPermissionGranted = false;

        // Function to request audio permission
        function requestAudioPermission() {
            try {
                if (!audioContext) {
                    audioContext = new(window.AudioContext || window.webkitAudioContext)();
                }
                audioPermissionGranted = true;
                console.log('Audio permission granted');
            } catch (e) {
                console.log('Audio permission denied:', e);
            }
        }

        // Request permission on any user interaction
        document.addEventListener('click', requestAudioPermission, { once: true });
        document.addEventListener('keydown', requestAudioPermission, { once: true });
        document.addEventListener('touchstart', requestAudioPermission, { once: true });

        // Function to play notification sound
        function playNotificationSound() {
            // Try Web Audio API first (more reliable)
            if (audioContext && audioPermissionGranted) {
                try {
                    const oscillator = audioContext.createOscillator();
                    const gainNode = audioContext.createGain();

                    oscillator.connect(gainNode);
                    gainNode.connect(audioContext.destination);

                    oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
                    oscillator.frequency.setValueAtTime(600, audioContext.currentTime + 0.1);
                    oscillator.frequency.setValueAtTime(800, audioContext.currentTime + 0.2);

                    gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);

                    oscillator.start(audioContext.currentTime);
                    oscillator.stop(audioContext.currentTime + 0.3);

                    console.log('Web Audio notification played');
                    return;
                } catch (e) {
                    console.log('Web Audio failed, trying HTML5 audio:', e);
                }
            }

            // Fallback to HTML5 audio
            try {
                if (notificationSound) {
                    notificationSound.currentTime = 0;
                    const playPromise = notificationSound.play();

                    if (playPromise !== undefined) {
                        playPromise.then(() => {
                            console.log('HTML5 audio notification played');
                        }).catch(e => {
                            console.log('HTML5 audio failed:', e);
                            // Final fallback - create simple beep
                            createSimpleBeep();
                        });
                    }
                } else {
                    createSimpleBeep();
                }
            } catch (e) {
                console.log('Audio error, using simple beep:', e);
                createSimpleBeep();
            }
        }

                    // Simple beep fallback
            function createSimpleBeep() {
                try {
                    const tempAudio = new Audio('tone/messenger.mp3');
                    tempAudio.volume = 0.3;
                    tempAudio.play().catch(e => console.log('Fallback sound failed:', e));
                } catch (e) {
                    console.log('All audio methods failed:', e);
                }
            }

        // Function to check for new messages
        function checkForNewMessages() {
            const currentUserId = <?php echo json_encode($_SESSION['admin_id'] ?? null); ?>;
            const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'dispatch'); ?>;

            if (!currentUserId) return;

            // Fetch both direct and group unread message counts
            Promise.all([
                    // Direct messages
                    fetch('../../ajax/messages_handler.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            action: 'get_unread_counts',
                            user_id: currentUserId,
                            user_type: currentUserType
                        })
                    }).then(res => res.json()),
                    // Group messages
                    fetch('../../ajax/messages_handler.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            action: 'get_group_unread_counts',
                            user_id: currentUserId
                        })
                    }).then(res => res.json())
                ])
                .then(([directData, groupData]) => {
                    let totalUnreadCount = 0;

                    // Calculate direct message count
                    if (directData.success && directData.counts) {
                        totalUnreadCount += Object.values(directData.counts).reduce((sum, count) => sum + count, 0);
                    }

                    // Calculate group message count
                    if (groupData.success && groupData.counts) {
                        totalUnreadCount += Object.values(groupData.counts).reduce((sum, count) => sum + count, 0);
                    }

                    if (totalUnreadCount > lastMessageCount) {
                        // New messages received
                        const newMessagesCount = totalUnreadCount - lastMessageCount;

                        // Play notification sound
                        playNotificationSound();

                        // Show notification toast
                        if (typeof showToast === 'function') {
                            showToast(`You have ${newMessagesCount} new message${newMessagesCount > 1 ? 's' : ''}`, 'info');
                        }

                        lastMessageCount = totalUnreadCount;
                    } else if (directData.success || groupData.success) {
                        lastMessageCount = totalUnreadCount;
                    }
                })
                .catch(error => {
                    console.log('Error checking for new messages:', error);
                });
        }

        // Start checking for new messages every 5 seconds
        messageNotificationInterval = setInterval(checkForNewMessages, 5000);

        // Also check once on page load
        setTimeout(checkForNewMessages, 1000);

                    // Add invisible test buttons (only in development/localhost)
            if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1' || window.location.hostname.includes('test')) {
                // Test sound button (invisible but clickable)
                const testButton = document.createElement('button');
                testButton.innerHTML = '🔊';
                testButton.style.cssText = 'position:fixed;top:5px;left:5px;z-index:9999;width:20px;height:20px;background:transparent;color:transparent;border:none;cursor:pointer;font-size:8px;opacity:0.1;';
                testButton.title = 'Test Sound (Debug)';
                testButton.onclick = function() {
                    console.log('🔊 Test sound button clicked');
                    requestAudioPermission();
                    playNotificationSound();
                };
                document.body.appendChild(testButton);

                // Simulate new message button (invisible but clickable)
                const simulateButton = document.createElement('button');
                simulateButton.innerHTML = '📨';
                simulateButton.style.cssText = 'position:fixed;top:5px;left:30px;z-index:9999;width:20px;height:20px;background:transparent;color:transparent;border:none;cursor:pointer;font-size:8px;opacity:0.1;';
                simulateButton.title = 'Simulate New Message (Debug)';
                simulateButton.onclick = function() {
                    console.log('📨 Simulating new message...');
                    // Temporarily set lastMessageCount to 0 to trigger notification
                    const originalCount = lastMessageCount;
                    lastMessageCount = 0;
                    checkForNewMessages();
                    // Restore original count after a short delay
                    setTimeout(() => {
                        lastMessageCount = originalCount;
                    }, 2000);
                };
                document.body.appendChild(simulateButton);

                // Add keyboard shortcuts for testing (Ctrl+Shift+S for sound, Ctrl+Shift+M for message)
                document.addEventListener('keydown', function(e) {
                    if (e.ctrlKey && e.shiftKey) {
                        if (e.key === 'S') {
                            e.preventDefault();
                            console.log('🔊 Keyboard shortcut: Test sound');
                            requestAudioPermission();
                            playNotificationSound();
                        } else if (e.key === 'M') {
                            e.preventDefault();
                            console.log('📨 Keyboard shortcut: Simulate message');
                            const originalCount = lastMessageCount;
                            lastMessageCount = 0;
                            checkForNewMessages();
                            setTimeout(() => {
                                lastMessageCount = originalCount;
                            }, 2000);
                        }
                    }
                });
            }
    });
</script>
</body>
</html>
