const clearFormValidator = (form) => {
    form.find(".is-invalid").removeClass("is-invalid");
    form.find(".invalid-feedback").remove();
};

const formValidator = (form, key, message) => {
    let el = form.find("[name=" + key + "]");
    el.addClass("is-invalid");
    el.after("<div class='invalid-feedback'>" + message + "</div>");
};
