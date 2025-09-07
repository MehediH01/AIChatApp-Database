<?php
header('Content-Type: application/json');
$conn = new mysqli("127.0.0.1", "root", "", "aichatapp");
if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

$user_id = $_GET['user_id'];
$sql = "SELECT c.chat_id, c.title, c.created_at, m.name AS model_used 
        FROM chats c 
        JOIN ai_models m ON c.model_used = m.model_id 
        WHERE c.user_id = ? AND c.is_archived = 0";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$chats = [];
while ($row = $result->fetch_assoc()) {
    $chats[] = $row;
}
echo json_encode($chats);
$stmt->close();
$conn->close();
?>