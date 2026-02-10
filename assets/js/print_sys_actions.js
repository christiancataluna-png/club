/**
 * Print System Actions History - Uses PrintUtils shared utility
 */
document.addEventListener('DOMContentLoaded', function() {
    const printBtn = document.getElementById('printSysActionsTable');
    if (printBtn) {
        printBtn.addEventListener('click', function() {
            PrintUtils.printTable(
                'sysActionsTable',
                'System Action History Report',
                'This is an official record of system actions. For inquiries, contact system administration.'
            );
        });
    }
});
