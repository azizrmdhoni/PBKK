<?php

namespace App\Services;

final class PaymentChannels
{
    private const METHODS = [
        'other_qris' => ['QRIS', 'Pindai kode bayar dari aplikasi bank atau dompet digital.', 'qr-code'],
        'bca_va' => ['BCA Virtual Account', 'Bayar melalui BCA mobile, myBCA, atau ATM BCA.', 'bank'],
        'bni_va' => ['BNI Virtual Account', 'Bayar melalui wondr by BNI, internet banking, atau ATM.', 'bank'],
        'bri_va' => ['BRI Virtual Account', 'Bayar dengan BRImo atau ATM BRI.', 'bank'],
        'echannel' => ['Mandiri Bill Payment', 'Bayar melalui Livin’ by Mandiri atau ATM Mandiri.', 'bank'],
        'permata_va' => ['Permata Virtual Account', 'Bayar melalui PermataMobile X atau ATM.', 'bank'],
        'gopay' => ['GoPay', 'Konfirmasi pembayaran di aplikasi GoPay atau Gojek.', 'phone'],
        'shopeepay' => ['ShopeePay', 'Konfirmasi pembayaran melalui ShopeePay.', 'phone'],
        'dana' => ['DANA', 'Konfirmasi pembayaran di aplikasi DANA.', 'phone'],
        'ovo' => ['OVO', 'Setujui permintaan pembayaran di aplikasi OVO.', 'phone'],
        'credit_card' => ['Kartu kredit', 'Konfirmasi pembayaran pada halaman bank penerbit.', 'credit-card'],
        'alfamart' => ['Alfamart', 'Tunjukkan kode pembayaran kepada kasir.', 'shop'],
        'indomaret' => ['Indomaret', 'Tunjukkan kode pembayaran kepada kasir.', 'shop'],
    ];

    public static function available(): array
    {
        return array_intersect_key(self::METHODS, array_flip(self::configured()));
    }

    public static function configured(): array
    {
        return array_values(array_filter(array_unique(array_map('trim', explode(',', (string) env('tiketin.midtransChannels', ''))))));
    }

    public static function label(?string $channel): string
    {
        return self::METHODS[$channel][0] ?? match ($channel) {
            'qris' => 'QRIS', 'bank_transfer' => 'Virtual Account', 'manual' => 'Transfer manual',
            'demo' => 'Simulasi', 'cstore' => 'Gerai ritel', default => 'Midtrans',
        };
    }
}
