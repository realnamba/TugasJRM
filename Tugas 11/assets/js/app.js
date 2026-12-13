document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('appSidebar');
    const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');

    function closeSidebar() {
        if (sidebar) {
            sidebar.classList.remove('is-open');
        }
        if (sidebarBackdrop) {
            sidebarBackdrop.classList.remove('is-open');
        }
    }

    if (sidebarToggleBtn && sidebar) {
        sidebarToggleBtn.addEventListener('click', function () {
            sidebar.classList.add('is-open');
            if (sidebarBackdrop) {
                sidebarBackdrop.classList.add('is-open');
            }
        });
    }

    if (sidebarCloseBtn) {
        sidebarCloseBtn.addEventListener('click', closeSidebar);
    }

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', closeSidebar);
    }

    const previewModal = document.getElementById('previewModal');
    const previewStage = document.getElementById('previewModalStage');
    const previewTitle = document.getElementById('previewModalTitle');
    const previewCategory = document.getElementById('previewModalCategory');
    const previewDesc = document.getElementById('previewModalDesc');
    const previewSize = document.getElementById('previewModalSize');
    const previewDate = document.getElementById('previewModalDate');
    const previewOriginal = document.getElementById('previewModalOriginal');
    const previewTags = document.getElementById('previewModalTags');
    const previewDownload = document.getElementById('previewModalDownload');
    const previewEdit = document.getElementById('previewModalEdit');
    const previewClose = document.getElementById('previewModalClose');

    function closePreviewModal() {
        if (!previewModal) {
            return;
        }
        previewModal.classList.remove('is-open');
        previewModal.setAttribute('aria-hidden', 'true');
        if (previewStage) {
            previewStage.innerHTML = '';
        }
    }

    function openPreviewModal(trigger) {
        if (!previewModal || !previewStage) {
            return;
        }

        const title = trigger.getAttribute('data-title') || 'Pratinjau Aset';
        const category = trigger.getAttribute('data-category') || 'document';
        const categoryLabel = trigger.getAttribute('data-category-label') || 'Berkas';
        const badgeClass = trigger.getAttribute('data-badge-class') || 'badge-document';
        const fileUrl = trigger.getAttribute('data-file-url') || '';
        const desc = trigger.getAttribute('data-desc') || 'Tidak ada deskripsi tambahan.';
        const size = trigger.getAttribute('data-size') || '-';
        const date = trigger.getAttribute('data-date') || '-';
        const original = trigger.getAttribute('data-original') || '-';
        const tagsRaw = trigger.getAttribute('data-tags') || '';
        const editUrl = trigger.getAttribute('data-edit-url') || '#';
        const isDemo = trigger.getAttribute('data-demo') === '1';

        previewTitle.textContent = title;
        previewCategory.textContent = categoryLabel;
        previewCategory.className = 'badge ' + badgeClass;
        previewDesc.textContent = desc.trim() !== '' ? desc : 'Tidak ada deskripsi tambahan.';
        previewSize.textContent = size;
        previewDate.textContent = date;
        previewOriginal.textContent = original;

        if (previewDownload) {
            previewDownload.href = fileUrl || '#';
            previewDownload.style.display = isDemo || !fileUrl ? 'none' : 'inline-flex';
        }
        if (previewEdit) {
            previewEdit.href = editUrl;
            previewEdit.style.display = isDemo ? 'none' : 'inline-flex';
        }

        previewTags.innerHTML = '';
        if (tagsRaw.trim() !== '') {
            tagsRaw.split(',').forEach(function (tag) {
                const trimmed = tag.trim();
                if (trimmed !== '') {
                    const chip = document.createElement('span');
                    chip.className = 'tag-chip';
                    chip.textContent = trimmed;
                    previewTags.appendChild(chip);
                }
            });
        }

        previewStage.innerHTML = '';
        if (isDemo && !fileUrl) {
            const box = document.createElement('div');
            box.className = 'asset-thumb-placeholder';
            box.innerHTML = '<div class="asset-thumb-icon">' + categoryLabel.toUpperCase() + '</div><span>Pratinjau contoh statis pada mode demo</span>';
            previewStage.appendChild(box);
        } else if (category === 'image') {
            const img = document.createElement('img');
            img.src = fileUrl;
            img.alt = title;
            previewStage.appendChild(img);
        } else if (category === 'video') {
            const video = document.createElement('video');
            video.src = fileUrl;
            video.controls = true;
            video.preload = 'metadata';
            previewStage.appendChild(video);
        } else if (category === 'audio') {
            const audio = document.createElement('audio');
            audio.src = fileUrl;
            audio.controls = true;
            previewStage.appendChild(audio);
        } else {
            const frame = document.createElement('iframe');
            frame.src = fileUrl;
            frame.title = title;
            previewStage.appendChild(frame);
        }

        previewModal.classList.add('is-open');
        previewModal.setAttribute('aria-hidden', 'false');
    }

    document.querySelectorAll('.js-preview-trigger').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (e.target.closest('.js-fav-toggle')) {
                return;
            }
            openPreviewModal(el);
        });
    });

    if (previewClose) {
        previewClose.addEventListener('click', closePreviewModal);
    }

    if (previewModal) {
        previewModal.addEventListener('click', function (e) {
            if (e.target === previewModal) {
                closePreviewModal();
            }
        });
    }

    const deleteModal = document.getElementById('deleteModal');
    const deleteAssetName = document.getElementById('deleteModalAssetName');
    const deleteIdInput = document.getElementById('deleteModalId');
    const deleteRedirectInput = document.getElementById('deleteModalRedirect');
    const deleteClose = document.getElementById('deleteModalClose');
    const deleteCancel = document.getElementById('deleteModalCancel');
    const deleteForm = document.getElementById('deleteModalForm');
    let demoCardToRemove = null;

    function closeDeleteModal() {
        if (!deleteModal) {
            return;
        }
        deleteModal.classList.remove('is-open');
        deleteModal.setAttribute('aria-hidden', 'true');
        demoCardToRemove = null;
    }

    document.querySelectorAll('.js-delete-trigger').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!deleteModal) {
                return;
            }
            const id = btn.getAttribute('data-id') || '';
            const title = btn.getAttribute('data-title') || 'aset ini';
            const redirect = btn.getAttribute('data-redirect') || 'list.php';
            const isDemo = btn.getAttribute('data-demo') === '1';

            if (deleteAssetName) {
                deleteAssetName.textContent = title;
            }
            if (deleteIdInput) {
                deleteIdInput.value = id;
            }
            if (deleteRedirectInput) {
                deleteRedirectInput.value = redirect;
            }

            demoCardToRemove = isDemo ? btn.closest('.asset-card') : null;
            deleteModal.classList.add('is-open');
            deleteModal.setAttribute('aria-hidden', 'false');
        });
    });

    if (deleteForm) {
        deleteForm.addEventListener('submit', function (e) {
            if (demoCardToRemove) {
                e.preventDefault();
                demoCardToRemove.remove();
                closeDeleteModal();
            }
        });
    }

    if (deleteClose) {
        deleteClose.addEventListener('click', closeDeleteModal);
    }
    if (deleteCancel) {
        deleteCancel.addEventListener('click', closeDeleteModal);
    }
    if (deleteModal) {
        deleteModal.addEventListener('click', function (e) {
            if (e.target === deleteModal) {
                closeDeleteModal();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closePreviewModal();
            closeDeleteModal();
            closeSidebar();
        }
    });

    const sidebarFavCount = document.getElementById('sidebarFavCount');

    document.querySelectorAll('.js-fav-toggle').forEach(function (btn) {
        btn.addEventListener('click', async function (e) {
            e.preventDefault();
            e.stopPropagation();

            const isDemo = btn.getAttribute('data-demo') === '1';
            if (isDemo) {
                const nowFav = !btn.classList.contains('is-favorite');
                btn.classList.toggle('is-favorite', nowFav);
                btn.setAttribute('aria-pressed', nowFav ? 'true' : 'false');
                if (sidebarFavCount) {
                    const current = parseInt(sidebarFavCount.textContent || '0', 10);
                    sidebarFavCount.textContent = String(Math.max(0, current + (nowFav ? 1 : -1)));
                }
                return;
            }

            const assetId = btn.getAttribute('data-id');
            if (!assetId) {
                return;
            }

            btn.disabled = true;
            try {
                const formData = new FormData();
                formData.append('id', assetId);

                const response = await fetch('favorite_toggle.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const result = await response.json();
                if (result && result.ok) {
                    const isFav = Boolean(result.is_favorite);
                    btn.classList.toggle('is-favorite', isFav);
                    btn.setAttribute('aria-pressed', isFav ? 'true' : 'false');
                    if (sidebarFavCount && typeof result.total_favorites === 'number') {
                        sidebarFavCount.textContent = String(result.total_favorites);
                    }
                }
            } catch (err) {
                console.error(err);
            } finally {
                btn.disabled = false;
            }
        });
    });

    const dropzone = document.getElementById('uploadDropzone');
    const fileInput = document.getElementById('assetFileInput');
    const previewBox = document.getElementById('uploadPreviewBox');

    function renderLocalFilePreview(file) {
        if (!previewBox || !file) {
            return;
        }
        const sizeKb = (file.size / 1024).toFixed(1) + ' KB';
        const sizeLabel = file.size >= 1048576 ? (file.size / 1048576).toFixed(2) + ' MB' : sizeKb;

        previewBox.innerHTML = '';
        const info = document.createElement('div');
        info.style.marginBottom = '10px';
        info.style.fontSize = '0.88rem';
        info.innerHTML = '<strong>Berkas dipilih:</strong> ' + file.name + ' (' + sizeLabel + ')';
        previewBox.appendChild(info);

        const objectUrl = URL.createObjectURL(file);
        if (file.type.startsWith('image/')) {
            const img = document.createElement('img');
            img.src = objectUrl;
            img.alt = file.name;
            img.style.maxHeight = '220px';
            img.style.borderRadius = '8px';
            previewBox.appendChild(img);
        } else if (file.type.startsWith('video/')) {
            const video = document.createElement('video');
            video.src = objectUrl;
            video.controls = true;
            video.style.maxHeight = '220px';
            video.style.borderRadius = '8px';
            previewBox.appendChild(video);
        } else if (file.type.startsWith('audio/')) {
            const audio = document.createElement('audio');
            audio.src = objectUrl;
            audio.controls = true;
            audio.style.width = '100%';
            previewBox.appendChild(audio);
        } else if (file.type === 'application/pdf') {
            const note = document.createElement('div');
            note.className = 'tag-chip';
            note.textContent = 'Dokumen PDF siap diunggah';
            previewBox.appendChild(note);
        }

        previewBox.classList.add('is-visible');
    }

    if (dropzone && fileInput) {
        dropzone.addEventListener('click', function () {
            fileInput.click();
        });

        dropzone.addEventListener('dragover', function (e) {
            e.preventDefault();
            dropzone.classList.add('is-dragover');
        });

        dropzone.addEventListener('dragleave', function () {
            dropzone.classList.remove('is-dragover');
        });

        dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            dropzone.classList.remove('is-dragover');
            if (e.dataTransfer && e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                renderLocalFilePreview(e.dataTransfer.files[0]);
            }
        });

        fileInput.addEventListener('change', function () {
            if (fileInput.files && fileInput.files.length > 0) {
                renderLocalFilePreview(fileInput.files[0]);
            }
        });
    }
});
