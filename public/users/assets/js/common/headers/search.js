$(document).ready(function() {
    let timeout;
    // search product on blur
    $('.head-search input[name="query"]').on('keyup', async function() {
        const query = $(this).val();
        // search disblock
        $('.head-search .results').removeClass('hidden');
        handleSearch(query);
    });

    const handleSearch = async function(query = '') {
        clearTimeout(timeout);
        // search product
        timeout = setTimeout(async () => {
            let products = await searchProduct(query);
            console.log(products);
            if(!products.length) {
                $('#search-results .products').html(notFoundProduct());
            } else {
                let products_html = await renderProducts(products);
                if(products.length > 5) {
                products_html += await renderShowMore();
            }
            $('#search-results .products').html(products_html);
        }}, 300);
        $('#search-results').removeClass('hidden');
    }

    const renderShowMore = async function() {
        return `
            <li>
                <a href="" class="block hover:bg-gray-50 p-2 rounded-md transition-colors">
                    <div class="flex items-center space-x-2 justify-center text-red-600">
                        <div>
                            <p class="font-semibold">Xem thêm</p>
                        </div>
                    </div>
                </a>
            </li>`;
    };

    const renderProducts = async function(products = []) {
        let product_html = '';
        if(products.length > 10) {
            products = products.slice(0, 10);
        }
        // case product found
        products.forEach(product => {
            product_html += `
                <li>
                    <a href="/product/${product.slug}" class="block hover:bg-gray-50 p-2 rounded-md transition-colors">
                        <div class="flex items-center space-x-2">
                            <img src="${product.image[0]}" alt="Product Image" class="w-12 h-12 object-cover">
                                <div class="product-info">
                                    <p class="font-semibold">${product.name}</p>
                                    ${renderPrice(product)}
                                </div>
                        </div>
                    </a>
                </li>`;
            });

        return product_html;
    };

    const renderPrice = function(product) {
        let price_html = '';
        if(product.sale_price && product.sale_price > 0) {
            price_html = `
                <div class="price">
                    <span class="text-red-600 font-semibold">${product.sale_price}</span>
                    <span class="line-through font-semibold text-gray-600 text-sm">${product.price}</span>
                </div>`;
        } else {
            price_html = `<div class="price"><span class="font-semibold text-gray-600">${product.price}</span></div>`;
        }

        return price_html;
    };

    const notFoundProduct = function() {
        return `<li><p class="text-center">Không tìm thấy sản phẩm</p></li>`;
    };

    // outblur or input then hidden results
    $('.head-search input[name="query"]').on('focusout', function() {
        setTimeout(() => {
            $('#search-results').addClass('hidden');
        }, 200);
    });

    const searchProduct = async function(query = '') {
        let ob_products = [];
        let url = '/api/products';
        if(query) {
            url += '?s=' + query;
        }
        await $.ajax({
            url: url,
            type: 'GET',
            success: (response) => {
                if(response.status == 200) {
                    ob_products = response.data;
                }
            },
            error: (error) => {
                console.log(error);
            }
        });

        return ob_products;
    }
});