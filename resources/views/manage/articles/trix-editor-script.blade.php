<link rel="stylesheet" href="https://unpkg.com/trix@2.0.0/dist/trix.css">
<script src="https://unpkg.com/trix@2.0.0/dist/trix.umd.min.js"></script>

<style>
    /* Trix Editor Container - Dark Theme */
    trix-editor {
        min-height: 400px;
        max-height: 1000px;
        overflow-y: auto;
        border: 1px solid #3a3a3a !important;
        border-radius: 4px;
        padding: 10px;
        background-color: #1a1a1a !important;
        color: #e0e0e0 !important;
    }

    /* Trix Toolbar - Dark Theme */
    trix-toolbar {
        background-color: #2a2a2a !important;
        border: 1px solid #3a3a3a !important;
        border-radius: 4px 4px 0 0 !important;
        padding: 10px !important;
    }

    trix-toolbar .trix-button-group {
        background-color: transparent !important;
        border: none !important;
        margin-bottom: 0 !important;
    }

    trix-toolbar .trix-button {
        background-color: #3a3a3a !important;
        border: 1px solid #4a4a4a !important;
        color: #ffffff !important;
        padding: 5px 10px !important;
        margin: 0 2px !important;
        border-radius: 3px !important;
        cursor: pointer !important;
        font-size: 14px !important;
        height: auto !important;
        width: auto !important;
        min-width: 32px !important;
    }

    trix-toolbar .trix-button:hover {
        background-color: #4a4a4a !important;
        border-color: #5a5a5a !important;
    }

    trix-toolbar .trix-button.trix-active {
        background-color: #007bff !important;
        color: white !important;
        border-color: #007bff !important;
    }

    trix-toolbar .trix-button--icon::before {
        opacity: 1 !important;
        background-color: currentColor !important;
    }

    trix-toolbar .trix-dialogs {
        background-color: #2a2a2a !important;
        border: 1px solid #3a3a3a !important;
    }

    trix-toolbar .trix-dialog {
        background-color: #2a2a2a !important;
        color: #e0e0e0 !important;
    }

    trix-toolbar .trix-dialog input[type="url"],
    trix-toolbar .trix-dialog input[type="text"] {
        background-color: #1a1a1a !important;
        color: #e0e0e0 !important;
        border: 1px solid #3a3a3a !important;
    }

    trix-toolbar .trix-dialog__link-fields input {
        background-color: #1a1a1a !important;
        color: #e0e0e0 !important;
        border: 1px solid #3a3a3a !important;
    }

    /* Form Styles - Dark Theme */
    .form-group {
        margin-bottom: 1.5rem;
    }
    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: #e0e0e0;
    }
    .form-control, input[type="text"], input[type="datetime-local"],
    input[type="file"], select, textarea {
        width: 100%;
        padding: 0.5rem;
        border: 1px solid #3a3a3a;
        border-radius: 4px;
        background-color: #1a1a1a !important;
        color: #e0e0e0 !important;
    }
    .form-control:focus, input:focus, select:focus, textarea:focus {
        outline: none;
        border-color: #007bff;
        background-color: #1a1a1a !important;
    }
    input[type="checkbox"] {
        width: auto;
        margin-right: 0.5rem;
    }
    .btn {
        padding: 0.5rem 1rem;
        margin-right: 0.5rem;
        border: none;
        border-radius: 4px;
        cursor: pointer;
    }
    .btn-primary {
        background-color: #007bff;
        color: white;
    }
    .btn-secondary {
        background-color: #3a3a3a;
        color: #e0e0e0;
        border: 1px solid #4a4a4a;
    }
    .btn-info {
        background-color: #17a2b8;
        color: white;
    }
    .alert {
        padding: 1rem;
        margin-bottom: 1rem;
        border-radius: 4px;
    }
    .alert-danger {
        background-color: #5a1a1a;
        color: #ffaaaa;
        border: 1px solid #8a2a2a;
    }
    h2 {
        color: #e0e0e0;
        margin-bottom: 1.5rem;
    }
    small {
        color: #999;
    }
</style>

<script>
    // Handle image uploads in Trix editor
    document.addEventListener('trix-attachment-add', function(event) {
        if (event.attachment.file) {
            uploadImage(event.attachment);
        }
    });

    function uploadImage(attachment) {
        const file = attachment.file;
        const formData = new FormData();
        formData.append('file', file);

        // Get CSRF token
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                      document.querySelector('input[name="_token"]')?.value;

        fetch('{{ route("manage.articles.upload-image") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            attachment.setAttributes({
                url: data.url,
                href: data.url
            });
        })
        .catch(error => {
            console.error('Error uploading image:', error);
            alert('Ошибка при загрузке изображения');
        });
    }
</script>
