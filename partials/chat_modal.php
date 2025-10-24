<?php
// FILE: partials/chat_modal.php

// Create JavaScript variables from the PHP session.
// This allows our client-side JS to know who is logged in.
$current_user_id_js = $_SESSION['id'] ?? 0;
$current_user_type_js = $_SESSION['user_type'] ?? 'guest';
?>

<!-- ======================= CHAT MODAL HTML ======================== -->
<div id="chatModal" class="modal-chat">
    <div class="modal-chat-content">
        <div class="modal-chat-header">
            <span class="modal-chat-close">×</span>
            <h4 id="chat-modal-title">Chat</h4>
        </div>
        <div class="chat-history-container" id="chat-history"></div>
        <div class="chat-input-form">
            <form id="chat-form">
                <input type="hidden" id="chat_leave_id" name="leave_id">
                <input type="text" id="chat_message_input" name="message" placeholder="Type a message..." autocomplete="off" required>
                <button type="submit" aria-label="Send">▶</button>
            </form>
        </div>
    </div>
</div>

<!-- ======================= CHAT MODAL CSS ========================= -->
<style>
.modal-chat{display:none;position:fixed;z-index:1050;left:0;top:0;width:100%;height:100%;overflow:auto;background-color:rgba(0,0,0,0.5)}.modal-chat-content{background-color:#fefefe;margin:10% auto;padding:0;border:1px solid #888;width:80%;max-width:600px;border-radius:8px;box-shadow:0 5px 15px rgba(0,0,0,0.3);display:flex;flex-direction:column;height:70vh}.modal-chat-header{padding:10px 20px;background-color:#007bff;color:#fff;border-bottom:1px solid #dee2e6;border-radius:8px 8px 0 0}.modal-chat-header h4{margin:0}.modal-chat-close{color:#fff;float:right;font-size:28px;font-weight:700;cursor:pointer;opacity:.8}.modal-chat-close:hover{opacity:1}.chat-history-container{flex-grow:1;overflow-y:auto;padding:20px;background-color:#f4f7f6}.chat-message{margin-bottom:15px;display:flex;flex-direction:column}.message-received{align-items:flex-start}.message-sent{align-items:flex-end}.message-bubble{max-width:80%;padding:10px 15px;border-radius:18px;line-height:1.4}.message-received .message-bubble{background-color:#e9ecef;color:#343a40;border-top-left-radius:0}.message-sent .message-bubble{background-color:#007bff;color:#fff;border-top-right-radius:0}.message-sender{font-size:.8em;color:#6c757d;margin-bottom:4px;font-weight:700}.message-time{font-size:.75em;color:#999;margin-top:5px}.chat-input-form{padding:15px;border-top:1px solid #ddd;background-color:#fff}.chat-input-form form{display:flex;gap:10px}.chat-input-form input[type=text]{flex-grow:1;border:1px solid #ccc;border-radius:20px;padding:10px 15px}.chat-input-form button{background:#007bff;color:#fff;border:none;border-radius:50%;width:45px;height:45px;font-size:1.2em;cursor:pointer;flex-shrink:0}.chat-no-messages{text-align:center;color:#888;padding:40px 0}.button-chat{position:relative}.unread-indicator{position:absolute;top:-5px;right:-5px;width:10px;height:10px;background-color:red;border-radius:50%;border:1.5px solid #fff;display:none}
</style>

<!-- ======================= CHAT JAVASCRIPT LOGIC ================ -->
<script src="https://js.pusher.com/7.2/pusher.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // --- NEW: Define current user variables from the PHP block above ---
    const currentUserId = <?php echo $current_user_id_js; ?>;
    const currentUserType = '<?php echo $current_user_type_js; ?>';
    
    // Select all the necessary elements from the page once
    const modal = document.getElementById('chatModal');
    const closeBtn = document.querySelector('.modal-chat-close');
    const chatHistory = document.getElementById('chat-history');
    const chatForm = document.getElementById('chat-form');
    const chatLeaveIdInput = document.getElementById('chat_leave_id');
    const chatMessageInput = document.getElementById('chat_message_input');
    const chatTitle = document.getElementById('chat-modal-title');

    let currentLeaveId = null;
    let pusher = null;
    let channel = null;

    try {
        pusher = new Pusher('<?php echo PUSHER_APP_KEY; ?>', {
            cluster: '<?php echo PUSHER_APP_CLUSTER; ?>'
        });
    } catch (e) { console.error("Pusher initialization failed.", e); return; }

    function openChat(leaveId) {
        currentLeaveId = leaveId;
        chatLeaveIdInput.value = currentLeaveId;
        chatTitle.textContent = 'Chat for Leave Application #' + currentLeaveId;
        
        const indicator = document.querySelector(`.open-chat-btn[data-leave-id="${leaveId}"] .unread-indicator`);
        if(indicator) indicator.style.display = 'none';

        modal.style.display = 'block';
        chatMessageInput.focus();
        
        chatHistory.innerHTML = '<p>Loading history...</p>';
        fetch(`<?php echo BASE_URL; ?>chat/fetch_messages.php?leave_id=${currentLeaveId}`)
            .then(response => response.text())
            .then(html => {
                chatHistory.innerHTML = html;
                chatHistory.scrollTop = chatHistory.scrollHeight;
            })
            .catch(error => { console.error('Error fetching chat history:', error); });

        if (pusher) {
            if (channel) pusher.unsubscribe(channel.name);
            const channel_name = `leave-chat-${currentLeaveId}`;
            channel = pusher.subscribe(channel_name);

            // --- THIS IS THE CORRECTED LISTENER ---
            channel.bind('new-message', function(data) {
                // THE FIX: Only append the message if the sender is NOT the current user.
                if (data.sender_id == currentUserId && data.sender_type == currentUserType) {
                    return; // This is my own message, which I already displayed. Ignore it.
                }

                // If it's from the other person, add it to the screen.
                chatHistory.insertAdjacentHTML('beforeend', data.html);
                chatHistory.scrollTop = chatHistory.scrollHeight;
                checkUnreadMessages();
            });
        }
    }
    
    document.body.addEventListener('click', function(event) {
        const chatButton = event.target.closest('.open-chat-btn');
        if (chatButton) { openChat(chatButton.dataset.leaveId); }
    });

    function closeChat() {
        modal.style.display = 'none';
        if (pusher && channel) { pusher.unsubscribe(channel.name); channel = null; }
        currentLeaveId = null; chatHistory.innerHTML = '';
    }
    closeBtn.addEventListener('click', closeChat);
    
    window.addEventListener('click', function(event) {
        if (event.target == modal) closeChat();
    });

    chatForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const message = chatMessageInput.value.trim();
        if (message === '' || !currentLeaveId) return;

        const sendButton = this.querySelector('button[type="submit"]');
        const originalButtonContent = sendButton.innerHTML;
        sendButton.innerHTML = '...'; sendButton.disabled = true;

        const formData = new FormData(this);

        fetch(`<?php echo BASE_URL; ?>chat/send_message.php`, { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                chatMessageInput.value = '';
                // Optimistic Update: Instantly add the sender's own message.
                chatHistory.insertAdjacentHTML('beforeend', data.sent_message_html);
                chatHistory.scrollTop = chatHistory.scrollHeight;
            } else { alert(data.error || 'Could not send message.'); }
        })
        .catch(error => { console.error('Error sending message:', error); alert('Error sending message.'); })
        .finally(() => {
            sendButton.innerHTML = originalButtonContent;
            sendButton.disabled = false;
            chatMessageInput.focus();
        });
    });

    function checkUnreadMessages() {
        fetch(`<?php echo BASE_URL; ?>chat/check_unread.php`)
            .then(response => response.json())
            .then(data => {
                document.querySelectorAll('.unread-indicator').forEach(indicator => { indicator.style.display = 'none'; });
                if (data && data.length > 0) {
                    data.forEach(item => {
                        const indicator = document.querySelector(`.open-chat-btn[data-leave-id="${item.leave_application_id}"] .unread-indicator`);
                        if (indicator) { indicator.style.display = 'block'; }
                    });
                }
            })
            .catch(error => console.error('Error checking for unread messages:', error));
    }
    
    setInterval(checkUnreadMessages, 20000); 
    checkUnreadMessages();
});
</script>