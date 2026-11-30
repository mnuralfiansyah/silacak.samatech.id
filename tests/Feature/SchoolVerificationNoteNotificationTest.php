<?php

namespace Tests\Feature;

use App\Http\Controllers\Outbound\VerifikasiSekolahController;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\SchoolVerificationNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class SchoolVerificationNoteNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_note_notifies_only_admin_users(): void
    {
        [$order, $schoolAuthor] = $this->makeOrderAndSchoolUser();
        $admin = User::factory()->create(['customer_id' => null]);
        $otherSchool = User::factory()->create(['customer_id' => $order->customer_id]);
        $note = $this->makeNote($order, $schoolAuthor);

        $this->sendNotification($order, $note, $schoolAuthor);

        $this->assertCount(1, $admin->fresh()->notifications);
        $this->assertCount(0, $schoolAuthor->fresh()->notifications);
        $this->assertCount(0, $otherSchool->fresh()->notifications);
        $this->assertSame($order->id, $admin->fresh()->notifications->first()->data['customer_order_id']);
    }

    public function test_admin_note_notifies_only_users_from_the_order_school(): void
    {
        [$order, $schoolUser] = $this->makeOrderAndSchoolUser();
        $secondSchoolUser = User::factory()->create(['customer_id' => $order->customer_id]);
        $otherCustomer = Customer::create(['nama_customer' => 'Sekolah Lain']);
        $otherSchoolUser = User::factory()->create(['customer_id' => $otherCustomer->id]);
        $adminAuthor = User::factory()->create(['customer_id' => null]);
        $otherAdmin = User::factory()->create(['customer_id' => null]);
        $note = $this->makeNote($order, $adminAuthor);

        $this->sendNotification($order, $note, $adminAuthor);

        $this->assertCount(1, $schoolUser->fresh()->notifications);
        $this->assertCount(1, $secondSchoolUser->fresh()->notifications);
        $this->assertCount(0, $otherSchoolUser->fresh()->notifications);
        $this->assertCount(0, $adminAuthor->fresh()->notifications);
        $this->assertCount(0, $otherAdmin->fresh()->notifications);
    }

    public function test_visiting_an_order_marks_only_that_orders_notifications_as_read(): void
    {
        [$order, $schoolAuthor] = $this->makeOrderAndSchoolUser();
        $admin = User::factory()->create(['customer_id' => null]);
        $note = $this->makeNote($order, $schoolAuthor);

        $otherCustomer = Customer::create(['nama_customer' => 'Sekolah Lain']);
        $otherOrder = CustomerOrder::create([
            'nomor' => 'CO-OTHER',
            'tanggal' => '2026-07-02',
            'customer_id' => $otherCustomer->id,
        ]);
        $otherSchoolAuthor = User::factory()->create(['customer_id' => $otherCustomer->id]);
        $otherNote = $this->makeNote($otherOrder, $otherSchoolAuthor);

        $this->sendNotification($order, $note, $schoolAuthor);
        $this->sendNotification($otherOrder, $otherNote, $otherSchoolAuthor);
        $this->assertCount(2, $admin->fresh()->unreadNotifications);

        $method = new ReflectionMethod(VerifikasiSekolahController::class, 'markOrderNotificationsAsRead');
        $method->invoke(new VerifikasiSekolahController, $admin, $order);

        $this->assertCount(1, $admin->fresh()->unreadNotifications);
        $this->assertSame(
            $otherOrder->id,
            $admin->fresh()->unreadNotifications->first()->data['customer_order_id'],
        );
    }

    private function makeOrderAndSchoolUser(): array
    {
        $customer = Customer::create(['nama_customer' => 'Sekolah Uji']);
        $order = CustomerOrder::create([
            'nomor' => 'CO-TEST',
            'tanggal' => '2026-07-02',
            'customer_id' => $customer->id,
        ]);
        $schoolUser = User::factory()->create(['customer_id' => $customer->id]);

        return [$order, $schoolUser];
    }

    private function makeNote(CustomerOrder $order, User $author): SchoolVerificationNote
    {
        return $order->verificationNotes()->create([
            'user_id' => $author->id,
            'note' => 'Catatan pengujian notifikasi.',
        ]);
    }

    private function sendNotification(
        CustomerOrder $order,
        SchoolVerificationNote $note,
        User $author
    ): void {
        $method = new ReflectionMethod(VerifikasiSekolahController::class, 'sendNoteNotification');
        $method->invoke(new VerifikasiSekolahController, $order, $note, $author);
    }
}
