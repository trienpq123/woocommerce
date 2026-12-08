$(document).ready(function () {
    var id_attribute = 0;
    var successCallback = null;
    var errorCallback = null;
    $(".btn-attribute-manage").click(function () {
        id_attribute = $(this).data("id");
        // get form
        let form = $("#form-create-attribute-manage");
        successCallback = function (response) {
            let html = "";
            clearFormValidator(form);
            if (response.status === 200) {
                let data = response.data;
                let attributeValue = data.attribute_values;
                if (attributeValue?.length > 0) {
                    attributeValue.forEach(function (item) {
                        html += html_manage_attribute(
                            item.name,
                            item.slug,
                            item.id
                        );
                    });
                }
                $(".manage-attribute-content").html(html);
            }
        };
        errorCallback = function (response) {
            const errors = response.responseJSON?.errors;
            if (errors) {
                Object.keys(errors).forEach(function (key) {
                    formValidator($(form), key, errors[key][0]);
                });
            }
        };
        let option = {
            url: "/admin/ajax/attribute/" + id_attribute,
            type: "GET",
        };
        // ajax
        ajax(option.url, option.type, {}, successCallback, errorCallback);
    });
    // process form update
    $("#form-create-attribute-manage").submit(function (e) {
        e.preventDefault();
        var form = $(this);
        clearFormValidator(form);
        // validation
        var url = form.attr("action");
        var data = {
            name: form.find("#name").val(),
            slug: form.find("#slug").val(),
            attribute_id: id_attribute,
        };
        let option = {
            url: url,
            type: "POST",
            data: data,
        };
        successCallback = function (response) {
            let html = "";
            if (response.status === 200) {
                toastr.success(response.message);
                data = response.data;
                html = html_manage_attribute(data.name, data.slug, data.id);
                $("#form-create-attribute-manage").find("#name").val("");
                $("#form-create-attribute-manage").find("#slug").val("");
            }
            $(".manage-attribute-content").append(html);
        };
        errorCallback = function (response) {
            const errors = response.responseJSON?.errors;
            if (errors) {
                Object.keys(errors).forEach(function (key) {
                    formValidator($(form), key, errors[key][0]);
                });
            }
        };

        $.ajax({
            headers: {
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            },
            url: option.url,
            type: option.type,
            data: option.data,
            success: function (response) {
                toastr.success(response.message);
                successCallback(response);
            },
            error: function (response) {
                errorCallback(response);
            },
        });
    });

    // form submit attribute value
    $(document).on("submit", ".form-edit-attribute-value", function (e) {
        e.preventDefault();
        var form = $(this);
        clearFormValidator(form);
        // validation
        var url = form.attr("action");
        var data = {
            name: form.find("#name").val(),
            slug: form.find("#slug").val(),
            _method: "PUT",
            _token: $('meta[name="csrf-token"]').attr("content"),
        };
        let option = {
            url: url,
            type: "POST",
            data: data,
            _token: $('meta[name="csrf-token"]').attr("content"),
        };
        successCallback = function (response) {
            if (response.status === 200) {
                toastr.success(response.message);
                data = response.data;
                $("#edit-attribute-value-" + data.id)
                    .find("[name=name]")
                    .val(data.name);
                $("#edit-attribute-value-" + data.id)
                    .find("[name=slug]")
                    .val(data.slug);
                clearFormValidator(form);
                // collapse
                $("#edit-attribute-value-" + data.id).collapse("hide");
            }
        };
        errorCallback = function (response) {
            const errors = response.responseJSON?.errors;
            if (errors) {
                Object.keys(errors).forEach(function (key) {
                    formValidator($(form), key, errors[key][0]);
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

    $(document).on("click", ".btn-delete-attribute-value", function (e) {
        e.preventDefault();
        let id = $(this).data("id");
        let data = {
            _method: "DELETE",
            _token: $('meta[name="csrf-token"]').attr("content"),
        };
        let option = {
            url: "/admin/ajax/attribute-value/" + id,
            type: "POST",
            data: data,
        };
        successCallback = function (response) {
            if (response.status === 200) {
                $("#manage-attribute-item-" + id).remove();
            }
        };
        ajax(option.url, option.type, option.data, successCallback);
    });

    const html_manage_attribute = (name, slug, id) => {
        return `<div class="manage-attribute-item-${id} border border-rounded border-gray p-2 mb-2" id="manage-attribute-item-${id}">
                        <div class="d-flex justify-content-between align-items-center" >
                            <div class="col-md-6">
                                <div class="text-lg font-weight-bold">
                                    <span class="name">${name}</span>
                                </div>
                                <span class="text-muted slug">${slug}</span>
                            </div>
                            <div class="col-md-6 d-flex align-items-center justify-content-end gap-2">
                                <button type="button" class="btn btn-primary btn-sm mr-2 btn-edit-attribute-value" data-target="#edit-attribute-value-${id}" data-toggle="collapse" aria-expanded="false" aria-controls="edit-attribute-value-${id}" data-id="${id}"><i class="mdi mdi-pencil-outline"></i></button>
                                <button type="button" class="btn btn-danger btn-sm btn-delete-attribute-value" data-id="${id}"><i class="mdi mdi-delete-outline"></i></button>
                            </div>
                        </div>
                        <div class="edit-attribute-value collapse" id="edit-attribute-value-${id}">
                            <form action="/admin/ajax/attribute-value/${id}" method="POST" class="form-edit-attribute-value">
                                <div class="form-group">
                                    <label for="name">Name</label>
                                    <input type="text" class="form-control" id="name" name="name" value="${name}">
                                </div>
                                <div class="form-group">
                                    <label for="slug">Slug</label>
                                    <input type="text" class="form-control" id="slug" name="slug" value="${slug}">
                                </div>
                                <button type="submit" class="btn btn-primary">Update</button>
                            </form>
                        </div>
                    </div>`;
    };
});
