{{-- Pilihan batch tes; hanya tampil bila gelombang punya lebih dari satu batch. --}}
@if($batches->count() > 1)
    <div class="min-w-[140px]">
        <label for="filter-batch" class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Batch Tes</label>
        <select id="filter-batch" name="selection_batch_id"
                onchange="this.form.selection_group_id && (this.form.selection_group_id.value = ''); this.form.submit()"
                class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-polmind-blue">
            <option value="all" @selected($selectedBatchId === null)>Semua batch</option>
            @foreach($batches as $batchOption)
                <option value="{{ $batchOption->id }}" @selected($selectedBatchId === $batchOption->id)>{{ $batchOption->name }}</option>
            @endforeach
        </select>
    </div>
@endif
