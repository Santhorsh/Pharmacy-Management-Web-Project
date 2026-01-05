<?php
// NEVER store plain text passwords in your database.
// Use this utility to generate secure hashed passwords for your new, separate user tables.

echo "<h2>Generate Hashed Passwords for Separate Tables</h2>";
echo "<p>Use these hashes to insert into your `admins`, `patients`, `doctors`, and `pharmacists` tables.</p>";
echo "<p>Password for 'adminuser' (adminpass): <strong>" . password_hash("adminpass", PASSWORD_DEFAULT) . "</strong></p>";
echo "<p>Password for 'patientuser' (patientpass): <strong>" . password_hash("patientpass", PASSWORD_DEFAULT) . "</strong></p>";
echo "<p>Password for 'doctoruser' (doctorpass): <strong>" . password_hash("doctorpass", PASSWORD_DEFAULT) . "</strong></p>";
echo "<p>Password for 'pharmacistuser' (pharmacistpass): <strong>" . password_hash("pharmacistpass", PASSWORD_DEFAULT) . "</strong></p>";

echo "<p><strong>Remember to insert these into the correct tables: 'admins', 'patients', 'doctors', 'pharmacists'.</strong></p>";
echo "<p><strong>Delete this file `hash_generator.php` from your server after generating and inserting passwords!</strong></p>";
?>