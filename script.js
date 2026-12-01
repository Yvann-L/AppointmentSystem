// 1. Toggle mobile navigation menu
const menuToggle = document.getElementById("menuToggle");
const navLinks = document.getElementById("navLinks");

if (menuToggle && navLinks) {
    menuToggle.addEventListener("click", function () {
        navLinks.classList.toggle("active");
    });
}

// 2. Disable already-booked time slots on book.php
const barberSelect = document.getElementById("barberSelect");
const dateInput = document.getElementById("dateInput");
const timeSelect = document.getElementById("timeSelect");

function updateAvailableSlots() {
    if (!barberSelect || !dateInput || !timeSelect) return;

    const barberId = barberSelect.value;
    const date = dateInput.value;

    // Reset all time options first
    for (let option of timeSelect.options) {
        if (option.value !== "") {
            option.disabled = false;
            option.text = option.getAttribute("data-label");
        }
    }

    if (barberId === "" || date === "") return;

    const excludeId = timeSelect.getAttribute("data-exclude-id") || 0;

    fetch(`get_booked_slots.php?barber_id=${barberId}&date=${date}&exclude_id=${excludeId}`)
        .then(response => response.json())
        .then(bookedTimes => {
            for (let option of timeSelect.options) {
                if (bookedTimes.includes(option.value)) {
                    option.disabled = true;
                    option.text = option.getAttribute("data-label") + " (Booked)";
                }
            }
            // Clear selection if the user had picked a now-disabled time
            if (timeSelect.selectedOptions[0] && timeSelect.selectedOptions[0].disabled) {
                timeSelect.value = "";
            }
        });
}

if (barberSelect && dateInput) {
    barberSelect.addEventListener("change", updateAvailableSlots);
    dateInput.addEventListener("change", updateAvailableSlots);
    updateAvailableSlots(); // Run immediately on page load
}