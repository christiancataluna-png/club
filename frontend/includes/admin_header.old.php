<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OSAS Admin Dashboard</title>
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
        <a href="dashboard.php" class="text-white text-xl font-bold hover:text-green-100 transition-colors duration-200">OSAS Admin Panel</a>
      </div>
      
      <!-- Desktop Navigation -->
      <div class="hidden md:flex items-center space-x-6">
        <?php
        // Admin notifications: combine action_history and messages targeted to admins or to this admin
        $admin_notifs = [];
        if (!empty($_SESSION['user_id'])) {
            require_once __DIR__ . '/../../database/db.php';
            $admin_id = intval($_SESSION['user_id']);
            // action_history (global recent)
            $a_stmt = $conn->prepare("SELECT ah.history_id AS id, ah.action, ah.details, ah.action_date, u.full_name, 'action' AS type FROM action_history ah LEFT JOIN users u ON ah.user_id = u.user_id ORDER BY ah.action_date DESC LIMIT 20");
            if ($a_stmt) {
                $a_stmt->execute();
                $ar = $a_stmt->get_result();
                while ($r = $ar->fetch_assoc()) { $admin_notifs[] = $r; }
                $a_stmt->close();
            }
            // messages addressed to admins (recipient_user_id IS NULL) or to this admin
            $m_stmt = $conn->prepare("SELECT m.message_id AS id, m.org_id AS org_id, m.subject AS action, m.content AS details, m.created_at AS action_date, u.full_name, 'message' AS type, m.sender_user_id, m.recipient_user_id FROM messages m LEFT JOIN users u ON m.sender_user_id = u.user_id WHERE m.is_archived = 0 AND (m.recipient_user_id IS NULL OR m.recipient_user_id = ?) ORDER BY m.created_at DESC LIMIT 30");
            if ($m_stmt) {
                $m_stmt->bind_param("i", $admin_id);
                $m_stmt->execute();
                $mr = $m_stmt->get_result();
                while ($r = $mr->fetch_assoc()) { $admin_notifs[] = $r; }
                $m_stmt->close();
            }
            usort($admin_notifs, function($a,$b){ return strtotime($b['action_date']) - strtotime($a['action_date']); });
            $admin_notifs = array_slice($admin_notifs,0,25);
        }
        $admin_count = count($admin_notifs);
        ?>
        
        <!-- Notifications Dropdown -->
        <div class="relative" id="adminNotifContainer">
          <button id="adminNotifDropdown" class="relative p-2 text-white hover:bg-sksu-green-700 rounded-lg transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-green-300">
            <i class="bi bi-bell text-xl"></i>
            <?php if ($admin_count > 0): ?>
              <span class="absolute -top-1 -right-1 bg-yellow-400 text-gray-900 text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center"><?php echo $admin_count; ?></span>
            <?php endif; ?>
          </button>
          
          <!-- Dropdown Menu -->
          <div id="adminNotifMenu" class="hidden absolute right-0 mt-2 w-[500px] bg-white rounded-lg shadow-xl z-50 border border-gray-200">
            <div class="px-4 py-3 border-b border-gray-200 flex justify-between items-center">
              <h3 class="text-lg font-semibold text-gray-900">Notifications</h3>
              <span class="text-sm text-gray-500"><?php echo $admin_count; ?> recent</span>
            </div>
            <div class="max-h-96 overflow-y-auto custom-scrollbar">
              <table class="w-full text-sm">
                <thead class="bg-gray-50 sticky top-0">
                  <tr class="text-left text-xs text-gray-700 uppercase">
                    <th class="px-4 py-2">Type</th>
                    <th class="px-4 py-2">Details</th>
                    <th class="px-4 py-2">When / By</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                  <?php if (!empty($admin_notifs)): foreach($admin_notifs as $n): ?>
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
                        $data_attrs .= isset($n['action']) ? ' data-subject="' . htmlspecialchars($n['action']) . '"' : '';
                        $data_attrs .= isset($n['org_id']) ? ' data-org="' . htmlspecialchars($n['org_id']) . '"' : '';
                      }
                    ?>
                    <tr <?php echo $data_attrs; ?> class="admin-notif-row cursor-pointer hover:bg-blue-50 transition-colors">
                      <td class="px-4 py-3">
                        <span class="font-medium text-gray-900"><?php echo htmlspecialchars(ucfirst($n['type'])); ?></span>
                        <?php if ($type === 'message'): ?>
                          <span class="ml-2 text-blue-600" title="Click to open">
                            <i class="bi bi-arrow-right-circle"></i>
                          </span>
                        <?php endif; ?>
                      </td>
                      <td class="px-4 py-3 text-gray-700"><?php echo htmlspecialchars($n['action'] . ' — ' . $n['details']); ?></td>
                      <td class="px-4 py-3 text-xs text-gray-500"><?php echo date('M j, Y g:ia', strtotime($n['action_date'])); ?><br>by <?php echo htmlspecialchars($n['full_name'] ?? 'System'); ?></td>
                    </tr>
                  <?php endforeach; else: ?>
                    <tr><td colspan="3" class="px-4 py-6 text-center text-gray-500">No notifications.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        
        <!-- Welcome User -->
        <div class="flex items-center text-white">
          <i class="bi bi-person-check mr-2"></i>
          <span>Welcome, <span class="font-semibold"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span></span>
        </div>
        
        <!-- Logout -->
        <a href="../../backend/logout.php" class="flex items-center text-white hover:bg-sksu-green-700 px-3 py-2 rounded-lg transition-colors duration-200">
          <i class="bi bi-box-arrow-right mr-2"></i>
          <span>Logout</span>
        </a>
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
      <a href="#" class="block text-white py-2">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></a>
      <a href="../../backend/logout.php" class="block text-white py-2">Logout</a>
    </div>
  </div>
