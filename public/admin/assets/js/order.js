$(document).ready(function () {
  
    const getProducts = (search) => {
        // $.ajax({
        //     url: routes,
        //     type: 'GET',
        //     data: {
        //         search: search
        //     },
        //     success: function (response) {
        //         console.log(response);
        //     }
        // });
        // create array product example
        const products = [
            {
                id: 1,
                name: 'Product 1',
                price: 100000,
                image: 'https://via.placeholder.com/150'
            },
            {
                id: 2,
                name: 'Product 2',
                price: 200000,
                image: 'https://via.placeholder.com/150'
            },
            {
                id: 3,
                name: 'Product 3',
                price: 300000,
                image: 'https://via.placeholder.com/150'
            }
        ];
        return products;
    }

    const renderProducts = (products) => {
        // get id product has ready in table order
        const ids = [];
        $('#order-table tbody tr').each(function () {
            ids.push($(this).data('id'));
        });
        let html = '';
        if(products.length < 1) {
            html = `<li class="disabled">
                        <div class="product-item d-flex align-items-center">
                            <div class="product-info">
                                <h4>No data</h4>
                            </div>
                        </div>
                    </li>`;

            return html;
        }

        products.forEach(product => {
            if(ids.includes(product.id)) {
                return;
            }
            html += `
                <li data-id="${product.id}" data-price="${product.price}" data-name="${product.name}" data-image="${product.image}">
                <div class="product-item d-flex align-items-center">
                    <div class="product-image">
                        <img src="${product.image}" alt="${product.name}">
                    </div>
                    <div class="product-info">
                        <h4>${product.name}</h4>
                        <p data-price="${product.price}">${product.price}</p>
                    </div>
                </div>

                </li>
            `;
        });

        return html;
    }

    // search product
    const searchProduct = () => {
        const search = $('#search_product').val();
        const products = getProducts(search);
        const html = renderProducts(products);
        $('#product_list ul').html(html);
        $('#product_list').removeClass('d-none');
    }

    // on selectout input
    $('#search_product').on('click', function () {
        searchProduct();
    });

    // outinput
    $('#search_product').on('blur', function () {
        setTimeout(() => {
            $('#product_list').addClass('d-none');
        }, 200);
    });

    // on click product item
    $(document).on('click', '#product_list ul li', function () {
        if(!$(this).hasClass('disabled')) {
            selectProduct($(this));
            calculateTotal();
        }
    });

    // select product
    const selectProduct = (product) => {
        const html = buildProductRow(product);            
        $('#order-table tbody').append(html);
    } 

    // build product row
    const buildProductRow = (product) => {
        const row = $('#order-table tbody');
        if(!row.find('tr [data-id="' + product.data('id') + '"]').length > 0) {
            // remove element nodata
            removeNoData();
        }
        const id = product.data('id');
        const name = product.data('name');
        const price = product.data('price');
        const image = product.data('image');
        const quantity = 1;
        const html = `
                <tr data-id="${id}">
                    <td>
                        <img src="${image}" alt="${name}">
                    </td>
                    <td>${name}</td>
                    <td data-price="${price}">${formatPrice(price)}</td>
                    <td>
                        <div class="quantity input-group bootstrap-touchspin bootstrap-touchspin-injected">
                            <span class="input-group-btn input-group-prepend">
                                <button type="button" class="btn btn-gradient-primary bootstrap-touchspin-down btn-minus">-</button>
                            </span>
                            <input type="number" class="form-control" name="products[${id}][quantity]" min="1" value="1">
                            <span class="input-group-btn input-group-append">
                                <button type="button" class="btn btn-gradient-primary bootstrap-touchspin-up btn-plus">+</button>
                            </span>
                        </div>
                    </td>
                    <td data-price="${price}">${formatPrice(price)}</td>
                    <td>
                        <button type="button" class="btn btn-danger"><i class="dripicons-trash"></i></button>
                    </td>
                    <input type="hidden" name="products[${id}][id]" value="${id}">
                    <input type="hidden" name="products[${id}][name]" value="${name}">
                    <input type="hidden" name="products[${id}][price]" value="${price}">
                </tr>
            `;

        return html;
    }

    // remove product in table order
    $(document).on('click', '#order-table tbody tr td button.btn-danger', function () {
        $(this).parent().parent().remove();
        if(!hasData()) {
            $('#order-table tbody').append('<tr class="nodata"><td colspan="6" class="text-center">No data</td></tr>');
        }
    });

    // has data in table order
    const hasData = () => {
        return $('#order-table tbody tr').length > 0;
    };

    // remove no data in table order
    const removeNoData = () => {
        $('#order-table tbody').find('tr.nodata').remove();
    };

    // update sub total
    const updateSubTotal = (tr) => {
        const price = tr.find('td:nth-child(3)').data('price');
        const quantity = tr.find('td:nth-child(4) input').val();
        let subTotal = parseInt(price) * parseInt(quantity);

        tr.find('td:nth-child(5)').text(formatPrice(subTotal));
        tr.find('td:nth-child(5)').data('price', subTotal);
        calculateTotal();
    };

    // minus quantity
    $(document).on('click', '#order-table tbody tr td button.btn-minus', function () {
        const tr = $(this).parent().parent().parent().parent();
        const input = $(this).parent().parent().find('input');
        let value = parseInt(input.val());
        if(value > 1) {
            value--;
            input.val(value);
            updateSubTotal(tr);
        }
    });

    // input change
    $(document).on('change', '#order-table tbody tr td input', function () {
        const tr = $(this).parent().parent().parent().parent();
        updateSubTotal(tr);
    });
    
    // plus quantity
    $(document).on('click', '#order-table tbody tr td button.btn-plus', function () {
        const tr = $(this).parent().parent().parent().parent();
        console.log(tr);
        const input = $(this).parent().parent().find('input');
        let value = parseInt(input.val());
        value++;
        input.val(value);
        updateSubTotal(tr);
    });

    // format price
    const formatPrice = (price) => {
        return price.toLocaleString(
            'vi-VN', 
            {
                style: 'currency', currency: 'VND'
            },
        );
    };

    // calculate total price
    const calculateTotal = () => {
        let total = 0;
        $('#order-table tbody tr').each(function () {
            total += parseInt($(this).find('td:nth-child(5)').data('price'));
        });
        console.log(total);
        let price = formatPrice(total);
        console.log(price);
        $('#total span b').text(price);
        console.log($('#total span b').text());
        // set value input total
        $('#total-input').val(total);
    };
});
