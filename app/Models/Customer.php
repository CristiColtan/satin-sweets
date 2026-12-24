<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Customer extends Model
{
    use HasFactory;

    public $incrementing = false;
    protected $fillable = [
        'user_id',
        'phone_number',
        'status'
    ];
    protected $primaryKey = 'user_id';
    protected $keyType = 'int';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function addresses()
    {
        return $this->hasMany(CustomerAddress::class, 'customer_id', 'user_id');
    }

    /*
     Clientul are mereu cel mult o adresă implicită:
     prima adresă devine implicită, iar la ștergerea ei trece la cea mai nouă rămasă.
    */
    public function saveShippingAddress(array $data, ?CustomerAddress $address = null): CustomerAddress
    {
        return DB::transaction(function () use ($data, $address) {
            self::whereKey($this->user_id)->lockForUpdate()->first();

            $address ??= $this->addresses()->make(['country_code' => 'RO']);
            $wantsDefault = (bool)($data['is_default'] ?? false);
            unset($data['is_default']);

            $otherDefault = $this->addresses()->shipping()->where('is_default', true)->whereKeyNot($address->id)->exists();

            $address->fill($data);
            $address->is_default = $wantsDefault || !$otherDefault;
            $address->save();

            if ($address->is_default) {
                $this->addresses()->shipping()->whereKeyNot($address->id)->update(['is_default' => false]);
            }

            return $address;
        });
    }

    public function deleteShippingAddress(CustomerAddress $address): void
    {
        DB::transaction(function () use ($address) {
            self::whereKey($this->user_id)->lockForUpdate()->first();

            $address->delete();

            if (!$this->addresses()->shipping()->where('is_default', true)->exists()) {
                $this->addresses()->shipping()->latest('id')->first()?->update(['is_default' => true]);
            }
        });
    }
}
