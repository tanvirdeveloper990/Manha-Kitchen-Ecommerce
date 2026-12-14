<?php

namespace App\Services;

use App\Models\Order;

class PurchaseMatching
{
    private const DISTRICTS = ['dhaka','gazipur','narayanganj','narsingdi','munshiganj','manikganj','tangail','kishoreganj','faridpur','gopalganj','madaripur','rajbari','shariatpur','chattogram','chittagong',"cox's bazar",'coxs bazar','cumilla','comilla','feni','noakhali','lakshmipur','chandpur','brahmanbaria','rangamati','khagrachhari','bandarban','sylhet','moulvibazar','habiganj','sunamganj','rajshahi','bogura','bogra','pabna','sirajganj','natore','naogaon','chapainawabganj','joypurhat','khulna','jashore','jessore','satkhira','bagerhat','narail','magura','jhenaidah','kushtia','chuadanga','meherpur','barishal','barisal','patuakhali','bhola','pirojpur','jhalokati','barguna','rangpur','dinajpur','kurigram','gaibandha','nilphamari','lalmonirhat','thakurgaon','panchagarh','mymensingh','jamalpur','sherpur','netrokona'];

    /** Matching data for a confirmed order, using fields supported by the Stape Meta tag. */
    public static function forOrder(Order $order): array
    {
        $name = mb_strtolower(trim((string) $order->customer_name));
        [$first, $last] = array_pad(preg_split('/\s+/u', $name, 2) ?: [], 2, null);
        $email = mb_strtolower(trim((string) $order->email));
        $phone = self::phone($order->phone);
        $address = (string) $order->address;
        $city = self::city($address, (string) $order->area);
        $zip = preg_match('/\b(\d{4})\b/', $address, $match) ? $match[1] : null;
        $hash = fn (?string $value) => filled($value) ? hash('sha256', $value) : null;

        return array_filter([
            'email_address' => $hash($email),
            'phone_number' => $hash($phone),
            'address' => array_filter([
                'sha256_first_name' => $hash($first),
                'sha256_last_name' => $hash($last),
                'city' => $city ? $hash(str_replace([' ', "'"], '', $city)) : null,
                'postal_code' => $hash($zip),
                'country' => $hash('bd'),
            ]),
        ]);
    }

    /** City from the address text (district name), or Dhaka for "Inside Dhaka" delivery. */
    private static function city(string $address, string $area): ?string
    {
        $text = mb_strtolower($address);
        foreach (self::DISTRICTS as $district) {
            if ($text !== '' && preg_match('/\b'.preg_quote($district, '/').'\b/u', $text)) {
                return ['chittagong' => 'chattogram', 'comilla' => 'cumilla', 'bogra' => 'bogura', 'jessore' => 'jashore', 'barisal' => 'barishal', 'coxs bazar' => "cox's bazar"][$district] ?? $district;
            }
        }

        return $area === 'inside_dhaka' ? 'dhaka' : null;
    }

    /** Bangladesh numbers in international digits-only form: 8801XXXXXXXXX. */
    private static function phone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (preg_match('/^01\d{9}$/', $digits)) {
            $digits = '88'.$digits;
        }

        return strlen($digits) >= 8 ? $digits : null;
    }
}
