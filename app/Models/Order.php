<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_pesanan',
        'buyer_id',
        'store_id',
        'nama_penerima',
        'no_hp',
        'alamat',
        'patokan',
        'latitude',
        'longitude',
        'metode_serah',
        'metode_pembayaran',
        'kurir',
        'layanan_kurir',
        'ongkir',
        'jarak_km',
        'no_resi',
        'catatan',
        'total_harga',
        'status',
        'payment_status',
        'snap_token',
        'midtrans_order_id',
        'paid_at',
        'dikirim_at',
    ];

    protected $casts = [
        'total_harga' => 'decimal:2',
        'ongkir' => 'decimal:2',
        'paid_at' => 'datetime',
        'dikirim_at' => 'datetime',
    ];

    /**
     * Kode pesanan otomatis: TMK-YYYYMMDD-XXXX (dijamin unik).
     */
    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (! empty($order->kode_pesanan)) {
                return;
            }

            do {
                $kode = 'TMK-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
            } while (static::where('kode_pesanan', $kode)->exists());

            $order->kode_pesanan = $kode;
        });
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function getTotalHargaRupiahAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->total_harga, 0, ',', '.');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'baru' => 'Baru',
            'diproses' => 'Diproses',
            'dikirim' => 'Dikirim',
            'selesai' => 'Selesai',
            default => 'Batal',
        };
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'baru' => 'bg-sky-100 text-sky-800 border-sky-200',
            'diproses' => 'bg-amber-100 text-amber-800 border-amber-200',
            'dikirim' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            'selesai' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            default => 'bg-gray-100 text-gray-600 border-gray-200',
        };
    }

    public function getOngkirRupiahAttribute(): string
    {
        return (float) $this->ongkir > 0
            ? 'Rp ' . number_format((float) $this->ongkir, 0, ',', '.')
            : 'Gratis';
    }

    public function getMetodeSerahLabelAttribute(): string
    {
        return $this->metode_serah === 'ambil' ? 'Ambil di toko' : 'Dikirim';
    }

    public function isMidtrans(): bool
    {
        return $this->metode_pembayaran === 'midtrans';
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function getMetodePembayaranLabelAttribute(): string
    {
        return $this->isMidtrans()
            ? 'Payment Gateway (Midtrans)'
            : 'WhatsApp Penjual';
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Lunas',
            'pending' => 'Menunggu Pembayaran',
            'failed' => 'Pembayaran Gagal',
            'expired' => 'Kedaluwarsa',
            default => 'Belum Dibayar',
        };
    }

    public function getPaymentStatusBadgeAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'pending' => 'bg-amber-100 text-amber-800 border-amber-200',
            'failed', 'expired' => 'bg-rose-100 text-rose-800 border-rose-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }
}
