
// Logout confirmation functionality
document.addEventListener('DOMContentLoaded', function() {
    // Find all logout links
    const logoutLinks = document.querySelectorAll('a[href*="logout.php"]');

    // Add click event listener to each logout link
    logoutLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();

            // Create confirmation modal
            const modal = document.createElement('div');
            modal.className = 'fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4';
            modal.innerHTML = `
                <div class="bg-white rounded-2xl shadow-soft max-w-md w-full p-6 transform transition-all">
                    <div class="flex items-center justify-center w-12 h-12 mx-auto bg-red-100 rounded-full mb-4">
                        <i class="bi bi-exclamation-triangle text-red-600 text-xl"></i>
                    </div>
                    <h3 class="text-xl font-display font-bold text-neutral-800 text-center mb-2">Confirm Sign Out</h3>
                    <p class="text-neutral-600 text-center mb-6">Are you sure you want to sign out of your account?</p>
                    <div class="flex gap-3">
                        <button id="cancelLogout" class="flex-1 px-4 py-2.5 rounded-xl bg-neutral-100 text-neutral-700 hover:bg-neutral-200 font-medium transition-all">
                            Cancel
                        </button>
                        <button id="confirmLogout" class="flex-1 px-4 py-2.5 rounded-xl bg-red-500 text-white hover:bg-red-600 font-medium transition-all">
                            Sign Out
                        </button>
                    </div>
                </div>
            `;

            // Add modal to body
            document.body.appendChild(modal);

            // Add event listeners to buttons
            document.getElementById('cancelLogout').addEventListener('click', function() {
                document.body.removeChild(modal);
            });

            document.getElementById('confirmLogout').addEventListener('click', function() {
                // Navigate to logout
                window.location.href = link.getAttribute('href');
            });

            // Close modal when clicking outside
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    document.body.removeChild(modal);
                }
            });
        });
    });
});
