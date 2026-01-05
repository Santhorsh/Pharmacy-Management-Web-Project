document.addEventListener('DOMContentLoaded', function() {
    const medicineFieldsContainer = document.getElementById('medicine-fields-container');
    const addMedicineButton = document.getElementById('add-medicine-button');
    let medicineCount = 0; // Keep track of the number of medicine fields

    // Initialize with a unique ID for the first existing field if it exists
    if (medicineFieldsContainer && medicineFieldsContainer.querySelector('.medicine-item')) {
        medicineFieldsContainer.querySelector('.medicine-item').setAttribute('data-id', medicineCount);
        medicineCount++;
    }


    // Function to create a new medicine field block
    function createMedicineField() {
        const newMedicineItem = document.createElement('div');
        newMedicineItem.classList.add('medicine-item');
        newMedicineItem.setAttribute('data-id', medicineCount); // Assign a unique ID

        newMedicineItem.innerHTML = `
            <div class="input-group">
                <label for="medicine_name_${medicineCount}">Medicine Name: <span class="required">*</span></label>
                <input type="text" id="medicine_name_${medicineCount}" name="medicine_name[]" placeholder="e.g., Paracetamol" required>
            </div>
            <div class="input-group">
                <label for="dosage_${medicineCount}">Dosage:</label>
                <input type="text" id="dosage_${medicineCount}" name="dosage[]" placeholder="e.g., 500mg">
            </div>
            <div class="input-group">
                <label for="frequency_${medicineCount}">Frequency:</label>
                <input type="text" id="frequency_${medicineCount}" name="frequency[]" placeholder="e.g., Three times daily">
            </div>
            <div class="input-group">
                <label for="duration_${medicineCount}">Duration:</label>
                <input type="text" id="duration_${medicineCount}" name="duration[]" placeholder="e.g., 5 days">
            </div>
            <div class="input-group">
                <label for="instructions_${medicineCount}">Instructions:</label>
                <textarea id="instructions_${medicineCount}" name="instructions[]" rows="2" placeholder="e.g., Take with food."></textarea>
            </div>
            <button type="button" class="remove-medicine-button"><i class="fas fa-minus-circle"></i> Remove</button>
        `;

        medicineFieldsContainer.appendChild(newMedicineItem);
        medicineCount++;
    }

    // Add medicine button click listener
    if (addMedicineButton) {
        addMedicineButton.addEventListener('click', createMedicineField);
    }

    // Event delegation for removing medicine fields
    // We attach the listener to the container, and it checks if the click originated from a remove button
    if (medicineFieldsContainer) {
        medicineFieldsContainer.addEventListener('click', function(event) {
            // Check if the clicked element or its parent is a remove-medicine-button
            if (event.target.classList.contains('remove-medicine-button') || event.target.closest('.remove-medicine-button')) {
                const button = event.target.closest('.remove-medicine-button');
                const medicineItem = button.closest('.medicine-item');

                // Ensure at least one medicine field remains
                if (medicineFieldsContainer.children.length > 1) {
                    medicineItem.remove();
                } else {
                    alert("You must have at least one medicine entry.");
                }
            }
        });
    }

    // No need for a separate JS fetch for patient details. PHP handles initial pre-fill.
    // The JavaScript primarily manages the dynamic medicine fields.
});