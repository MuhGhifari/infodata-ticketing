<dialog class="modal sm status-dialog" id="status-dialog" aria-labelledby="sd-title">
    <form class="mform" method="POST" data-status-dialog-form>
        @csrf
        @method('PATCH')
        <input type="hidden" name="status_id">
        <input type="hidden" name="category">
        <header class="m-h"><div><h2 id="sd-title">Ubah status</h2><p class="muted" data-sd-ticket></p></div><button type="button" class="iconbtn" data-dialog-close aria-label="Tutup"><x-icon name="x" :size="18" /></button></header>
        <div class="m-b">
            <div class="warnbox" data-sd-steps hidden><x-icon name="alert" /><div><b data-sd-steps-text></b> Pastikan semua langkah memang sudah dikerjakan.<label><input type="checkbox" name="complete_remaining_steps" value="1" checked> Tandai langkah tersisa sebagai selesai</label></div></div>
            <label class="fl"><span data-sd-label>Alasan</span><textarea class="input" name="reason" rows="4" required></textarea></label>
            <div class="quick" data-sd-quick></div>
            <p class="hint" data-sd-hint></p>
            <p class="lg-err" data-sd-error role="alert"></p>
        </div>
        <footer class="m-f"><button type="button" class="btn" data-dialog-close>Batal</button><button class="btn primary">Simpan status</button></footer>
    </form>
</dialog>
