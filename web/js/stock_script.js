document.addEventListener('DOMContentLoaded', function() {
    fetchStock(); // Load stock data when the page loads

    // Handle form submission for adding/editing items
    document.getElementById('itemForm').addEventListener('submit', function(event) {
        event.preventDefault(); // Prevent default form submission

        const itemId = document.getElementById('itemId').value;
        const itemName = document.getElementById('itemName').value;
        const quantity = document.getElementById('quantity').value;
        const unitPrice = document.getElementById('unitPrice').value;
        const expiryDate = document.getElementById('expiryDate').value;
        const supplier = document.getElementById('supplier').value;

        // Determine action (add or edit)
        const action = itemId ? 'edit' : 'add';

        const formData = new FormData();
        formData.append('action', action);
        if (itemId) {
            formData.append('id', itemId);
        }
        formData.append('itemName', itemName);
        formData.append('quantity', quantity);
        formData.append('unitPrice', unitPrice);
        formData.append('expiryDate', expiryDate);
        formData.append('supplier', supplier);

        fetch('manage_stock.php', { // Send to the same PHP file
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest' // Identify as AJAX request
            },
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                // If response is not OK (e.g., 500 error), try to read as text for debugging
                return response.text().then(text => { throw new Error(text) });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                showMessage(data.message, 'success');
                closeModal();
                fetchStock(); // Reload stock data after successful operation
            } else {
                showMessage(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error during form submission:', error);
            // Check if the error contains PHP output, if so, display it
            if (error.message.includes("<b>Fatal error</b>") || error.message.includes("<b>Warning</b>")) {
                showMessage("Server error: " + error.message.substring(0, 100) + "...", 'error'); // Show first 100 chars
            } else {
                showMessage('An error occurred. Please try again. ' + error.message, 'error');
            }
        });
    });
});

// Function to fetch and display stock items
function fetchStock() {
    fetch('manage_stock.php?action=fetch', {
        headers: {
            'X-Requested-With': 'XMLHttpRequest' // Identify as AJAX request
        }
    })
    .then(response => {
        if (!response.ok) {
            return response.text().then(text => { throw new Error(text) });
        }
        return response.json();
    })
    .then(data => {
        const tableBody = document.getElementById('stockTable').getElementsByTagName('tbody')[0];
        tableBody.innerHTML = ''; // Clear existing rows

        if (data.success && data.data && data.data.length > 0) {
            data.data.forEach(item => {
                const row = tableBody.insertRow();
                row.insertCell().textContent = item.id;
                row.insertCell().textContent = item.name;
                row.insertCell().textContent = item.quantity;
                row.insertCell().textContent = parseFloat(item.unit_price).toFixed(2); // Format currency
                row.insertCell().textContent = item.expiry_date || 'N/A'; // Handle null expiry date
                row.insertCell().textContent = item.supplier || 'N/A'; // Handle null supplier

                const actionsCell = row.insertCell();
                actionsCell.className = 'action-buttons';
                actionsCell.innerHTML = `
                    <button class="btn btn-edit" onclick="editItem(${item.id}, this)"><i class="fas fa-edit"></i> Edit</button>
                    <button class="btn btn-delete" onclick="deleteItem(${item.id})"><i class="fas fa-trash-alt"></i> Delete</button>
                `;
            });
        } else {
            const row = tableBody.insertRow();
            const cell = row.insertCell();
            cell.colSpan = 7; // Span all columns
            cell.textContent = data.message || 'No stock items found.';
            cell.style.textAlign = 'center';
            cell.style.padding = '20px';
            cell.style.color = '#777';
        }
    })
    .catch(error => {
        console.error('Error fetching stock:', error);
        showMessage('Failed to load stock data. ' + error.message, 'error');
    });
}

// Open the modal for adding or editing
function openModal(item = null) {
    const modal = document.getElementById('itemModal');
    const modalTitle = document.getElementById('modalTitle');
    const submitBtn = document.getElementById('submitBtn');
    const form = document.getElementById('itemForm');

    form.reset(); // Clear previous form data

    if (item) {
        // Populate form for editing
        modalTitle.textContent = 'Edit Stock Item';
        submitBtn.textContent = 'Update Item';
        document.getElementById('itemId').value = item.id;
        document.getElementById('itemName').value = item.name;
        document.getElementById('quantity').value = item.quantity;
        document.getElementById('unitPrice').value = parseFloat(item.unit_price);
        document.getElementById('expiryDate').value = item.expiry_date;
        document.getElementById('supplier').value = item.supplier;
    } else {
        // Set for adding new item
        modalTitle.textContent = 'Add New Stock Item';
        submitBtn.textContent = 'Add Item';
        document.getElementById('itemId').value = ''; // Ensure ID is empty for new item
    }
    modal.style.display = 'block';
}

// Close the modal
function closeModal() {
    document.getElementById('itemModal').style.display = 'none';
}

// Populate modal with item data for editing
function editItem(id, buttonElement) {
    // Get the row data directly from the table
    const row = buttonElement.closest('tr');
    if (!row) {
        console.error("Could not find row for editing.");
        return;
    }

    const itemToEdit = {
        id: parseInt(row.cells[0].textContent),
        name: row.cells[1].textContent,
        quantity: parseInt(row.cells[2].textContent),
        unit_price: parseFloat(row.cells[3].textContent),
        expiry_date: row.cells[4].textContent === 'N/A' ? '' : row.cells[4].textContent,
        supplier: row.cells[5].textContent === 'N/A' ? '' : row.cells[5].textContent
    };
    openModal(itemToEdit);
}

// Delete item
function deleteItem(id) {
    if (confirm('Are you sure you want to delete this item?')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);

        fetch('manage_stock.php', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                return response.text().then(text => { throw new Error(text) });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                showMessage(data.message, 'success');
                fetchStock(); // Reload stock data after deletion
            } else {
                showMessage(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error deleting item:', error);
            showMessage('An error occurred during deletion. ' + error.message, 'error');
        });
    }
}

// Client-side search function
function searchStock() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toUpperCase();
    const table = document.getElementById('stockTable');
    const tr = table.getElementsByTagName('tr');

    for (let i = 1; i < tr.length; i++) { // Start from 1 to skip header row
        const tdItemName = tr[i].getElementsByTagName('td')[1]; // Item Name column
        const tdSupplier = tr[i].getElementsByTagName('td')[5]; // Supplier column
        if (tdItemName || tdSupplier) {
            const itemText = tdItemName ? tdItemName.textContent.toUpperCase() : '';
            const supplierText = tdSupplier ? tdSupplier.textContent.toUpperCase() : '';

            if (itemText.indexOf(filter) > -1 || supplierText.indexOf(filter) > -1) {
                tr[i].style.display = '';
            } else {
                tr[i].style.display = 'none';
            }
        }
    }
}

// Function to display temporary messages
function showMessage(message, type) {
    const popup = document.getElementById('messagePopup');
    popup.textContent = message;
    popup.className = 'message-popup ' + type; // Add type class (success/error)
    popup.style.display = 'block';

    // Hide after 3 seconds
    setTimeout(() => {
        popup.style.display = 'none';
    }, 3000);
}