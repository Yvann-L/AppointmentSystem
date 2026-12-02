// 1. Live Clock in Navbar (Philippine Time)
function updateLiveClock() {
    const clockEl = document.getElementById("liveClock");
    if (!clockEl) return;

    const now = new Date();
    const datePart = now.toLocaleDateString("en-US", {
        timeZone: "Asia/Manila",
        month: "short",
        day: "numeric",
        year: "numeric"
    });
    const timePart = now.toLocaleTimeString("en-US", {
        timeZone: "Asia/Manila",
        hour: "numeric",
        minute: "2-digit",
        second: "2-digit",
        hour12: true
    });

    clockEl.textContent = `${datePart} · ${timePart}`;
}

updateLiveClock();
setInterval(updateLiveClock, 1000);

// 2. Toggle mobile navigation menu
const menuToggle = document.getElementById("menuToggle");
const navLinks = document.getElementById("navLinks");

if (menuToggle && navLinks) {
    menuToggle.addEventListener("click", function () {
        navLinks.classList.toggle("active");
    });
}

// 3. Disable past, booked, and overlapping time slots
const serviceSelect = document.getElementById("serviceSelect");
const barberSelect  = document.getElementById("barberSelect");
const dateInput     = document.getElementById("dateInput");
const timeSelect    = document.getElementById("timeSelect");

function disablePastSlotsForToday(selectedDate) {
    const now = new Date();
    const year  = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, "0");
    const day   = String(now.getDate()).padStart(2, "0");
    const todayStr = `${year}-${month}-${day}`;

    // Always reset all options first
    for (let option of timeSelect.options) {
        if (option.value !== "") {
            option.disabled = false;
            option.text = option.getAttribute("data-label");
        }
    }

    // If selected date is today, disable any slot at or before current live time
    if (selectedDate === todayStr) {
        const currentSeconds = now.getHours() * 3600 + now.getMinutes() * 60 + now.getSeconds();

        for (let option of timeSelect.options) {
            if (option.value === "") continue;

            const parts = option.value.split(":");
            const slotSeconds = parseInt(parts[0], 10) * 3600 + parseInt(parts[1], 10) * 60;

            if (slotSeconds <= currentSeconds) {
                option.disabled = true;
                option.text = option.getAttribute("data-label") + " (Past)";
            }
        }
    }
}

function updateAvailableSlots() {
    if (!dateInput || !timeSelect) return;

    const barberId  = barberSelect ? barberSelect.value : "";
    const date      = dateInput.value;
    const serviceId = serviceSelect ? serviceSelect.value : 0;
    const excludeId = timeSelect.getAttribute("data-exclude-id") || 0;

    disablePastSlotsForToday(date);

    if (barberId === "" || date === "") {
        if (timeSelect.selectedOptions[0] && timeSelect.selectedOptions[0].disabled) {
            timeSelect.value = "";
        }
        return;
    }

    fetch(`get_booked_slots.php?barber_id=${barberId}&date=${date}&service_id=${serviceId}&exclude_id=${excludeId}`)
        .then(response => response.json())
        .then(slotStatuses => {
            for (let option of timeSelect.options) {
                if (option.disabled) continue;

                const reason = slotStatuses[option.value];
                if (reason === "booked") {
                    option.disabled = true;
                    option.text = option.getAttribute("data-label") + " (Booked)";
                } else if (reason === "overlap") {
                    option.disabled = true;
                    option.text = option.getAttribute("data-label") + " (Time Overlaps)";
                }
            }

            if (timeSelect.selectedOptions[0] && timeSelect.selectedOptions[0].disabled) {
                timeSelect.value = "";
            }
        });
}

if (dateInput && timeSelect) {
    dateInput.addEventListener("change", updateAvailableSlots);
    if (barberSelect) {
        barberSelect.addEventListener("change", updateAvailableSlots);
    }
    if (serviceSelect) {
        serviceSelect.addEventListener("change", updateAvailableSlots);
    }
    updateAvailableSlots();
}