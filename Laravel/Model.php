<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    // 1. CONSTANTES
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_CASH = 'cash';
    public const PAYMENT_CARD = 'card';
    public const PAYMENT_TRANSFER = 'transfer';

    // 2. PROPIEDADES DE TABLA
    protected $table = 'orders';
    
    protected $primaryKey = 'id';
    
    public $incrementing = true;
    
    protected $keyType = 'int';
    
    public $timestamps = true;
    
    protected $connection = 'mysql';
    
    protected $perPage = 15;

    // 3. ASIGNACIÓN MASIVA
    protected $fillable = [
        'user_id',
        'order_code',
        'total',
        'subtotal',
        'tax',
        'discount',
        'status',
        'payment_method',
        'payment_status',
        'notes',
        'shipping_address',
        'billing_address',
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    // 4. CASTING DE ATRIBUTOS
    protected $casts = [
        'total' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'discount' => 'decimal:2',
        'shipping_address' => 'array',
        'billing_address' => 'array',
        'metadata' => 'array',
        'is_paid' => 'boolean',
        'paid_at' => 'datetime',
        'delivered_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // 5. ATRIBUTOS ADICIONALES (APPENDS)
    protected $appends = [
        'formatted_total',
        'status_label',
        'is_editable',
        'days_since_order',
    ];

    // 6. VALORES POR DEFECTO
    protected $attributes = [
        'status' => self::STATUS_PENDING,
        'payment_status' => 'unpaid',
        'discount' => 0,
    ];

    // 7. ATRIBUTOS OCULTOS
    protected $hidden = [
        'deleted_at',
    ];

    // 8. ATRIBUTOS VISIBLES (alternativa a hidden)
    // protected $visible = ['id', 'order_code', 'total'];

    // 9. EVENTOS DEL MODELO (Boot)
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            if (empty($order->order_code)) {
                $order->order_code = self::generateOrderCode();
            }
        });

        static::updating(function ($order) {
            if ($order->isDirty('status') && $order->status === self::STATUS_COMPLETED) {
                $order->delivered_at = now();
            }
        });

        static::deleting(function ($order) {
            // Lógica antes de eliminar
        });
    }

    // ========================================
    // 10. RELACIONES
    // ========================================

    // BelongsTo (N:1)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    // HasMany (1:N)
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // BelongsToMany (N:M)
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'order_items')
            ->withPivot('quantity', 'price', 'subtotal')
            ->withTimestamps();
    }

    // HasOne
    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    // MorphMany / MorphTo (Polimórficas)
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    // ========================================
    // 11. SCOPES (Query Scopes)
    // ========================================

    // Local Scopes
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_PENDING,
            self::STATUS_PROCESSING
        ]);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeByUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeRecent(Builder $query, int $days = 30): Builder
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    public function scopeWithTotal(Builder $query, float $min, float $max): Builder
    {
        return $query->whereBetween('total', [$min, $max]);
    }

    // ========================================
    // 12. ACCESSORS (Atributos Calculados)
    // ========================================

    public function getFormattedTotalAttribute(): string
    {
        return '$' . number_format($this->total, 2);
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            self::STATUS_PENDING => 'Pendiente',
            self::STATUS_PROCESSING => 'En Proceso',
            self::STATUS_COMPLETED => 'Completado',
            self::STATUS_CANCELLED => 'Cancelado',
            default => 'Desconocido',
        };
    }

    public function getIsEditableAttribute(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_PROCESSING
        ]);
    }

    public function getDaysSinceOrderAttribute(): int
    {
        return $this->created_at->diffInDays(now());
    }

    public function getFullAddressAttribute(): string
    {
        $address = $this->shipping_address;
        return "{$address['street']}, {$address['city']}, {$address['country']}";
    }

    // ========================================
    // 13. MUTATORS (Setters)
    // ========================================

    public function setOrderCodeAttribute($value): void
    {
        $this->attributes['order_code'] = strtoupper($value);
    }

    public function setTotalAttribute($value): void
    {
        $this->attributes['total'] = round($value, 2);
    }

    // ========================================
    // 14. MÉTODOS ESTÁTICOS
    // ========================================

    public static function generateOrderCode(): string
    {
        do {
            $code = 'ORD-' . strtoupper(Str::random(8));
        } while (self::where('order_code', $code)->exists());

        return $code;
    }

    public static function getTotalRevenue(int $userId = null): float
    {
        $query = self::where('status', self::STATUS_COMPLETED);
        
        if ($userId) {
            $query->where('user_id', $userId);
        }

        return $query->sum('total');
    }

    public static function getStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_PROCESSING,
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
        ];
    }

    // ========================================
    // 15. MÉTODOS DE INSTANCIA (Helpers)
    // ========================================

    public function calculateTotal(): float
    {
        return $this->subtotal + $this->tax - $this->discount;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_PROCESSING
        ]) && !$this->isPaid();
    }

    public function markAsCompleted(): bool
    {
        $this->status = self::STATUS_COMPLETED;
        $this->delivered_at = now();
        
        return $this->save();
    }

    public function cancel(string $reason = null): bool
    {
        if (!$this->canBeCancelled()) {
            return false;
        }

        $this->status = self::STATUS_CANCELLED;
        $this->notes = $reason ?? 'Cancelado por el usuario';
        
        return $this->save();
    }

    public function addItem(int $productId, int $quantity, float $price): void
    {
        $this->items()->create([
            'product_id' => $productId,
            'quantity' => $quantity,
            'price' => $price,
            'subtotal' => $quantity * $price,
        ]);

        $this->recalculateTotal();
    }

    protected function recalculateTotal(): void
    {
        $this->subtotal = $this->items()->sum('subtotal');
        $this->tax = $this->subtotal * 0.16; // 16% IVA
        $this->total = $this->calculateTotal();
        $this->save();
    }

    // ========================================
    // 16. MÉTODOS DE CONSULTA PERSONALIZADOS
    // ========================================

    public static function findByCode(string $code): ?self
    {
        return self::where('order_code', $code)->first();
    }

    public function loadFullDetails(): self
    {
        return $this->load([
            'user',
            'items.product',
            'payments',
            'invoice'
        ]);
    }
}