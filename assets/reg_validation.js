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

    let password = document.getElementById("password").value;
    let passwordError = document.getElementById("passwordError");
    passwordError.textContent = "";
    if (password === "") {
        passwordError.textContent = "Password is required.";
        error = true;
    } else if (password.length < 6 || password.length > 16) {
        passwordError.textContent = "Password must be 6 to 16 characters in length.";
        error = true;
    } else if (!/[a-z]/.test(password)) {
        passwordError.textContent = "Password must include at least one lowercase letter.";
        error = true;
    } else if (!/[A-Z]/.test(password)) {
        passwordError.textContent = "Password must include at least one uppercase letter.";
        error = true;
    } else if (!/[0-9]/.test(password)) {
        passwordError.textContent = "Password must include at least one digit.";
        error = true;
    } else if (!/[!@#$%^&*]/.test(password)) {
        passwordError.textContent = "Password must include at least one special character (!@#$%^&*).";
        error = true;
    }

    let confirmPassword = document.getElementById("confirm_password").value;
    let confirmPasswordError = document.getElementById("confirmPasswordError");
    confirmPasswordError.textContent = "";
    if (confirmPassword === "") {
        confirmPasswordError.textContent = "Please confirm your password.";
        error = true;
    } else if (password !== confirmPassword) {
        confirmPasswordError.textContent = "Passwords do not match.";
        error = true;
    }

    if (error) {
        e.preventDefault();
    }
}
document.getElementById("regForm").addEventListener("submit", validate);
