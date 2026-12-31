<dialog class="cp-place-crop-dialog cp-crop-v2" data-place-crop aria-labelledby="place-crop-title">
    <header class="cp-crop-head">
        <span class="cp-crop-head-ico" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M6 2v14a2 2 0 0 0 2 2h14"/><path d="M18 22V8a2 2 0 0 0-2-2H2"/></svg>
        </span>
        <div>
            <h2 id="place-crop-title">Chọn góc hiển thị</h2>
            <p>Kéo ảnh hoặc dùng phím mũi tên để điều chỉnh</p>
        </div>
    </header>
    <div class="cp-crop-stage">
        <div class="cp-crop-frame">
            <canvas width="640" height="640" tabindex="0" aria-label="Kéo ảnh để chọn góc hiển thị"></canvas>
            <span class="cp-crop-grid" aria-hidden="true"></span>
        </div>
    </div>
    <div class="cp-crop-controls">
        <div class="cp-crop-zoom-head">
            <label for="place-crop-zoom-input">Thu nhỏ / Phóng to</label>
            <output class="cp-crop-zoom-val" data-crop-zoom-val>100%</output>
        </div>
        <div class="cp-crop-zoom-bar">
            <button type="button" class="cp-crop-z-btn" data-crop-zoom-out aria-label="Thu nhỏ">−</button>
            <input id="place-crop-zoom-input" type="range" min="1" max="3" step="0.01" value="1" aria-label="Thu nhỏ hoặc phóng to ảnh" data-crop-zoom>
            <button type="button" class="cp-crop-z-btn" data-crop-zoom-in aria-label="Phóng to">+</button>
        </div>
        <p class="cp-crop-feedback" role="status" data-crop-feedback></p>
    </div>
    <footer class="cp-crop-foot">
        <button type="button" class="cp-crop-btn is-cancel" data-crop-cancel>Hủy</button>
        <button type="button" class="cp-crop-btn is-save" data-crop-apply>Dùng góc này</button>
    </footer>
</dialog>
