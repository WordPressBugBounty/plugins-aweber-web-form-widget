<?php
    // Kept only to remove service workers registered by plugin versions before 7.4.0 (CC-11311).
    // Browsers keep an old worker when its script URL returns 404. A later release can delete this file.
    // Required: old workers have scope "/", and update() fails with SecurityError without this header.
    header("Service-Worker-Allowed: /");
    header("Content-Type: application/javascript");
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("X-Robots-Tag: none");
    echo "self.addEventListener('install', function() { self.skipWaiting(); });\n";
    echo "self.addEventListener('activate', function(event) { event.waitUntil(self.registration.unregister()); });\n";
