{{--
    Trash or permanent deletion of one user. The opener sets the address:
    data-action="open-modal" data-target="#delete-user-modal" data-url="…" data-name="…"
--}}
<x-admin.ui.modal id="delete-user-modal" title="Удалить пользователя?">
    <form method="POST">
        @csrf
        @method('DELETE')
        <div class="modal-body">
            <p>Пользователь «<strong data-modal-text></strong>» переместится в корзину, его можно восстановить.</p>
            <label class="checkbox-label">
                <input type="checkbox" name="force" value="1">
                <span>Удалить навсегда, без восстановления</span>
            </label>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-action="close-modal">Отмена</button>
            <button type="submit" class="btn btn-danger">Удалить</button>
        </div>
    </form>
</x-admin.ui.modal>
