function validate(e) {
    let error = false;

    let title = document.getElementById("title").value.trim();
    let titleError = document.getElementById("titleError");
    titleError.textContent = "";
    if (title === "") {
        titleError.textContent = "Title is required.";
        error = true;
    }

    let description = document.getElementById("description").value.trim();
    let descriptionError = document.getElementById("descriptionError");
    descriptionError.textContent = "";
    if (description === "") {
        descriptionError.textContent = "Description is required.";
        error = true;
    }

    let venue = document.getElementById("venue").value.trim();
    let venueError = document.getElementById("venueError");
    venueError.textContent = "";
    if (venue === "") {
        venueError.textContent = "Venue is required.";
        error = true;
    }

    let startDate = document.getElementById("start_date").value.trim();
    let startDateError = document.getElementById("startDateError");
    startDateError.textContent = "";
    if (startDate === "") {
        startDateError.textContent = "Start date is required.";
        error = true;
    }

    let endDate = document.getElementById("end_date").value.trim();
    let endDateError = document.getElementById("endDateError");
    endDateError.textContent = "";
    if (endDate === "") {
        endDateError.textContent = "End date is required.";
        error = true;
    }

    if (startDate !== "" && endDate !== "") {
        if (endDate < startDate) {
            endDateError.textContent = "End date cannot be earlier than start date.";
            error = true;
        }
    }

    if (error) {
        e.preventDefault();
    }
}
document.getElementById("eventForm").addEventListener("submit", validate);
