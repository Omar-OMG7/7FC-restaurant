<?php
/**
 * 7FC Restaurant Web Application
 * ---------------------------------------------------------------------------
 * includes/delivery.php - delivery zones, fees and time estimates.
 *
 * The fee for an order is ALWAYS looked up here on the server from the
 * chosen zone name. A fee or total sent by the browser is never trusted,
 * so a customer cannot give themselves free delivery by editing the page.
 * Zones are the areas around E-JUST (Borg El Arab) and Alexandria.
 */

declare(strict_types=1);

/** Delivery zones and their fees in EGP: zone name => fee. */
function delivery_zones(): array
{
    return [
        'Borg El Arab'     => 20.0,
        'New Borg El Arab' => 25.0,
        'King Mariout'     => 35.0,
        'Amreya'           => 40.0,
        'Agami'            => 50.0,
        'Alexandria (city)' => 60.0,
    ];
}

/** Fee for a zone, or null when the zone is not one we deliver to. */
function delivery_fee_for_zone(string $zone): ?float
{
    $zones = delivery_zones();
    return $zones[$zone] ?? null;
}

/** Human-friendly preparation/delivery estimate per order type. */
function estimated_time_for(string $orderType): string
{
    $estimates = [
        'dine_in'  => '15-20 minutes',
        'pickup'   => '20 minutes',
        'delivery' => '45-60 minutes',
    ];
    return $estimates[$orderType] ?? '20 minutes';
}

/** One-line printable form of a delivery address snapshot. */
function format_delivery_address(array $order): string
{
    $parts = [];
    if (!empty($order['delivery_street'])) {
        $parts[] = $order['delivery_street'];
    }
    if (!empty($order['delivery_building'])) {
        $parts[] = 'Building ' . $order['delivery_building'];
    }
    if (($order['delivery_floor'] ?? '') !== '' && $order['delivery_floor'] !== null) {
        $parts[] = 'Floor ' . $order['delivery_floor'];
    }
    if (($order['delivery_apartment'] ?? '') !== '' && $order['delivery_apartment'] !== null) {
        $parts[] = 'Apartment ' . $order['delivery_apartment'];
    }
    if (!empty($order['delivery_area'])) {
        $parts[] = $order['delivery_area'];
    }
    if (!empty($order['delivery_landmark'])) {
        $parts[] = 'Near ' . $order['delivery_landmark'];
    }
    return implode(', ', $parts);
}
