/**
 * avatar-upload.js
 *
 * Client-side profile photo upload engine.
 * Features:
 *   - Drag-and-drop file selection
 *   - Click-to-browse file selection
 *   - Client-side validation (size, type)
 *   - Live image preview via FileReader API
 *   - AJAX upload via XMLHttpRequest (progress tracking)
 *   - Upload status feedback (processing, success, error)
 *   - CSRF token sent via X-CSRF-Token header
 *   - Graceful degradation: works without JS (form fallback)
 */

(function () {
    'use strict';

    // ── DOM References ──────────────────────────────────────────────────────
    const dropZone    = document.getElementById('drop-zone');
    const fileInput   = document.getElementById('avatar-input');
    const preview     = document.getElementById('avatar-image');
    const placeholder = document.getElementById('avatar-placeholder');
    const statusEl    = document.getElementById('upload-status');
    const actionsEl   = document.getElementById('upload-actions');
    const confirmBtn  = document.getElementById('btn-upload-confirm');
    const cancelBtn   = document.getElementById('btn-upload-cancel');
    const deleteBtn   = document.getElementById('btn-delete-photo');
    const csrfToken   = document.getElementById('csrf-token')?.value || '';

    if (!dropZone || !fileInput) return;

    // ── Configuration ───────────────────────────────────────────────────────
    const CONFIG = {
        maxBytes:       2 * 1024 * 1024,   // 2 MB
        allowedTypes:   ['image/jpeg', 'image/png'],
        allowedExts:    ['.jpg', '.jpeg', '.png'],
        uploadUrl:      '/?route=avatar-upload',
        deleteUrl:      '/?route=avatar-delete',
        uploadTimeout:  30000,              // 30 seconds
    };

    let selectedFile = null;

    // ── Drop Zone: Click to Browse ──────────────────────────────────────────
    dropZone.addEventListener('click', function () {
        fileInput.click();
    });

    dropZone.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            fileInput.click();
        }
    });

    // ── Drop Zone: Drag Events ──────────────────────────────────────────────
    ['dragenter', 'dragover'].forEach(function (eventName) {
        dropZone.addEventListener(eventName, function (e) {
            e.preventDefault();
            e.stopPropagation();
            dropZone.classList.add('drag-over');
        });
    });

    ['dragleave', 'drop'].forEach(function (eventName) {
        dropZone.addEventListener(eventName, function (e) {
            e.preventDefault();
            e.stopPropagation();
            dropZone.classList.remove('drag-over');
        });
    });

    dropZone.addEventListener('drop', function (e) {
        var files = e.dataTransfer.files;
        if (files.length > 0) {
            handleFileSelection(files[0]);
        }
    });

    // ── File Input Change ───────────────────────────────────────────────────
    fileInput.addEventListener('change', function () {
        if (fileInput.files.length > 0) {
            handleFileSelection(fileInput.files[0]);
        }
    });

    // ── Client-Side Validation & Preview ────────────────────────────────────
    function handleFileSelection(file) {
        clearStatus();

        // Validate file type (MIME)
        if (!CONFIG.allowedTypes.includes(file.type)) {
            showStatus('Invalid file type. Please select a JPEG or PNG image.', 'error');
            return;
        }

        // Validate file extension (belt and suspenders)
        var ext = '.' + file.name.split('.').pop().toLowerCase();
        if (!CONFIG.allowedExts.includes(ext)) {
            showStatus('Invalid file extension. Only .jpg, .jpeg, and .png are allowed.', 'error');
            return;
        }

        // Validate file size
        if (file.size > CONFIG.maxBytes) {
            var sizeMB = (file.size / 1024 / 1024).toFixed(1);
            showStatus('File too large (' + sizeMB + ' MB). Maximum allowed: 2 MB.', 'error');
            return;
        }

        if (file.size === 0) {
            showStatus('Selected file is empty.', 'error');
            return;
        }

        selectedFile = file;

        // Generate local preview via FileReader (no server round-trip needed)
        var reader = new FileReader();
        reader.onload = function (e) {
            if (preview) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
            if (placeholder) {
                placeholder.style.display = 'none';
            }
        };
        reader.onerror = function () {
            showStatus('Failed to read file for preview.', 'error');
        };
        reader.readAsDataURL(file);

        // Show action buttons
        showActions();
        showStatus('Ready to upload: ' + file.name + ' (' + formatBytes(file.size) + ')', 'info');
    }

    // ── Upload Confirmation ─────────────────────────────────────────────────
    confirmBtn.addEventListener('click', function () {
        if (!selectedFile) return;
        uploadFile(selectedFile);
    });

    // ── Cancel Button ───────────────────────────────────────────────────────
    cancelBtn.addEventListener('click', function () {
        resetSelection();
    });

    // ── AJAX Upload ─────────────────────────────────────────────────────────
    function uploadFile(file) {
        // Disable buttons and show loading state
        confirmBtn.disabled = true;
        confirmBtn.querySelector('.btn-text').style.display = 'none';
        confirmBtn.querySelector('.btn-loading').style.display = 'inline-flex';
        cancelBtn.disabled = true;
        showStatus('Processing your photo...', 'info');

        var formData = new FormData();
        formData.append('avatar', file, file.name);
        formData.append('csrf_token', csrfToken);

        var xhr = new XMLHttpRequest();
        xhr.open('POST', CONFIG.uploadUrl, true);

        // CSRF header (belt and suspenders — token is also in form data)
        xhr.setRequestHeader('X-CSRF-Token', csrfToken);

        // Timeout safety
        xhr.timeout = CONFIG.uploadTimeout;

        // ── Upload Progress ─────────────────────────────────────────────
        xhr.upload.addEventListener('progress', function (e) {
            if (e.lengthComputable) {
                var pct = Math.round((e.loaded / e.total) * 100);
                showStatus('Uploading... ' + pct + '%', 'info');
            }
        });

        // ── Upload Complete ─────────────────────────────────────────────
        xhr.addEventListener('load', function () {
            var response;
            try {
                response = JSON.parse(xhr.responseText);
            } catch (err) {
                showStatus('Invalid server response. Please try again.', 'error');
                resetUploadUI();
                return;
            }

            if (xhr.status === 200 && response.success) {
                // Success — update the preview with the server-processed image
                if (preview && response.avatar_url) {
                    preview.src = response.avatar_url;
                    preview.style.display = 'block';
                }
                if (placeholder) {
                    placeholder.style.display = 'none';
                }
                showStatus(response.message || 'Photo uploaded successfully!', 'success');
                resetSelection();

                // Refresh the page after a short delay to update all avatars
                setTimeout(function () {
                    window.location.reload();
                }, 1500);
            } else {
                showStatus(response.error || 'Upload failed. Please try again.', 'error');
                resetUploadUI();
            }
        });

        // ── Network Error ───────────────────────────────────────────────
        xhr.addEventListener('error', function () {
            showStatus('Network error. Please check your connection and try again.', 'error');
            resetUploadUI();
        });

        // ── Timeout ─────────────────────────────────────────────────────
        xhr.addEventListener('timeout', function () {
            showStatus('Upload timed out. The file may be too large for your connection.', 'error');
            resetUploadUI();
        });

        // ── Abort ───────────────────────────────────────────────────────
        xhr.addEventListener('abort', function () {
            showStatus('Upload cancelled.', 'info');
            resetUploadUI();
        });

        xhr.send(formData);
    }

    // ── Delete Photo ────────────────────────────────────────────────────────
    if (deleteBtn) {
        deleteBtn.addEventListener('click', function () {
            if (!confirm('Are you sure you want to remove your profile photo?')) return;

            deleteBtn.disabled = true;
            deleteBtn.textContent = 'Removing...';

            fetch(CONFIG.deleteUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({ csrf_token: csrfToken }),
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.success) {
                    if (preview) {
                        preview.src = '';
                        preview.style.display = 'none';
                    }
                    if (placeholder) {
                        placeholder.style.display = 'flex';
                    }
                    deleteBtn.style.display = 'none';
                    showStatus(data.message || 'Photo removed.', 'success');
                } else {
                    showStatus(data.error || 'Failed to remove photo.', 'error');
                    deleteBtn.disabled = false;
                    deleteBtn.textContent = 'Remove Photo';
                }
            })
            .catch(function () {
                showStatus('Network error while removing photo.', 'error');
                deleteBtn.disabled = false;
                deleteBtn.textContent = 'Remove Photo';
            });
        });
    }

    // ── UI Helpers ──────────────────────────────────────────────────────────
    function showStatus(message, type) {
        if (!statusEl) return;
        statusEl.textContent = message;
        statusEl.className = 'avatar-upload-status status-' + type;
        statusEl.style.display = 'block';
    }

    function clearStatus() {
        if (statusEl) {
            statusEl.textContent = '';
            statusEl.className = 'avatar-upload-status';
            statusEl.style.display = 'none';
        }
    }

    function showActions() {
        if (actionsEl) {
            actionsEl.style.display = 'flex';
        }
    }

    function resetSelection() {
        selectedFile = null;
        fileInput.value = '';
        clearStatus();
        if (actionsEl) {
            actionsEl.style.display = 'none';
        }
    }

    function resetUploadUI() {
        if (confirmBtn) {
            confirmBtn.disabled = false;
            confirmBtn.querySelector('.btn-text').style.display = 'inline';
            confirmBtn.querySelector('.btn-loading').style.display = 'none';
        }
        if (cancelBtn) {
            cancelBtn.disabled = false;
        }
    }

    function formatBytes(bytes) {
        if (bytes === 0) return '0 B';
        var units = ['B', 'KB', 'MB', 'GB'];
        var i = Math.floor(Math.log(bytes) / Math.log(1024));
        return (bytes / Math.pow(1024, i)).toFixed(1) + ' ' + units[i];
    }

})();
