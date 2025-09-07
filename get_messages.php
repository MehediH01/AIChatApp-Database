<?php
header('Content-Type: application/json');
$conn = new mysqli("127.0.0.1", "root", "", "aichatapp");
if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

$chat_id = $_GET['chat_id'];
$sql = "SELECT m.message_id, m.content, m.is_ai, m.created_at, u.username 
        FROM messages m 
        LEFT JOIN users u ON m.user_id = u.user_id 
        WHERE m.chat_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $chat_id);
$stmt->execute();
$result = $stmt->get_result();
$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}
echo json_encode($messages);
$stmt->close();
$conn->close();
?>