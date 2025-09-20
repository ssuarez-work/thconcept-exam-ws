<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VentaModel extends Model
{
    protected $table = 'ventas';
    protected $primaryKey = 'id_venta';

    protected $fillable = ['monto','fk_cliente','estatus'];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(ClientModel::class, 'fk_cliente', (new ClientModel)->getKeyName());
    }
}
