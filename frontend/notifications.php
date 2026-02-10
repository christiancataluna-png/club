<?php
session_start();
require_once __DIR__ . '/../database/db.php';
// choose header by role
$role = $_SESSION['role'] ?? '';
if ($role === 'Admin') {
    include __DIR__ . '/includes/admin_header.php';
} else {
    include __DIR__ . '/includes/org_header.php';
}

// fetch org list for send-to-org form
$orgs = [];
if (isset($conn)) {
    $r = $conn->query("SELECT org_id, org_name FROM organizations ORDER BY org_name ASC");
    if ($r) {
        while ($row = $r->fetch_assoc()) $orgs[] = $row;
    }
}
?>

<div class="max-w-7xl mx-auto px-8 py-8">
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2">
      <h4 class="text-2xl font-display font-bold text-neutral-800 mb-6">Notifications / Inbox</h4>
      <div id="notifList" class="space-y-3">
        <div class="text-neutral-500">Loading...</div>
      </div>
    </div>
    <div class="lg:col-span-1">
      <div class="bg-white/80 backdrop-blur-xl rounded-2xl shadow-soft p-6 sticky top-6">
        <h5 class="text-lg font-display font-bold text-neutral-800 mb-6">Send Message</h5>
        <form id="sendToOrgForm" class="space-y-4">
          <div>
            <label class="block text-sm font-semibold text-neutral-700 mb-2">Target Organization</label>
            <select id="targetOrg" class="w-full px-4 py-2 rounded-xl border border-neutral-300 focus:ring-2 focus:ring-sksu-green-500 focus:border-transparent" required>
              <option value="">-- Select organization --</option>
              <?php foreach ($orgs as $o): ?>
                <option value="<?php echo intval($o['org_id']); ?>"><?php echo htmlspecialchars($o['org_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-sm font-semibold text-neutral-700 mb-2">Subject</label>
            <input id="msgSubject" class="w-full px-4 py-2 rounded-xl border border-neutral-300 focus:ring-2 focus:ring-sksu-green-500 focus:border-transparent" required>
          </div>
          <div>
            <label class="block text-sm font-semibold text-neutral-700 mb-2">Message</label>
            <textarea id="msgContent" class="w-full px-4 py-2 rounded-xl border border-neutral-300 focus:ring-2 focus:ring-sksu-green-500 focus:border-transparent" rows="6" required></textarea>
          </div>
          <button class="w-full px-6 py-3 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white font-semibold hover:shadow-glow transition-all duration-300" type="submit">Send Message</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function renderItem(it) {
  var el = document.createElement('div');
  el.className = 'bg-white rounded-2xl shadow-soft p-5 hover:shadow-lg transition-shadow cursor-pointer border border-neutral-100 hover:border-sksu-green-300';
  
  var redirectUrl = '#';
  var isMessage = (it.type || '') === 'message';
  var iconClass = 'bi-bell';
  var iconColor = 'text-amber-500';
  
  // Determine redirect URL and icon based on action/notification type
  if (isMessage) {
    redirectUrl = 'notifications.php';
    iconClass = 'bi-envelope';
    iconColor = 'text-blue-500';
  } else if (it.action) {
    var action = (it.action || '').toLowerCase();
    if (action.includes('accreditation')) {
      redirectUrl = '<?php echo ($_SESSION['role'] === 'Admin' ? 'admin/dashboard.php' : 'organization/accreditation.php'); ?>';
      iconClass = 'bi-file-earmark-check';
      iconColor = 'text-green-500';
    } else if (action.includes('proposal')) {
      redirectUrl = '<?php echo ($_SESSION['role'] === 'Admin' ? 'admin/view_proposals.php' : 'organization/proposals.php'); ?>';
      iconClass = 'bi-journal-text';
      iconColor = 'text-indigo-500';
    } else if (action.includes('message')) {
      redirectUrl = 'notifications.php';
      iconClass = 'bi-chat-dots';
      iconColor = 'text-blue-500';
    } else {
      redirectUrl = '<?php echo ($_SESSION['role'] === 'Admin' ? 'admin/action_history.php' : 'organization/action_history.php'); ?>';
      iconClass = 'bi-clock-history';
      iconColor = 'text-purple-500';
    }
  }
  
  // Build the notification item HTML with clickable navigation icon
  var html = '<div class="flex items-start gap-4">';
  
  // Navigation icon - clickable to go to page
  html += '<a href="' + redirectUrl + '" class="flex-shrink-0 w-10 h-10 rounded-lg bg-neutral-50 flex items-center justify-center hover:bg-sksu-green-50 transition-colors group" title="Go to page">';
  html += '<i class="bi ' + iconClass + ' text-lg ' + iconColor + ' group-hover:scale-110 transition-transform"></i></a>';
  
  // Content area - also clickable
  html += '<div onclick="if(\'' + redirectUrl + '\' !== \'#\') window.location.href=\'' + redirectUrl + '\'" class="flex-1 hover:bg-neutral-50 p-3 rounded-lg transition-colors cursor-pointer">';
  
  if (isMessage) {
    html += '<div class="flex justify-between items-start mb-2"><h6 class="font-semibold text-neutral-800">' + (it.action || 'Message') + '</h6><span class="text-xs text-neutral-500">' + (it.action_date || '') + '</span></div>';
    html += '<p class="text-neutral-600 mb-3 line-clamp-2 text-sm">' + (it.details || '') + '</p>';
    html += '<div class="flex justify-between items-center"><div class="text-xs text-neutral-500">From: <strong>' + (it.full_name || 'System') + '</strong></div>';
    html += '<button onclick="event.stopPropagation(); openReplyForm(' + (it.id || 0) + ', \'' + ((it.full_name || 'User').replace(/'/g, "\\'")) + '\')" class="px-2 py-1 rounded text-blue-600 hover:bg-blue-50 text-xs font-medium transition-all border border-blue-200">Reply</button></div>';
  } else {
    html += '<div class="flex justify-between items-start mb-2"><h6 class="font-semibold text-neutral-800">' + (it.action || '') + '</h6><span class="text-xs text-neutral-500">' + (it.action_date || '') + '</span></div>';
    html += '<p class="text-neutral-600 mb-2 line-clamp-2 text-sm">' + (it.details || '') + '</p>';
    html += '<div class="text-xs text-neutral-500">By: <strong>' + (it.full_name || 'System') + '</strong></div>';
  }
  
  html += '</div></div>';
  el.innerHTML = html;
  return el;
}

function loadNotifications() {
  fetch('../backend/message_actions.php?action=list')
    .then(r => r.json())
    .then(function (data) {
      var container = document.getElementById('notifList');
      container.innerHTML = '';
      if (data && data.items && data.items.length) {
        data.items.forEach(function(it){
          container.appendChild(renderItem(it));
        });
      } else {
        container.innerHTML = '<div class="bg-neutral-100 rounded-xl p-8 text-center text-neutral-600">No notifications.</div>';
      }
    }).catch(function(){ document.getElementById('notifList').innerHTML = '<div class="bg-red-50 border border-red-200 rounded-xl p-8 text-center text-red-600">Failed to load.</div>'; });
}

document.addEventListener('DOMContentLoaded', function () {
  loadNotifications();
  // if page was opened with a target_org parameter, pre-select it
  try {
    var pre = '<?php echo intval($_GET['target_org'] ?? 0); ?>';
    if (pre && document.getElementById('targetOrg')) document.getElementById('targetOrg').value = pre;
  } catch(e){}

  document.getElementById('sendToOrgForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var target = document.getElementById('targetOrg').value;
    var subj = document.getElementById('msgSubject').value.trim();
    var content = document.getElementById('msgContent').value.trim();
    if (!target || !content) return alert('Select target and write a message');

    var params = new URLSearchParams();
    params.append('action','send_to_org');
    params.append('target_org_id', target);
    params.append('subject', subj);
    params.append('content', content);

    fetch('../backend/message_actions.php', { method: 'POST', body: params })
      .then(r => r.json())
      .then(function (d) {
        if (d && d.ok) {
          alert('Message sent to organization president(s)');
          document.getElementById('msgSubject').value = '';
          document.getElementById('msgContent').value = '';
          loadNotifications();
        } else {
          alert('Failed: ' + (d && d.error ? d.error : 'unknown'));
        }
      }).catch(function(){ alert('Network error'); });
  });
});

function openReplyForm(messageId, senderName) {
  var subject = prompt('Reply subject:', 'Re: ');
  if (subject === null) return;
  
  var content = prompt('Your reply:', '');
  if (content === null) return;
  
  var params = new URLSearchParams();
  params.append('action', 'reply_message');
  params.append('message_id', messageId);
  params.append('subject', subject);
  params.append('content', content);
  
  fetch('../backend/message_actions.php', { method: 'POST', body: params })
    .then(r => r.json())
    .then(function (d) {
      if (d && d.ok) {
        alert('Reply sent successfully');
        loadNotifications();
      } else {
        alert('Failed: ' + (d && d.error ? d.error : 'unknown'));
      }
    }).catch(function(){ alert('Network error'); });
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
