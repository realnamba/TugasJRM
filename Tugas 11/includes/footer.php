            <footer class="site-footer">
                <p>ArsipKarya &mdash; Ruang Penyimpanan &amp; Manajemen Aset Digital</p>
            </footer>
        </main>
    </div>
</div>

<div class="modal-overlay" id="previewModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="previewModalTitle">
    <div class="modal-card modal-preview-card">
        <div class="modal-header">
            <div>
                <span class="badge" id="previewModalCategory">Berkas</span>
                <h3 id="previewModalTitle">Pratinjau Aset</h3>
            </div>
            <button type="button" class="modal-close-btn" id="previewModalClose" aria-label="Tutup pratinjau">✕</button>
        </div>
        <div class="modal-body">
            <div class="preview-stage" id="previewModalStage"></div>
            <div class="preview-details">
                <p class="preview-description" id="previewModalDesc"></p>
                <div class="preview-meta-grid">
                    <div><span>Ukuran</span><strong id="previewModalSize">-</strong></div>
                    <div><span>Tanggal Unggah</span><strong id="previewModalDate">-</strong></div>
                    <div><span>Nama Asli</span><strong id="previewModalOriginal">-</strong></div>
                </div>
                <div class="tag-list" id="previewModalTags"></div>
            </div>
        </div>
        <div class="modal-footer">
            <a href="#" class="btn btn-secondary" id="previewModalDownload" download>Unduh Berkas</a>
            <a href="#" class="btn btn-primary" id="previewModalEdit">Ubah Metadata</a>
        </div>
    </div>
</div>

<div class="modal-overlay" id="deleteModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
    <div class="modal-card modal-confirm-card">
        <div class="modal-header">
            <h3 id="deleteModalTitle">Hapus Aset?</h3>
            <button type="button" class="modal-close-btn" id="deleteModalClose" aria-label="Batal">✕</button>
        </div>
        <div class="modal-body">
            <p>Anda akan menghapus aset <strong id="deleteModalAssetName">ini</strong> secara permanen dari katalog dan penyimpanan server. Tindakan ini tidak dapat dibatalkan.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" id="deleteModalCancel">Batal</button>
            <form action="delete.php" method="POST" id="deleteModalForm">
                <input type="hidden" name="id" id="deleteModalId" value="">
                <input type="hidden" name="redirect" id="deleteModalRedirect" value="list.php">
                <button type="submit" class="btn btn-danger">Ya, Hapus Permanen</button>
            </form>
        </div>
    </div>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>
