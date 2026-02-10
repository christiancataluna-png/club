
// Modal improvements
document.addEventListener('DOMContentLoaded', function() {
    // Enhance all modals
    const modals = document.querySelectorAll('[id$="Modal"]');

    modals.forEach(modal => {
        // Add animation class
        modal.classList.add('transform', 'transition-all', 'duration-300');

        // Add backdrop blur effect
        if (!modal.classList.contains('backdrop-blur-sm')) {
            modal.classList.add('backdrop-blur-sm');
        }

        // Improve modal content styling
        const modalContent = modal.querySelector('.bg-white');
        if (modalContent) {
            modalContent.classList.add('rounded-2xl', 'shadow-glow', 'overflow-hidden');

            // Add header styling if exists
            const header = modalContent.querySelector('.border-b');
            if (header) {
                header.classList.add('bg-gradient-to-r', 'from-neutral-50', 'to-sksu-green-50');
            }

            // Add button styling
            const buttons = modalContent.querySelectorAll('button');
            buttons.forEach(button => {
                if (!button.classList.contains('text-white')) {
                    button.classList.add('hover:shadow-soft', 'transform', 'hover:scale-105', 'transition-all');
                }
            });
        }
    });

    // Improve form styling in modals
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.classList.add('transition-all', 'duration-200', 'focus:ring-2', 'focus:ring-sksu-green-200');
        });
    });
});
