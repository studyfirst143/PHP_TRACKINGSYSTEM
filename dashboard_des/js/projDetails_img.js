// BEFORE image preview
document.getElementById("beforeUpload").addEventListener("change", function() {
    const file = this.files[0];
    if (file) {
        document.getElementById("beforeImage").src = URL.createObjectURL(file);
    }
});

// AFTER image preview
document.getElementById("afterUpload").addEventListener("change", function() {
    const file = this.files[0];
    if (file) {
        document.getElementById("afterImage").src = URL.createObjectURL(file);
    }
});

function showPreview(src) {
    document.getElementById("previewImage").src = src;
    $("#imagePreviewModal").modal("show");
}

