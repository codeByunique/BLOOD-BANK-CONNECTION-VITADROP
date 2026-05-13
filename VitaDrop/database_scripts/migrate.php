<?php
// Run this ONCE to update the database schema
// Open: http://localhost/blood_bank/migrate.php
require_once 'config/db.php';

echo "<h2>VitaDrop Database Migration</h2><pre>";

$queries = [
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS latitude DECIMAL(10,8) NULL",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS longitude DECIMAL(11,8) NULL",
    "ALTER TABLE hospitals ADD COLUMN IF NOT EXISTS latitude DECIMAL(10,8) NULL",
    "ALTER TABLE hospitals ADD COLUMN IF NOT EXISTS longitude DECIMAL(11,8) NULL",
    "ALTER TABLE hospitals ADD COLUMN IF NOT EXISTS license_number VARCHAR(100) NULL",
    "ALTER TABLE hospitals ADD COLUMN IF NOT EXISTS status ENUM('pending','approved') DEFAULT 'pending'",
    "ALTER TABLE blood_banks ADD COLUMN IF NOT EXISTS latitude DECIMAL(10,8) NULL",
    "ALTER TABLE blood_banks ADD COLUMN IF NOT EXISTS longitude DECIMAL(11,8) NULL",
    "ALTER TABLE blood_banks ADD COLUMN IF NOT EXISTS license_number VARCHAR(100) NULL",
    "ALTER TABLE blood_banks ADD COLUMN IF NOT EXISTS status ENUM('pending','approved') DEFAULT 'pending'",
    "UPDATE hospitals SET status = 'approved' WHERE status IS NULL OR status = ''",
    "UPDATE blood_banks SET status = 'approved' WHERE status IS NULL OR status = ''",
    "UPDATE users SET latitude = 28.6139, longitude = 77.2090 WHERE (latitude IS NULL OR latitude = 0) AND city = 'Delhi'",
    "UPDATE users SET latitude = 19.0760, longitude = 72.8777 WHERE (latitude IS NULL OR latitude = 0) AND city = 'Mumbai'",
    "UPDATE users SET latitude = 12.9716, longitude = 77.5946 WHERE (latitude IS NULL OR latitude = 0) AND city = 'Bengaluru'",
];

foreach ($queries as $q) {
    if ($conn->query($q)) echo "✅ " . $q . "\n";
    else echo "⚠️  " . $conn->error . " | " . $q . "\n";
}

echo "\n✅ Migration complete! <a href='index.php'>Go to App</a></pre>";
?>
