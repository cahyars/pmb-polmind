{{-- Tautan grup WhatsApp camaba --}}
<form action="{{ route('admin.master-data.whatsapp-group.update') }}"
      method="POST"
      class="rounded-xl border border-slate-200 bg-white shadow-sm">
    @csrf
    @method('PUT')

    <div class="flex flex-col gap-3 border-b border-slate-200 p-6 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Link Grup WhatsApp Camaba</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                Dipakai tombol <span class="font-semibold">Gabung Grup WhatsApp</span> di dashboard camaba.
                Tombol muncul setelah camaba mengunggah bukti bayar formulir.
            </p>
        </div>
        @if($whatsappGroupActive && $whatsappGroupUrl)
            <span class="shrink-0 self-start rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-700">Tampil di portal camaba</span>
        @else
            <span class="shrink-0 self-start rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">Disembunyikan</span>
        @endif
    </div>

    <div class="grid gap-5 p-6">
        <div>
            <label for="whatsapp_group_url" class="text-sm font-semibold text-slate-700">Link undangan grup</label>
            <input type="url" id="whatsapp_group_url" name="whatsapp_group_url" required maxlength="255"
                   value="{{ old('whatsapp_group_url', $whatsappGroupUrl) }}"
                   placeholder="https://chat.whatsapp.com/..."
                   class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 font-mono text-sm outline-none focus:border-polmind-blue focus:ring-4 focus:ring-blue-100">
            <p class="mt-2 text-xs leading-5 text-slate-500">
                Salin dari WhatsApp: buka grup, pilih Info grup, lalu Undang via tautan. Jika tautan di WhatsApp disetel ulang, link lama tidak berlaku dan perlu diganti di sini.
            </p>
            @if($whatsappGroupUrl)
                <a href="{{ $whatsappGroupUrl }}" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1 text-sm font-semibold text-polmind-blue hover:underline">
                    Coba buka link yang tersimpan <x-icon name="arrow-up-right" class="h-4 w-4" stroke-width="2" />
                </a>
            @endif
        </div>

        <label class="flex items-center gap-3 text-sm font-semibold text-slate-700">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $whatsappGroupActive))>
            Tampilkan tombol di dashboard camaba
        </label>
    </div>

    <div class="flex justify-end border-t border-slate-200 p-6">
        <button type="submit" class="rounded-lg bg-polmind-blue px-5 py-3 text-sm font-semibold text-white">
            Simpan Link Grup
        </button>
    </div>
</form>
