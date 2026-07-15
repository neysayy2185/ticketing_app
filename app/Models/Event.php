<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    use HasFactory;

    // 2.1.1: Define Fillable Fields
    protected $fillable = [
        'user_id',
        'kategori_id',
        'judul',
        'deskripsi',
        'lokasi',
        'gambar',
        'tanggal_waktu',
    ];

    protected $casts = [
        'tanggal_waktu' => 'datetime',
    ];

    // 2.1.2: Define Relationships
    public function tikets()
    {
        return $this->hasMany(Tiket::class);
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // 2.1.3: Add Status Attribute
    public function getStatusAttribute()
    {
        $sekarang = now();
        $waktuEvent = $this->tanggal_waktu;

        if ($waktuEvent > $sekarang) {
            return 'Upcoming';
        }
        elseif ($waktuEvent->copy()->addHours(3) >= $sekarang) {
            return 'Ongoing';
        }
        else {
            return 'Completed';
        }
    }

    // 2.1.4: Add Helper Methods
    /**
     * Memeriksa apakah event ini memiliki order/penjualan.
     */
    public function hasSales(): bool
    {
        return $this->orders()->exists();
    }

    // 2.1.5: Add Query Scopes
    /**
     * Filter event yang akan datang (tanggal_waktu di masa depan)
     */
    public function scopeUpcoming($query)
    {
        return $query->where('tanggal_waktu', '>', now());
    }

    /**
     * Filter event sedang berlangsung (mulai dari sekarang hingga 3 jam ke belakang)
     */
    public function scopeOngoing($query)
    {
        return $query->where('tanggal_waktu', '<=', now())
                     ->where('tanggal_waktu', '>=', now()->subHours(3));
    }

    /**
     * Filter event yang sudah selesai (sudah lewat dari 3 jam)
     */
    public function scopeCompleted($query)
    {
        return $query->where('tanggal_waktu', '<', now()->subHours(3));
    }

    // 2.1.6: Add Image URL Accessor
    /**
     * Mendapatkan URL gambar yang valid secara dinamis
     */
    public function getImageUrlAttribute()
    {
        $gambar = $this->gambar;

        // 1. Return URL gambar jika merupakan URL internet yang valid
        if (filter_var($gambar, FILTER_VALIDATE_URL)) {
            return $gambar;
        }

        // 2. Return storage URL jika file tersebut ada di dalam disk storage public
        if ($gambar && Storage::disk('public')->exists($gambar)) {
            return Storage::url($gambar);
        }

        // 3. Return default image 'konser.jpg' sebagai fallback
        // Pastikan file 'konser.jpg' ini berada di folder public/images/ atau sesuaikan path-nya
        return asset('images/konser.jpg');
    }
}
