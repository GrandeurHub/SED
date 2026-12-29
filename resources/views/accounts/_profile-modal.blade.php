{{-- Pop-up that shows the profile of the account whose name was clicked --}}
<div class="modal" id="account-profile-modal" hidden>
    <div class="modal__backdrop" data-modal-close></div>
    <div class="modal__dialog" role="dialog" aria-modal="true" aria-labelledby="account-profile-title">
        <div class="modal__head">
            <h3 id="account-profile-title">Profile</h3>
            <button type="button" class="icon-btn" data-modal-close aria-label="Close"><x-icon name="x" /></button>
        </div>
        <div class="account-profile" data-account-profile-body></div>
    </div>
</div>
