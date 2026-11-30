<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SchoolReceiptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_school_upload_from_index_and_detail_sets_pending_even_after_school_verification(): void
    {
        [$co, $school] = $this->schoolOrder();
        $co->update(['is_verified_sekolah' => true]);
        $this->assertSame('belum_upload', $co->status_bukti_terima);

        $this->actingAs($school)->get(route('verifikasi_sekolah.index'))
            ->assertOk()->assertSee('Ringkasan Bukti Terima')->assertSee('receipt-modal-'.$co->id, false)
            ->assertSee(route('verifikasi_sekolah.bukti_terima.upload', $co->id), false);
        $this->get(route('verifikasi_sekolah.show', $co->id))->assertOk()
            ->assertSee('id="bukti-terima"', false)->assertSee('Upload Bukti Terima');

        $this->from(route('verifikasi_sekolah.index'))->post(route('verifikasi_sekolah.bukti_terima.upload', $co->id), [
            'bukti_terima' => [UploadedFile::fake()->image('tanda-terima.jpg'), UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf')],
        ])->assertRedirect(route('verifikasi_sekolah.index'))->assertSessionHasNoErrors()->assertSessionHas('success');

        $co->refresh();
        $this->assertSame('belum_validasi', $co->status_bukti_terima);
        $this->assertEquals($school->id, $co->bukti_terima_uploaded_by);
        $this->assertCount(2, $co->buktiTerimaFiles);
        foreach ($co->buktiTerimaFiles as $file) {
            $this->assertSame('local', $file->disk);
            Storage::disk('local')->assertExists($file->path);
            $this->get(route('verifikasi_sekolah.bukti_terima.file', [$co->id, $file->id]))->assertOk();
        }
        $this->get(route('verifikasi_sekolah.show', $co->id))->assertOk()
            ->assertSee('Belum Validasi')->assertDontSee('Validasi Bukti Terima</button>', false);
    }

    public function test_admin_validates_receipt_and_school_cannot_validate_its_own_receipt(): void
    {
        [$co, $school] = $this->schoolOrder();
        $file = $this->upload($co, $school);
        $payload = ['bukti_terima_sesuai' => 1, 'bukti_terima_media_id' => $file->id];
        $url = route('verifikasi_sekolah.bukti_terima.validate', $co->id);

        $this->actingAs($school)->post($url, $payload)->assertForbidden();
        $this->assertNull($co->fresh()->bukti_terima_validated_at);

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('verifikasi_sekolah.show', $co->id))->assertOk()->assertSee('Validasi Bukti Terima');
        $this->post($url, ['bukti_terima_media_id' => $file->id])->assertSessionHasErrors('bukti_terima_sesuai');
        $this->post($url, $payload)->assertSessionHas('success');
        $this->assertSame('sudah_validasi', $co->fresh()->status_bukti_terima);
        $this->assertEquals($admin->id, $co->fresh()->bukti_terima_validated_by);
        $this->get(route('verifikasi_sekolah.show', $co->id))->assertOk()->assertSee('Sudah Validasi');
    }

    public function test_replacement_resets_validation_and_stale_validation_is_rejected(): void
    {
        [$co, $school] = $this->schoolOrder();
        $old = $this->upload($co, $school);
        $admin = $this->admin();
        $url = route('verifikasi_sekolah.bukti_terima.validate', $co->id);
        $this->actingAs($admin)->post($url, ['bukti_terima_sesuai' => 1, 'bukti_terima_media_id' => $old->id])->assertSessionHas('success');

        $new = $this->upload($co, $school);

        $this->assertSame('belum_validasi', $co->fresh()->status_bukti_terima);
        $this->assertNull($co->fresh()->bukti_terima_validated_by);
        $this->assertCount(1, $co->fresh()->buktiTerimaFiles);
        $this->assertSoftDeleted('media', ['id' => $old->id]);
        $this->actingAs($admin)->post($url, ['bukti_terima_sesuai' => 1, 'bukti_terima_media_id' => $old->id])
            ->assertSessionHasErrors('bukti_terima');
        $this->assertSame('belum_validasi', $co->fresh()->status_bukti_terima);
        $this->get(route('verifikasi_sekolah.bukti_terima.file', [$co->id, $old->id]))->assertNotFound();
        $this->get(route('verifikasi_sekolah.bukti_terima.file', [$co->id, $new->id]))->assertOk();
    }

    public function test_school_cannot_upload_or_read_other_school_receipts(): void
    {
        [$co, $school] = $this->schoolOrder();
        $file = $this->upload($co, $school);
        [$other, $otherSchool] = $this->schoolOrder();

        $this->actingAs($otherSchool)->post(route('verifikasi_sekolah.bukti_terima.upload', $co->id), [
            'bukti_terima' => [UploadedFile::fake()->image('salah.jpg')],
        ])->assertNotFound();
        $this->get(route('verifikasi_sekolah.bukti_terima.file', [$co->id, $file->id]))->assertNotFound();
        $this->get(route('verifikasi_sekolah.bukti_terima.file', [$other->id, $file->id]))->assertNotFound();
        $this->get(route('verifikasi_sekolah.index'))->assertOk()
            ->assertDontSee($co->nomor)->assertViewHas('buktiSummary', ['belum_upload' => 1, 'belum_validasi' => 0, 'sudah_validasi' => 0]);

        Role::findOrCreate('sekolah', 'web');
        $unlinked = User::factory()->create();
        $unlinked->assignRole('sekolah');
        $this->actingAs($unlinked)->post(route('verifikasi_sekolah.bukti_terima.upload', $co->id), [
            'bukti_terima' => [UploadedFile::fake()->image('tanpa-sekolah.jpg')],
        ])->assertNotFound();
    }

    public function test_summary_counts_all_matching_orders_and_status_filter_only_limits_list(): void
    {
        [$co, $school] = $this->schoolOrder();
        $second = CustomerOrder::create(['nomor' => 'BUKTI-SECOND', 'tanggal' => '2026-11-11', 'customer_id' => $co->customer_id]);
        $third = CustomerOrder::create(['nomor' => 'BUKTI-THIRD', 'tanggal' => '2026-11-11', 'customer_id' => $co->customer_id]);
        $this->upload($second, $school);
        $file = $this->upload($third, $school);
        $this->actingAs($this->admin())->post(route('verifikasi_sekolah.bukti_terima.validate', $third->id), [
            'bukti_terima_sesuai' => 1, 'bukti_terima_media_id' => $file->id,
        ])->assertSessionHas('success');
        $this->schoolOrder();

        $this->actingAs($school)->get(route('verifikasi_sekolah.index', ['per_page' => 1, 'status_bukti' => 'belum_validasi']))
            ->assertOk()->assertViewHas('buktiSummary', ['belum_upload' => 1, 'belum_validasi' => 1, 'sudah_validasi' => 1])
            ->assertViewHas('customerOrders', fn ($orders) => $orders->total() === 1 && $orders->first()->id === $second->id);
        $this->get(route('verifikasi_sekolah.index', ['search' => $third->nomor]))->assertOk()
            ->assertViewHas('buktiSummary', ['belum_upload' => 0, 'belum_validasi' => 0, 'sudah_validasi' => 1]);
    }

    public function test_invalid_files_do_not_change_receipt_and_empty_receipt_cannot_be_validated(): void
    {
        [$co, $school] = $this->schoolOrder();
        $this->actingAs($school)->post(route('verifikasi_sekolah.bukti_terima.upload', $co->id), [
            'bukti_terima' => [UploadedFile::fake()->create('script.php', 10, 'text/plain')],
        ])->assertSessionHasErrors('bukti_terima.0');
        $this->post(route('verifikasi_sekolah.bukti_terima.upload', $co->id), [
            'bukti_terima' => [UploadedFile::fake()->image('besar.jpg')->size(6000)],
        ])->assertSessionHasErrors('bukti_terima.0');
        $this->assertSame('belum_upload', $co->fresh()->status_bukti_terima);
        $this->assertCount(0, Storage::disk('local')->allFiles());
        $this->actingAs($this->admin())->post(route('verifikasi_sekolah.bukti_terima.validate', $co->id), [
            'bukti_terima_sesuai' => 1, 'bukti_terima_media_id' => 999,
        ])->assertSessionHasErrors('bukti_terima');
    }

    public function test_provider_cannot_access_receipt_outside_its_scope_and_viewer_cannot_write(): void
    {
        [$co, $school] = $this->schoolOrder();
        $file = $this->upload($co, $school);
        $penyediaId = DB::table('penyedias')->insertGetId(['nama_penyedia' => 'Penyedia Uji', 'jenis' => 'penyedia']);
        $provider = $this->admin();
        $provider->update(['penyedia_id' => $penyediaId]);
        $this->actingAs($provider)->get(route('verifikasi_sekolah.bukti_terima.file', [$co->id, $file->id]))->assertNotFound();
        $this->post(route('verifikasi_sekolah.bukti_terima.validate', $co->id), [
            'bukti_terima_sesuai' => 1, 'bukti_terima_media_id' => $file->id,
        ])->assertNotFound();
        $this->get(route('verifikasi_sekolah.index'))->assertOk()
            ->assertViewHas('buktiSummary', ['belum_upload' => 0, 'belum_validasi' => 0, 'sudah_validasi' => 0]);

        $viewer = User::factory()->create();
        $viewer->givePermissionTo('view.verifikasi_sekolah');
        $this->actingAs($viewer)->post(route('verifikasi_sekolah.bukti_terima.upload', $co->id), [
            'bukti_terima' => [UploadedFile::fake()->image('bukti.jpg')],
        ])->assertForbidden();
        $this->post(route('verifikasi_sekolah.bukti_terima.validate', $co->id), [
            'bukti_terima_sesuai' => 1, 'bukti_terima_media_id' => $file->id,
        ])->assertForbidden();
    }

    public function test_conversation_accepts_document_without_message_and_keeps_files_private(): void
    {
        [$co, $school] = $this->schoolOrder();
        $this->actingAs($school)->post(route('verifikasi_sekolah.notes.store', $co->id), [
            'photos' => [UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')],
        ])->assertRedirect(route('verifikasi_sekolah.show', ['id' => $co->id, 'tab' => 'percakapan']))
            ->assertSessionHas('success')->assertSessionHasNoErrors();

        $note = $co->verificationNotes()->firstOrFail();
        $file = $note->attachments()->firstOrFail();
        $this->assertSame('', $note->note);
        $this->assertSame('local', $file->disk);
        Storage::disk('local')->assertExists($file->path);
        $url = route('verifikasi_sekolah.notes.file', [$co->id, $note->id, $file->id]);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('verifikasi_sekolah.show', ['id' => $co->id, 'tab' => 'percakapan']))
            ->assertOk()->assertSee('id="conversation-tab"', false)->assertSee('dokumen.pdf')
            ->assertSee('src="'.$url.'#view=FitH"', false);

        [$other, $otherSchool] = $this->schoolOrder();
        $this->actingAs($otherSchool)->get($url)->assertNotFound();
        $this->get(route('verifikasi_sekolah.notes.file', [$other->id, $note->id, $file->id]))->assertNotFound();
    }

    public function test_empty_message_and_unsafe_attachment_are_rejected_in_conversation_tab(): void
    {
        [$co, $school] = $this->schoolOrder();
        $url = route('verifikasi_sekolah.notes.store', $co->id);
        $this->actingAs($school)->post($url, [])
            ->assertRedirect(route('verifikasi_sekolah.show', ['id' => $co->id, 'tab' => 'percakapan']))
            ->assertSessionHasErrorsIn('note', ['note']);
        $this->post($url, ['photos' => [UploadedFile::fake()->create('script.php', 10, 'text/plain')]])
            ->assertSessionHasErrorsIn('note', ['photos.0']);
        $this->assertSame(0, $co->verificationNotes()->count());
    }

    public function test_existing_photo_attachments_still_render_and_receipt_appears_before_order_details(): void
    {
        Storage::fake('public');
        [$co, $school] = $this->schoolOrder();
        $path = UploadedFile::fake()->image('lama.png')->store('notes', 'public');
        $note = $co->verificationNotes()->create(['user_id' => $school->id, 'note' => 'Lampiran lama']);
        $file = $note->media()->create(['collection' => 'school_verification_note_photos', 'disk' => 'public',
            'path' => $path, 'original_name' => 'lama.png', 'mime_type' => 'image/png']);
        $this->actingAs($school)->get(route('verifikasi_sekolah.notes.file', [$co->id, $note->id, $file->id]))->assertOk();
        $response = $this->get(route('verifikasi_sekolah.show', $co->id))->assertOk()
            ->assertSee('lama.png')->assertSee('receipt-preview-'.$co->id, false)->assertSee('Detail &amp; Bukti Terima', false);
        $html = $response->getContent();
        $this->assertLessThan(strpos($html, 'name="data_sesuai"'), strpos($html, 'id="bukti-terima"'));
    }

    private function schoolOrder(): array
    {
        $customer = Customer::create(['nama_customer' => 'Sekolah Bukti '.Customer::count()]);
        $co = CustomerOrder::create(['nomor' => 'BUKTI-'.$customer->id, 'tanggal' => '2026-11-11', 'customer_id' => $customer->id]);

        return [$co, User::factory()->create(['customer_id' => $customer->id])];
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        foreach (['view.verifikasi_sekolah', 'verifikasi.verifikasi_sekolah'] as $permission) {
            Permission::findOrCreate($permission, 'web');
            $admin->givePermissionTo($permission);
        }

        return $admin;
    }

    private function upload(CustomerOrder $co, User $school)
    {
        $this->actingAs($school)->from(route('verifikasi_sekolah.show', $co->id))
            ->post(route('verifikasi_sekolah.bukti_terima.upload', $co->id), [
                'bukti_terima' => [UploadedFile::fake()->image('tanda-terima.jpg')],
            ])->assertRedirect(route('verifikasi_sekolah.show', $co->id))->assertSessionHas('success');

        return $co->fresh()->buktiTerimaFiles->first();
    }
}
