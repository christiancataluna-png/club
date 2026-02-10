// Notification improvements
document.addEventListener('DOMContentLoaded', function () {
    const notifList = document.getElementById('notifList');
    if (!notifList) return;

    notifList.classList.add('space-y-3');

    window.renderItem = function (it) {
        const el = document.createElement('div');
        el.className =
            'bg-white rounded-2xl shadow-soft p-5 hover:shadow-lg transition-all duration-300 cursor-pointer border border-neutral-100 hover:border-sksu-green-300 transform hover:scale-[1.02]';

        let redirectUrl = '#';
        const isMessage = (it.type || '') === 'message';

        let iconClass = 'bi-bell';
        let iconColor = 'text-amber-500';
        let bgColor = 'bg-amber-50';

        if (isMessage) {
            redirectUrl = 'notifications.php';
            iconClass = 'bi-envelope';
            iconColor = 'text-blue-500';
            bgColor = 'bg-blue-50';
        } else if (it.action) {
            const action = it.action.toLowerCase();
            if (action.includes('accreditation')) {
                redirectUrl = 'admin/dashboard.php';
                iconClass = 'bi-file-earmark-check';
                iconColor = 'text-green-500';
                bgColor = 'bg-green-50';
            } else if (action.includes('proposal')) {
                redirectUrl = 'admin/view_proposals.php';
                iconClass = 'bi-journal-text';
                iconColor = 'text-indigo-500';
                bgColor = 'bg-indigo-50';
            } else if (action.includes('message')) {
                redirectUrl = 'notifications.php';
                iconClass = 'bi-chat-dots';
                iconColor = 'text-blue-500';
                bgColor = 'bg-blue-50';
            } else {
                redirectUrl = 'admin/action_history.php';
                iconClass = 'bi-clock-history';
                iconColor = 'text-purple-500';
                bgColor = 'bg-purple-50';
            }
        }

        const wrapper = document.createElement('div');
        wrapper.className = 'flex items-start gap-4';

        // Icon link
        const iconLink = document.createElement('a');
        iconLink.href = redirectUrl;
        iconLink.title = 'Go to page';
        iconLink.className =
            `flex-shrink-0 w-12 h-12 rounded-xl ${bgColor} flex items-center justify-center hover:bg-opacity-80 transition-all duration-300 group`;

        iconLink.innerHTML = `<i class="bi ${iconClass} text-xl ${iconColor} group-hover:scale-110 transition-transform"></i>`;

        // Content
        const content = document.createElement('div');
        content.className =
            'flex-1 hover:bg-neutral-50 p-4 rounded-xl transition-all duration-300 cursor-pointer border border-transparent hover:border-neutral-200';

        if (redirectUrl !== '#') {
            content.addEventListener('click', () => {
                window.location.href = redirectUrl;
            });
        }

        if (isMessage) {
            content.innerHTML = `
                <div class="flex justify-between items-start mb-2">
                    <h6 class="font-semibold text-neutral-800">${it.action || 'Message'}</h6>
                    <span class="text-xs text-neutral-500">${it.action_date || ''}</span>
                </div>
                <p class="text-neutral-600 mb-3 line-clamp-2 text-sm">${it.details || ''}</p>
                <div class="flex justify-between items-center">
                    <div class="text-xs text-neutral-500">
                        From: <strong>${it.full_name || 'System'}</strong>
                    </div>
                    <button class="reply-btn px-3 py-1.5 rounded-lg text-blue-600 hover:bg-blue-50 text-xs font-medium transition-all border border-blue-200 hover:shadow-soft">
                        Reply
                    </button>
                </div>
            `;

            content.querySelector('.reply-btn').addEventListener('click', (e) => {
                e.stopPropagation();
                openReplyForm(it.id || 0, it.full_name || 'User');
            });
        } else {
            content.innerHTML = `
                <div class="flex justify-between items-start mb-2">
                    <h6 class="font-semibold text-neutral-800">${it.action || ''}</h6>
                    <span class="text-xs text-neutral-500">${it.action_date || ''}</span>
                </div>
                <p class="text-neutral-600 mb-2 line-clamp-2 text-sm">${it.details || ''}</p>
                <div class="text-xs text-neutral-500">
                    By: <strong>${it.full_name || 'System'}</strong>
                </div>
            `;
        }

        wrapper.appendChild(iconLink);
        wrapper.appendChild(content);
        el.appendChild(wrapper);

        return el;
    };
});
