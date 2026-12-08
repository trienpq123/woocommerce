$(document).ready(function () {
    const variantConfig = window.productVariantConfig || {};
    const variantAttributes = Array.isArray(variantConfig.attributes) ? variantConfig.attributes : [];
    const initialAttributes = Array.isArray(variantConfig.initialAttributes) ? variantConfig.initialAttributes : [];
    const initialRows = Array.isArray(variantConfig.initialRows) ? variantConfig.initialRows : [];
    const variantText = {
        remove: variantConfig.text?.remove || "Remove",
        noVariants: variantConfig.text?.noVariants || "No variants",
    };

    const $selectType = $("select[name='types']");
    const $selectProducts = $("#idProducts");
    const $variantContainer = $(".variants");
    const $variantTableBody = $("#variants-table tbody");
    const $btnAddVariant = $(".btn-add-variant");

    let variantBlockIndex = 0;

    $selectProducts.select2();
    toggleComboProducts($selectType.val());
    $selectType.on("change", function () {
        toggleComboProducts($(this).val());
    });

    function toggleComboProducts(type) {
        if (type === "combo") {
            $selectProducts.parent().show();
            return;
        }

        $selectProducts.parent().hide();
    }

    function getAttributeById(attributeId) {
        return variantAttributes.find((attribute) => String(attribute.id) === String(attributeId)) || null;
    }

    function getSelectedAttributeIds() {
        return $variantContainer
            .find(".variant-select")
            .map(function () {
                return String($(this).val() || "");
            })
            .get()
            .filter((value) => value !== "");
    }

    function createAttributeOptions(selectedAttributeId) {
        const selectedIds = getSelectedAttributeIds();

        return variantAttributes
            .map((attribute) => {
                const isSelected = String(attribute.id) === String(selectedAttributeId);
                const isDisabled = !isSelected && selectedIds.includes(String(attribute.id));

                return `<option value="${attribute.id}" ${isSelected ? "selected" : ""} ${isDisabled ? "disabled" : ""}>${attribute.name}</option>`;
            })
            .join("");
    }

    function createValueOptions(attribute, selectedValueIds) {
        if (!attribute) {
            return "";
        }

        return (attribute.attribute_values || [])
            .map((value) => {
                const isSelected = selectedValueIds.includes(String(value.id));
                return `<option value="${value.id}" ${isSelected ? "selected" : ""}>${value.name}</option>`;
            })
            .join("");
    }

    function updateAddButtonState() {
        const usedCount = getSelectedAttributeIds().length;
        const canAddMore = usedCount < variantAttributes.length;

        $btnAddVariant.prop("disabled", !canAddMore);
        $btnAddVariant.attr("title", canAddMore ? "" : "Da su dung het thuoc tinh co san");
    }

    function refreshAttributeSelectOptions() {
        $variantContainer.find(".variant-block").each(function () {
            const $block = $(this);
            const selectedAttributeId = $block.find(".variant-select").val() || "";
            $block.find(".variant-select").html(createAttributeOptions(selectedAttributeId));
        });
        updateAddButtonState();
    }

    function buildVariantBlock(attributeId = "", selectedValueIds = []) {
        const blockIndex = variantBlockIndex++;
        const fallbackAttribute = attributeId ? getAttributeById(attributeId) : null;
        const firstAvailableAttribute = fallbackAttribute || variantAttributes.find((attribute) => {
            return !getSelectedAttributeIds().includes(String(attribute.id));
        }) || null;

        if (!firstAvailableAttribute) {
            return;
        }

        const normalizedAttributeId = String(attributeId || firstAvailableAttribute.id);
        const attribute = getAttributeById(normalizedAttributeId) || firstAvailableAttribute;
        const normalizedValueIds = selectedValueIds.map((valueId) => String(valueId));

        const html = `
            <div class="variant-block mb-3" data-index="${blockIndex}">
                <div class="row">
                    <div class="col-md-4">
                        <select class="form-control variant-select" name="variants[attributes][${blockIndex}][id]">
                            ${createAttributeOptions(normalizedAttributeId)}
                        </select>
                    </div>
                    <div class="col-md-6">
                        <select class="form-control variant-value" name="variants[attributes][${blockIndex}][value][]" multiple="multiple">
                            ${createValueOptions(attribute, normalizedValueIds)}
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-danger btn-remove-variant">${variantText.remove}</button>
                    </div>
                </div>
            </div>
        `;

        $variantContainer.append(html);

        const $newBlock = $variantContainer.find(".variant-block").last();
        $newBlock.find(".variant-value").select2({
            placeholder: "",
            allowClear: true,
            multiple: true,
            width: "100%",
        });
        $newBlock.find(".variant-value").val(normalizedValueIds).trigger("change.select2");

        refreshAttributeSelectOptions();
    }

    function getVariantState() {
        const state = [];

        $variantContainer.find(".variant-block").each(function () {
            const $block = $(this);
            const attributeId = $block.find(".variant-select").val();
            const attribute = getAttributeById(attributeId);
            const valueIds = ($block.find(".variant-value").val() || []).map((valueId) => String(valueId));

            if (!attribute || !valueIds.length) {
                return;
            }

            const values = (attribute.attribute_values || [])
                .filter((value) => valueIds.includes(String(value.id)))
                .map((value) => ({
                    id: String(value.id),
                    text: value.name,
                }));

            if (values.length) {
                state.push({
                    attributeId: String(attribute.id),
                    attributeName: attribute.name,
                    values,
                });
            }
        });

        return state;
    }

    function cartesian(arrays) {
        return arrays.reduce((accumulator, current) => {
            if (!accumulator.length) {
                return current.map((value) => [value]);
            }

            const combinations = [];
            accumulator.forEach((entry) => {
                current.forEach((value) => {
                    combinations.push(entry.concat([value]));
                });
            });

            return combinations;
        }, []);
    }

    function normalizeRowKey(valueIds) {
        return valueIds
            .map((valueId) => String(valueId))
            .sort((a, b) => Number(a) - Number(b))
            .join(",");
    }

    function readExistingRowData() {
        const data = {};

        $variantTableBody.find(".variant-row").each(function () {
            const $row = $(this);
            const key = String($row.data("key") || "");
            if (!key) {
                return;
            }

            data[key] = {
                variant_id: $row.find("input[name$='[variant_id]']").val() || "",
                price: $row.find("input[name$='[price]']").val() || "",
                sale_price: $row.find("input[name$='[sale_price]']").val() || "",
                stock: $row.find("input[name$='[stock]']").val() || "",
            };
        });

        return data;
    }

    function tableRowHtml(combination, previousRow, index) {
        const sortedValues = combination
            .map((value) => ({
                id: String(value.id),
                text: value.text,
            }))
            .sort((left, right) => Number(left.id) - Number(right.id));
        const combinationKey = normalizeRowKey(sortedValues.map((value) => value.id));
        const label = sortedValues.map((value) => value.text).join(" / ");

        return `
            <tr class="variant-row" data-key="${combinationKey}">
                <td>
                    <span>${label}</span>
                    <input type="hidden" name="variants[rows][${index}][combination_key]" value="${combinationKey}">
                    <input type="hidden" name="variants[rows][${index}][attribute_value_ids]" value="${combinationKey}">
                    <input type="hidden" name="variants[rows][${index}][variant_id]" value="${previousRow?.variant_id || ""}">
                </td>
                <td>
                    <input type="text" name="variants[rows][${index}][price]" class="form-control" value="${previousRow?.price || ""}">
                </td>
                <td>
                    <input type="text" name="variants[rows][${index}][sale_price]" class="form-control" value="${previousRow?.sale_price || ""}">
                </td>
                <td>
                    <input type="text" name="variants[rows][${index}][stock]" class="form-control" value="${previousRow?.stock || ""}">
                </td>
                <td></td>
            </tr>
        `;
    }

    function renderVariantsTable() {
        const previousData = readExistingRowData();
        const state = getVariantState();

        $variantTableBody.empty();

        if (!state.length || state.some((entry) => !entry.values.length)) {
            $variantTableBody.append(`<tr class="variant-empty"><td colspan="5">${variantText.noVariants}</td></tr>`);
            return;
        }

        const combinations = cartesian(state.map((entry) => entry.values));
        combinations.forEach((combination, index) => {
            const key = normalizeRowKey(combination.map((value) => value.id));
            $variantTableBody.append(tableRowHtml(combination, previousData[key], index));
        });
    }

    function populateValueSelect($block, selectedValueIds = []) {
        const attributeId = $block.find(".variant-select").val();
        const attribute = getAttributeById(attributeId);
        const $valueSelect = $block.find(".variant-value");
        const normalizedValueIds = selectedValueIds.map((valueId) => String(valueId));

        if ($valueSelect.hasClass("select2-hidden-accessible")) {
            $valueSelect.select2("destroy");
        }

        $valueSelect.html(createValueOptions(attribute, normalizedValueIds));
        $valueSelect.select2({
            placeholder: "",
            allowClear: true,
            multiple: true,
            width: "100%",
        });
        $valueSelect.val(normalizedValueIds).trigger("change.select2");
    }

    function buildInitialState() {
        if (initialAttributes.length) {
            initialAttributes.forEach((attribute) => {
                buildVariantBlock(attribute.attribute_id, attribute.value_ids || []);
            });
        }

        if (!$variantContainer.find(".variant-block").length && variantAttributes.length) {
            buildVariantBlock();
        }

        renderVariantsTable();

        if (initialRows.length) {
            const initialRowMap = {};
            initialRows.forEach((row) => {
                const key = normalizeRowKey(row.attribute_value_ids || []);
                initialRowMap[key] = {
                    variant_id: row.variant_id || "",
                    price: row.price || "",
                    sale_price: row.sale_price || "",
                    stock: row.stock || "",
                };
            });

            $variantTableBody.find(".variant-row").each(function () {
                const $row = $(this);
                const key = String($row.data("key") || "");
                const rowData = initialRowMap[key];
                if (!rowData) {
                    return;
                }

                $row.find("input[name$='[variant_id]']").val(rowData.variant_id);
                $row.find("input[name$='[price]']").val(rowData.price);
                $row.find("input[name$='[sale_price]']").val(rowData.sale_price);
                $row.find("input[name$='[stock]']").val(rowData.stock);
            });
        }
    }

    $btnAddVariant.on("click", function () {
        if ($(this).prop("disabled")) {
            return;
        }

        buildVariantBlock();
        renderVariantsTable();
    });

    $(document).on("click", ".btn-remove-variant", function () {
        const $block = $(this).closest(".variant-block");
        const $valueSelect = $block.find(".variant-value");

        if ($valueSelect.hasClass("select2-hidden-accessible")) {
            $valueSelect.select2("destroy");
        }

        $block.remove();
        refreshAttributeSelectOptions();
        renderVariantsTable();
    });

    $(document).on("change", ".variant-select", function () {
        const $block = $(this).closest(".variant-block");
        populateValueSelect($block, []);
        refreshAttributeSelectOptions();
        renderVariantsTable();
    });

    $(document).on("change", ".variant-value", function () {
        renderVariantsTable();
    });

    buildInitialState();
});
