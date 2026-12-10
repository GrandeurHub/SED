<div class="modal modal--wide" id="preview-modal" hidden>
    <div class="modal__backdrop" data-modal-close></div>
    <div class="modal__dialog modal__dialog--preview" role="dialog" aria-modal="true" aria-labelledby="preview-title">
        <div class="modal__head">
            <h3 id="preview-title" data-preview-title>Preview</h3>
            <div class="modal__tools">
                <a class="btn btn--primary btn--sm" href="#" data-preview-download><x-icon name="download" /> Download</a>
                <button type="button" class="icon-btn" data-modal-close aria-label="Close"><x-icon name="x" /></button>
            </div>
        </div>
        <div class="preview" data-preview-body></div>
    </div>
</div>
