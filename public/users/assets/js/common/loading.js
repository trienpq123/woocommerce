const loading = function (status) {
    if (status) {
        $('#loading').removeClass('hidden');
    } else {
        $('#loading').addClass('hidden');
    }
}