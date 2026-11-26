<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashflowMovement extends Model
{
    use BelongsToTenant, HasFactory;

    public const TYPE_INCOME = 'income';
    public const TYPE_EXPENSE = 'expense';

    public const METHOD_CASH = 'cash';
    public const METHOD_CARD = 'card';
    public const METHOD_TRANSFER = 'transfer';
    public const METHOD_SEPA = 'sepa';

    /** @var array<string, string> */
    public const TYPES = [
        self::TYPE_INCOME => 'Ingreso',
        self::TYPE_EXPENSE => 'Gasto',
    ];

    /** @var array<string, string> */
    public const PAYMENT_METHODS = [
        self::METHOD_CASH => 'Efectivo',
        self::METHOD_CARD => 'Tarjeta',
        self::METHOD_TRANSFER => 'Transferencia',
        self::METHOD_SEPA => 'Domiciliación SEPA',
    ];

    /** @var array<string, string> */
    public const CATEGORIES = [
        'Servicios' => 'Servicios',
        'Pedidos' => 'Pedidos',
        'Proveedores' => 'Proveedores',
        'Alquiler' => 'Alquiler',
        'Suministros' => 'Suministros',
        'Personal' => 'Personal',
        'Impuestos' => 'Impuestos y tasas',
        'Otros' => 'Otros',
    ];

    protected $table = 'cashflow_movements';

    protected $fillable = [
        'tenant_id',
        'type',
        'category',
        'concept',
        'amount',
        'movement_date',
        'payment_method',
        'source_type',
        'source_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'movement_date' => 'date',
            'source_id' => 'integer',
        ];
    }
}
