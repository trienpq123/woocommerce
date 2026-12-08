const ajax = async (
    url,
    type,
    data = {},
    successCallback = null,
    errorCallback = null
) => {
    return $.ajax({
        headers: {
            "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
        },
        url: url,
        type: type,
        data: data,
        success: async function (response) {
            if (response?.message) {
                toastr.success(response.message);
            }
            if (successCallback !== null) {
                successCallback(response);
            }
        },
        error: async function (response) {
            if (errorCallback !== null) {
                errorCallback(response);
            }

            toastr.error(response.statusText);
        },
    });
};
