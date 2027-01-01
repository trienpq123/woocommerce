const callAjax = (url, type, data, successCallback, errorCallback, token) => {
    $.ajax({
        url: url,
        type: type,
        data: data,
        headers: {
            'X-CSRF-TOKEN': token,
        },
        success: successCallback,
        error: errorCallback,
    });
};

$(function () {
    const mainProductImage = document.getElementById('mainProductImage');
    const thumbnailImages = document.querySelectorAll('.thumbnail-image');
    const csrfToken = typeof token !== 'undefined' ? token : ($('meta[name="csrf-token"]').attr('content') || '');
    const hasVariants = Array.isArray(productVariants) && productVariants.length > 0;
    const selectedAttributes = {};
    const $priceDetail = $('.p-price-detail');
    const defaultPriceHtml = $priceDetail.html();
    const $stockStatusMessage = $('#stockStatusMessage');
    const $ctaButtons = $('.cta-button');
    const $quantityInput = $('#quantity');
    const allAttributeIds = [...new Set(productVariants.flatMap((variant) => Object.keys(variant.attributes || {}).map(String)))];

    const numberFormat = (number) => Number(number || 0).toLocaleString('vi-VN');

    const setButtonsEnabled = (enabled) => {
        $ctaButtons.prop('disabled', !enabled);
        $ctaButtons.toggleClass('opacity-50 cursor-not-allowed', !enabled);
    };

    const setStockMessage = (message, type = 'neutral') => {
        const classMap = {
            success: 'bg-green-100 text-green-700',
            error: 'bg-red-100 text-red-700',
            neutral: 'bg-gray-100 text-gray-700',
        };

        $stockStatusMessage
            .removeClass('bg-green-100 text-green-700 bg-red-100 text-red-700 bg-gray-100 text-gray-700')
            .removeClass('is-in is-out')
            .addClass(classMap[type] || classMap.neutral)
            .toggleClass('is-in', type === 'success')
            .toggleClass('is-out', type === 'error')
            .text(message);
    };

    const renderVariantPrice = (variant) => {
        if (!variant) {
            $priceDetail.html(defaultPriceHtml);
            return;
        }

        const basePrice = Number(variant.price || 0);
        const salePrice = Number(variant.sale_price || 0);
        let html = '';

        if (salePrice > 0 && salePrice < basePrice) {
            const discountPercent = Math.round(((basePrice - salePrice) / basePrice) * 100);
            html = `
                <span class="product-price-card__discount">${discountPercent}%</span>
                <span class="product-price-card__sale">${numberFormat(salePrice)}₫</span>
                <span class="product-price-card__regular">${numberFormat(basePrice)}₫</span>
            `;
        } else if (basePrice > 0) {
            html = `<span class="product-price-card__sale">${numberFormat(basePrice)}₫</span>`;
        } else {
            html = `<span class="product-price-card__sale">Liên hệ</span>`;
        }

        $priceDetail.html(html);
    };

    const getMatchingVariants = (filters = {}) => {
        return productVariants.filter((variant) => {
            return Object.entries(filters).every(([attributeId, valueId]) => {
                return String(variant.attributes?.[attributeId] ?? '') === String(valueId);
            });
        });
    };

    const getExactSelectedVariant = () => {
        if (!hasVariants || Object.keys(selectedAttributes).length !== allAttributeIds.length) {
            return null;
        }

        return productVariants.find((variant) => {
            return allAttributeIds.every((attributeId) => {
                return String(variant.attributes?.[attributeId] ?? '') === String(selectedAttributes[attributeId] ?? '');
            });
        }) || null;
    };

    const syncQuantityWithStock = (variant) => {
        const currentQuantity = parseInt($quantityInput.val(), 10) || 1;

        if (variant && Number(variant.stock) > 0 && currentQuantity > Number(variant.stock)) {
            $quantityInput.val(Number(variant.stock));
            showToast(`So luong da duoc dieu chinh theo ton kho con lai (${variant.stock}).`, 'error');
        }
    };

    const updateVariantOptionStates = () => {
        if (!hasVariants) {
            return;
        }

        $('.variant-option').each(function () {
            const $option = $(this);
            const attributeId = String($option.data('attribute'));
            const valueId = String($option.data('value'));
            const nextSelection = { ...selectedAttributes, [attributeId]: valueId };
            const matchingVariants = getMatchingVariants(nextSelection);
            const isAvailable = matchingVariants.length > 0;

            $option.toggleClass('disabled opacity-50 cursor-not-allowed', !isAvailable);
        });
    };

    const updatePurchaseState = () => {
        if (product.portfolio_demo) {
            setStockMessage('Tồn kho giả lập: ' + Number(product.stock_quantity || 0) + ' sản phẩm.', 'neutral');
            setButtonsEnabled(false);
            return;
        }

        if (!hasVariants) {
            renderVariantPrice(null);

            if (product.is_out_of_stock) {
                setStockMessage('San pham dang het hang.', 'error');
                setButtonsEnabled(false);
            } else {
                const stockQuantity = Number(product.stock_quantity || 0);
                const message = stockQuantity > 0
                    ? `San pham con hang. Ton kho hien tai: ${stockQuantity}.`
                    : 'San pham con hang.';
                setStockMessage(message, 'success');
                setButtonsEnabled(true);
            }

            return;
        }

        updateVariantOptionStates();

        const exactVariant = getExactSelectedVariant();
        const allSelected = Object.keys(selectedAttributes).length === allAttributeIds.length;

        if (!allSelected) {
            $('#selectedVariantId').val('');
            renderVariantPrice(null);
            setStockMessage('Vui long chon day du cac tuy chon phien ban.', 'neutral');
            setButtonsEnabled(false);
            return;
        }

        if (!exactVariant) {
            $('#selectedVariantId').val('');
            renderVariantPrice(null);
            setStockMessage('Khong tim thay phien ban phu hop voi lua chon hien tai.', 'error');
            setButtonsEnabled(false);
            return;
        }

        $('#selectedVariantId').val(exactVariant.id);
        renderVariantPrice(exactVariant);

        if (exactVariant.image && mainProductImage) {
            mainProductImage.src = exactVariant.image;
        }

        if (Number(exactVariant.stock) <= 0) {
            setStockMessage(`Phien ban "${exactVariant.name}" hien da het hang.`, 'error');
            setButtonsEnabled(false);
            return;
        }

        syncQuantityWithStock(exactVariant);
        setStockMessage(`Phien ban "${exactVariant.name}" con ${exactVariant.stock} san pham.`, 'success');
        setButtonsEnabled(true);
    };

    window.showToast = function (message, type = 'success') {
        const existing = document.getElementById('cart-toast');
        if (existing) existing.remove();

        const toast = document.createElement('div');
        toast.id = 'cart-toast';
        toast.className = `fixed bottom-6 right-6 z-[9999] px-5 py-3 rounded-lg shadow-lg text-white font-semibold text-sm transition-all duration-300 ${type === 'success' ? 'bg-green-600' : 'bg-red-600'}`;
        toast.textContent = message;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 2500);
    };

    if (thumbnailImages.length > 0) {
        thumbnailImages.forEach((thumbnail) => {
            thumbnail.addEventListener('click', function () {
                thumbnailImages.forEach((item) => item.classList.remove('active', 'border-red-500'));
                thumbnailImages.forEach((item) => item.classList.add('border-gray-300'));
                this.classList.add('active', 'border-red-500');
                this.classList.remove('border-gray-300');

                if (mainProductImage) {
                    mainProductImage.src = this.dataset.image;
                }
            });
        });
    }

    const colorOptions = document.querySelectorAll('.color-option');
    if (colorOptions.length > 0 && mainProductImage) {
        colorOptions.forEach((color) => {
            color.addEventListener('click', function () {
                colorOptions.forEach((item) => item.classList.remove('active'));
                this.classList.add('active');
                mainProductImage.src = this.dataset.image;
            });
        });
    }

    const clampQuantity = () => {
        let quantity = parseInt($quantityInput.val(), 10) || 1;
        if (quantity < 1) {
            quantity = 1;
        }

        const exactVariant = getExactSelectedVariant();
        if (exactVariant && Number(exactVariant.stock) > 0 && quantity > Number(exactVariant.stock)) {
            quantity = Number(exactVariant.stock);
        }

        $quantityInput.val(quantity);
    };

    $('#btn-increase').on('click', function () {
        $quantityInput.val((parseInt($quantityInput.val(), 10) || 1) + 1);
        clampQuantity();
    });

    $('#btn-decrease').on('click', function () {
        $quantityInput.val(Math.max(1, (parseInt($quantityInput.val(), 10) || 1) - 1));
        clampQuantity();
    });

    $quantityInput.on('change', clampQuantity);

    $(document).on('click', '.variant-option', function () {
        const $option = $(this);
        if ($option.hasClass('disabled')) {
            return;
        }

        const attributeId = String($option.data('attribute'));
        const valueId = String($option.data('value'));
        const isAlreadyActive = $option.hasClass('active');

        $(`.variant-option[data-attribute="${attributeId}"]`).removeClass('active border-red-500');

        if (isAlreadyActive) {
            delete selectedAttributes[attributeId];
        } else {
            selectedAttributes[attributeId] = valueId;
            $option.addClass('active border-red-500');
        }

        updatePurchaseState();
    });

    $('.cta-button').on('click', function () {
        const type = $(this).data('btn-type');
        const quantity = parseInt($quantityInput.val(), 10) || 1;
        const exactVariant = getExactSelectedVariant();

        if (hasVariants) {
            if (Object.keys(selectedAttributes).length !== allAttributeIds.length) {
                showToast('Vui long chon day du phien ban san pham.', 'error');
                return;
            }

            if (!exactVariant) {
                showToast('Khong tim thay phien ban phu hop.', 'error');
                return;
            }

            if (Number(exactVariant.stock) <= 0) {
                showToast('Phien ban ban chon hien da het hang.', 'error');
                return;
            }
        } else if (product.is_out_of_stock) {
            showToast('San pham hien da het hang.', 'error');
            return;
        }

        const data = {
            product_id: product.id,
            quantity: quantity,
        };

        if (exactVariant) {
            data.product_variant_id = exactVariant.id;
        }

        const isBuyNow = type === 'buy-now';

        callAjax('/cart/add', 'POST', data,
            function (response) {
                if (response.status) {
                    if (isBuyNow) {
                        window.location.href = '/checkout';
                        return;
                    }

                    showToast('Da them vao gio hang!', 'success');
                    const cartCount = document.querySelector('.cart-count');
                    if (cartCount) {
                        cartCount.textContent = response.total;
                        cartCount.classList.remove('hidden');
                        cartCount.style.display = 'flex';
                    }
                } else {
                    showToast(response.message || 'Khong the them vao gio hang', 'error');
                }
            },
            function (xhr) {
                if (xhr.status === 401) {
                    const subtitle = isBuyNow
                        ? 'Dang nhap de mua hang va thanh toan'
                        : 'Dang nhap de them san pham vao gio hang';

                    window.dispatchEvent(new CustomEvent('open-auth-modal', {
                        detail: {
                            tab: 'login',
                            subtitle: subtitle,
                            redirectTo: isBuyNow ? '/checkout' : window.location.href,
                        },
                    }));

                    return;
                }

                const response = xhr.responseJSON || {};
                showToast(response.message || 'Co loi xay ra, vui long thu lai', 'error');
            },
            csrfToken
        );
    });

    updatePurchaseState();
});
