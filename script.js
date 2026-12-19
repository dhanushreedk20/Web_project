// Academic Tracker - Form Validation

document.addEventListener("DOMContentLoaded", function () {

    const forms = document.querySelectorAll("form");

    forms.forEach(function (form) {

        form.addEventListener("submit", function (event) {

            const requiredFields = form.querySelectorAll(
                "input[required], textarea[required]"
            );

            for (let field of requiredFields) {

                if (field.value.trim() === "") {

                    event.preventDefault();

                    alert("Please fill all required fields!");

                    field.focus();

                    return;
                }
            }

        });

    });

});