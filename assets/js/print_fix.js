/**
 * Print Recent Proposals - Uses PrintUtils shared utility
 */
document.addEventListener('DOMContentLoaded', function() {
    const printBtn = document.getElementById('printRecentProposals');
    if (printBtn) {
        printBtn.addEventListener('click', function() {
            PrintUtils.printTable(
                'recentProposalsTable',
                'Recent Proposals Report',
                'This is an official record of recent proposals. For inquiries, contact administration.',
                [4] // Hide Documents column (index 4)
            );
        });
    }
});
