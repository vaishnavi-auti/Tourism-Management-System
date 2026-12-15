function validateBookingForm() {
    const phone = document.getElementById("phone").value.trim();
    const persons = Number(document.getElementById("persons").value);
    const travelDate = document.getElementById("travel_date").value;
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    if (!/^[0-9]{10}$/.test(phone)) {
        alert("Please enter a valid 10-digit phone number.");
        return false;
    }
    if (!Number.isInteger(persons) || persons < 1 || persons > 20) {
        alert("Number of persons must be between 1 and 20.");
        return false;
    }
    if (travelDate && new Date(travelDate + "T00:00:00") <= today) {
        alert("Please select a future travel date.");
        return false;
    }
    const button = document.querySelector(".booking-btn");
    if (button) {
        button.disabled = true;
        button.textContent = "Submitting...";
    }
    return true;
}