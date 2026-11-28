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

    if (error) {
        e.preventDefault();
    }
}
let profileForm = document.getElementById("profileForm");
if (profileForm) {
    profileForm.addEventListener("submit", validate);
}

let passwordForm = document.getElementById("passwordForm");
let currentPasswordInput = document.getElementById("current_password");
let currentPasswordError = document.getElementById("currentPasswordError");

function checkCurrentPasswordAJAX() {
    if (!currentPasswordInput || !currentPasswordError) return;
    let val = currentPasswordInput.value;
    if (val === "") {
        currentPasswordError.textContent = "Current password is required.";
        return;
    }

    let tokenInput = document.querySelector("#passwordForm input[name='token']");
    let token = tokenInput ? tokenInput.value : "";

    let formData = new FormData();
    formData.append("ajax_check_password", "1");
    formData.append("token", token);
    formData.append("current_password", val);

    fetch("profile.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (!data.valid) {
            currentPasswordError.textContent = data.message;
        } else {
            currentPasswordError.textContent = "";
        }
    })
    .catch(() => {});
}

if (currentPasswordInput) {
    currentPasswordInput.addEventListener("blur", checkCurrentPasswordAJAX);
}

if (passwordForm) {
    passwordForm.addEventListener("submit", function(e) {
        let error = false;

        let currentPassword = document.getElementById("current_password");
        let currentPasswordError = document.getElementById("currentPasswordError");
        if (currentPassword && currentPasswordError) {
            if (currentPassword.value === "") {
                currentPasswordError.textContent = "Current password is required.";
                error = true;
            } else if (currentPasswordError.textContent === "Current password is incorrect.") {
                error = true;
            }
        }

        let newPassword = document.getElementById("new_password");
        let newPasswordError = document.getElementById("newPasswordError");
        if (newPassword && newPasswordError) {
            newPasswordError.textContent = "";
            let val = newPassword.value;
            if (val === "") {
                newPasswordError.textContent = "New password is required.";
                error = true;
            } else if (val.length < 6 || val.length > 16) {
                newPasswordError.textContent = "Password must be 6 to 16 characters in length.";
                error = true;
            } else if (!/[a-z]/.test(val)) {
                newPasswordError.textContent = "Password must include at least one lowercase letter.";
                error = true;
            } else if (!/[A-Z]/.test(val)) {
                newPasswordError.textContent = "Password must include at least one uppercase letter.";
                error = true;
            } else if (!/[0-9]/.test(val)) {
                newPasswordError.textContent = "Password must include at least one digit.";
                error = true;
            } else if (!/[!@#$%^&*]/.test(val)) {
                newPasswordError.textContent = "Password must include at least one special character (!@#$%^&*).";
                error = true;
            }
        }

        let confirmPassword = document.getElementById("confirm_password");
        let confirmPasswordError = document.getElementById("confirmPasswordError");
        if (confirmPassword && confirmPasswordError && newPassword) {
            confirmPasswordError.textContent = "";
            if (confirmPassword.value === "") {
                confirmPasswordError.textContent = "Please confirm your new password.";
                error = true;
            } else if (newPassword.value !== confirmPassword.value) {
                confirmPasswordError.textContent = "Passwords do not match.";
                error = true;
            }
        }

        if (error) {
            e.preventDefault();
        }
    });
}

// Toggle between Profile section and Password section
let showPasswordBtn = document.getElementById("showPasswordBtn");
let cancelPasswordBtn = document.getElementById("cancelPasswordBtn");
let profileSection = document.getElementById("profileSection");
let passwordSection = document.getElementById("passwordSection");

if (showPasswordBtn && profileSection && passwordSection) {
    showPasswordBtn.addEventListener("click", function() {
        profileSection.style.display = "none";
        passwordSection.style.display = "block";
    });
}

if (cancelPasswordBtn && profileSection && passwordSection) {
    cancelPasswordBtn.addEventListener("click", function() {
        passwordSection.style.display = "none";
        profileSection.style.display = "block";
    });
}
