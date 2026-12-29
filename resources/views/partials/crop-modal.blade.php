{{-- Crop a profile photo before it is saved (used by My Profile and Account Management). --}}
<div class="modal modal--top" id="crop-modal" hidden>
    <div class="modal__backdrop" data-crop-cancel></div>
    <div class="modal__dialog modal__dialog--crop" role="dialog" aria-modal="true" aria-labelledby="crop-title">
        <div class="modal__head">
            <h3 id="crop-title">Crop your photo</h3>
            <button type="button" class="icon-btn" data-crop-cancel aria-label="Close"><x-icon name="x" /></button>
        </div>
        <p class="muted small">Drag the picture to move it and use the slider to zoom. The circle shows what will be used.</p>
        <div class="crop" data-crop-viewport>
            <img data-crop-image alt="" draggable="false">
            <div class="crop__mask"></div>
        </div>
        <label class="crop__zoom">
            <span class="sr-only">Zoom</span>
            <input type="range" min="1" max="4" step="0.01" value="1" data-crop-zoom aria-label="Zoom">
        </label>
        <div class="modal__foot">
            <button type="button" class="btn btn--ghost" data-crop-cancel>Cancel</button>
            <button type="button" class="btn btn--primary" data-crop-confirm>Crop &amp; save</button>
        </div>
    </div>
</div>
