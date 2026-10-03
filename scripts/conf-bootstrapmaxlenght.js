$(document).ready(function () {
    $('.maxlength-input, textarea[maxlength]').maxlength({
        alwaysShow: false,
        warningClass: "badge badge-info",
        limitReachedClass: "badge badge-warning",
        placement: 'top',
        validate: true
    });
});
