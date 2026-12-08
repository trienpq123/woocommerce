$('#form-filters').on('submit', function (e) {
    e.preventDefault();
    const query = handleUpdateFilters();
    const form_action = $(this).attr('action');
    window.location.href = form_action + (query ? '?' + query : '');
});

const handleUpdateFilters = () => {
    let params = [];
    const form = $('#form-filters');
    const stock_status = form.find('input[name="stock_status"]:checked');
    const condition = form.find('input[name="condition"]:checked');

    if (stock_status.length > 0) {
        const stockStatusParams = stock_status.map(function() {
            return $(this).val();
        }).get().join(',');
        params.push('stock_status=' + stockStatusParams);
    }

    if (condition.length > 0) {
        const conditionParams = condition.map(function() {
            return $(this).val();
        }).get().join(',');
        params.push('condition=' + conditionParams);
    }

    return  params.join('&');
};

// check params
const handleCheckParams = () => {
    const params = new URLSearchParams(window.location.search);
    const stock_status = params.get('stock_status');
    const condition = params.get('condition');
    if (stock_status) {
        const stockStatusArray = stock_status.split(',');
        $('#form-filters input[name="stock_status"]').filter(function() {
            if(stockStatusArray.includes($(this).val())) {
                $(this).parent().addClass('text-red-600');
                $(this).prop('checked', true);
            }
        });
    }

    if (condition) {
        const conditionArray = condition.split(',');
        $('#form-filters input[name="condition"]').filter(function() {
            if(conditionArray.includes($(this).val())) {
                $(this).parent().addClass('text-red-600');
                $(this).prop('checked', true);
            }
        });
    }

    // check has filter then show button reset
    if (stock_status || condition) {
        $('.filters-apply').show();
    } else {
        $('.filters-apply').hide();
    }
};

handleCheckParams();

// toggle filter
$('.btn-filter').on('click', function() {
    $('.filters').removeClass('top-[100%]');
    $('.filters').removeClass('h-fit');
    $('.filters').addClass('h-[calc(100vh-22rem)]');
    $('.filters').addClass('bottom-0');
    $('.filters').addClass('left-0');
    $('.filters').addClass('right-0');
});

// close filter
$('.close-filter').on('click', function() {
    $('.filters').removeClass('bottom-0');
    $('.filters').addClass('top-[100%]');
    $('.filters').addClass('h-fit');
    $('.filters').removeClass('h-[calc(100vh-22rem)]');
});

