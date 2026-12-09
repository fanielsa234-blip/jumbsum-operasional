@props([
    'id' => 'confirm-delete-modal',
    'title' => 'Konfirmasi Hapus',
    'message' => 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.',
    'confirmText' => 'Ya, Hapus',
    'cancelText' => 'Batal',
])

<div id="{{ $id }}" class="js-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title">
    <div class="js-modal-dialog js-stack">
        <div class="js-section-header-left">
            <span class="js-icon-box js-icon-box-danger">
                <span class="material-symbols-outlined js-icon-20">delete_forever</span>
            </span>
            <div>
                <h3 id="{{ $id }}-title" class="js-section-title">{{ $title }}</h3>
                <p class="js-section-subtitle js-mt-1" data-modal-message>{{ $message }}</p>
            </div>
        </div>

        <form method="POST" action="" data-modal-form class="js-row-between js-mt-2">
            @csrf
            @method('DELETE')
            <button type="button" class="js-btn js-btn-secondary" data-modal-close>
                {{ $cancelText }}
            </button>
            <button type="submit" class="js-btn js-btn-danger">
                <span class="material-symbols-outlined js-icon-18">delete</span>
                <span>{{ $confirmText }}</span>
            </button>
        </form>
    </div>
</div>
