<?php

namespace App\Notifications;

use App\Models\CustomerOrder;
use App\Models\SchoolVerificationNote;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class SchoolVerificationNoteNotification extends Notification
{
    public function __construct(
        protected CustomerOrder $customerOrder,
        protected SchoolVerificationNote $note,
        protected User $author,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $authorType = $this->author->customer_id !== null ? 'sekolah' : 'admin';

        return [
            'customer_order_id' => $this->customerOrder->getKey(),
            'customer_id' => $this->customerOrder->customer_id,
            'customer_name' => $this->customerOrder->nama_customer
                ?: optional($this->customerOrder->customer)->nama_customer,
            'school_verification_note_id' => $this->note->getKey(),
            'order_number' => $this->customerOrder->nomor,
            'author_id' => $this->author->getKey(),
            'author_name' => $this->author->name ?: $this->author->username ?: 'Pengguna',
            'author_type' => $authorType,
            'message' => sprintf(
                '%s menulis catatan pada order %s.',
                $this->author->name ?: $this->author->username ?: ucfirst($authorType),
                $this->customerOrder->nomor ?: '#'.$this->customerOrder->getKey(),
            ),
            'note_preview' => Str::limit(trim($this->note->note), 100),
            'url' => route('verifikasi_sekolah.show', $this->customerOrder->getKey(), false).'#riwayat-catatan',
        ];
    }
}
