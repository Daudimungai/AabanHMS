<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Testing Appointments Database</h2>";

try {
    require_once 'includes/db_functions.php';
    
    // Check if there are any appointments
    $result = dbQuery("SELECT COUNT(*) as count FROM appointments");
    $appointment_count = $result[0]['count'] ?? 0;
    
    echo "<p>Current appointments in database: <strong>$appointment_count</strong></p>";
    
    if ($appointment_count == 0) {
        echo "<p>No appointments found. Creating test appointments...</p>";
        
        // Get some patients and doctors for test appointments
        $patients = dbQuery("SELECT id FROM users WHERE role = 'patient' LIMIT 3");
        $doctors = dbQuery("SELECT id FROM users WHERE role = 'doctor' LIMIT 2");
        
        if (empty($patients)) {
            echo "<p style='color: red;'>❌ No patients found. Please run create_test_patients.php first.</p>";
            exit;
        }
        
        if (empty($doctors)) {
            echo "<p style='color: red;'>❌ No doctors found. Please create some doctors first.</p>";
            exit;
        }
        
        // Create test appointments
        $test_appointments = [
            [
                'patient_id' => $patients[0]['id'],
                'doctor_id' => $doctors[0]['id'],
                'appointment_date' => date('Y-m-d', strtotime('+1 day')),
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'status' => 'scheduled',
                'notes' => 'Regular checkup'
            ],
            [
                'patient_id' => $patients[1]['id'] ?? $patients[0]['id'],
                'doctor_id' => $doctors[0]['id'],
                'appointment_date' => date('Y-m-d', strtotime('+2 days')),
                'start_time' => '14:00:00',
                'end_time' => '15:00:00',
                'status' => 'scheduled',
                'notes' => 'Follow-up appointment'
            ],
            [
                'patient_id' => $patients[2]['id'] ?? $patients[0]['id'],
                'doctor_id' => $doctors[1]['id'] ?? $doctors[0]['id'],
                'appointment_date' => date('Y-m-d'),
                'start_time' => '11:00:00',
                'end_time' => '12:00:00',
                'status' => 'completed',
                'notes' => 'Completed consultation'
            ]
        ];
        
        foreach ($test_appointments as $appointment) {
            $result = dbQuery(
                "INSERT INTO appointments (patient_id, doctor_id, appointment_date, start_time, end_time, status, notes, created_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
                [
                    $appointment['patient_id'],
                    $appointment['doctor_id'],
                    $appointment['appointment_date'],
                    $appointment['start_time'],
                    $appointment['end_time'],
                    $appointment['status'],
                    $appointment['notes']
                ],
                'iisssss'
            );
            
            if ($result !== false) {
                echo "<p>✅ Created appointment: " . date('M d, Y', strtotime($appointment['appointment_date'])) . " at " . date('h:i A', strtotime($appointment['start_time'])) . "</p>";
            } else {
                echo "<p>❌ Failed to create appointment</p>";
            }
        }
        
        // Check again
        $result = dbQuery("SELECT COUNT(*) as count FROM appointments");
        $new_count = $result[0]['count'] ?? 0;
        echo "<p><strong>Total appointments after creation: $new_count</strong></p>";
        
    } else {
        // Show existing appointments
        $appointments = dbQuery("
            SELECT a.*, 
                   CONCAT(p.first_name, ' ', p.last_name) as patient_name,
                   CONCAT(d.first_name, ' ', d.last_name) as doctor_name
            FROM appointments a
            JOIN users p ON a.patient_id = p.id
            LEFT JOIN users d ON a.doctor_id = d.id
            ORDER BY a.appointment_date DESC
            LIMIT 5
        ");
        echo "<p>Existing appointments:</p>";
        echo "<ul>";
        foreach ($appointments as $appointment) {
            echo "<li>" . ($appointment['patient_name'] ?? 'Unknown Patient') . " with " . ($appointment['doctor_name'] ?? 'Unknown Doctor') . " on " . date('M d, Y', strtotime($appointment['appointment_date'])) . "</li>";
        }
        echo "</ul>";
    }
    
    echo "<p><a href='appointments.php'>Test Appointments Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?> 