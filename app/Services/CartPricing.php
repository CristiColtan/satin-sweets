<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\Coupon;
use App\Models\Product;
use DomainException;

/*
    Singurul loc în care se calculează prețurile: coșul și comanda folosesc același rezultat.
    Sumele se adună în bani (int), ca să nu apară erori de rotunjire.
*/

class CartPricing
{
    const FREE_TRANSPORT_FROM = 300;
    const TRANSPORT_PRICE = 25;

    public static function itemRules(): array
    {
        return [
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.addons' => 'nullable|array',

            'items.*.addons.photoSelected' => 'nullable|boolean',
            'items.*.addons.photoUrls' => 'nullable|array',
            'items.*.addons.photoUrls.*' => 'nullable|string|max:2048',

            'items.*.addons.glitterId' => 'nullable|integer',
            'items.*.addons.glitterColor' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/',
            ],

            'items.*.addons.ribbonText' => 'nullable|string|max:55',

            'items.*.addons.led' => 'nullable|boolean',

            'coupon_code' => 'nullable|string|max:50',
        ];
    }

    public static function accessory(string $subType): ?Addon
    {
        return Addon::where('type', 'b_accessories')
            ->where('sub_type', $subType)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();
    }

    public function quote(array $items, ?string $couponCode = null, bool $lockCoupon = false): array
    {
        $lines = array_map(fn($item) => $this->priceItem($item), array_values($items));

        $subtotal = array_sum(array_column($lines, 'total_cents'));
        $transport = $subtotal < self::FREE_TRANSPORT_FROM * 100 ? self::TRANSPORT_PRICE * 100 : 0;

        [$coupon, $couponMessage] = $this->findCoupon($couponCode, $subtotal / 100, $lockCoupon);
        $discount = $coupon ? min($subtotal, $this->toCents($coupon->computeDiscount($subtotal / 100))) : 0;

        return [
            'items' => $lines,
            'subtotal' => $subtotal / 100,
            'transport' => $transport / 100,
            'until_free_transport' => max(0, self::FREE_TRANSPORT_FROM * 100 - $subtotal) / 100,
            'discount' => $discount / 100,
            'total' => ($subtotal - $discount + $transport) / 100,
            'coupon' => $coupon,
            'coupon_message' => $couponMessage,
        ];
    }

    // varianta trimisă către pagină, fără datele interne
    public function present(array $quote): array
    {
        return [
            ...$quote,
            'coupon' => $quote['coupon']?->code,
            'items' => array_map(fn($line) => [
                'product_id' => $line['product_id'],
                'title' => $line['title'],
                'unit_price' => $line['unit_cents'] / 100,
                'unavailable' => $line['unavailable'],
            ], $quote['items']),
        ];
    }

    public function sameTotal(array $quote, $expectedTotal): bool
    {
        return $this->toCents($quote['total']) === $this->toCents($expectedTotal);
    }

    protected function toCents($value): int
    {
        return (int)round((float)$value * 100);
    }

    protected function priceItem(array $item): array
    {
        $product = Product::with('categories.parent.parent.parent')->find($item['product_id']);
        $quantity = (int)$item['quantity'];
        $price = $product?->discounted_price ?? $product?->price ?? 0;

        $line = [
            'product_id' => (int)$item['product_id'],
            'title' => $product?->title,
            'quantity' => $quantity,
            'product_price' => $price,
            'addons' => [],
            'unit_cents' => 0,
            'total_cents' => 0,
            'unavailable' => null,
        ];

        if (!$product || !$product->published) {
            return [...$line, 'unavailable' => 'Produsul nu mai este disponibil.'];
        }

        try {
            $line['addons'] = $this->priceAddons($product, $item['addons'] ?? []);
        } catch (DomainException $e) {
            return [...$line, 'unavailable' => $e->getMessage()];
        }

        $line['unit_cents'] = $this->toCents($price)
            + array_sum(array_map(fn($addon) => $this->toCents($addon['price']), $line['addons']));
        $line['total_cents'] = $line['unit_cents'] * $quantity;

        return $line;
    }

    protected function priceAddons(Product $product, array $addons): array
    {
        $lines = [];

        if (!empty($addons['glitterId'])) {
            $glitter = Addon::where('id', $addons['glitterId'])->where('type', 'glitters')->where('is_active', true)->first();

            $lines[] = $this->addonLine($glitter, $product, 'Sclipici', [
                'key' => 'glitter',
                'hex_code' => $addons['glitterColor'] ?? $glitter?->hex_code,
            ]);
        }

        if (trim($addons['ribbonText'] ?? '') !== '') {
            $lines[] = $this->addonLine(self::accessory('ribbon'), $product, 'Panglică', [
                'key' => 'ribbon',
                'text' => $addons['ribbonText'],
            ]);
        }

        if (!empty($addons['led'])) {
            $lines[] = $this->addonLine(self::accessory('led'), $product, 'LED', [
                'key' => 'led',
                'enabled' => true,
            ]);
        }

        if (!empty($addons['photoSelected'])) {
            $photoUrls = array_filter($addons['photoUrls'] ?? [], fn($url) => is_string($url) && trim($url) !== '');
            $photo = $photoUrls ? self::accessory('photo') : null;

            foreach ($photoUrls as $url) {
                $lines[] = $this->addonLine($photo, $product, 'Fotografie', ['key' => 'photo', 'url' => $url]);
            }
        }

        return $lines;
    }

    protected function addonLine(?Addon $addon, Product $product, string $label, array $value): array
    {
        if (!$addon || !$this->isAllowedFor($addon, $product)) {
            throw new DomainException("Accesoriul „{$label}” nu mai este disponibil pentru acest produs.");
        }

        return [
            'addon_id' => $addon->id,
            'type' => $addon->type,
            'label' => $addon->name,
            'value' => [...$value, 'key' => $addon->sub_type ?? $value['key']],
            'price' => $addon->price,
        ];
    }

    protected function isAllowedFor(Addon $addon, Product $product): bool
    {
        $addon->loadMissing('categories.parent.parent.parent');

        return $addon->categories->map(fn($category) => $category->topParent()->id)
            ->intersect($product->categories->map(fn($category) => $category->topParent()->id))
            ->isNotEmpty();
    }

    // întoarce [cupon, mesaj]: mesajul explică de ce un cod nu se aplică
    protected function findCoupon(?string $code, float $subtotal, bool $lock): array
    {
        $code = strtoupper(trim($code ?? ''));

        if ($code === '') {
            return [null, null];
        }

        $coupon = Coupon::where('code', $code)->when($lock, fn($query) => $query->lockForUpdate())->first();

        if (!$coupon || !$coupon->isValidNow()) {
            return [null, 'Codul introdus nu este valid sau a expirat!'];
        }

        if ($subtotal < $coupon->min_subtotal) {
            return [null, "Pentru codul {$coupon->code} valoarea produselor trebuie să fie de cel puțin {$coupon->min_subtotal} RON."];
        }

        return [$coupon, null];
    }
}
