<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolVerificationNote extends Model
{
    use \App\Traits\BelongsToProyek;
    use HasFactory;

    protected $fillable = [
        'customer_order_id',
        'user_id',
        'note',
    ];

    public function freshTimestamp()
    {
        return now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));
    }

    public function customerOrder()
    {
        return $this->belongsTo(CustomerOrder::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function media()
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function photos()
    {
        return $this->media()->where('collection', 'school_verification_note_photos');
    }

    public function attachments()
    {
        return $this->media()->whereIn('collection', ['school_verification_note_photos', 'school_verification_note_attachments']);
    }
}
