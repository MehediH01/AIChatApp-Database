<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Chat App</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">
    <?php
    // Database connection
    $conn = new mysqli("127.0.0.1", "root", "", "aichatapp");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Handle new chat submission
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["create_chat"])) {
        $user_id = $_POST["user_id"];
        $title = $conn->real_escape_string($_POST["title"]);
        $model_used = $_POST["model_used"];
        $chat_id = uniqid('chat_', true); // Simple UUID simulation
        $sql = "INSERT INTO chats (chat_id, user_id, title, model_used, created_at, updated_at, is_archived) 
                VALUES ('$chat_id', '$user_id', '$title', '$model_used', NOW(), NOW(), 0)";
        if ($conn->query($sql) === TRUE) {
            echo "<div class='bg-green-100 text-green-800 p-4 m-4 rounded'>Chat created successfully!</div>";
        } else {
            echo "<div class='bg-red-100 text-red-800 p-4 m-4 rounded'>Error: " . $conn->error . "</div>";
        }
    }
    ?>

    <div class="container mx-auto p-4">
        <h1 class="text-3xl font-bold text-center mb-6">AI Chat App</h1>

        <!-- Users List -->
        <div class="mb-8">
            <h2 class="text-2xl font-semibold mb-4">Users</h2>
            <div class="bg-white shadow-md rounded-lg p-4">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-gray-200">
                            <th class="border p-2">Username</th>
                            <th class="border p-2">Email</th>
                            <th class="border p-2">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $result = $conn->query("SELECT user_id, username, email FROM users WHERE is_active = 1");
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td class='border p-2'>" . htmlspecialchars($row["username"]) . "</td>";
                            echo "<td class='border p-2'>" . htmlspecialchars($row["email"]) . "</td>";
                            echo "<td class='border p-2'>
                                    <button onclick=\"showChats('" . $row["user_id"] . "')\" 
                                            class='bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600'>
                                        View Chats
                                    </button>
                                  </td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Chats List -->
        <div id="chats-section" class="mb-8 hidden">
            <h2 class="text-2xl font-semibold mb-4">Chats</h2>
            <div id="chats-table" class="bg-white shadow-md rounded-lg p-4">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-gray-200">
                            <th class="border p-2">Title</th>
                            <th class="border p-2">Model Used</th>
                            <th class="border p-2">Created At</th>
                            <th class="border p-2">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="chats-body"></tbody>
                </table>
            </div>
        </div>

        <!-- Messages List -->
        <div id="messages-section" class="mb-8 hidden">
            <h2 class="text-2xl font-semibold mb-4">Messages</h2>
            <div id="messages-table" class="bg-white shadow-md rounded-lg p-4">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-gray-200">
                            <th class="border p-2">Sender</th>
                            <th class="border p-2">Content</th>
                            <th class="border p-2">Created At</th>
                        </tr>
                    </thead>
                    <tbody id="messages-body"></tbody>
                </table>
            </div>
        </div>

        <!-- Create New Chat Form -->
        <div class="mb-8">
            <h2 class="text-2xl font-semibold mb-4">Create New Chat</h2>
            <form method="POST" class="bg-white shadow-md rounded-lg p-4">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">User</label>
                    <select name="user_id" class="mt-1 block w-full border rounded-md p-2">
                        <?php
                        $result = $conn->query("SELECT user_id, username FROM users WHERE is_active = 1");
                        while ($row = $result->fetch_assoc()) {
                            echo "<option value='" . $row["user_id"] . "'>" . htmlspecialchars($row["username"]) . "</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Chat Title</label>
                    <input type="text" name="title" class="mt-1 block w-full border rounded-md p-2" required>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">AI Model</label>
                    <select name="model_used" class="mt-1 block w-full border rounded-md p-2">
                        <?php
                        $result = $conn->query("SELECT model_id, name FROM ai_models WHERE is_active = 1");
                        while ($row = $result->fetch_assoc()) {
                            echo "<option value='" . $row["model_id"] . "'>" . htmlspecialchars($row["name"]) . "</option>";
                        }
                        ?>
                    </select>
                </div>
                <button type="submit" name="create_chat" 
                        class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600">
                    Create Chat
                </button>
            </form>
        </div>
    </div>

    <script>
        async function showChats(userId) {
            const response = await fetch('get_chats.php?user_id=' + userId);
            const chats = await response.json();
            const chatsBody = document.getElementById('chats-body');
            chatsBody.innerHTML = '';
            chats.forEach(chat => {
                chatsBody.innerHTML += `
                    <tr>
                        <td class="border p-2">${chat.title}</td>
                        <td class="border p-2">${chat.model_used}</td>
                        <td class="border p-2">${chat.created_at}</td>
                        <td class="border p-2">
                            <button onclick="showMessages('${chat.chat_id}')" 
                                    class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600">
                                View Messages
                            </button>
                        </td>
                    </tr>`;
            });
            document.getElementById('chats-section').classList.remove('hidden');
            document.getElementById('messages-section').classList.add('hidden');
        }

        async function showMessages(chatId) {
            const response = await fetch('get_messages.php?chat_id=' + chatId);
            const messages = await response.json();
            const messagesBody = document.getElementById('messages-body');
            messagesBody.innerHTML = '';
            messages.forEach(msg => {
                messagesBody.innerHTML += `
                    <tr>
                        <td class="border p-2">${msg.is_ai ? 'AI' : msg.username || 'User'}</td>
                        <td class="border p-2">${msg.content}</td>
                        <td class="border p-2">${msg.created_at}</td>
                    </tr>`;
            });
            document.getElementById('messages-section').classList.remove('hidden');
        }
    </script>

    <?php $conn->close(); ?>
</body>
</html>