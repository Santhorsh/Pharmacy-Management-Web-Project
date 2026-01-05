// clinical_management_system/js/billing.js

document.addEventListener('DOMContentLoaded', function() {
    const medicineCategorySelect = document.getElementById('medicine-category');
    const medicineSearchInput = document.getElementById('medicine-search');
    const medicineSuggestionsDiv = document.getElementById('medicine-suggestions');
    const selectedMedicineIdInput = document.getElementById('selected-medicine-id');
    const quantityInput = document.getElementById('quantity');
    const unitPriceInput = document.getElementById('unit-price');
    const addMedicineBtn = document.getElementById('add-medicine');
    const medicinesList = document.getElementById('medicines-list');
    const subtotalDisplay = document.getElementById('subtotal');
    const totalDisplay = document.getElementById('total');
    const saveBillBtn = document.getElementById('save-bill');
    const printBillBtn = document.getElementById('print-bill');
    const customerNameInput = document.getElementById('customer-name');
    const prescriptionIdInput = document.getElementById('prescription-id');
    const refreshFormBtn = document.getElementById('refresh-form-btn');

    let selectedMedicines = []; // Array to hold medicines added to the current bill

    // allMedicinesData is loaded from PHP in manage_billing.php script tag
    // This array still contains 'stock_quantity' but we won't display it or use it for client-side checks for adding items.
    // Server-side check is still crucial.

    let currentSelectedMedicine = null; // Stores the fully selected medicine object

    // --- Search and Autocomplete Logic ---
    medicineSearchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const selectedCategory = medicineCategorySelect.value;
        medicineSuggestionsDiv.innerHTML = ''; // Clear previous suggestions
        currentSelectedMedicine = null; // Clear currently selected medicine
        selectedMedicineIdInput.value = '';
        unitPriceInput.value = '0.00';

        if (searchTerm.length < 2) {
            return;
        }

        const filteredSuggestions = allMedicinesData.filter(med => {
            const matchesCategory = selectedCategory === "" || med.category === selectedCategory;
            const matchesSearch = med.name.toLowerCase().includes(searchTerm) ||
                                  String(med.id).includes(searchTerm);
            // Only suggest medicines that have stock greater than 0
            return matchesCategory && matchesSearch && med.stock_quantity > 0;
        });

        if (filteredSuggestions.length === 0 && searchTerm.length >= 2) {
            const noResults = document.createElement('div');
            noResults.classList.add('suggestion-item');
            noResults.textContent = 'No medicines found or available.';
            noResults.style.color = '#dc3545';
            noResults.style.cursor = 'default';
            medicineSuggestionsDiv.appendChild(noResults);
            return;
        }

        filteredSuggestions.slice(0, 10).forEach(med => { // Limit to 10 suggestions
            const suggestionItem = document.createElement('div');
            suggestionItem.classList.add('suggestion-item');
            suggestionItem.textContent = `${med.name} (ID: ${med.id}, Stock: ${med.stock_quantity})`;
            suggestionItem.dataset.medicineId = med.id;
            suggestionItem.dataset.medicineName = med.name;
            suggestionItem.dataset.unitPrice = med.unit_price;
            suggestionItem.dataset.stock = med.stock_quantity; // Keep stock in dataset for convenience, though not displayed
            suggestionItem.dataset.category = med.category;

            suggestionItem.addEventListener('click', function() {
                medicineSearchInput.value = med.name;
                selectedMedicineIdInput.value = med.id;
                unitPriceInput.value = parseFloat(med.unit_price).toFixed(2);
                currentSelectedMedicine = med; // Store the full medicine object
                medicineSuggestionsDiv.innerHTML = '';
                quantityInput.focus();
            });
            medicineSuggestionsDiv.appendChild(suggestionItem);
        });
    });

    // Hide suggestions when clicking outside
    document.addEventListener('click', function(event) {
        if (!medicineSearchInput.contains(event.target) && !medicineSuggestionsDiv.contains(event.target)) {
            medicineSuggestionsDiv.innerHTML = '';
        }
    });

    // --- Category Filtering ---
    medicineCategorySelect.addEventListener('change', function() {
        medicineSearchInput.value = '';
        selectedMedicineIdInput.value = '';
        unitPriceInput.value = '0.00';
        currentSelectedMedicine = null;
        medicineSuggestionsDiv.innerHTML = '';
    });

    // --- Add Medicine to Bill ---
    addMedicineBtn.addEventListener('click', function() {
        if (!currentSelectedMedicine) {
            alert('Please select a medicine using the search bar.');
            return;
        }

        const medicineId = currentSelectedMedicine.id;
        const medicineName = currentSelectedMedicine.name;
        const quantity = parseInt(quantityInput.value);
        const unitPrice = parseFloat(unitPriceInput.value);
        const currentStock = currentSelectedMedicine.stock_quantity; // Get stock from initial data

        if (isNaN(quantity) || quantity <= 0) {
            alert('Please enter a valid quantity (must be a positive number).');
            return;
        }

        // Client-side stock check for *initial add*
        if (quantity > currentStock) {
            alert(`Not enough stock. Only ${currentStock} units of "${medicineName}" are available.`);
            return;
        }

        // Check if medicine already exists in the list
        const existingMedicineIndex = selectedMedicines.findIndex(item => item.id === medicineId);

        if (existingMedicineIndex > -1) {
            const newTotalQuantity = selectedMedicines[existingMedicineIndex].quantity + quantity;
            // Client-side check for *total quantity* if adding to existing item
            if (newTotalQuantity > currentStock) {
                alert(`Cannot add more. Adding ${quantity} units would exceed available stock (${currentStock}). You currently have ${selectedMedicines[existingMedicineIndex].quantity} of "${medicineName}" on the bill.`);
                return;
            }
            // Update existing medicine
            selectedMedicines[existingMedicineIndex].quantity = newTotalQuantity;
            selectedMedicines[existingMedicineIndex].total = newTotalQuantity * unitPrice;
        } else {
            // Add new medicine
            selectedMedicines.push({
                id: medicineId,
                name: medicineName,
                quantity: quantity,
                unitPrice: unitPrice,
                total: quantity * unitPrice,
                originalStock: currentStock // Keep original stock for reference
            });
        }

        renderMedicinesTable();
        calculateTotals();
        resetMedicineForm();
    });

    // Render medicines in the table
    function renderMedicinesTable() {
        medicinesList.innerHTML = ''; // Clear existing rows
        selectedMedicines.forEach((item, index) => {
            const row = medicinesList.insertRow();
            row.insertCell(0).textContent = item.name;
            row.insertCell(1).textContent = item.quantity;
            row.insertCell(2).textContent = `$${item.unitPrice.toFixed(2)}`;
            row.insertCell(3).textContent = `$${item.total.toFixed(2)}`;
            const actionCell = row.insertCell(4);
            const removeBtn = document.createElement('button');
            removeBtn.className = 'btn btn-danger btn-sm';
            removeBtn.innerHTML = '<i class="fas fa-trash"></i>';
            removeBtn.onclick = () => removeMedicine(index);
            actionCell.appendChild(removeBtn);
        });
    }

    // Remove medicine from the list
    function removeMedicine(index) {
        selectedMedicines.splice(index, 1);
        renderMedicinesTable();
        calculateTotals();
    }

    // Calculate subtotal and total
    function calculateTotals() {
        let subtotal = selectedMedicines.reduce((sum, item) => sum + item.total, 0);
        let total = subtotal; // No tax/discount applied in this example
        subtotalDisplay.textContent = `$${subtotal.toFixed(2)}`;
        totalDisplay.textContent = `$${total.toFixed(2)}`;
    }

    // Reset the add medicine form fields
    function resetMedicineForm() {
        medicineSearchInput.value = '';
        selectedMedicineIdInput.value = '';
        quantityInput.value = 1;
        unitPriceInput.value = '0.00';
        currentSelectedMedicine = null;
        medicineSuggestionsDiv.innerHTML = '';
        medicineCategorySelect.value = ''; // Reset category filter
    }

    // Save Bill (Send data to backend via AJAX)
    saveBillBtn.addEventListener('click', async function() {
        const customerName = customerNameInput.value.trim();
        const prescriptionId = prescriptionIdInput.value.trim();
        const subtotal = parseFloat(subtotalDisplay.textContent.replace('$', ''));
        const total = parseFloat(totalDisplay.textContent.replace('$', ''));

        if (!customerName) {
            alert('Please enter a customer name.');
            return;
        }
        if (selectedMedicines.length === 0) {
            alert('Please add at least one medicine to the bill.');
            return;
        }

        const billData = {
            customerName: customerName,
            prescriptionId: prescriptionId,
            medicines: selectedMedicines.map(item => ({
                medicine_id: item.id,
                quantity: item.quantity,
                unit_price: item.unitPrice
            })),
            subtotal: subtotal,
            total: total
        };

        try {
            const response = await fetch('./php/process_bill.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(billData)
            });

            // Check if response is OK (status 200-299) before trying to parse JSON
            if (!response.ok) {
                const errorText = await response.text(); // Get raw error text
                console.error('Server responded with non-OK status:', response.status, response.statusText, errorText);
                alert(`Failed to save bill: ${response.status} ${response.statusText}. Details in console.`);
                return;
            }

            const result = await response.json(); // Attempt to parse JSON

            if (result.success) {
                alert(result.message + (result.billId ? ` Bill ID: ${result.billId}` : ''));
                refreshForm();
            } else {
                alert('Error: ' + (result.message || 'Unknown error. Check console.'));
                console.error('Server response (error):', result);
            }
        } catch (error) {
            console.error('Network or parsing error:', error);
            alert('An error occurred while saving the bill. Please check the console for details.');
        }
    });

    // Print Bill (Now triggers browser print dialog)
    printBillBtn.addEventListener('click', function() {
        if (selectedMedicines.length === 0) {
            alert('Add medicines to print a bill.');
            return;
        }
        // This will open the browser's print dialog for the current page.
        // For a more structured receipt, you might generate a separate HTML page or PDF.
        window.print();
    });

    // Refresh Form
    refreshFormBtn.addEventListener('click', refreshForm);

    function refreshForm() {
        customerNameInput.value = '';
        prescriptionIdInput.value = '';
        selectedMedicines = [];
        renderMedicinesTable();
        calculateTotals();
        resetMedicineForm();
        // Re-fetch all medicines data to ensure stock is up-to-date after a sale
        // This would require a new AJAX call or refreshing the entire page.
        // For now, a simple refresh just clears the form.
        // If a new sale immediately follows, stock numbers from allMedicinesData might be stale.
        // A full page reload `window.location.reload();` would guarantee fresh data.
    }
});