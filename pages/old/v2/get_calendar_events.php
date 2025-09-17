<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in
if(!isset($_SESSION['admin_id'])) {
    header('HTTP/1.1 401 Unauthorized');
    exit('Unauthorized');
}

try {
    // Get start and end dates from request
    $start = $_GET['start'] ?? date('Y-m-d');
    $end = $_GET['end'] ?? date('Y-m-d', strtotime('+1 month'));

    // Fetch events
    $stmt = $conn->prepare("
        SELECT 
            e.id,
            e.title,
            e.description,
            e.event_type,
            e.start_datetime as start,
            e.end_datetime as end,
            p.name as project_name,
            p.id as project_id
        FROM tblproject_events e
        JOIN tblprojects p ON e.project_id = p.id
        WHERE e.start_datetime BETWEEN ? AND ?
        ORDER BY e.start_datetime ASC
    ");
    
    $stmt->execute([$start, $end]);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format events for FullCalendar
    $formatted_events = array_map(function($event) {
        return [
            'id' => $event['id'],
            'title' => $event['title'],
            'start' => $event['start'],
            'end' => $event['end'],
            'description' => $event['description'],
            'project' => $event['project_name'],
            'project_id' => $event['project_id'],
            'className' => 'event-type-' . $event['event_type'],
            'extendedProps' => [
                'event_type' => $event['event_type'],
                'project_name' => $event['project_name']
            ]
        ];
    }, $events);

    // Return JSON response
    header('Content-Type: application/json');
    echo json_encode($formatted_events);

} catch(PDOException $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?> 