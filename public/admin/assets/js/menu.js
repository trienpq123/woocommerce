$(document).ready(function () {
    // Helpers
    const getCsrfToken = () => $('meta[name="csrf-token"]').attr("content");
    const parseIdFromAction = (action) => {
        try {
            const parts = String(action)
                .split("?")[0]
                .split("/")
                .filter(Boolean);
            const last = parts[parts.length - 1] || "";
            return /^\d+$/.test(last) ? last : null;
        } catch {
            return null;
        }
    };
    const debounce = (fn, delay = 300) => {
        let t;
        return function (...args) {
            clearTimeout(t);
            t = setTimeout(() => fn.apply(this, args), delay);
        };
    };
    const buildMenuItem = (item) => {
        const id = item.id || item.itemId;
        const label = item.label || "";
        const url = item.url || "";
        const target = item.target || "_self";
        const icon = item.icon || "";
        const parentId = item.parent_id ?? item.parentId ?? 0;
        const order = item.order ?? 0;
        const status = item.status ?? 1;
        const layout = item.layout ?? 1;
        const type = item.type || "custom";
        return $(`
            <li class="dd-item dd3-item" data-id="${id}">
                <div class="dd-handle dd3-handle"></div>
                <div class="dd3-content" data-url="${url}">
                    <span>${label}</span>
                    <div class="item-actions">
                        <button type="button" class="btn btn-sm btn-info edit-item"
                                data-id="${id}"
                                data-label="${label}"
                                data-url="${url}"
                                data-target="${target}"
                                data-icon="${icon}"
                                data-parent-id="${parentId}"
                                data-order="${order}"
                                data-status="${status}"
                                data-layout="${layout}"
                                data-type="${type}">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-danger delete-item" data-id="${id}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </li>
        `);
    };
    // Nestable
    $("#nestable_list_3").nestable({
        group: 1,
    });
    // Update order menu when change
    $("#nestable_list_3").on(
        "change",
        debounce(function () {
            const output = $(this).nestable("serialize");
            const menuId = $(this).data("id");
            const urlUpdate = routes.replace(":id", menuId);

            $.ajax({
                url: urlUpdate,
                type: "PUT",
                data: {
                    _token: getCsrfToken(),
                    output,
                },
            }).fail(function (xhr) {
                console.error("Reorder failed", xhr?.responseJSON || xhr);
                if (window.toastr) toastr.error("Reorder failed");
            });
        }, 400)
    );

    // Form edit menu item submit
    $("#editItemForm").submit(function (e) {
        e.preventDefault();
        const action = $(this).attr("action");
        const menuId = $("#nestable_list_3").data("id");
        const label = $("#editItemName").val();
        const url = $("#editItemUrl").val();
        const target = $("#editItemTarget").val();
        const icon = $("#editItemIcon").val();
        const parentId = $("#editItemParentId").val();
        const order = $("#editItemOrder").val();
        const status = $("#editItemStatus").val();
        const layout = $("#editItemLayout").val();
        const type = $("#editItemType").val();

        const formData = new FormData();
        formData.append("_token", getCsrfToken());
        formData.append("menu_id", menuId);
        formData.append("label", label);
        formData.append("url", url);
        formData.append("target", target);
        formData.append("icon", icon);
        formData.append("parent_id", parentId ? parentId : "");
        formData.append("order", order);
        formData.append("status", status);
        formData.append("layout", layout);
        formData.append("type", type);
        // Determine method based on action URL: if it has an ID => update (PUT), else create (POST)
        const actionId = parseIdFromAction(action);
        const isUpdate = !!actionId;
        if (isUpdate) {
            formData.append("_method", "PUT");
        }

        // Debug: console form data (can be removed in production)
        // const debugData = {}; for (const pair of formData.entries()) { debugData[pair[0]] = pair[1]; }
        // console.debug('Submitting', debugData);

        // Clear previous validation errors
        $("#editItemForm .is-invalid").removeClass("is-invalid");
        $("#editItemForm .invalid-feedback").remove();

        $.ajax({
            url: action,
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                // Normalize response
                const ok =
                    response &&
                    (response.status === 200 ||
                        response.status === "200" ||
                        response.success === true);
                if (!ok) {
                    console.error("Invalid response from server", response);
                    if (window.toastr) toastr.error("Action failed");
                    return;
                }

                const type =
                    response.type ||
                    (response.data && response.data.id ? "update" : "create");
                const updatedId = parseIdFromAction(action);
                const serverData = response.data || {};

                // Prefer server data; fallback to form values
                const payload = {
                    id: serverData.id || updatedId,
                    label: serverData.label || label,
                    url: serverData.url || url,
                    target: serverData.target || target,
                    icon: serverData.icon || icon,
                    parent_id: serverData.parent_id ?? parentId,
                    order: serverData.order ?? order,
                    status: serverData.status ?? status,
                    layout: serverData.layout ?? layout,
                    type: serverData.type ?? type,
                };

                console.log(payload);

                if (!payload.id) {
                    console.error("Missing id in server response for", type);
                    if (window.toastr)
                        toastr.error("Missing item ID from server");
                    return;
                }

                if (type === "create") {
                    const $menuItem = buildMenuItem({
                        ...payload,
                        itemId: payload.id,
                    });
                    $("#nestable_list_3").append($menuItem);
                } else if (type === "update") {
                    const $menuItem = buildMenuItem(payload);
                    const $target = $(
                        `#nestable_list_3 li[data-id="${payload.id}"]`
                    );
                    if ($target.length) {
                        $target.replaceWith($menuItem);
                    } else {
                        // Fallback: append if not found
                        $("#nestable_list_3").append($menuItem);
                    }
                }

                // Close modal and reset validation state
                $("#editItemModal").modal("hide");
                $("#editItemForm .is-invalid").removeClass("is-invalid");
                $("#editItemForm .invalid-feedback").remove();

                if (window.toastr) toastr.success("Saved successfully");
            },
            error: function (xhr) {
                console.error("Request failed", xhr);
                const errors = xhr?.responseJSON?.errors || {};
                if (!$.isEmptyObject(errors)) {
                    $.each(errors, function (key, value) {
                        const errorElement = $(`#editItemForm [name="${key}"]`);
                        if (!errorElement.length) return;
                        errorElement.addClass("is-invalid");
                        let feedback = errorElement.next(".invalid-feedback");
                        if (!feedback.length) {
                            feedback = $(
                                '<div class="invalid-feedback"></div>'
                            );
                            errorElement.after(feedback);
                        }
                        feedback.text(
                            Array.isArray(value) ? value.join(", ") : value
                        );
                    });
                }
                if (window.toastr) toastr.error("Save failed");
            },
        });
    });

    // Edit item button click
    $(document).on("click", ".edit-item", function () {
        const itemId = $(this).data("id");

        const option = {
            label: $(this).data("label"),
            url: $(this).data("url"),
            target: $(this).data("target") || "_self",
            icon: $(this).data("icon") || "",
            parentId: $(this).data("parent-id") || 0,
            order: $(this).data("order") || 0,
            status: $(this).data("status") || 1,
            layout: $(this).data("layout") || 1,
            type: $(this).data("type") || "custom",
        };

        console.log(option);

        $("#editItemName").val(option.label);
        $("#editItemUrl").val(option.url);
        $("#editItemTarget").val(option.target);
        $("#editItemIcon").val(option.icon);
        $("#editItemParentId").val(option.parentId);
        $("#editItemOrder").val(option.order);
        $("#editItemStatus").val(option.status);
        $("#editItemLayout").val(option.layout);
        $("#editItemType").val(option.type).trigger("change");
        // Ensure we don't accumulate multiple hidden _method fields
        $("#editItemMethod").remove();
        $("#editItemForm").attr("action", routes.replace(":id", itemId));
        $("#editItemForm").append(
            '<input type="hidden" name="_method" value="PUT" id="editItemMethod">'
        );

        $("#editItemModal").modal("show");
    });

    // Create button click
    $("#addNewItem").on("click", function () {
        $("#editItemModalLabel").text("Thêm menu item mới");
        $("#editItemId").val("");
        $("#editItemName").val("");
        $("#editItemUrl").val("");
        $("#editItemTarget").val("_self");
        $("#editItemIcon").val("");
        $("#editItemParentId").val(0);
        $("#editItemOrder").val(0);
        $("#editItemStatus").val(1);
        $("#editItemLayout").val(1);
        $("#editItemType").val("custom").trigger("change");
        // Remove any prior hidden method field and set action to create endpoint (no id)
        $("#editItemMethod").remove();
        $("#editItemForm").attr("action", routes.replace(":id", ""));
        $("#editItemModal").modal("show");
    });
    // Delete item button click
    $(document).on("click", ".delete-item", function () {
        const itemId = $(this).data("id");
        console.log(itemId);
        const csrf_token = getCsrfToken();
        if (confirm("Are you sure you want to delete this item?")) {
            $.ajax({
                url: routes.replace(":id", itemId),
                type: "DELETE",
                data: {
                    _token: csrf_token,
                },
                success: function (response) {
                    if (
                        response &&
                        (response.status == 200 || response.success === true)
                    ) {
                        if (window.toastr)
                            toastr.success("Delete item successfully");
                        $(`#nestable_list_3 li[data-id="${itemId}"]`).remove();
                    } else {
                        if (window.toastr) toastr.error("Delete item failed");
                    }
                },
                error: function (error) {
                    console.error(error);
                    if (window.toastr) toastr.error("Delete item failed");
                },
            });
        }
    });

    // type change
    $("#editItemType").on("change", function () {
        const type = $(this).val();
        checkType(type);
    });

    function checkType(type) {
        const elementUrl = $("#editItemUrl").parent();
        const elementReferencedId = $("#editItemReferencedId").parent();

        if (type === "custom") {
            elementUrl.removeClass("d-none");
            elementReferencedId.addClass("d-none");
        } else {
            elementUrl.addClass("d-none");
            elementReferencedId.removeClass("d-none");
            getDataReferences(type);
        }
    }

    function getDataReferences(type) {
        const routesGetReferences = getReferences.replace(":type", type);
        const $select2 = $("#editItemReferencedId");
        $select2.empty();
        $select2.select2({
            placeholder: "Select a referenced item",
            width: "100%",
            allowClear: true,
            zindex: $.fn.select2 ? $.fn.select2.defaults.zIndex : 9999,
            ajax: {
                url: routesGetReferences,
                dataType: "json",
                delay: 250,
                data: function (params) {
                    return {
                        search: params.term,
                        page: params.page || 1,
                    };
                },
                processResults: function (data) {
                    const items = data.data.map((item) => ({
                        id: item.uuid,
                        text: item?.title || item?.name,
                    }));
                    return {
                        results: items,
                    };
                },
            },
        });
    }
});
