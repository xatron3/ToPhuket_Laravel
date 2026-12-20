<?php

namespace Tests\Unit;

use App\Models\ContentMeta;
use App\Models\Hotel;
use Tests\TestCase;

class HotelFactsTest extends TestCase
{
    /**
     * @param  array<string, string>  $meta
     */
    private function hotel(array $meta): Hotel
    {
        $hotel = new Hotel(['title' => 'Test Hotel']);
        $hotel->setRelation('meta', collect(array_map(
            static fn (string $name, string $value) => new ContentMeta(['name' => $name, 'value' => $value]),
            array_keys($meta),
            $meta
        )));

        return $hotel;
    }

    public function test_nearest_beach_label_is_a_compact_one_liner(): void
    {
        $cases = [
            ['Pansea Beach', 'Direct beachfront access on Pansea Beach; Surin Beach is about 200 m away.', 'Pansea Beach · beachfront'],
            ['Patong Beach', 'Direct beach access from the resort grounds.', 'Patong Beach · beachfront'],
            ['Kata Noi Beach', 'Direct access to an 850 m stretch of Kata Noi Beach.', 'Kata Noi Beach · beachfront'],
            ['Private beach on site', 'Private beach within the resort; Ao Yon Beach is about 2.3 km away.', 'Private beach on site'],
            ['Patong Beach', 'Approximately 50–240 metres; a 2–5 minute walk to Patong Beach', 'Patong Beach · 2–5 min walk'],
            ['Patong Beach', 'Approximately 10–15 minutes on foot to Patong Beach', 'Patong Beach · 10–15 min'],
            ['Patong Beach', 'Approximately 300–400 metres, around 5–6 minutes on foot', 'Patong Beach · 5–6 min walk'],
            ['Patong Beach', 'Approximately 200 m; around a 3-minute walk', 'Patong Beach · 3 min walk'],
            ['Patong Beach', '1-minute walk; across the road from Karon Beach', 'Patong Beach · 1 min walk'],
            ['Patong Beach', 'About 400 m (a 5-minute walk or short shuttle ride).', 'Patong Beach · 5 min walk'],
            ['Patong Beach', 'Approximately 50 metres, across Thaweewong Road', 'Patong Beach · 50 m'],
            ['Patong Beach', 'Approximately 5 steps across the road', 'Patong Beach · across road'],
            ['Nai Harn Beach', 'Across the road from Nai Harn Beach', 'Nai Harn Beach · across road'],
            ['Patong Beach', 'Approximately 5 minutes by car; Tri Trang Beach and Merlin Beach are also close by.', 'Patong Beach · 5 min drive'],
            ['Patong Beach', 'About 11 km; roughly 25–35 minutes by car.', 'Patong Beach · 25–35 min'],
            ['Patong Beach', 'About 10 km; roughly 25–30 minutes by taxi.', 'Patong Beach · 25–30 min'],
            ['Karon Beach', 'About 4.5 km; roughly 10–15 minutes by car.', 'Karon Beach · 10–15 min'],
            ['Kamala Beach', 'A short drive downhill (about 2 km) to Kamala Beach; the resort offers a shuttle service.', 'Kamala Beach · 2 km drive'],
            ['Karon Beach', 'About 150 m (a short walk downhill to Karon Beach).', 'Karon Beach · 150 m walk'],
            ['Nai Harn Beach', 'Approximately 800 m from Nai Harn Beach', 'Nai Harn Beach · 800 m'],
        ];

        foreach ($cases as [$beach, $distance, $expected]) {
            $hotel = $this->hotel([
                'hotel_nearest_beach' => $beach,
                'hotel_beach_distance' => $distance,
            ]);

            $this->assertSame($expected, $hotel->nearestBeachLabel(), $distance);
        }
    }

    public function test_airport_label_is_a_compact_one_liner(): void
    {
        $cases = [
            ['About 15 km; roughly 25 minutes by car from Phuket International Airport.', '25 min drive · 15 km'],
            ['Approximately 45–60 minutes (35 km) from Phuket International Airport (HKT), depending on traffic', '45–60 min drive · 35 km'],
            ['About 40 km — roughly 1 hour 10 minutes by car.', '1 hr 10 min drive · 40 km'],
            ['Approximately 40 km; around 1 hour to 1 hour 10 minutes by car.', '1 hr 10 min drive · 40 km'],
            ['Approximately 60–75 min (47 km) from Phuket International Airport (HKT)', '60–75 min drive · 47 km'],
            ['Approximately 1 hour by car.', '1 hr drive'],
            ['Approximately 45 min by car from Phuket International Airport (HKT)', '45 min drive'],
            ['46 km from Phuket International Airport (HKT)', '46 km'],
            ['', ''],
        ];

        foreach ($cases as [$text, $expected]) {
            $hotel = $this->hotel(['hotel_airport_distance' => $text]);

            $this->assertSame($expected, $hotel->airportLabel(), $text);
        }
    }

    public function test_sidebar_labels_handle_missing_meta(): void
    {
        $hotel = $this->hotel([]);

        $this->assertSame('', $hotel->nearestBeachLabel());
        $this->assertSame('', $hotel->airportLabel());
    }
}