</nav>

<!-- Message Modal -->
<div id="adminNotifModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-lg max-w-lg w-full shadow-2xl transform transition-all">
    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
      <h3 class="text-xl font-semibold text-gray-900">Message</h3>
      <button id="adminModalClose" class="text-gray-400 hover:text-gray-600 transition-colors">
        <i class="bi bi-x-lg text-2xl"></i>
      </button>
    </div>
    <div class="px-6 py-4">
      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Subject:</label>
        <p id="adminNotifSub" class="text-gray-900"></p>
      </div>
      <div class="mb-4">
        <p id="adminNotifBody" class="text-gray-700"></p>
      </div>
      <hr class="my-4">
      <div id="adminReplySection">
        <label class="block text-sm font-medium text-gray-700 mb-2">Reply</label>
        <textarea id="adminReplyContent" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-sksu-green-500 focus:border-transparent" rows="4"></textarea>
      </div>
    </div>
    <div class="px-6 py-4 bg-gray-50 rounded-b-lg flex justify-end space-x-3">
      <button id="adminModalCloseBtn" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Close</button>
      <button id="adminSendReplyBtn" class="px-4 py-2 bg-sksu-green-600 text-white rounded-lg hover:bg-sksu-green-700 transition-colors">Send Reply</button>
    </div>
  </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function () {
  // Toggle notification dropdown
  const notifBtn = document.getElementById('adminNotifDropdown');
  const notifMenu = document.getElementById('adminNotifMenu');
  const notifContainer = document.getElementById('adminNotifContainer');
  
  if (notifBtn && notifMenu) {
    notifBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      notifMenu.classList.toggle('hidden');
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
      if (!notifContainer.contains(e.target)) {
        notifMenu.classList.add('hidden');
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
  const modal = document.getElementById('adminNotifModal');
  const modalClose = document.getElementById('adminModalClose');
  const modalCloseBtn = document.getElementById('adminModalCloseBtn');
  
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
  
  function refreshAdminNotifCount() {
    fetch('../../backend/message_actions.php?action=counts', {credentials: 'same-origin'})
    .then(function(res){ return res.json().catch(function(){return {ok:false};}); })
    .then(function(data){
      if (data && typeof data.count !== 'undefined') {
        var dd = document.querySelector('#adminNotifDropdown');
        if (!dd) return;
        var badge = dd.querySelector('span');
        if (data.count > 0) {
          if (badge) badge.textContent = data.count; 
          else {
            var span = document.createElement('span');
            span.className = 'absolute -top-1 -right-1 bg-yellow-400 text-gray-900 text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center';
            span.textContent = data.count;
            dd.appendChild(span);
          }
        } else {
          if (badge) badge.remove();
        }
      }
    }).catch(function(){});
  }
  
  document.querySelectorAll('.admin-notif-row').forEach(function (row) {
    row.addEventListener('click', function () {
      var type = row.getAttribute('data-type');
      if (type !== 'message') return;

      var msgId = row.getAttribute('data-id');
      var subject = row.getAttribute('data-subject') || row.getAttribute('data-action') || '';
      var details = row.getAttribute('data-details') || '';
      var sender = row.getAttribute('data-sender') || '';

      document.getElementById('adminNotifSub').textContent = subject;
      document.getElementById('adminNotifBody').textContent = details;
      modal.classList.remove('hidden');
      notifMenu.classList.add('hidden');

      // mark as read
      fetch('../../backend/message_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=mark_read&message_id=' + encodeURIComponent(msgId)
      }).then(function(res){ return res.json().catch(function(){return {ok:false};}); }).then(function(data){
        if (data && data.ok) {
          row.classList.remove('hover:bg-blue-50');
          row.classList.add('bg-gray-100');
          refreshAdminNotifCount();
        }
      }).catch(function(){});

      var sendBtn = document.getElementById('adminSendReplyBtn');
      sendBtn.onclick = function () {
        var reply = document.getElementById('adminReplyContent').value.trim();
        if (!reply) return alert('Reply cannot be empty');
        var params = new URLSearchParams();
        params.append('action', 'reply');
        var orgId = row.getAttribute('data-org') || '0';
        params.append('org_id', orgId);
        params.append('recipient_user_id', sender);
        params.append('subject', 'Re: ' + subject);
        params.append('content', reply);

        fetch('../../backend/message_actions.php', {
          method: 'POST',
          body: params
        }).then(function(res){ return res.json(); }).then(function (data) {
          if (data && data.ok) {
            alert('Reply sent');
            closeModal();
            row.classList.add('bg-gray-100');
          } else {
            alert('Failed to send reply: ' + (data && data.error ? data.error : 'unknown'));
          }
        }).catch(function(){ alert('Network error'); });
      };
    });
  });
  
  try { refreshAdminNotifCount(); } catch(e){}
});
</script>

