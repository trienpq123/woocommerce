$(document).ready(function () {
    const formUpdate = $("#form-attribute-update");
    let url = "";
    let id = null;
    var successCallback = null;
    var errorCallback = null;

    $(".modal-update-open").on("show.bs.modal", function (event) {
        let button = $(event.relatedTarget);
        id = button.data("id");
        let option = {
            url: button.data("action"),
            data: {
                id: id,
            },
            type: "GET",
        };
        clearFormValidator(formUpdate);

        successCallback = function (response) {
            if (response.status === 200) {
                let data = response.data;
                formUpdate.find("#name").val(data.name);
                formUpdate.find("#slug").val(data.slug);
                formUpdate.find("#status").prop("checked", data.status);
            }
        };
        errorCallback = function (response) {
            const errors = response.responseJSON?.errors;
            if (errors) {
                Object.keys(errors).forEach(function (key) {
                    formValidator(formUpdate, key, errors[key][0]);
                });
            }
        };

        ajax(
            option.url,
            option.type,
            option.data,
            successCallback,
            errorCallback
        );
    });

    formUpdate.submit(function (e) {
        e.preventDefault();
        clearFormValidator(formUpdate);
        // validation
        let form = formUpdate;
        url = "/admin/ajax/attribute/" + id;
        let _method = "PUT";
        let _token = $('meta[name="csrf-token"]').attr("content");
        let data = {
            _method: _method,
            _token: _token,
            name: form.find("#name").val(),
            slug: form.find("#slug").val(),
            status: form.find("#status option:selected").val(),
        };

        successCallback = function (response) {
            if (response.status === 200) {
                setTimeout(function () {
                    location.reload();
                }, 1000);
            }
        };
        errorCallback = function (response) {
            const errors = response.responseJSON?.errors;
            if (errors) {
                Object.keys(errors).forEach(function (key) {
                    formValidator(formUpdate, key, errors[key][0]);
                });
            }
        };

        let option = {
            url: url,
            data: data,
            type: "POST",
            successCallback: successCallback,
            errorCallback: errorCallback,
        };

        ajax(
            option.url,
            option.type,
            option.data,
            option.successCallback,
            option.errorCallback
        );
    });
});
