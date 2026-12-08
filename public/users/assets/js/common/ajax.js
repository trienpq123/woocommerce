export const callAjax = async (
    url,
    type,
    data = {},
    successCallback = null,
    errorCallback = null,
    token = null
) => {
    return $.ajax({
        headers: {
            'X-CSRF-TOKEN': token,
        },
        url: url,
        type: type,
        data: data,
        success: successCallback,
        error: errorCallback,
    });
};
