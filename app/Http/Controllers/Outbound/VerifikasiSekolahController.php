<?php

namespace App\Http\Controllers\Outbound;

use App\Http\Controllers\Controller;
use App\Models\CustomerOrder;
use App\Models\SchoolVerificationNote;
use App\Models\User;
use App\Notifications\SchoolVerificationNoteNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class VerifikasiSekolahController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.verifikasi_sekolah')->only(['index', 'show']);
        $this->middleware('permission:verifikasi.verifikasi_sekolah')->only(['update', 'storeNote']);
    }

    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 10);

        $query = CustomerOrder::query()->with(['customer', 'sekolahVerifier', 'buktiTerimaFiles', 'buktiTerimaUploader', 'buktiTerimaValidator']);
        $this->applyVerificationScope($query, $request->user());

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('nomor', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($customer) => $customer->where('nama_customer', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('tanggal', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('tanggal', '<=', $request->date_to);
        }

        if ($request->has('is_verified_sekolah') && $request->is_verified_sekolah !== '') {
            $query->where('is_verified_sekolah', (bool) $request->boolean('is_verified_sekolah'));
        }

        // Ringkasan mengikuti akses, pencarian dan tanggal, sebelum filter bukti/paginasi.
        $buktiSummary = [];
        foreach (array_keys(CustomerOrder::BUKTI_TERIMA_STATUSES) as $status) {
            $buktiSummary[$status] = (clone $query)->statusBuktiTerima($status)->count();
        }
        $statusBukti = $request->query('status_bukti', '');
        if (is_string($statusBukti) && array_key_exists($statusBukti, CustomerOrder::BUKTI_TERIMA_STATUSES)) {
            $query->statusBuktiTerima($statusBukti);
        }

        $sortBy = $request->get('sort_by', 'created_at');
        if (! in_array($sortBy, ['nomor', 'tanggal', 'tanggal_deadline', 'created_at'], true)) {
            $sortBy = 'created_at';
        }

        $sortOrder = strtolower($request->get('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $customerOrders = $query->orderBy($sortBy, $sortOrder)->paginate($perPage)->withQueryString();

        $unreadNotificationOrderIds = $request->user()
            ->unreadNotifications()
            ->where('type', SchoolVerificationNoteNotification::class)
            ->whereIn('data->customer_order_id', $customerOrders->getCollection()->pluck('id'))
            ->get()
            ->pluck('data.customer_order_id')
            ->map(fn ($id) => (int) $id)
            ->flip();

        return view('outbound.verifikasi_sekolah.index', compact(
            'customerOrders',
            'unreadNotificationOrderIds',
            'buktiSummary',
        ));
    }

    public function show(Request $request, string $id)
    {
        $co = CustomerOrder::with([
            'customer',
            'sekolahVerifier',
            'items.barang',
            'items.varianBarang',
            'verificationNotes.author',
            'verificationNotes.attachments',
            'buktiTerimaFiles',
            'buktiTerimaUploader',
            'buktiTerimaValidator',
        ]);

        $this->applyVerificationScope($co, $request->user());
        $co = $co->findOrFail($id);

        $this->markOrderNotificationsAsRead($request->user(), $co);

        return view('outbound.verifikasi_sekolah.show', compact('co'));
    }

    public function update(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), [
            'data_sesuai' => ['accepted'],
            'catatan_verifikasi_sekolah' => ['nullable', 'string', 'max:5000'],
            'items' => ['nullable', 'array'],
            'items.*.catatan_verifikasi_sekolah' => ['nullable', 'string', 'max:2000'],
        ], [
            'data_sesuai.accepted' => 'Centang konfirmasi bahwa data sudah sesuai.',
            'items.*.catatan_verifikasi_sekolah.max' => 'Catatan verifikasi barang maksimal 2000 karakter.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Verifikasi sekolah gagal. Periksa kembali data.');
        }

        $createdNote = null;

        try {
            DB::beginTransaction();

            $query = CustomerOrder::query()->with('items');
            $this->applyVerificationScope($query, $request->user());
            $co = $query->lockForUpdate()->findOrFail($id);

            if ($co->is_verified_sekolah) {
                DB::rollBack();

                return redirect()->route('verifikasi_sekolah.show', $co->id)
                    ->with('error', 'Order ini sudah diverifikasi sekolah.');
            }

            $itemNotes = $request->input('items', []);
            $items = $co->items->keyBy('id');

            foreach ($itemNotes as $itemId => $itemData) {
                $item = $items->get((int) $itemId);
                if (! $item) {
                    continue;
                }

                $item->catatan_verifikasi_sekolah = $itemData['catatan_verifikasi_sekolah'] ?? null;
                $item->save();
            }

            $co->is_verified_sekolah = true;
            $co->verified_sekolah_at = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));
            $co->verified_sekolah_by = Auth::id();
            $co->catatan_verifikasi_sekolah = $request->input('catatan_verifikasi_sekolah') ?: null;
            $co->save();

            if ($co->catatan_verifikasi_sekolah) {
                $createdNote = $co->verificationNotes()->create([
                    'user_id' => Auth::id(),
                    'note' => $co->catatan_verifikasi_sekolah,
                ]);
            }

            DB::commit();

            if ($createdNote) {
                $this->sendNoteNotification($co, $createdNote, $request->user());
            }

            return redirect()->route('verifikasi_sekolah.index')
                ->with('success', 'Order "'.$co->nomor.'" berhasil diverifikasi sekolah.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Verifikasi sekolah gagal: '.$e->getMessage());
        }
    }

    public function storeNote(Request $request, string $id)
    {
        $query = CustomerOrder::query();
        $this->applyVerificationScope($query, $request->user());
        $query->findOrFail($id);
        $validator = Validator::make($request->all(), [
            'note' => ['nullable', 'required_without:photos', 'string', 'max:5000'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['required', 'file', 'mimes:jpeg,png,jpg,webp,heic,pdf,doc,docx,xls,xlsx', 'max:5120'],
        ], [
            'note.required_without' => 'Tulis pesan atau pilih dokumen yang akan dikirim.',
            'note.max' => 'Catatan balasan maksimal 5000 karakter.',
            'photos.array' => 'Lampiran tidak valid.',
            'photos.max' => 'Maksimal 10 file untuk setiap pesan.',
            'photos.*.mimes' => 'Lampiran harus berupa foto, PDF, Word, atau Excel.',
            'photos.*.max' => 'Ukuran setiap file maksimal 5 MB.',
        ]);
        $validator->after(function ($validator) use ($request) {
            $files = $request->file('photos', []);
            if (is_array($files) && collect($files)->sum(fn ($file) => $file instanceof \Illuminate\Http\UploadedFile ? $file->getSize() : 0) > 5 * 1024 * 1024) {
                $validator->errors()->add('photos', 'Total ukuran lampiran maksimal 5 MB.');
            }
        });

        if ($validator->fails()) {
            return redirect()
                ->route('verifikasi_sekolah.show', ['id' => $id, 'tab' => 'percakapan'])
                ->withErrors($validator, 'note')
                ->withInput()
                ->with('error', 'Catatan gagal disimpan. Periksa kembali data.');
        }

        $storedPaths = [];

        try {
            DB::beginTransaction();

            $query = CustomerOrder::query();
            $this->applyVerificationScope($query, $request->user());
            $co = $query->lockForUpdate()->findOrFail($id);

            $note = $co->verificationNotes()->create([
                'user_id' => Auth::id(),
                'note' => $request->input('note') ?: '',
            ]);

            foreach ($request->file('photos', []) as $photo) {
                $path = $photo->store('verifikasi_sekolah_notes/'.$co->id, 'local');
                if (! $path) {
                    throw new \RuntimeException('Penyimpanan lampiran gagal.');
                }
                $storedPaths[] = $path;

                $note->media()->create([
                    'collection' => 'school_verification_note_attachments',
                    'disk' => 'local',
                    'path' => $path,
                    'original_name' => $photo->getClientOriginalName(),
                    'mime_type' => $photo->getMimeType(),
                    'size' => $photo->getSize(),
                ]);
            }

            DB::commit();

            $this->sendNoteNotification($co, $note, $request->user());

            return redirect()
                ->route('verifikasi_sekolah.show', ['id' => $co->id, 'tab' => 'percakapan'])
                ->with('success', 'Pesan / dokumen berhasil dikirim.');
        } catch (\Throwable $e) {
            DB::rollBack();

            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            return redirect()
                ->route('verifikasi_sekolah.show', ['id' => $id, 'tab' => 'percakapan'])
                ->withInput()
                ->with('error', 'Catatan gagal disimpan: '.$e->getMessage());
        }
    }

    public function showNoteAttachment(Request $request, string $id, string $noteId, string $mediaId)
    {
        $query = CustomerOrder::query();
        $this->applyVerificationScope($query, $request->user());
        $co = $query->findOrFail($id);
        $note = $co->verificationNotes()->findOrFail($noteId);
        $file = $note->attachments()->findOrFail($mediaId);
        abort_unless(in_array($file->disk, ['local', 'public'], true), 404);
        $disk = Storage::disk($file->disk);
        abort_unless($disk->exists($file->path), 404);
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];
        if (in_array($file->mime_type, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
            return $disk->response($file->path, $file->original_name, $headers + ['Content-Type' => $file->mime_type]);
        }

        return $disk->download($file->path, $file->original_name, $headers);
    }

    public function uploadBuktiTerima(Request $request, string $id)
    {
        $query = CustomerOrder::query();
        $this->applyVerificationScope($query, $request->user());
        $query->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'bukti_terima' => ['required', 'array', 'min:1', 'max:10'],
            'bukti_terima.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'bukti_terima.required' => 'Pilih bukti terima yang akan diunggah.',
            'bukti_terima.max' => 'Maksimal 10 file bukti terima.',
            'bukti_terima.*.mimes' => 'Bukti terima harus berupa JPG, PNG, WebP, atau PDF.',
            'bukti_terima.*.max' => 'Ukuran setiap file bukti terima maksimal 5 MB.',
        ]);
        $validator->after(function ($validator) use ($request) {
            $files = $request->file('bukti_terima', []);
            if (is_array($files) && collect($files)->sum(fn ($file) => $file instanceof \Illuminate\Http\UploadedFile ? $file->getSize() : 0) > 5 * 1024 * 1024) {
                $validator->errors()->add('bukti_terima', 'Total ukuran bukti terima maksimal 5 MB per unggahan.');
            }
        });
        if ($validator->fails()) {
            return back()->withErrors($validator)->with('bukti_order_id', $id);
        }

        $paths = [];
        try {
            DB::transaction(function () use ($query, $request, $id, &$paths) {
                $co = $query->lockForUpdate()->findOrFail($id);
                $oldFiles = $co->buktiTerimaFiles()->get();
                foreach ($request->file('bukti_terima') as $file) {
                    $path = $file->store('bukti_terima_sekolah/'.$co->id, 'local');
                    if (! $path) {
                        throw new \RuntimeException('Penyimpanan bukti terima gagal.');
                    }
                    $paths[] = $path;
                    $co->media()->create([
                        'collection' => 'bukti_terima_sekolah', 'disk' => 'local', 'path' => $path,
                        'original_name' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }
                // Arsipkan lampiran lama; unggahan baru selalu perlu divalidasi lagi.
                $oldFiles->each->delete();
                $co->bukti_terima_uploaded_at = now();
                $co->bukti_terima_uploaded_by = $request->user()->id;
                $co->bukti_terima_validated_at = null;
                $co->bukti_terima_validated_by = null;
                $co->save();
            });
        } catch (\Throwable $e) {
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }
            report($e);

            return back()->with('error', 'Bukti terima gagal disimpan. Silakan coba kembali.')->with('bukti_order_id', $id);
        }

        return back()->with('success', 'Bukti terima berhasil diunggah. Status: Belum Validasi.');
    }

    public function validateBuktiTerima(Request $request, string $id)
    {
        // Sekolah boleh mengunggah, tetapi tidak boleh memvalidasi buktinya sendiri.
        abort_if($request->user()->isSchoolUser(), 403);
        $query = CustomerOrder::query();
        $this->applyVerificationScope($query, $request->user());
        $query->findOrFail($id);
        $request->validate([
            'bukti_terima_sesuai' => ['accepted'],
            'bukti_terima_media_id' => ['required', 'integer'],
        ], ['bukti_terima_sesuai.accepted' => 'Konfirmasi bahwa bukti terima sudah diperiksa dan sesuai.']);

        DB::transaction(function () use ($query, $request, $id) {
            $co = $query->lockForUpdate()->findOrFail($id);
            $latestId = $co->buktiTerimaFiles()->reorder()->max('id');
            if (! $co->bukti_terima_uploaded_at || ! $latestId) {
                throw ValidationException::withMessages(['bukti_terima' => 'Bukti terima belum diunggah.']);
            }
            if ((int) $latestId !== $request->integer('bukti_terima_media_id')) {
                throw ValidationException::withMessages(['bukti_terima' => 'Bukti terima sudah diganti. Muat ulang dan periksa bukti terbaru.']);
            }
            if (! $co->bukti_terima_validated_at) {
                $co->bukti_terima_validated_at = now();
                $co->bukti_terima_validated_by = $request->user()->id;
                $co->save();
            }
        });

        return back()->with('success', 'Bukti terima berhasil divalidasi.');
    }

    public function showBuktiTerima(Request $request, string $id, string $mediaId)
    {
        $query = CustomerOrder::query();
        $this->applyVerificationScope($query, $request->user());
        $co = $query->findOrFail($id);
        $file = $co->buktiTerimaFiles()->findOrFail($mediaId);
        abort_unless(Storage::disk('local')->exists($file->path), 404);

        return Storage::disk('local')->response($file->path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    protected function applyVerificationScope($query, $user)
    {
        if ($user && $user->isSchoolUser()) {
            if ($user->customer_id) {
                return $query->where('customer_id', $user->customer_id);
            }

            return $query->whereRaw('1 = 0');
        }

        return $this->applyPenyediaScope($query, $user);
    }

    protected function sendNoteNotification(
        CustomerOrder $customerOrder,
        SchoolVerificationNote $note,
        User $author
    ): void {
        try {
            $recipients = User::query()
                ->whereKeyNot($author->getKey())
                ->whereNull('deleted_at')
                ->when(
                    $author->customer_id !== null,
                    fn ($query) => $query->whereNull('customer_id'),
                    fn ($query) => $query->where('customer_id', $customerOrder->customer_id),
                )
                ->get();

            Notification::send(
                $recipients,
                new SchoolVerificationNoteNotification($customerOrder, $note, $author),
            );
        } catch (\Throwable $e) {
            Log::error('Notifikasi catatan verifikasi sekolah gagal dikirim.', [
                'customer_order_id' => $customerOrder->getKey(),
                'school_verification_note_id' => $note->getKey(),
                'author_id' => $author->getKey(),
                'exception' => $e,
            ]);
        }
    }

    protected function markOrderNotificationsAsRead(User $user, CustomerOrder $customerOrder): void
    {
        $user->unreadNotifications()
            ->where('type', SchoolVerificationNoteNotification::class)
            ->get()
            ->filter(
                fn ($notification) => (int) ($notification->data['customer_order_id'] ?? 0)
                    === (int) $customerOrder->getKey()
            )
            ->each
            ->markAsRead();
    }
}
