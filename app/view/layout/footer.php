</main>
    <div id="modal-overlay" class="modal-overlay hidden">
        <div class="modal">
            <div class="modal-head">
                <h3 id="modal-title">Title</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="generic-form" onsubmit="return genericSubmit(event)">
                    <div id="modal-fields"></div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="modal-submit">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div id="confirm-overlay" class="confirm-overlay hidden">
        <div class="confirm-card">
            <div class="confirm-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.8 2.4 17a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.8a2 2 0 0 0-3.4 0z"/></svg>
            </div>
            <div class="confirm-msg" id="confirm-msg"></div>
            <div class="confirm-actions">
                <button type="button" class="btn btn-secondary" id="confirm-cancel">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirm-ok">OK</button>
            </div>
        </div>
    </div>
    <div id="toast" class="toast hidden"></div>
    <script src="<?php echo $base; ?>/public/js/app.js?v=<?php echo PANEL_ASSET_VER; ?>"></script>
</body>
</html>