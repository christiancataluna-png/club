<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organization Dashboard</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              'sksu': {
                'green': {
                  50: '#f0fdf4',
                  100: '#dcfce7',
                  200: '#bbf7d0',
                  300: '#86efac',
                  400: '#4ade80',
                  500: '#0b6e4f',
                  600: '#0a5f43',
                  700: '#084d37',
                  800: '#073d2c',
                  900: '#05261f',
                },
                'gold': {
                  50: '#fffef0',
                  100: '#fefce8',
                  200: '#fef9c3',
                  300: '#fef08a',
                  400: '#fde047',
                  500: '#D4AF37',
                  600: '#B8960C',
                  700: '#94770A',
                  800: '#78600A',
                  900: '#5A4709',
                },
              }
            },
            fontFamily: {
              'sans': ['Inter', 'system-ui', 'sans-serif'],
              'display': ['Poppins', 'system-ui', 'sans-serif'],
            },
            boxShadow: {
              'soft': '0 2px 15px -3px rgba(0, 0, 0, 0.07), 0 10px 20px -2px rgba(0, 0, 0, 0.04)',
              'soft-lg': '0 10px 40px -10px rgba(0, 0, 0, 0.1)',
              'glow': '0 0 20px rgba(11, 110, 79, 0.15)',
            },
          }
        }
      }
    </script>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=2.0">
    
    <style>
      /* Custom scrollbar */
      .custom-scrollbar::-webkit-scrollbar { width: 6px; }
      .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
      .custom-scrollbar::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 999px; }
      .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #9ca3af; }
      
      /* Glass morphism */
      .glass { 
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
      }
      
      /* Smooth transitions */
      * { transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1); }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 via-green-50/30 to-gray-50 min-h-screen font-sans">

