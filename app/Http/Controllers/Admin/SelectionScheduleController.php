<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\PicksAdmissionWave;
use App\Http\Controllers\Controller;
use App\Models\AdmissionWave;
use App\Models\SelectionComponent;
use App\Models\SelectionSchedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Komponen tes (Master Data), serta jadwal tes per gelombang, PIC, dan tanggal pengumuman
 * dan daftar ulang gelombang (menu Seleksi, dikelola Admin PMB dan Ketua SPMB).
 */
class SelectionScheduleController extends Controller
{
    use PicksAdmissionWave;

    public function index(Request $request)
    {
        return view('admin.spmb.jadwal', $this->scheduleData($request));
    }

    public function pics(Request $request)
    {
        $data = $this->scheduleData($request);
        $data['picUsers'] = User::where('is_active', true)
            ->where(function ($q) {
                $q->where('role', 'pic_spmb')
                    ->orWhereHas('roles', fn ($r) => $r->where('code', 'pic_spmb'));
            })
            ->orderBy('name')
            ->get();

        return view('admin.spmb.pic-tes', $data);
    }

    public function storeComponent(Request $request)
    {
        $validated = $this->validateComponent($request);

        SelectionComponent::create($validated + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Komponen tes berhasil ditambahkan.');
    }

    public function updateComponent(Request $request, SelectionComponent $selectionComponent)
    {
        $validated = $this->validateComponent($request, $selectionComponent);

        $selectionComponent->update($validated + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Komponen tes berhasil diperbarui.');
    }

    public function toggleComponent(SelectionComponent $selectionComponent)
    {
        $selectionComponent->update(['is_active' => ! $selectionComponent->is_active]);

        return back()->with('success', 'Status komponen tes berhasil diubah.');
    }

    public function storeSchedule(Request $request)
    {
        SelectionSchedule::create($this->validateSchedule($request));

        return back()->with('success', 'Jadwal tes berhasil ditambahkan.');
    }

    public function updateSchedule(Request $request, SelectionSchedule $selectionSchedule)
    {
        $selectionSchedule->update($this->validateSchedule($request));

        return back()->with('success', 'Jadwal tes berhasil diperbarui.');
    }

    public function destroySchedule(SelectionSchedule $selectionSchedule)
    {
        $selectionSchedule->delete();

        return back()->with('success', 'Jadwal tes berhasil dihapus.');
    }

    /**
     * Tanggal pengumuman hasil seleksi dan periode daftar ulang satu batch tes.
     */
    public function updateTimeline(Request $request, AdmissionWave $admissionWave)
    {
        $validated = $request->validate([
            'announcement_date' => ['nullable', 'date'],
            're_registration_start_date' => ['nullable', 'date', 'required_with:re_registration_end_date'],
            're_registration_end_date' => ['nullable', 'date', 'after_or_equal:re_registration_start_date'],
        ], [
            're_registration_start_date.required_with' => 'Isi tanggal mulai daftar ulang.',
            're_registration_end_date.after_or_equal' => 'Tanggal akhir daftar ulang tidak boleh sebelum tanggal mulai.',
        ]);

        $batch = $this->batchFor($request, $admissionWave);
        $batch->updateDates($validated);

        return back()->with('success', 'Jadwal pengumuman dan daftar ulang ' . $this->batchLabel($batch) . ' berhasil disimpan.');
    }

    /**
     * Simpan PIC (nama dosen) untuk semua jadwal tes satu batch sekaligus.
     */
    public function updatePics(Request $request, AdmissionWave $admissionWave)
    {
        $validated = $request->validate([
            'pic_user_ids' => ['nullable', 'array'],
            'pic_user_ids.*' => ['nullable', 'array'],
            'pic_name' => ['nullable', 'array'],
            'pic_name.*' => ['nullable', 'string', 'max:255'],
        ]);

        $batch = $this->batchFor($request, $admissionWave);
        $schedules = $batch->schedules()->get()->keyBy('id');
        $allPicUsers = User::whereIn('id', collect($validated['pic_user_ids'] ?? [])->flatten()->filter()->unique())->get()->keyBy('id');

        foreach ($schedules as $scheduleId => $schedule) {
            $userIds = array_filter((array) ($validated['pic_user_ids'][$scheduleId] ?? []));
            $schedule->picUsers()->sync($userIds);

            if (! empty($userIds)) {
                $names = collect($userIds)->map(fn ($id) => $allPicUsers->get($id)?->name)->filter()->implode(', ');
                $manualName = $validated['pic_name'][$scheduleId] ?? null;
                $finalName = filled($manualName) && $manualName !== $names ? trim($manualName) : $names;
                $schedule->update(['pic_name' => $finalName]);
            } else {
                $manualName = $validated['pic_name'][$scheduleId] ?? null;
                $schedule->update(['pic_name' => filled($manualName) ? trim($manualName) : null]);
            }
        }

        return back()->with('success', 'PIC tes seleksi ' . $this->batchLabel($batch) . ' berhasil disimpan.');
    }

    private function scheduleData(Request $request): array
    {
        $data = $this->pickWave($request);
        $data['selectedBatch']?->load(['schedules.component', 'schedules.picUsers']);

        return $data + [
            'selectionComponents' => SelectionComponent::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
        ];
    }

    private function validateComponent(Request $request, ?SelectionComponent $component = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('selection_components', 'code')->ignore($component?->id)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'weight' => ['nullable', 'integer', 'min:0', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['weight'] = (int) ($validated['weight'] ?? 1);

        return $validated;
    }

    private function validateSchedule(Request $request): array
    {
        $validated = $request->validate([
            // Gelombang harus milik Tahun PMB yang sedang dipilih admin (scope global).
            'admission_wave_id' => ['required', Rule::in(AdmissionWave::pluck('id')->all())],
            'selection_batch_id' => ['nullable', Rule::exists('selection_batches', 'id')->where('admission_wave_id', $request->input('admission_wave_id'))],
            'selection_component_id' => ['required', Rule::exists('selection_components', 'id')],
            'test_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'location' => ['nullable', 'string', 'max:255'],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
            'selection_component_id.required' => 'Pilih komponen tes.',
        ]);

        $attributes = collect($validated)->map(fn ($value) => filled($value) ? $value : null);

        // Tanpa pilihan batch, jadwal baru masuk batch pertama dan jadwal lama tetap di batch-nya.
        return $attributes->when(! $attributes->get('selection_batch_id'), fn ($values) => $values->forget('selection_batch_id'))->all();
    }
}
