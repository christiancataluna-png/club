/**
 * Print Utilities - Shared printing functionality across the application
 */

const PrintUtils = {
    // Styles applied to all print reports
    printStyles: `
        @media print {
            body * {
                visibility: hidden;
            }
            .print-report, .print-report * {
                visibility: visible;
            }
            .print-report {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
        }
        .print-report {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        .print-report h1 {
            color: #1b5e20;
            margin-bottom: 5px;
        }
        .print-report .report-info {
            color: #666;
            font-size: 12px;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
        }
        .print-report table {
            width: 100%;
            border-collapse: collapse;
        }
        .print-report th {
            background-color: #f0f0f0;
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
            font-weight: bold;
            font-size: 12px;
        }
        .print-report td {
            padding: 8px;
            border: 1px solid #ddd;
            font-size: 13px;
        }
        .print-report tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .print-report .report-footer {
            border: none;
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #999;
        }
    `,

    /**
     * Print a table with cleanup
     * @param {string} tableId - ID of the table to print
     * @param {string} title - Title for the report
     * @param {string} footer - Footer text for the report
     * @param {array} columnsToHide - Optional array of column indices to hide (0-based)
     */
    printTable: function(tableId, title, footer, columnsToHide = []) {
        const table = document.getElementById(tableId);
        if (!table) {
            console.error('Table not found:', tableId);
            return;
        }

        // Clone table
        const clone = table.cloneNode(true);

        // Hide specified columns
        if (columnsToHide.length > 0) {
            // Hide headers
            const headerRow = clone.querySelector('thead tr');
            if (headerRow) {
                const headers = headerRow.querySelectorAll('th');
                columnsToHide.forEach(index => {
                    if (headers[index]) {
                        headers[index].remove();
                    }
                });
            }

            // Hide cells in rows
            clone.querySelectorAll('tbody tr').forEach(tr => {
                const cells = tr.querySelectorAll('td');
                columnsToHide.reverse().forEach(index => {
                    if (cells[index]) {
                        cells[index].remove();
                    }
                });
            });
        }

        // Clean up remaining cells
        clone.querySelectorAll('td, th').forEach(cell => {
            cell.style.padding = '8px';
            cell.style.fontSize = '13px';
        });

        // Create print-friendly container
        const printContainer = document.createElement('div');
        const now = new Date();
        printContainer.innerHTML = `
            <div class="print-report">
                <h1>${title}</h1>
                <div class="report-info">Generated on ${now.toLocaleDateString()} at ${now.toLocaleTimeString()}</div>
                ${clone.outerHTML}
                <div class="report-footer">${footer}</div>
            </div>
        `;

        // Add styles
        const style = document.createElement('style');
        style.innerHTML = this.printStyles;
        document.head.appendChild(style);
        
        // Add container to body
        document.body.appendChild(printContainer);

        // Trigger print
        window.print();

        // Cleanup after print
        setTimeout(() => {
            try {
                document.head.removeChild(style);
                document.body.removeChild(printContainer);
            } catch (e) {
                console.warn('Could not cleanup print elements', e);
            }
        }, 500);
    }
};