<!-- Modern Navbar -->
<nav class="sticky top-0 z-50 backdrop-blur-xl bg-white/80 border-b border-gray-200/50">
  <div class="max-w-7xl mx-auto px-6 lg:px-8">
    <div class="flex items-center justify-between h-20">
      
      <!-- Logo & Brand -->
      <div class="flex items-center space-x-4">
        <div class="flex items-center justify-center h-12 w-12 rounded-2xl bg-gradient-to-br from-sksu-green-500 to-sksu-green-700 shadow-lg shadow-sksu-green-500/20">
          <img src="../../assets/images/sksu-logo.png" alt="SKSU" class="h-8 w-8 object-contain" onerror="this.parentElement.innerHTML='<span class=\'text-white font-bold text-xl\'>S</span>'">
        </div>
        <div class="hidden sm:block">
          <a href="dashboard.php" class="text-gray-900 text-xl font-display font-semibold hover:text-sksu-green-600 transition-colors">
            Org & Clubs
          </a>
          <p class="text-xs text-gray-500 font-medium">Student Organizations</p>
        </div>
      </div>
      
      <!-- Desktop Navigation -->
      <div class="hidden md:flex items-center space-x-3">
        <?php
        // Prepare notifications
        $notif_items = [];
        $notif_count = 0;
        
        if (!empty($_SESSION['org_id']) && isset($conn) && !$conn->connect_error) {
          $org_id_for_notif = intval($_SESSION['org_id']);

          // action_history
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

          // messages
          $msg_stmt = @$conn->prepare("SELECT m.message_id AS id, m.subject AS action, m.content AS details, m.created_at AS action_date, u.full_name, 'message' AS type, m.sender_user_id, m.recipient_user_id FROM messages m LEFT JOIN users u ON m.sender_user_id = u.user_id WHERE m.org_id = ? AND m.is_archived = 0 ORDER BY m.created_at DESC LIMIT 25");
          if ($msg_stmt) {
            $msg_stmt->bind_param("i", $org_id_for_notif);
            $msg_stmt->execute();
            $mres = $msg_stmt->get_result();
            if ($mres) {
              while ($mr = $mres->fetch_assoc()) {
                $include = false;
                $current_uid = $_SESSION['user_id'] ?? 0;
                if (empty($mr['recipient_user_id'])) {
                  $include = true;
                } elseif (intval($mr['recipient_user_id']) === intval($current_uid) || intval($mr['sender_user_id']) === intval($current_uid)) {
                  $include = true;
                }
                if ($include) {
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

          usort($notif_items, function($a, $b) {
            return strtotime($b['action_date']) - strtotime($a['action_date']);
          });
          $notif_count = count($notif_items);
          $notif_items = array_slice($notif_items, 0, 25);
        }
        ?>
        
        <!-- Notifications -->
        <div class="relative" id="notifContainer">
          <button id="notifDropdown" class="relative p-2.5 rounded-xl hover:bg-gray-100 text-gray-600 hover:text-sksu-green-600 transition-all group">
            <i class="bi bi-bell text-xl"></i>
            <?php if ($notif_count > 0): ?>
              <span class="absolute -top-0.5 -right-0.5 h-5 w-5 bg-gradient-to-br from-red-500 to-red-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center ring-2 ring-white animate-pulse">
                <?php echo min($notif_count, 9); ?><?php if($notif_count > 9) echo '+'; ?>
              </span>
            <?php endif; ?>
          </button>
          
          <!-- Notifications Dropdown -->
          <div id="notifMenu" class="hidden absolute right-0 mt-3 w-[480px] bg-white rounded-2xl shadow-soft-lg border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white">
              <div class="flex items-center justify-between mb-3">
                <h3 class="font-display font-semibold text-lg">Notifications</h3>
                <span class="px-2.5 py-1 bg-white/20 backdrop-blur-sm rounded-full text-xs font-medium">
                  <?php echo $notif_count; ?> new
                </span>
              </div>
              <input id="notifSearch" 
                type="search" 
                class="w-full px-4 py-2 bg-white/10 backdrop-blur-sm border border-white/20 rounded-xl text-sm text-white placeholder-white/60 focus:outline-none focus:ring-2 focus:ring-white/30" 
                placeholder="Search notifications...">
            </div>
            
            <div class="max-h-[480px] overflow-y-auto custom-scrollbar" id="notifList">
              <?php if (!empty($notif_items)): ?>
                <div class="divide-y divide-gray-100">
                  <?php foreach($notif_items as $n): ?>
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
                    <div <?php echo $data_attrs; ?> class="notif-row px-6 py-4 hover:bg-gray-50 cursor-pointer transition-colors group" data-searchable="<?php echo strtolower(htmlspecialchars($n['action'] . ' ' . $n['details'])); ?>">
                      <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0">
                          <?php if ($type === 'message'): ?>
                            <div class="h-10 w-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                              <i class="bi bi-envelope text-lg"></i>
                            </div>
                          <?php else: ?>
                            <div class="h-10 w-10 rounded-xl bg-green-100 text-green-600 flex items-center justify-center">
                              <i class="bi bi-clock-history text-lg"></i>
                            </div>
                          <?php endif; ?>
                        </div>
                        <div class="flex-1 min-w-0">
                          <p class="font-medium text-gray-900 text-sm group-hover:text-sksu-green-600 transition-colors">
                            <?php echo htmlspecialchars($n['action']); ?>
                          </p>
                          <p class="text-sm text-gray-600 mt-0.5 line-clamp-2">
                            <?php echo htmlspecialchars($n['details']); ?>
                          </p>
                          <p class="text-xs text-gray-400 mt-1">
                            <?php echo date('M j, Y g:ia', strtotime($n['action_date'])); ?> • 
                            <?php echo htmlspecialchars($n['full_name'] ?? 'System'); ?>
                          </p>
                        </div>
                        <?php if ($type === 'message'): ?>
                          <i class="bi bi-chevron-right text-gray-400 group-hover:text-sksu-green-600 transition-colors"></i>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="px-6 py-12 text-center">
                  <i class="bi bi-bell-slash text-4xl text-gray-300 mb-3"></i>
                  <p class="text-gray-500 text-sm">No notifications yet</p>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
        
        <!-- Quick Links -->
        <a href="user_profile.php" class="p-2.5 rounded-xl hover:bg-gray-100 text-gray-600 hover:text-sksu-green-600 transition-all" title="My Profile">
          <i class="bi bi-person-circle text-xl"></i>
        </a>
        
        <!-- User Menu -->
        <div class="relative" id="userMenuContainer">
          <button id="userMenuBtn" class="flex items-center space-x-3 px-4 py-2.5 rounded-xl hover:bg-gray-100 transition-all group">
            <div class="h-9 w-9 rounded-xl bg-gradient-to-br from-sksu-green-500 to-sksu-green-700 flex items-center justify-center text-white font-semibold text-sm shadow-lg shadow-sksu-green-500/20">
              <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)); ?>
            </div>
            <div class="hidden lg:block text-left">
              <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
              <p class="text-xs text-gray-500">Organization Member</p>
            </div>
            <i class="bi bi-chevron-down text-xs text-gray-400 group-hover:text-gray-600 transition-colors"></i>
          </button>
          
          <!-- User Dropdown -->
          <div id="userMenu" class="hidden absolute right-0 mt-3 w-56 bg-white rounded-2xl shadow-soft-lg border border-gray-100 overflow-hidden py-2">
            <a href="user_profile.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-50 transition-colors group">
              <i class="bi bi-person mr-3 text-lg"></i>
              <span class="font-medium">My Profile</span>
            </a>
            <div class="border-t border-gray-100 my-1"></div>
            <a href="../../backend/logout.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-red-50 hover:text-red-600 transition-colors group">
              <i class="bi bi-box-arrow-right mr-3 text-lg"></i>
              <span class="font-medium">Sign Out</span>
            </a>
          </div>
        </div>
      </div>
      
      <!-- Mobile Menu Button -->
      <button id="mobileMenuBtn" class="md:hidden p-2.5 rounded-xl hover:bg-gray-100 text-gray-600 transition-all">
        <i class="bi bi-list text-2xl"></i>
      </button>
    </div>
  </div>
</nav>

<!-- Mobile Menu Overlay -->
<div id="mobileMenu" class="hidden fixed inset-0 z-40 md:hidden">
  <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" id="mobileMenuBackdrop"></div>
  <div class="fixed top-0 right-0 bottom-0 w-80 bg-white shadow-2xl transform transition-transform" id="mobileMenuPanel">
    <div class="p-6">
      <div class="flex items-center justify-between mb-8">
        <h2 class="text-xl font-display font-semibold text-gray-900">Menu</h2>
        <button id="mobileMenuClose" class="p-2 rounded-xl hover:bg-gray-100 text-gray-600">
          <i class="bi bi-x-lg text-xl"></i>
        </button>
      </div>
      
      <div class="space-y-2">
        <div class="flex items-center space-x-3 p-4 bg-gray-50 rounded-xl">
          <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-sksu-green-500 to-sksu-green-700 flex items-center justify-center text-white font-semibold shadow-lg">
            <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)); ?>
          </div>
          <div>
            <p class="font-medium text-gray-900"><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            <p class="text-xs text-gray-500">Organization Member</p>
          </div>
        </div>
        
        <a href="user_profile.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-50 rounded-xl transition-colors">
          <i class="bi bi-person mr-3 text-lg"></i>
          <span class="font-medium">My Profile</span>
        </a>
        
        <a href="../../backend/logout.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-red-50 hover:text-red-600 rounded-xl transition-colors">
          <i class="bi bi-box-arrow-right mr-3 text-lg"></i>
          <span class="font-medium">Sign Out</span>
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Message Modal -->
<div id="notifMessageModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl transform transition-all">
    <div class="flex items-center justify-between px-8 py-6 border-b border-gray-100">
      <h3 class="text-xl font-display font-semibold text-gray-900">Message</h3>
      <button id="notifModalClose" class="p-2 rounded-xl hover:bg-gray-100 text-gray-400 hover:text-gray-600 transition-colors">
        <i class="bi bi-x-lg text-xl"></i>
      </button>
    </div>
    
    <div class="px-8 py-6 space-y-6">
      <div>
        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Subject</label>
        <p id="notifSub" class="text-gray-900 font-medium"></p>
      </div>
      
      <div>
        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Message</label>
        <p id="notifBody" class="text-gray-700 leading-relaxed"></p>
      </div>
      
      <div class="border-t border-gray-100 pt-6">
        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Reply</label>
        <textarea id="replyContent" 
          class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-sksu-green-500 focus:border-transparent resize-none" 
          rows="4" 
          placeholder="Type your reply..."></textarea>
      </div>
    </div>
    
    <div class="px-8 py-6 bg-gray-50 rounded-b-3xl flex justify-end space-x-3">
      <button id="notifModalCloseBtn" class="px-6 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl hover:bg-gray-50 font-medium transition-all">
        Close
      </button>
      <button id="sendReplyBtn" class="px-6 py-2.5 bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white rounded-xl hover:shadow-lg hover:shadow-sksu-green-500/30 font-medium transition-all">
        Send Reply
      </button>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  // Notification dropdown toggle
  const notifBtn = document.getElementById('notifDropdown');
  const notifMenu = document.getElementById('notifMenu');
  const notifContainer = document.getElementById('notifContainer');
  
  if (notifBtn && notifMenu) {
    notifBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      notifMenu.classList.toggle('hidden');
      userMenu?.classList.add('hidden');
    });
  }
  
  // User menu toggle
  const userBtn = document.getElementById('userMenuBtn');
  const userMenu = document.getElementById('userMenu');
  const userContainer = document.getElementById('userMenuContainer');
  
  if (userBtn && userMenu) {
    userBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      userMenu.classList.toggle('hidden');
      notifMenu?.classList.add('hidden');
    });
  }
  
  // Close dropdowns on outside click
  document.addEventListener('click', (e) => {
    if (!notifContainer?.contains(e.target)) notifMenu?.classList.add('hidden');
    if (!userContainer?.contains(e.target)) userMenu?.classList.add('hidden');
  });
  
  // Mobile menu
  const mobileBtn = document.getElementById('mobileMenuBtn');
  const mobileMenu = document.getElementById('mobileMenu');
  const mobilePanel = document.getElementById('mobileMenuPanel');
  const mobileClose = document.getElementById('mobileMenuClose');
  const mobileBackdrop = document.getElementById('mobileMenuBackdrop');
  
  const openMobileMenu = () => {
    mobileMenu?.classList.remove('hidden');
    setTimeout(() => mobilePanel?.classList.add('translate-x-0'), 10);
  };
  
  const closeMobileMenu = () => {
    mobilePanel?.classList.remove('translate-x-0');
    setTimeout(() => mobileMenu?.classList.add('hidden'), 300);
  };
  
  mobileBtn?.addEventListener('click', openMobileMenu);
  mobileClose?.addEventListener('click', closeMobileMenu);
  mobileBackdrop?.addEventListener('click', closeMobileMenu);
  
  // Notification search
  const notifSearch = document.getElementById('notifSearch');
  if (notifSearch) {
    notifSearch.addEventListener('input', function() {
      const query = this.value.toLowerCase();
      document.querySelectorAll('.notif-row').forEach(row => {
        const searchable = row.getAttribute('data-searchable') || '';
        row.style.display = searchable.includes(query) ? '' : 'none';
      });
    });
  }
  
  // Modal controls
  const modal = document.getElementById('notifMessageModal');
  const modalClose = document.getElementById('notifModalClose');
  const modalCloseBtn = document.getElementById('notifModalCloseBtn');
  
  const closeModal = () => modal?.classList.add('hidden');
  modalClose?.addEventListener('click', closeModal);
  modalCloseBtn?.addEventListener('click', closeModal);
  modal?.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
  });
  
  // Refresh notification count
  function refreshNotifCount() {
    fetch('../../backend/message_actions.php?action=counts', {credentials: 'same-origin'})
    .then(res => res.json().catch(() => ({ok:false})))
    .then(data => {
      if (data && typeof data.count !== 'undefined') {
        const badge = notifBtn?.querySelector('span');
        if (data.count > 0) {
          if (badge) badge.textContent = data.count > 9 ? '9+' : data.count;
        } else {
          badge?.remove();
        }
      }
    }).catch(() => {});
  }
  
  // Notification row click handler
  document.querySelectorAll('.notif-row').forEach(row => {
    row.addEventListener('click', function () {
      const type = row.getAttribute('data-type');
      if (type !== 'message') return;

      const msgId = row.getAttribute('data-id');
      const subject = row.getAttribute('data-subject') || row.getAttribute('data-action') || '';
      const details = row.getAttribute('data-details') || '';
      const sender = row.getAttribute('data-sender') || '';

      document.getElementById('notifSub').textContent = subject;
      document.getElementById('notifBody').textContent = details;
      modal.classList.remove('hidden');
      notifMenu.classList.add('hidden');

      // Mark as read
      fetch('../../backend/message_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=mark_read&message_id=' + encodeURIComponent(msgId)
      }).then(res => res.json().catch(() => ({ok:false}))).then(data => {
        if (data?.ok) {
          row.classList.add('opacity-60');
          refreshNotifCount();
        }
      }).catch(() => {});

      // Reply handler
      document.getElementById('sendReplyBtn').onclick = function () {
        const reply = document.getElementById('replyContent').value.trim();
        if (!reply) return alert('Reply cannot be empty');
        
        const params = new URLSearchParams();
        params.append('action', 'reply');
        params.append('org_id', '<?php echo intval($_SESSION['org_id'] ?? 0); ?>');
        params.append('recipient_user_id', sender);
        params.append('subject', 'Re: ' + subject);
        params.append('content', reply);

        fetch('../../backend/message_actions.php', {
          method: 'POST',
          body: params
        }).then(res => res.json()).then(data => {
          if (data?.ok) {
            alert('Reply sent successfully');
            closeModal();
            document.getElementById('replyContent').value = '';
          } else {
            alert('Failed to send reply: ' + (data?.error || 'unknown'));
          }
        }).catch(() => alert('Network error'));
      };
    });
  });
  
  try { refreshNotifCount(); } catch(e){}
});
</script>

