<?php

namespace Database\Seeders;

use App\Enums\DelaySeverity;
use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data for Group C: Southeast Asia -> Australia.
 *
 * Every value is calculated relative to "now" so the dataset always looks
 * current. Delay severities follow config/cargotrace.php (0-6h LOW,
 * >6-24h MEDIUM, >24h HIGH) and DOCUMENTATION_ISSUE is the dominant
 * exception type, matching the group scenario.
 */
class DatabaseSeeder extends Seeder
{
    private Carbon $now;

    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, Carrier> */
    private array $carriers = [];

    /** @var array<string, Location> */
    private array $locations = [];

    /** @var array<int, Shipment> */
    private array $shipments = [];

    public function run(): void
    {
        $this->now = now();

        $this->seedUsers();
        $this->seedCarriers();
        $this->seedLocations();
        $this->seedShipments();
        $this->seedNotifications();
        $this->seedAuditLogs();
    }

    private function seedUsers(): void
    {
        $accounts = [
            'admin' => ['Ayu Kartika', 'admin@cargotrace.test', UserRole::ADMIN],
            'operator' => ['Budi Santoso', 'operator@cargotrace.test', UserRole::OPERATOR],
            'operator2' => ['Siti Rahma', 'operator2@cargotrace.test', UserRole::OPERATOR],
            'customer' => ['Nusantara Exports', 'customer@cargotrace.test', UserRole::CUSTOMER],
            'customer2' => ['Java Agri Traders', 'customer2@cargotrace.test', UserRole::CUSTOMER],
            'customer3' => ['Lion City Electronics', 'customer3@cargotrace.test', UserRole::CUSTOMER],
        ];

        foreach ($accounts as $key => [$name, $email, $role]) {
            $this->users[$key] = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make((string) config('cargotrace.demo_password', 'password')),
                'role' => $role,
                'email_verified_at' => $this->now,
            ]);
        }
    }

    private function seedCarriers(): void
    {
        $carriers = [
            'OCNL' => ['OceanLink Shipping', 'ops@oceanlink.example', 'https://oceanlink.example/track'],
            'AUFR' => ['AusFreight Logistics', 'support@ausfreight.example', 'https://ausfreight.example/track'],
            'TACO' => ['TransAsia Cargo', 'hello@transasiacargo.example', 'https://transasiacargo.example/track'],
            'SCL' => ['Southern Cross Lines', 'operations@southerncross.example', 'https://southerncross.example/track'],
        ];

        foreach ($carriers as $code => [$name, $email, $url]) {
            $this->carriers[$code] = Carrier::create([
                'name' => $name,
                'code' => $code,
                'contact_email' => $email,
                'tracking_url' => $url,
                'is_active' => true,
            ]);
        }
    }

    private function seedLocations(): void
    {
        $locations = [
            // Southeast Asia origins
            ['SGSIN', 'Port of Singapore', 'Singapore', 'Singapore', 'port', 1.264000, 103.840000],
            ['IDTPP', 'Tanjung Priok Port', 'Jakarta', 'Indonesia', 'port', -6.104000, 106.886000],
            ['IDSUB', 'Port of Tanjung Perak', 'Surabaya', 'Indonesia', 'port', -7.205000, 112.735000],
            ['MYPKG', 'Port Klang', 'Klang', 'Malaysia', 'port', 3.000000, 101.390000],
            ['THLCH', 'Laem Chabang Port', 'Chonburi', 'Thailand', 'port', 13.083000, 100.883000],
            ['VNSGN', 'Cat Lai Port', 'Ho Chi Minh City', 'Vietnam', 'port', 10.761000, 106.789000],

            // Australia destinations
            ['AUMEL', 'Port of Melbourne', 'Melbourne', 'Australia', 'port', -37.840000, 144.920000],
            ['AUSYD', 'Port of Sydney', 'Sydney', 'Australia', 'port', -33.860000, 151.210000],
            ['AUBNE', 'Port of Brisbane', 'Brisbane', 'Australia', 'port', -27.380000, 153.170000],
            ['AUFRE', 'Port of Fremantle', 'Fremantle', 'Australia', 'port', -32.050000, 115.740000],
            ['AUADL', 'Port Adelaide', 'Adelaide', 'Australia', 'port', -34.840000, 138.500000],
        ];

        foreach ($locations as [$code, $name, $city, $country, $type, $lat, $lng]) {
            $this->locations[$code] = Location::create([
                'code' => $code,
                'name' => $name,
                'city' => $city,
                'country' => $country,
                'type' => $type,
                'latitude' => $lat,
                'longitude' => $lng,
            ]);
        }
    }

    private function seedShipments(): void
    {
        $definitions = [
            [
                'number' => 1,
                'customer' => 'customer',
                'carrier' => 'OCNL',
                'origin' => 'IDTPP',
                'destination' => 'AUMEL',
                'cargo' => 'Consumer Electronics',
                'weight' => 12450.50,
                'volume' => 38.200,
                'expected_departure' => $this->at(-14),
                'expected_arrival' => $this->at(0, -12),
                'estimated_arrival' => $this->at(0, 12),
                'actual_departure' => $this->at(-14),
                'actual_arrival' => null,
                'status' => ShipmentStatus::IN_TRANSIT,
                'delay_hours' => 24.0,
                'delay_severity' => DelaySeverity::MEDIUM,
                'notes' => 'Documentation delay resolved after customs broker follow-up.',
                'created_at' => $this->at(-16),
                'items' => [
                    ['description' => 'Smartphones, mixed models', 'quantity' => 480, 'weight_kg' => 6400],
                    ['description' => 'Tablets and accessories', 'quantity' => 220, 'weight_kg' => 6050.5],
                ],
                'events' => [
                    ['status' => ShipmentStatus::CREATED, 'description' => 'Booking request registered.', 'location' => 'IDTPP', 'at' => $this->at(-16), 'by' => 'customer'],
                    ['status' => ShipmentStatus::BOOKED, 'description' => 'Space confirmed with OceanLink Shipping.', 'location' => 'IDTPP', 'at' => $this->at(-15), 'by' => 'operator'],
                    ['status' => ShipmentStatus::PICKED_UP, 'description' => 'Cargo collected from shipper warehouse.', 'location' => 'IDTPP', 'at' => $this->at(-14), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Vessel departed Tanjung Priok.', 'location' => 'IDTPP', 'at' => $this->at(-14)->addHours(6), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Transiting through the Java Sea.', 'lat' => -8.5, 'lng' => 114.0, 'at' => $this->at(-7), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Entering the Timor Sea.', 'lat' => -11.5, 'lng' => 125.0, 'at' => $this->at(-3), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Approaching Australian waters, documentation delay cleared.', 'lat' => -19.2, 'lng' => 121.5, 'at' => $this->at(0, -3), 'by' => 'operator'],
                ],
                'exceptions' => [
                    [
                        'type' => ExceptionType::DOCUMENTATION_ISSUE,
                        'severity' => ExceptionSeverity::MEDIUM,
                        'status' => ExceptionStatus::RESOLVED,
                        'description' => 'Commercial invoice and packing list did not match. Corrected documents submitted to carrier.',
                        'detected_at' => $this->at(-5),
                        'resolved_at' => $this->at(-5)->addHours(42),
                        'created_by' => 'operator',
                        'resolved_by' => 'operator',
                    ],
                ],
            ],
            [
                'number' => 2,
                'customer' => 'customer2',
                'carrier' => 'AUFR',
                'origin' => 'SGSIN',
                'destination' => 'AUSYD',
                'cargo' => 'Refrigerated Food',
                'weight' => 18600.00,
                'volume' => 42.500,
                'expected_departure' => $this->at(-10),
                'expected_arrival' => $this->at(0, -36),
                'estimated_arrival' => $this->at(0, 12),
                'actual_departure' => $this->at(-10),
                'actual_arrival' => null,
                'status' => ShipmentStatus::IN_TRANSIT,
                'delay_hours' => 48.0,
                'delay_severity' => DelaySeverity::HIGH,
                'notes' => 'Held at sea pending certificate of origin. Cold chain intact.',
                'created_at' => $this->at(-12),
                'items' => [
                    ['description' => 'Frozen seafood pallets', 'quantity' => 36, 'weight_kg' => 18600],
                ],
                'events' => [
                    ['status' => ShipmentStatus::CREATED, 'description' => 'Booking request registered.', 'location' => 'SGSIN', 'at' => $this->at(-12), 'by' => 'customer2'],
                    ['status' => ShipmentStatus::BOOKED, 'description' => 'Reefer container allocated.', 'location' => 'SGSIN', 'at' => $this->at(-11), 'by' => 'operator'],
                    ['status' => ShipmentStatus::PICKED_UP, 'description' => 'Reefer container loaded at Port of Singapore.', 'location' => 'SGSIN', 'at' => $this->at(-10), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Vessel departed Singapore.', 'location' => 'SGSIN', 'at' => $this->at(-10)->addHours(8), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Crossing into the Indian Ocean.', 'lat' => 0.5, 'lng' => 110.0, 'at' => $this->at(-7), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Held for missing certificate of origin.', 'lat' => -8.0, 'lng' => 118.0, 'at' => $this->at(-2), 'is_exception' => true, 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Awaiting documentation clearance before berth allocation.', 'lat' => -12.0, 'lng' => 122.0, 'at' => $this->at(-1), 'by' => 'operator'],
                ],
                'exceptions' => [
                    [
                        'type' => ExceptionType::DOCUMENTATION_ISSUE,
                        'severity' => ExceptionSeverity::HIGH,
                        'status' => ExceptionStatus::OPEN,
                        'description' => 'Certificate of origin missing from the document set. Carrier will not release cargo until resolved.',
                        'detected_at' => $this->at(-2),
                        'created_by' => 'operator',
                    ],
                    [
                        'type' => ExceptionType::CUSTOMS_HOLD,
                        'severity' => ExceptionSeverity::MEDIUM,
                        'status' => ExceptionStatus::RESOLVED,
                        'description' => 'Random customs inspection at origin completed without findings.',
                        'detected_at' => $this->at(-6),
                        'resolved_at' => $this->at(-6)->addHours(46),
                        'created_by' => 'operator',
                        'resolved_by' => 'operator2',
                    ],
                ],
            ],
            [
                'number' => 3,
                'customer' => 'customer3',
                'carrier' => 'TACO',
                'origin' => 'THLCH',
                'destination' => 'AUMEL',
                'cargo' => 'Rubber Products',
                'weight' => 21000.00,
                'volume' => 30.000,
                'expected_departure' => $this->at(-8),
                'expected_arrival' => $this->at(0, 24),
                'estimated_arrival' => $this->at(0, 20),
                'actual_departure' => $this->at(-8),
                'actual_arrival' => null,
                'status' => ShipmentStatus::IN_TRANSIT,
                'delay_hours' => null,
                'delay_severity' => null,
                'notes' => 'Sailing on schedule.',
                'created_at' => $this->at(-10),
                'items' => [
                    ['description' => 'Raw rubber bales', 'quantity' => 700, 'weight_kg' => 21000],
                ],
                'events' => [
                    ['status' => ShipmentStatus::CREATED, 'description' => 'Booking request registered.', 'location' => 'THLCH', 'at' => $this->at(-10), 'by' => 'customer3'],
                    ['status' => ShipmentStatus::BOOKED, 'description' => 'Space confirmed with TransAsia Cargo.', 'location' => 'THLCH', 'at' => $this->at(-9), 'by' => 'operator'],
                    ['status' => ShipmentStatus::PICKED_UP, 'description' => 'Cargo loaded at Laem Chabang.', 'location' => 'THLCH', 'at' => $this->at(-8), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Vessel departed Laem Chabang.', 'location' => 'THLCH', 'at' => $this->at(-8)->addHours(10), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Transiting the South China Sea.', 'lat' => 2.0, 'lng' => 105.0, 'at' => $this->at(-4), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Sailing on schedule through the Arafura Sea.', 'lat' => -9.0, 'lng' => 116.0, 'at' => $this->at(0, -6), 'by' => 'operator'],
                ],
                'exceptions' => [],
            ],
            [
                'number' => 4,
                'customer' => 'customer',
                'carrier' => 'SCL',
                'origin' => 'IDSUB',
                'destination' => 'AUFRE',
                'cargo' => 'Machinery Parts',
                'weight' => 15800.75,
                'volume' => 26.400,
                'expected_departure' => $this->at(0, -60),
                'expected_arrival' => $this->at(2),
                'estimated_arrival' => $this->at(3)->addHours(6),
                'actual_departure' => null,
                'actual_arrival' => null,
                'status' => ShipmentStatus::PICKED_UP,
                'delay_hours' => 30.0,
                'delay_severity' => DelaySeverity::HIGH,
                'notes' => 'Waiting for export permit before vessel loading.',
                'created_at' => $this->at(-8),
                'items' => [
                    ['description' => 'CNC machine assemblies', 'quantity' => 4, 'weight_kg' => 12000.75],
                    ['description' => 'Spare parts crate', 'quantity' => 8, 'weight_kg' => 3800],
                ],
                'events' => [
                    ['status' => ShipmentStatus::CREATED, 'description' => 'Booking request registered.', 'location' => 'IDSUB', 'at' => $this->at(-8), 'by' => 'customer'],
                    ['status' => ShipmentStatus::BOOKED, 'description' => 'Space reserved with Southern Cross Lines.', 'location' => 'IDSUB', 'at' => $this->at(-7), 'by' => 'operator'],
                    ['status' => ShipmentStatus::PICKED_UP, 'description' => 'Cargo picked up, awaiting export documents.', 'location' => 'IDSUB', 'at' => $this->at(0, -60), 'by' => 'operator'],
                    ['status' => ShipmentStatus::PICKED_UP, 'description' => 'Documentation issue reported: export permit missing.', 'location' => 'IDSUB', 'at' => $this->at(0, -30), 'is_exception' => true, 'by' => 'operator'],
                ],
                'exceptions' => [
                    [
                        'type' => ExceptionType::DOCUMENTATION_ISSUE,
                        'severity' => ExceptionSeverity::HIGH,
                        'status' => ExceptionStatus::INVESTIGATING,
                        'description' => 'Export permit not issued by the trade authority. Operator is coordinating with the shipper.',
                        'detected_at' => $this->at(0, -30),
                        'created_by' => 'operator',
                    ],
                ],
            ],
            [
                'number' => 5,
                'customer' => 'customer2',
                'carrier' => 'OCNL',
                'origin' => 'MYPKG',
                'destination' => 'AUBNE',
                'cargo' => 'Palm Oil Derivatives',
                'weight' => 24000.00,
                'volume' => 28.000,
                'expected_departure' => $this->at(2),
                'expected_arrival' => $this->at(9),
                'estimated_arrival' => $this->at(9),
                'actual_departure' => null,
                'actual_arrival' => null,
                'status' => ShipmentStatus::BOOKED,
                'delay_hours' => null,
                'delay_severity' => null,
                'notes' => 'Awaiting vessel loading window.',
                'created_at' => $this->at(-3),
                'items' => [
                    ['description' => 'Flexitank containers of refined palm oil', 'quantity' => 12, 'weight_kg' => 24000],
                ],
                'events' => [
                    ['status' => ShipmentStatus::CREATED, 'description' => 'Booking request registered.', 'location' => 'MYPKG', 'at' => $this->at(-3), 'by' => 'customer2'],
                    ['status' => ShipmentStatus::BOOKED, 'description' => 'Space confirmed on the next Brisbane service.', 'location' => 'MYPKG', 'at' => $this->at(-1), 'by' => 'operator'],
                ],
                'exceptions' => [],
            ],
            [
                'number' => 6,
                'customer' => 'customer3',
                'carrier' => 'TACO',
                'origin' => 'VNSGN',
                'destination' => 'AUSYD',
                'cargo' => 'Garment & Textiles',
                'weight' => 9200.00,
                'volume' => 55.000,
                'expected_departure' => $this->at(-7),
                'expected_arrival' => $this->at(0, -6),
                'estimated_arrival' => $this->at(0, 6),
                'actual_departure' => $this->at(-7),
                'actual_arrival' => null,
                'status' => ShipmentStatus::IN_TRANSIT,
                'delay_hours' => 12.0,
                'delay_severity' => DelaySeverity::MEDIUM,
                'notes' => 'Recovered from documentation and transhipment congestion delays.',
                'created_at' => $this->at(-9),
                'items' => [
                    ['description' => 'Cartons of apparel', 'quantity' => 640, 'weight_kg' => 9200],
                ],
                'events' => [
                    ['status' => ShipmentStatus::CREATED, 'description' => 'Booking request registered.', 'location' => 'VNSGN', 'at' => $this->at(-9), 'by' => 'customer3'],
                    ['status' => ShipmentStatus::BOOKED, 'description' => 'Space confirmed with TransAsia Cargo.', 'location' => 'VNSGN', 'at' => $this->at(-8), 'by' => 'operator'],
                    ['status' => ShipmentStatus::PICKED_UP, 'description' => 'Cargo collected at Cat Lai Port.', 'location' => 'VNSGN', 'at' => $this->at(-7), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Vessel departed Ho Chi Minh City.', 'location' => 'VNSGN', 'at' => $this->at(-7)->addHours(5), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Documentation issue flagged at transhipment.', 'lat' => 5.0, 'lng' => 108.0, 'at' => $this->at(-6), 'is_exception' => true, 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Port congestion at the transhipment hub.', 'lat' => -6.0, 'lng' => 110.0, 'at' => $this->at(-4), 'is_exception' => true, 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Back on schedule after delays.', 'lat' => -20.0, 'lng' => 118.0, 'at' => $this->at(0, -2), 'by' => 'operator'],
                ],
                'exceptions' => [
                    [
                        'type' => ExceptionType::DOCUMENTATION_ISSUE,
                        'severity' => ExceptionSeverity::LOW,
                        'status' => ExceptionStatus::RESOLVED,
                        'description' => 'Minor discrepancy on the packing list corrected at transhipment.',
                        'detected_at' => $this->at(-6),
                        'resolved_at' => $this->at(-6)->addHours(44),
                        'created_by' => 'operator',
                        'resolved_by' => 'operator',
                    ],
                    [
                        'type' => ExceptionType::PORT_CONGESTION,
                        'severity' => ExceptionSeverity::MEDIUM,
                        'status' => ExceptionStatus::RESOLVED,
                        'description' => 'Delayed berth window at the transhipment hub.',
                        'detected_at' => $this->at(-4),
                        'resolved_at' => $this->at(-4)->addHours(36),
                        'created_by' => 'operator',
                        'resolved_by' => 'operator2',
                    ],
                ],
            ],
            [
                'number' => 7,
                'customer' => 'customer',
                'carrier' => 'AUFR',
                'origin' => 'SGSIN',
                'destination' => 'AUMEL',
                'cargo' => 'Medical Supplies',
                'weight' => 4300.00,
                'volume' => 18.000,
                'expected_departure' => $this->at(-20),
                'expected_arrival' => $this->at(-6),
                'estimated_arrival' => $this->at(-6),
                'actual_departure' => $this->at(-20),
                'actual_arrival' => $this->at(-6)->subHours(6),
                'status' => ShipmentStatus::DELIVERED,
                'delay_hours' => null,
                'delay_severity' => null,
                'notes' => 'Delivered ahead of schedule.',
                'created_at' => $this->at(-22),
                'items' => [
                    ['description' => 'Medical consumables', 'quantity' => 300, 'weight_kg' => 4300],
                ],
                'events' => [
                    ['status' => ShipmentStatus::CREATED, 'description' => 'Booking request registered.', 'location' => 'SGSIN', 'at' => $this->at(-22), 'by' => 'customer'],
                    ['status' => ShipmentStatus::BOOKED, 'description' => 'Space confirmed with AusFreight Logistics.', 'location' => 'SGSIN', 'at' => $this->at(-21), 'by' => 'operator'],
                    ['status' => ShipmentStatus::PICKED_UP, 'description' => 'Cargo collected from consignor.', 'location' => 'SGSIN', 'at' => $this->at(-20), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Vessel departed Singapore.', 'location' => 'SGSIN', 'at' => $this->at(-19), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Transiting the Indian Ocean.', 'lat' => 0.0, 'lng' => 107.0, 'at' => $this->at(-12), 'by' => 'operator'],
                    ['status' => ShipmentStatus::DELIVERED, 'description' => 'Delivered to consignee at Port of Melbourne.', 'location' => 'AUMEL', 'at' => $this->at(-6)->subHours(6), 'by' => 'operator'],
                ],
                'exceptions' => [
                    [
                        'type' => ExceptionType::WEATHER_DELAY,
                        'severity' => ExceptionSeverity::LOW,
                        'status' => ExceptionStatus::RESOLVED,
                        'description' => 'Rough weather briefly reduced vessel speed, later recovered.',
                        'detected_at' => $this->at(-16),
                        'resolved_at' => $this->at(-16)->addHours(40),
                        'created_by' => 'operator',
                        'resolved_by' => 'operator',
                    ],
                ],
            ],
            [
                'number' => 8,
                'customer' => 'customer2',
                'carrier' => 'OCNL',
                'origin' => 'IDTPP',
                'destination' => 'AUSYD',
                'cargo' => 'Automotive Parts',
                'weight' => 13400.00,
                'volume' => 33.750,
                'expected_departure' => $this->at(-18),
                'expected_arrival' => $this->at(-8),
                'estimated_arrival' => $this->at(-8)->addHours(30),
                'actual_departure' => $this->at(-18),
                'actual_arrival' => $this->at(-8)->addHours(30),
                'status' => ShipmentStatus::DELIVERED,
                'delay_hours' => 30.0,
                'delay_severity' => DelaySeverity::HIGH,
                'notes' => 'Delivered 30 hours late after documentation and port congestion delays.',
                'created_at' => $this->at(-20),
                'items' => [
                    ['description' => 'Automotive spare parts', 'quantity' => 90, 'weight_kg' => 13400],
                ],
                'events' => [
                    ['status' => ShipmentStatus::CREATED, 'description' => 'Booking request registered.', 'location' => 'IDTPP', 'at' => $this->at(-20), 'by' => 'customer2'],
                    ['status' => ShipmentStatus::BOOKED, 'description' => 'Space confirmed with OceanLink Shipping.', 'location' => 'IDTPP', 'at' => $this->at(-19), 'by' => 'operator'],
                    ['status' => ShipmentStatus::PICKED_UP, 'description' => 'Cargo collected at Tanjung Priok.', 'location' => 'IDTPP', 'at' => $this->at(-18), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Vessel departed Jakarta.', 'location' => 'IDTPP', 'at' => $this->at(-17), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Documentation discrepancy detected at origin.', 'lat' => -5.0, 'lng' => 108.0, 'at' => $this->at(-12), 'is_exception' => true, 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Port congestion at Sydney added further delay.', 'lat' => -9.0, 'lng' => 115.0, 'at' => $this->at(-9), 'is_exception' => true, 'by' => 'operator'],
                    ['status' => ShipmentStatus::DELIVERED, 'description' => 'Delivered after documentation and congestion delays.', 'location' => 'AUSYD', 'at' => $this->at(-8)->addHours(30), 'by' => 'operator'],
                ],
                'exceptions' => [
                    [
                        'type' => ExceptionType::DOCUMENTATION_ISSUE,
                        'severity' => ExceptionSeverity::HIGH,
                        'status' => ExceptionStatus::RESOLVED,
                        'description' => 'Import declaration mismatch. Revised declaration accepted by customs.',
                        'detected_at' => $this->at(-12),
                        'resolved_at' => $this->at(-12)->addHours(44),
                        'created_by' => 'operator',
                        'resolved_by' => 'operator2',
                    ],
                    [
                        'type' => ExceptionType::PORT_CONGESTION,
                        'severity' => ExceptionSeverity::MEDIUM,
                        'status' => ExceptionStatus::RESOLVED,
                        'description' => 'Sydney terminal backlog delayed unloading and delivery.',
                        'detected_at' => $this->at(-9),
                        'resolved_at' => $this->at(-9)->addHours(44),
                        'created_by' => 'operator',
                        'resolved_by' => 'operator',
                    ],
                ],
            ],
            [
                'number' => 9,
                'customer' => 'customer3',
                'carrier' => 'TACO',
                'origin' => 'IDSUB',
                'destination' => 'AUBNE',
                'cargo' => 'Coffee Beans',
                'weight' => 7600.00,
                'volume' => 22.500,
                'expected_departure' => $this->at(4),
                'expected_arrival' => $this->at(12),
                'estimated_arrival' => null,
                'actual_departure' => null,
                'actual_arrival' => null,
                'status' => ShipmentStatus::CREATED,
                'delay_hours' => null,
                'delay_severity' => null,
                'notes' => 'Awaiting booking confirmation from the carrier.',
                'created_at' => $this->at(0, -12),
                'items' => [
                    ['description' => 'Sacks of green coffee beans', 'quantity' => 152, 'weight_kg' => 7600],
                ],
                'events' => [
                    ['status' => ShipmentStatus::CREATED, 'description' => 'Shipment requested, pending booking.', 'location' => 'IDSUB', 'at' => $this->at(0, -12), 'by' => 'customer3'],
                ],
                'exceptions' => [],
            ],
            [
                'number' => 10,
                'customer' => 'customer',
                'carrier' => 'SCL',
                'origin' => 'MYPKG',
                'destination' => 'AUFRE',
                'cargo' => 'Construction Materials',
                'weight' => 22000.00,
                'volume' => 48.000,
                'expected_departure' => $this->at(-3),
                'expected_arrival' => $this->at(2),
                'estimated_arrival' => $this->at(5),
                'actual_departure' => null,
                'actual_arrival' => null,
                'status' => ShipmentStatus::PICKED_UP,
                'delay_hours' => 72.0,
                'delay_severity' => DelaySeverity::HIGH,
                'notes' => 'Missing fumigation certificate blocks vessel loading.',
                'created_at' => $this->at(-6),
                'items' => [
                    ['description' => 'Steel reinforcement bars', 'quantity' => 40, 'weight_kg' => 22000],
                ],
                'events' => [
                    ['status' => ShipmentStatus::CREATED, 'description' => 'Booking request registered.', 'location' => 'MYPKG', 'at' => $this->at(-6), 'by' => 'customer'],
                    ['status' => ShipmentStatus::BOOKED, 'description' => 'Space confirmed with Southern Cross Lines.', 'location' => 'MYPKG', 'at' => $this->at(-5), 'by' => 'operator'],
                    ['status' => ShipmentStatus::PICKED_UP, 'description' => 'Cargo received at Port Klang.', 'location' => 'MYPKG', 'at' => $this->at(-3), 'by' => 'operator'],
                    ['status' => ShipmentStatus::PICKED_UP, 'description' => 'Documentation issue: missing fumigation certificate.', 'location' => 'MYPKG', 'at' => $this->at(0, -18), 'is_exception' => true, 'by' => 'operator'],
                ],
                'exceptions' => [
                    [
                        'type' => ExceptionType::DOCUMENTATION_ISSUE,
                        'severity' => ExceptionSeverity::HIGH,
                        'status' => ExceptionStatus::OPEN,
                        'description' => 'Fumigation certificate missing. Australian biosecurity will reject cargo without it.',
                        'detected_at' => $this->at(0, -18),
                        'created_by' => 'operator',
                    ],
                ],
            ],
            [
                'number' => 11,
                'customer' => 'customer2',
                'carrier' => 'AUFR',
                'origin' => 'THLCH',
                'destination' => 'AUBNE',
                'cargo' => 'Frozen Seafood',
                'weight' => 16500.00,
                'volume' => 39.000,
                'expected_departure' => $this->at(-25),
                'expected_arrival' => $this->at(-10),
                'estimated_arrival' => $this->at(-10),
                'actual_departure' => $this->at(-25),
                'actual_arrival' => $this->at(-10),
                'status' => ShipmentStatus::DELIVERED,
                'delay_hours' => null,
                'delay_severity' => null,
                'notes' => 'Delivered exactly on the expected arrival time.',
                'created_at' => $this->at(-27),
                'items' => [
                    ['description' => 'Frozen shrimp cartons', 'quantity' => 520, 'weight_kg' => 16500],
                ],
                'events' => [
                    ['status' => ShipmentStatus::CREATED, 'description' => 'Booking request registered.', 'location' => 'THLCH', 'at' => $this->at(-27), 'by' => 'customer2'],
                    ['status' => ShipmentStatus::BOOKED, 'description' => 'Reefer container allocated.', 'location' => 'THLCH', 'at' => $this->at(-26), 'by' => 'operator'],
                    ['status' => ShipmentStatus::PICKED_UP, 'description' => 'Cargo loaded at Laem Chabang.', 'location' => 'THLCH', 'at' => $this->at(-25), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Vessel departed Thailand.', 'location' => 'THLCH', 'at' => $this->at(-24), 'by' => 'operator'],
                    ['status' => ShipmentStatus::IN_TRANSIT, 'description' => 'Transiting the Arafura Sea on schedule.', 'lat' => -2.0, 'lng' => 108.0, 'at' => $this->at(-15), 'by' => 'operator'],
                    ['status' => ShipmentStatus::DELIVERED, 'description' => 'Delivered to consignee at Port of Brisbane.', 'location' => 'AUBNE', 'at' => $this->at(-10), 'by' => 'operator'],
                ],
                'exceptions' => [],
            ],
            [
                'number' => 12,
                'customer' => 'customer3',
                'carrier' => 'SCL',
                'origin' => 'VNSGN',
                'destination' => 'AUADL',
                'cargo' => 'Footwear',
                'weight' => 5400.00,
                'volume' => 31.000,
                'expected_departure' => $this->at(3),
                'expected_arrival' => $this->at(13),
                'estimated_arrival' => $this->at(13),
                'actual_departure' => null,
                'actual_arrival' => null,
                'status' => ShipmentStatus::BOOKED,
                'delay_hours' => null,
                'delay_severity' => null,
                'notes' => 'Commercial invoice under review before departure.',
                'created_at' => $this->at(-4),
                'items' => [
                    ['description' => 'Footwear cartons', 'quantity' => 380, 'weight_kg' => 5400],
                ],
                'events' => [
                    ['status' => ShipmentStatus::CREATED, 'description' => 'Booking request registered.', 'location' => 'VNSGN', 'at' => $this->at(-4), 'by' => 'customer3'],
                    ['status' => ShipmentStatus::BOOKED, 'description' => 'Space confirmed with Southern Cross Lines.', 'location' => 'VNSGN', 'at' => $this->at(-2), 'by' => 'operator'],
                    ['status' => ShipmentStatus::BOOKED, 'description' => 'Documentation check: commercial invoice mismatch.', 'location' => 'VNSGN', 'at' => $this->at(0, -10), 'is_exception' => true, 'by' => 'operator'],
                ],
                'exceptions' => [
                    [
                        'type' => ExceptionType::DOCUMENTATION_ISSUE,
                        'severity' => ExceptionSeverity::LOW,
                        'status' => ExceptionStatus::INVESTIGATING,
                        'description' => 'Invoice value does not match the purchase order. Awaiting corrected invoice from shipper.',
                        'detected_at' => $this->at(0, -10),
                        'created_by' => 'operator',
                    ],
                ],
            ],
            [
                'number' => 13,
                'customer' => 'customer',
                'carrier' => 'OCNL',
                'origin' => 'SGSIN',
                'destination' => 'AUMEL',
                'cargo' => 'Industrial Sensors',
                'weight' => 3100.00,
                'volume' => 12.250,
                'expected_departure' => $this->at(1),
                'expected_arrival' => $this->at(10),
                'estimated_arrival' => null,
                'actual_departure' => null,
                'actual_arrival' => null,
                'status' => ShipmentStatus::CREATED,
                'delay_hours' => null,
                'delay_severity' => null,
                'notes' => 'Awaiting booking confirmation.',
                'created_at' => $this->at(0, -2),
                'items' => [
                    ['description' => 'Industrial sensor modules', 'quantity' => 120, 'weight_kg' => 3100],
                ],
                'events' => [
                    ['status' => ShipmentStatus::CREATED, 'description' => 'Shipment requested, pending booking.', 'location' => 'SGSIN', 'at' => $this->at(0, -2), 'by' => 'customer'],
                ],
                'exceptions' => [],
            ],
        ];

        foreach ($definitions as $data) {
            $shipment = Shipment::unguarded(fn () => Shipment::create([
                'shipment_number' => sprintf('CT-SEA-AU-%04d', $data['number']),
                'customer_id' => $this->users[$data['customer']]->id,
                'carrier_id' => $this->carriers[$data['carrier']]->id,
                'origin_location_id' => $this->locations[$data['origin']]->id,
                'destination_location_id' => $this->locations[$data['destination']]->id,
                'cargo_type' => $data['cargo'],
                'weight_kg' => $data['weight'],
                'volume_m3' => $data['volume'],
                'expected_departure' => $data['expected_departure'],
                'expected_arrival' => $data['expected_arrival'],
                'estimated_arrival' => $data['estimated_arrival'],
                'actual_departure' => $data['actual_departure'],
                'actual_arrival' => $data['actual_arrival'],
                'current_status' => $data['status'],
                'delay_hours' => $data['delay_hours'],
                'delay_severity' => $data['delay_severity'],
                'notes' => $data['notes'],
                'created_at' => $data['created_at'],
                'updated_at' => $data['created_at'],
            ]));

            foreach ($data['items'] as $item) {
                $shipment->items()->create($item);
            }

            foreach ($data['events'] as $event) {
                $point = isset($event['location']) ? $this->locations[$event['location']] : null;

                TrackingEvent::unguarded(fn () => TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => $event['status'],
                    'description' => $event['description'],
                    'location_id' => $point?->id,
                    'latitude' => $event['lat'] ?? $point?->latitude,
                    'longitude' => $event['lng'] ?? $point?->longitude,
                    'occurred_at' => $event['at'],
                    'is_exception' => $event['is_exception'] ?? false,
                    'created_by' => $this->users[$event['by'] ?? 'operator']->id,
                    'created_at' => $event['at'],
                    'updated_at' => $event['at'],
                ]));
            }

            foreach ($data['exceptions'] as $exception) {
                ShipmentException::unguarded(fn () => ShipmentException::create([
                    'shipment_id' => $shipment->id,
                    'type' => $exception['type'],
                    'severity' => $exception['severity'],
                    'status' => $exception['status'],
                    'description' => $exception['description'],
                    'detected_at' => $exception['detected_at'],
                    'resolved_at' => $exception['resolved_at'] ?? null,
                    'created_by' => $this->users[$exception['created_by'] ?? 'operator']->id,
                    'resolved_by' => isset($exception['resolved_by']) ? $this->users[$exception['resolved_by']]->id : null,
                    'created_at' => $exception['detected_at'],
                    'updated_at' => $exception['resolved_at'] ?? $exception['detected_at'],
                ]));
            }

            $this->shipments[$data['number']] = $shipment;
        }
    }

    private function seedNotifications(): void
    {
        $staff = [$this->users['admin'], $this->users['operator'], $this->users['operator2']];

        foreach ($this->shipments as $shipment) {
            $recent = $shipment->created_at->gt($this->now->copy()->subDay());

            $this->notify(
                $shipment->customer,
                $shipment,
                'shipment_created',
                'Shipment created',
                "Shipment {$shipment->shipment_number} has been created and is awaiting booking.",
                $shipment->created_at,
                $recent ? null : $shipment->created_at->copy()->addHours(3)
            );

            if ($shipment->current_status !== ShipmentStatus::CREATED) {
                $active = $shipment->current_status !== ShipmentStatus::DELIVERED;

                $this->notify(
                    $shipment->customer,
                    $shipment,
                    'shipment_status',
                    'Shipment status updated',
                    "Shipment {$shipment->shipment_number} is now {$shipment->current_status->label()}.",
                    $this->at(0, -2),
                    $active ? null : $this->at(0, -1)
                );
            }

            if ($shipment->delay_severity && $shipment->current_status !== ShipmentStatus::DELIVERED) {
                $hours = number_format((float) $shipment->delay_hours, 1);

                foreach ($staff as $user) {
                    $this->notify(
                        $user,
                        $shipment,
                        'delay_alert',
                        'Delay alert',
                        "Shipment {$shipment->shipment_number} is delayed by {$hours}h (severity {$shipment->delay_severity->value}).",
                        $this->at(0, -6),
                        null
                    );
                }
            }
        }

        foreach (ShipmentException::with('shipment')->get() as $exception) {
            $shipment = $exception->shipment;
            $isOpen = in_array($exception->status, [ExceptionStatus::OPEN, ExceptionStatus::INVESTIGATING], true);
            $recent = $exception->detected_at->gt($this->now->copy()->subDay());
            $message = "{$exception->type->label()} ({$exception->severity->value}) reported on shipment {$shipment->shipment_number}.";

            $this->notify(
                $shipment->customer,
                $shipment,
                'exception_opened',
                'Exception reported',
                $message,
                $exception->detected_at,
                $recent ? null : $exception->detected_at->copy()->addHours(2)
            );

            foreach ($staff as $user) {
                $this->notify(
                    $user,
                    $shipment,
                    'exception_opened',
                    'New exception',
                    $message,
                    $exception->detected_at,
                    $isOpen ? null : $exception->detected_at->copy()->addHours(1)
                );
            }

            if ($exception->resolved_at) {
                $this->notify(
                    $shipment->customer,
                    $shipment,
                    'exception_updated',
                    'Exception updated',
                    "{$exception->type->label()} on shipment {$shipment->shipment_number} is now Resolved.",
                    $exception->resolved_at,
                    $exception->resolved_at->copy()->addHours(1)
                );
            }
        }
    }

    private function seedAuditLogs(): void
    {
        foreach ($this->shipments as $shipment) {
            $this->audit($shipment->customer, 'shipment.created', $shipment, [
                'shipment_number' => $shipment->shipment_number,
                'status' => $shipment->current_status->value,
            ], $shipment->created_at);

            foreach ($shipment->trackingEvents()->get() as $event) {
                if ($event->status === ShipmentStatus::CREATED) {
                    continue;
                }

                $this->audit($this->users['operator'], 'tracking.added', $event, [
                    'shipment_number' => $shipment->shipment_number,
                    'occurred_at' => $event->occurred_at->toDateTimeString(),
                    'is_exception' => $event->is_exception,
                ], $event->occurred_at);
            }

            foreach ($shipment->exceptions()->get() as $exception) {
                $this->audit($this->users['operator'], 'exception.opened', $exception, [
                    'shipment_number' => $shipment->shipment_number,
                    'type' => $exception->type->value,
                    'severity' => $exception->severity->value,
                ], $exception->detected_at);

                if ($exception->resolved_at) {
                    $this->audit($this->users['operator'], 'exception.updated', $exception, [
                        'shipment_number' => $shipment->shipment_number,
                        'status' => ExceptionStatus::RESOLVED->value,
                        'resolution_hours' => $exception->resolutionHours(),
                    ], $exception->resolved_at);
                }
            }
        }

        foreach ($this->carriers as $carrier) {
            $this->audit($this->users['admin'], 'carrier.created', $carrier, [
                'code' => $carrier->code,
                'name' => $carrier->name,
            ], $this->at(-30));
        }

        $this->audit($this->users['admin'], 'user.role_changed', $this->users['operator2'], [
            'role' => UserRole::OPERATOR->value,
        ], $this->at(-28));
    }

    private function notify(
        User $user,
        Shipment $shipment,
        string $type,
        string $title,
        string $message,
        Carbon $createdAt,
        ?Carbon $readAt
    ): void {
        Notification::unguarded(fn () => Notification::create([
            'user_id' => $user->id,
            'shipment_id' => $shipment->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'read_at' => $readAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]));
    }

    private function audit(User $actor, string $action, Model $entity, array $meta, Carbon $createdAt): void
    {
        AuditLog::create([
            'user_id' => $actor->id,
            'action' => $action,
            'entity_type' => class_basename($entity),
            'entity_id' => $entity->getKey(),
            'meta' => $meta ?: null,
            'created_at' => $createdAt,
        ]);
    }

    private function at(float $days = 0, float $hours = 0): Carbon
    {
        return $this->now->copy()->addDays($days)->addHours($hours);
    }
}