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
    <div id="toast" class="toast hidden"></div>
    <script src="<?php echo $base; ?>/public/js/app.js?v=<?php echo PANEL_ASSET_VER; ?>"></script>
</body>
</html>