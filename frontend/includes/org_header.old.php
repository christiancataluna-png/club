<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organization Dashboard</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              'sksu-green': {
                50: '#f0fdf4',
                100: '#dcfce7',
                200: '#bbf7d0',
                300: '#86efac',
                400: '#4ade80',
                500: '#0b6e4f',
                600: '#0a5f43',
                700: '#084d37',
                800: '#073d2c',
                900: '#062f23',
              }
            }
          }
        }
      }
    </script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
      .custom-scrollbar::-webkit-scrollbar { width: 6px; }
      .custom-scrollbar::-webkit-scrollbar-track { background: #f1f1f1; }
      .custom-scrollbar::-webkit-scrollbar-thumb { background: #888; border-radius: 3px; }
      .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #555; }
    </style>
</head>
<body class="bg-gray-50">

<nav class="bg-sksu-green-600 shadow-lg">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">
      <!-- Logo and Brand -->
      <div class="flex items-center space-x-3">
        <img src="../assets/images/sksu-logo.png" alt="SKSU Logo" class="h-10 w-10 object-contain" onerror="this.style.display='none'">
        <a href="dashboard.php" class="text-white text-xl font-bold hover:text-green-100 transition-colors duration-200">Org & Club System</a>
      </div>
      
      <!-- Desktop Navigation -->
      <div class="hidden md:flex items-center space-x-6">
      <?php
      // Prepare notifications for user's organization (if available)
      $notif_items = [];
      $notif_count = 0;
      // Only attempt DB work if $conn is available and session has org_id
      if (!empty($_SESSION['org_id']) && isset($conn) && !$conn->connect_error) {
        $org_id_for_notif = intval($_SESSION['org_id']);

        // Fetch action history
        $notif_stmt = @$conn->prepare("SELECT ah.history_id AS id, ah.action, ah.details, ah.action_date, u.full_name, 'action' AS type FROM action_history ah LEFT JOIN users u ON ah.user_id = u.user_id WHERE ah.org_id = ? ORDER BY ah.action_date DESC LIMIT 15");
        if ($notif_stmt) {
          $notif_stmt->bind_param("i", $org_id_for_notif);
          $notif_stmt->execute();
          $res = $notif_stmt->get_result();
          if ($res) {
            while ($row = $res->fetch_assoc()) {
              $notif_items[] = $row;
            }
          }
          $notif_stmt->close();
        }

        // Fetch recent messages for this org (either to admins or to this user)
        $msg_stmt = @$conn->prepare("SELECT m.message_id AS id, m.subject AS action, m.content AS details, m.created_at AS action_date, u.full_name, 'message' AS type, m.sender_user_id, m.recipient_user_id FROM messages m LEFT JOIN users u ON m.sender_user_id = u.user_id WHERE m.org_id = ? AND m.is_archived = 0 ORDER BY m.created_at DESC LIMIT 25");
        if ($msg_stmt) {
          $msg_stmt->bind_param("i", $org_id_for_notif);
          $msg_stmt->execute();
          $mres = $msg_stmt->get_result();
          if ($mres) {
            while ($mr = $mres->fetch_assoc()) {
              // Only include messages that are addressed to this user (recipient_user_id NULL means admin/broadcast)
              $include = false;
              $current_uid = $_SESSION['user_id'] ?? 0;
              if (empty($mr['recipient_user_id'])) {
                // Broadcast to admins; include for presidents
                $include = true;
              } elseif (intval($mr['recipient_user_id']) === intval($current_uid) || intval($mr['sender_user_id']) === intval($current_uid)) {
                $include = true;
              }
              if ($include) {
                // Normalize fields to match action_history entries and include message metadata
                $notif_items[] = [
                  'id' => $mr['id'],
                  'action' => $mr['action'] ?: 'Message',
                  'details' => $mr['details'],
                  'action_date' => $mr['action_date'],
                  'full_name' => $mr['full_name'],
                  'type' => 'message',
                  'sender_user_id' => $mr['sender_user_id'],
                  'recipient_user_id' => $mr['recipient_user_id'],
                  'subject' => $mr['action']
                ];
              }
            }
          }
          $msg_stmt->close();
        }

        // Sort combined notif_items by date (descending)
        usort($notif_items, function($a, $b) {
          return strtotime($b['action_date']) - strtotime($a['action_date']);
        });
        $notif_count = count($notif_items);
        // Limit to most recent 25 for display
        $notif_items = array_slice($notif_items, 0, 25);
      }
      ?>

      <!-- Notifications Dropdown -->
      <div class="relative" id="notifContainer">
        <button id="notifDropdown" class="relative p-2 text-white hover:bg-sksu-green-700 rounded-lg transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-green-300">
          <i class="bi bi-bell text-xl"></i>
          <?php if ($notif_count > 0): ?>
            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center"><?php echo $notif_count; ?></span>
          <?php endif; ?>
        </button>
        
        <!-- Dropdown Menu -->
        <div id="notifMenu" class="hidden absolute right-0 mt-2 w-[480px] bg-white rounded-lg shadow-xl z-50 border border-gray-200">
          <div class="px-4 py-3 border-b border-gray-200">
            <div class="flex justify-between items-center mb-2">
              <h3 class="text-lg font-semibold text-gray-900">Notifications</h3>
              <span class="text-sm text-gray-500"><?php echo $notif_count; ?> recent</span>
            </div>
            <input id="notifSearch" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-sksu-green-500 focus:border-transparent" placeholder="Search notifications...">
          </div>
          <div class="max-h-80 overflow-y-auto custom-scrollbar">
            <table class="w-full text-sm" id="notifTable">
              <thead class="bg-gray-50 sticky top-0">
                <tr class="text-left text-xs text-gray-700 uppercase">
                  <th class="px-4 py-2 w-[35%]">Action</th>
                  <th class="px-4 py-2 w-[45%]">Details</th>
                  <th class="px-4 py-2 w-[20%]">When / By</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100">
                <?php if (!empty($notif_items)): foreach ($notif_items as $n): ?>
                  <?php
                    $data_attrs = '';
                    $type = $n['type'] ?? 'action';
                    $data_attrs .= ' data-type="' . htmlspecialchars($type) . '"';
                    $data_attrs .= ' data-id="' . htmlspecialchars($n['id']) . '"';
                    $data_attrs .= ' data-action="' . htmlspecialchars($n['action']) . '"';
                    $data_attrs .= ' data-details="' . htmlspecialchars($n['details']) . '"';
                    $data_attrs .= ' data-fullname="' . htmlspecialchars($n['full_name'] ?? '') . '"';
                    if ($type === 'message') {
                        $data_attrs .= isset($n['sender_user_id']) ? ' data-sender="' . htmlspecialchars($n['sender_user_id']) . '"' : '';
                        $data_attrs .= isset($n['recipient_user_id']) ? ' data-recipient="' . htmlspecialchars($n['recipient_user_id']) . '"' : '';
                        $data_attrs .= isset($n['subject']) ? ' data-subject="' . htmlspecialchars($n['subject']) . '"' : '';
                    }
                  ?>
                  <tr class="notif-row cursor-pointer hover:bg-blue-50 transition-colors" <?php echo $data_attrs; ?>>
                    <td class="px-4 py-3">
                      <span class="font-medium text-gray-900"><?php echo htmlspecialchars($n['action']); ?></span>
                      <?php if ($type === 'message'): ?>
                        <span class="ml-2 text-blue-600" title="Click to open">
                          <i class="bi bi-arrow-right-circle"></i>
                        </span>
                      <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-gray-700"><?php echo htmlspecialchars($n['details']); ?></td>
                    <td class="px-4 py-3 text-xs text-gray-500"><?php echo date('M j, Y g:ia', strtotime($n['action_date'])); ?><br>by <?php echo htmlspecialchars($n['full_name'] ?? 'System'); ?></td>
                  </tr>
                <?php endforeach; else: ?>
                  <tr><td colspan="3" class="px-4 py-6 text-center text-gray-500">No recent notifications.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      
      <!-- My Profile Link -->
      <a href="user_profile.php" class="flex items-center text-white hover:bg-sksu-green-700 px-3 py-2 rounded-lg transition-colors duration-200">
        <i class="bi bi-person-circle mr-2"></i>
        <span>My Profile</span>
      </a>
      
      <!-- User Dropdown -->
      <div class="relative" id="userDropdownContainer">
        <button id="userDropdownBtn" class="flex items-center text-white hover:bg-sksu-green-700 px-3 py-2 rounded-lg transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-green-300">
          <i class="bi bi-person-check mr-2"></i>
          <span>Welcome, <span class="font-semibold"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span></span>
          <i class="bi bi-chevron-down ml-2 text-sm"></i>
        </button>
        <div id="userDropdownMenu" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl z-50 border border-gray-200">
          <a href="user_profile.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-t-lg transition-colors">
            <i class="bi bi-person mr-2"></i>Profile
          </a>
          <hr class="border-gray-200">
          <a href="../../backend/logout.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-b-lg transition-colors">
            <i class="bi bi-box-arrow-right mr-2"></i>Logout
          </a>
        </div>
      </div>
    </div>
    
    <!-- Mobile Menu Button -->
    <div class="md:hidden">
      <button id="mobileMenuBtn" class="text-white p-2 rounded-lg hover:bg-sksu-green-700 focus:outline-none focus:ring-2 focus:ring-green-300">
        <i class="bi bi-list text-2xl"></i>
      </button>
    </div>
  </div>
</div>

<!-- Mobile Menu -->
<div id="mobileMenu" class="hidden md:hidden bg-sksu-green-700">
  <div class="px-4 py-3 space-y-3">
    <a href="user_profile.php" class="block text-white py-2">My Profile</a>
    <a href="#" class="block text-white py-2">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></a>
    <a href="../../backend/logout.php" class="block text-white py-2">Logout</a>
  </div>
</div>
</nav>

<!-- Message Modal -->
<div id="notifMessageModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-lg max-w-lg w-full shadow-2xl transform transition-all">
    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
      <h3 class="text-xl font-semibold text-gray-900">Message</h3>
      <button id="notifModalClose" class="text-gray-400 hover:text-gray-600 transition-colors">
        <i class="bi bi-x-lg text-2xl"></i>
      </button>
    </div>
    <div class="px-6 py-4">
      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Subject:</label>
        <p id="notifSub" class="text-gray-900"></p>
      </div>
      <div class="mb-4">
        <p id="notifBody" class="text-gray-700"></p>
      </div>
      <hr class="my-4">
      <div id="replySection">
        <label class="block text-sm font-medium text-gray-700 mb-2">Reply</label>
        <textarea id="replyContent" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-sksu-green-500 focus:border-transparent" rows="4"></textarea>
      </div>
    </div>
    <div class="px-6 py-4 bg-gray-50 rounded-b-lg flex justify-end space-x-3">
      <button id="notifModalCloseBtn" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Close</button>
      <button id="sendReplyBtn" class="px-4 py-2 bg-sksu-green-600 text-white rounded-lg hover:bg-sksu-green-700 transition-colors">Send Reply</button>
    </div>
  </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function () {
  // Toggle notification dropdown
  const notifBtn = document.getElementById('notifDropdown');
  const notifMenu = document.getElementById('notifMenu');
  const notifContainer = document.getElementById('notifContainer');
  
  if (notifBtn && notifMenu) {
    notifBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      notifMenu.classList.toggle('hidden');
    });
    
    document.addEventListener('click', function(e) {
      if (!notifContainer.contains(e.target)) {
        notifMenu.classList.add('hidden');
      }
    });
  }
  
  // Toggle user dropdown
  const userBtn = document.getElementById('userDropdownBtn');
  const userMenu = document.getElementById('userDropdownMenu');
  const userContainer = document.getElementById('userDropdownContainer');
  
  if (userBtn && userMenu) {
    userBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      userMenu.classList.toggle('hidden');
    });
    
    document.addEventListener('click', function(e) {
      if (!userContainer.contains(e.target)) {
        userMenu.classList.add('hidden');
      }
    });
  }
  
  // Mobile menu toggle
  const mobileBtn = document.getElementById('mobileMenuBtn');
  const mobileMenu = document.getElementById('mobileMenu');
  if (mobileBtn && mobileMenu) {
    mobileBtn.addEventListener('click', function() {
      mobileMenu.classList.toggle('hidden');
    });
  }
  
  // Modal controls
  const modal = document.getElementById('notifMessageModal');
  const modalClose = document.getElementById('notifModalClose');
  const modalCloseBtn = document.getElementById('notifModalCloseBtn');
  
  function closeModal() {
    if (modal) modal.classList.add('hidden');
  }
  
  if (modalClose) modalClose.addEventListener('click', closeModal);
  if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeModal);
  if (modal) {
    modal.addEventListener('click', function(e) {
      if (e.target === modal) closeModal();
    });
  }
  
  // Notification search
  var notifSearch = document.getElementById('notifSearch');
  if (notifSearch) {
    notifSearch.addEventListener('input', function () {
      var q = this.value.trim().toLowerCase();
      document.querySelectorAll('#notifTable tbody tr').forEach(function (tr) {
        var txt = tr.textContent.toLowerCase();
        tr.style.display = q === '' || txt.indexOf(q) !== -1 ? '' : 'none';
      });
    });
  }
  
  // Helper to refresh notification badge
  function refreshNotifCount() {
    fetch('../../backend/message_actions.php?action=counts', {credentials: 'same-origin'})
    .then(function(res){ return res.json().catch(function(){return {ok:false};}); })
    .then(function(data){
      if (data && typeof data.count !== 'undefined') {
        var dd = document.querySelector('#notifDropdown');
        if (!dd) return;
        var badge = dd.querySelector('span');
        if (data.count > 0) {
          if (badge) badge.textContent = data.count; 
          else {
            var span = document.createElement('span');
            span.className = 'absolute -top-1 -right-1 bg-red-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center';
            span.textContent = data.count;
            dd.appendChild(span);
          }
        } else {
          if (badge) badge.remove();
        }
      }
    }).catch(function(){});
  }
  
  try { refreshNotifCount(); } catch(e){}
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('#notifTable .notif-row').forEach(function (row) {
    row.addEventListener('click', function () {
      var type = row.getAttribute('data-type');
      if (type !== 'message') return;

      var msgId = row.getAttribute('data-id');
      var subject = row.getAttribute('data-subject') || row.getAttribute('data-action') || '';
      var details = row.getAttribute('data-details') || '';
      var sender = row.getAttribute('data-sender') || '';

      var modal = document.getElementById('notifMessageModal');
      var notifMenu = document.getElementById('notifMenu');
      
      document.getElementById('notifSub').textContent = subject;
      document.getElementById('notifBody').textContent = details;
      modal.classList.remove('hidden');
      if (notifMenu) notifMenu.classList.add('hidden');

      // mark as read
      fetch('../../backend/message_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=mark_read&message_id=' + encodeURIComponent(msgId)
      }).then(function(res){ return res.json().catch(function(){return {ok:false};}); }).then(function(data){
        if (data && data.ok) {
          row.classList.remove('hover:bg-blue-50');
          row.classList.add('bg-gray-100');
          try {
            var refreshNotifCount = window.refreshNotifCount || function(){};
            refreshNotifCount();
          } catch(e){}
        }
      }).catch(function(){});

      var sendBtn = document.getElementById('sendReplyBtn');
      sendBtn.onclick = function () {
        var reply = document.getElementById('replyContent').value.trim();
        if (!reply) return alert('Reply cannot be empty');

        var params = new URLSearchParams();
        params.append('action', 'reply');
        params.append('org_id', '<?php echo intval($_SESSION['org_id'] ?? 0); ?>');
        params.append('recipient_user_id', sender);
        params.append('subject', 'Re: ' + subject);
        params.append('content', reply);

        fetch('../../backend/message_actions.php', {
          method: 'POST',
          body: params
        }).then(function (res) { return res.json(); }).then(function (data) {
          if (data && data.ok) {
            alert('Reply sent');
            modal.classList.add('hidden');
            row.classList.add('bg-gray-100');
            try {
              var refreshNotifCount = window.refreshNotifCount || function(){};
              refreshNotifCount();
            } catch(e){}
          } else {
            alert('Failed to send reply: ' + (data && data.error ? data.error : 'unknown'));
          }
        }).catch(function () { alert('Network error sending reply'); });
      };
    });
  });
});
</script>

