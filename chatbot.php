<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ========= CONFIG ========= */
$HF_API_KEY = getenv("HF_API_KEY") ?: ""; // Set your HF API key in environment variable HF_API_KEY
$HF_MODEL   = "mistralai/Mistral-7B-Instruct-v0.2"; // free text model
/* ========================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    header('Content-Type: application/json');

    $userMsg = trim($_POST['message']);
    if ($userMsg === "") {
        echo json_encode(["reply" => "Please enter a message."]);
        exit;
    }

    // prepare payload
    $payload = [
        "inputs" => $userMsg,
        "parameters" => [
            "max_new_tokens" => 200,
            "temperature" => 0.7
        ]
    ];

    $ch = curl_init("https://api-inference.huggingface.co/models/" . $HF_MODEL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . $HF_API_KEY,
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        echo json_encode(["reply" => "Curl error: " . curl_error($ch)]);
        exit;
    }
    curl_close($ch);

    $data = json_decode($response, true);

    // ✅ Handle multiple Hugging Face response formats
    $reply = "Sorry, I couldn't understand the response.";
    if (is_array($data)) {
        if (isset($data[0]['generated_text'])) {
            $reply = $data[0]['generated_text'];
        } elseif (isset($data['generated_text'])) {
            $reply = $data['generated_text'];
        } elseif (isset($data['error'])) {
            $reply = "⚠️ Model error: " . $data['error'];
        }
    }

    echo json_encode(["reply" => $reply]);
    exit;
}
?>

<!-- 🌟 Floating Chatbot UI -->
<style>
/* Floating Button */
#chatbot-toggle {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: linear-gradient(135deg, #003366, #0055aa);
    color: white;
    border: none;
    border-radius: 50%;
    width: 55px;
    height: 55px;
    font-size: 22px;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    z-index: 10000;
    transition: transform 0.2s ease;
}
#chatbot-toggle:hover {
    transform: scale(1.1);
}

/* Chat Window */
#chatbot {
    position: fixed;
    bottom: 80px;
    right: 20px;
    width: 340px;
    max-height: 480px;
    background: rgba(255,255,255,0.9);
    backdrop-filter: blur(10px);
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.25);
    display: none;
    flex-direction: column;
    overflow: hidden;
    font-family: "Segoe UI", sans-serif;
    animation: fadeIn 0.3s ease-in-out;
    z-index: 9999;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Header */
#chatbot-header {
    background: linear-gradient(135deg, #003366, #0077cc);
    color: white;
    padding: 12px;
    text-align: center;
    font-weight: bold;
    font-size: 16px;
    letter-spacing: 1px;
}

/* Messages Area */
#chatbot-messages {
    flex: 1;
    padding: 12px;
    overflow-y: auto;
    font-size: 14px;
    background: #f7f9fc;
}
.msg { 
    margin: 8px 0; 
    padding: 10px 14px; 
    border-radius: 14px; 
    max-width: 75%;
    word-wrap: break-word;
    animation: slideUp 0.2s ease-in-out;
}
@keyframes slideUp {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
.user { 
    background: #0078ff; 
    color: white; 
    margin-left: auto; 
    border-bottom-right-radius: 2px;
}
.bot { 
    background: #e5e5ea; 
    color: black; 
    margin-right: auto; 
    border-bottom-left-radius: 2px;
}

/* Input Bar */
#chatbot-input {
    display: flex;
    border-top: 1px solid #ddd;
    background: white;
}
#chatbot-input input {
    flex: 1;
    border: none;
    padding: 12px;
    font-size: 14px;
    outline: none;
}
#chatbot-input button {
    border: none;
    background: #003366;
    color: white;
    padding: 0 18px;
    cursor: pointer;
    transition: background 0.2s ease;
}
#chatbot-input button:hover {
    background: #0055aa;
}
</style>

<div id="chatbot">
    <div id="chatbot-header">🤖 AI Assistant</div>
    <div id="chatbot-messages"></div>
    <form id="chatbot-input">
        <input type="text" id="chatbot-text" placeholder="Type a message..." autocomplete="off">
        <button type="submit">➤</button>
    </form>
</div>
<button id="chatbot-toggle">💬</button>

<script>
const toggleBtn = document.getElementById('chatbot-toggle');
const chatbot = document.getElementById('chatbot');
const form = document.getElementById('chatbot-input');
const messages = document.getElementById('chatbot-messages');
const input = document.getElementById('chatbot-text');

toggleBtn.addEventListener('click', () => {
    chatbot.style.display = chatbot.style.display === 'flex' ? 'none' : 'flex';
});

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const msg = input.value.trim();
    if (!msg) return;
    addMessage(msg, 'user');
    input.value = '';

    addMessage("⏳ Thinking...", 'bot');

    const formData = new FormData();
    formData.append("message", msg);

    try {
        const res = await fetch("", { method: "POST", body: formData });
        const data = await res.json();
        document.querySelectorAll('.bot').forEach(el => {
            if (el.innerText === "⏳ Thinking...") el.remove();
        });
        addMessage(data.reply, 'bot');
    } catch (err) {
        addMessage("⚠️ Error contacting server.", 'bot');
    }
});

function addMessage(text, sender) {
    const div = document.createElement('div');
    div.className = "msg " + sender;
    div.innerText = text;
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
}
</script>
