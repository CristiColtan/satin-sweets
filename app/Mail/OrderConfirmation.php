<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderConfirmation extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [60, 300];

    public function __construct(public Order $order)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Am primit comanda ta #{$this->order->order_number}");
    }

    public function content(): Content
    {
        // produsul poate fi șters între timp, dar rămâne în comandă
        $this->order->load(['details', 'items.addons', 'items.product' => fn($query) => $query->withTrashed()]);

        $details = $this->order->details;

        return new Content(
            view: 'emails.order-confirmation',
            text: 'emails.order-confirmation-text',
            with: [
                'details' => $details,
                'recipient' => "{$details->last_name} {$details->first_name}, {$details->phone_number}",
                'company' => ($details->invoice_details['company_name'] ?? '') . ', CUI ' . ($details->invoice_details['cui'] ?? ''),
                'address' => implode(', ', [$details->address, $details->city, $details->state, $details->zipcode]),
                'deliveryDate' => $this->order->delivery_date->locale('ro')->isoFormat('dddd, D MMMM YYYY'),
                'orderUrl' => rtrim(config('app.frontend_url'), '/') . "/orders/{$this->order->id}",
                'money' => fn($value) => str_replace('.00', '', number_format((float)$value, 2, '.', '')) . ' RON',
                'addonLabel' => fn($addon) => ($addon->type === 'glitters' ? 'Sclipici: ' : '') . $addon->label . (!empty($addon->value['text']) ? ": „{$addon->value['text']}”" : ''),
            ],
        );
    }
}
