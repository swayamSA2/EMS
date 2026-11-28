function validate(e) {
    let error = false;

    let name = document.getElementById("name").value.trim();
    let nameError = document.getElementById("nameError");
    nameError.textContent = "";
    if (name === "") {
        nameError.textContent = "Name is required.";
        error = true;
    }

    let email = document.getElementById("email").value.trim();
    let emailError = document.getElementById("emailError");
    emailError.textContent = "";
    let emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (email === "") {
        emailError.textContent = "Email is required.";
        error = true;
    } else if (!emailRegex.test(email)) {
        emailError.textContent = "Please enter a valid email address.";
        error = true;
    }

    let phone = document.getElementById("phone").value.trim();
    let phoneError = document.getElementById("phoneError");
    phoneError.textContent = "";
    if (phone === "") {
        phoneError.textContent = "Phone number is required.";
        error = true;
    }

    let gender = document.getElementById("gender").value;
    let genderError = document.getElementById("genderError");
    genderError.textContent = "";
    if (gender === "") {
        genderError.textContent = "Please select your gender.";
        error = true;
    }

    let terms = document.getElementById("terms").checked;
    let termsError = document.getElementById("termsError");
    termsError.textContent = "";
    if (!terms) {
        termsError.textContent = "You must accept the terms and conditions.";
        error = true;
    }

    if (error) {
        e.preventDefault();
    }
}
document.getElementById("regEventForm").addEventListener("submit", validate);
