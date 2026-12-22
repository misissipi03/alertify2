<?php

namespace Database\Seeders;

use App\Models\Report;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * Fictional demo reports. Each description matches its disaster type and
 * severity, and each type is only used where it could plausibly happen.
 */
class ReportSeeder extends Seeder
{
    private const COUNT = 107;

    /** name => [state, latitude, longitude, hazards besides fire and storm] */
    private const PLACES = [
        'Kuala Lumpur' => ['Kuala Lumpur', 3.1390, 101.6869, ['flood']],
        'Setapak' => ['Kuala Lumpur', 3.2000, 101.7167, ['flood']],
        'Segambut' => ['Kuala Lumpur', 3.1833, 101.6700, ['flood']],
        'Bukit Jalil' => ['Kuala Lumpur', 3.0580, 101.6900, []],
        'Shah Alam' => ['Selangor', 3.0738, 101.5183, ['flood']],
        'Puchong' => ['Selangor', 3.0250, 101.6167, ['flood', 'landslide']],
        'Kajang' => ['Selangor', 2.9935, 101.7871, ['flood']],
        'Hulu Langat' => ['Selangor', 3.1130, 101.8150, ['flood', 'landslide']],
        'Ampang' => ['Selangor', 3.1617, 101.7615, ['landslide']],
        'Taman Melawati' => ['Selangor', 3.2130, 101.7500, ['landslide']],
        'Batang Kali' => ['Selangor', 3.4680, 101.6540, ['landslide']],
        'Rawang' => ['Selangor', 3.3181, 101.5767, ['flood', 'landslide']],
        'Sepang' => ['Selangor', 2.6936, 101.7491, []],
        'Putrajaya' => ['Putrajaya', 2.9264, 101.6964, []],
        'George Town' => ['Penang', 5.4141, 100.3150, ['flood']],
        'Air Itam' => ['Penang', 5.4010, 100.2780, ['landslide']],
        'Bukit Mertajam' => ['Penang', 5.3630, 100.4667, ['flood', 'landslide']],
        'Ipoh' => ['Perak', 4.5975, 101.0901, ['flood', 'landslide']],
        'Taiping' => ['Perak', 4.8500, 100.7333, ['flood', 'landslide']],
        'Alor Setar' => ['Kedah', 6.1248, 100.3750, ['flood']],
        'Baling' => ['Kedah', 5.6770, 100.9170, ['flood', 'landslide']],
        'Sungai Petani' => ['Kedah', 5.6451, 100.4871, []],
        'Kangar' => ['Perlis', 6.4414, 100.1986, ['flood']],
        'Kota Bharu' => ['Kelantan', 6.1254, 102.2381, ['flood']],
        'Kuala Krai' => ['Kelantan', 5.5310, 102.2020, ['flood', 'landslide']],
        'Kuala Terengganu' => ['Terengganu', 5.3200, 103.1200, ['flood']],
        'Dungun' => ['Terengganu', 4.7560, 103.4000, ['flood']],
        'Kuantan' => ['Pahang', 3.8147, 103.3150, ['flood']],
        'Cameron Highlands' => ['Pahang', 4.4720, 101.3800, ['landslide']],
        'Raub' => ['Pahang', 3.7930, 101.8570, ['flood', 'landslide']],
        'Seremban' => ['Negeri Sembilan', 2.7297, 101.9381, ['flood', 'landslide']],
        'Nilai' => ['Negeri Sembilan', 2.8150, 101.7972, []],
        'Melaka City' => ['Malacca', 2.2050, 102.2501, ['flood']],
        'Johor Bahru' => ['Johor', 1.5050, 103.7414, ['flood']],
        'Batu Pahat' => ['Johor', 1.8504, 102.9425, ['flood']],
        'Kluang' => ['Johor', 2.0320, 103.3187, ['flood']],
        'Kota Kinabalu' => ['Sabah', 5.9750, 116.0950, ['flood', 'landslide', 'earthquake']],
        'Ranau' => ['Sabah', 5.9530, 116.6640, ['landslide', 'earthquake']],
        'Kundasang' => ['Sabah', 5.9880, 116.5770, ['landslide', 'earthquake']],
        'Lahad Datu' => ['Sabah', 5.0400, 118.3278, ['flood', 'earthquake']],
        'Tawau' => ['Sabah', 4.2650, 117.8911, ['flood', 'earthquake']],
        'Sandakan' => ['Sabah', 5.8480, 118.0900, ['landslide']],
        'Kuching' => ['Sarawak', 1.5400, 110.3592, ['flood']],
        'Sibu' => ['Sarawak', 2.2873, 111.8351, ['flood']],
        'Miri' => ['Sarawak', 4.3993, 114.0000, ['flood', 'landslide']],
        'Labuan' => ['Labuan', 5.3000, 115.2350, ['flood']],
    ];

    private const DESCRIPTIONS = [
        'flood' => [
            'low' => [
                'Ankle-deep water on the roadside after an hour of heavy rain. Cars can still pass slowly and the drains are starting to clear.',
                'The car park behind the shops has flooded to about 10 cm. No shops are affected and the rain has stopped.',
            ],
            'medium' => [
                'Water is knee-deep at the junction near the river and motorcycles cannot get through. It has risen about 10 cm in the last hour.',
                'Drains have overflowed into several front yards. Residents are moving cars and furniture to higher ground.',
                'The underpass is flooded and closed. Traffic is being sent through the town centre, so expect long delays.',
            ],
            'high' => [
                'Water has entered around 30 houses and is waist-deep in the lowest lane. Families are moving to the community hall.',
                'The river has burst its bank and the main road is cut off in both directions. The water is still rising and moving fast.',
            ],
            'critical' => [
                'Water has reached the roofs of single-storey houses. Several families are upstairs waiting for a rescue boat, including older people.',
                'A fast current is sweeping cars off the main road. People are stranded on rooftops and power is out across the area.',
            ],
        ],
        'fire' => [
            'low' => [
                'A small rubbish fire beside the road has been put out by residents. There is still some smoke, so keep windows closed.',
                'Dry grass is burning on an empty plot, well away from houses. The fire service has been called.',
            ],
            'medium' => [
                'A kitchen fire in a restaurant has filled the row of shops with smoke. Everyone is out and firefighters are on site.',
                'A bush fire about the size of a football field is burning near the main road. Thick smoke is making it hard for drivers to see.',
                'A parked lorry is on fire and one lane is closed. No one is hurt, but keep back because the fuel tank may catch fire.',
            ],
            'high' => [
                'Two terraced houses are on fire and the wind is pushing flames towards the next one. Neighbours have been told to leave.',
                'A furniture warehouse is burning and there is heavy black smoke. Nearby roads are closed for fire engines.',
            ],
            'critical' => [
                'A fire is spreading through several floors of an apartment block. People are calling for help from their balconies.',
                'A factory storing chemicals is on fire and there have been two small explosions. Everyone within 1 km is being told to leave.',
            ],
        ],
        'landslide' => [
            'low' => [
                'A small amount of soil and stones has slipped onto the road shoulder. Both lanes are open, but drive slowly.',
                'New cracks have appeared in the slope behind the playground after days of rain. Nothing has fallen yet.',
            ],
            'medium' => [
                'Mud and a fallen tree are blocking one lane of the hill road. Cars are taking turns to pass.',
                'Part of a retaining wall has collapsed into a parking area. Two cars are damaged and the area has been taped off.',
                'Soil is still sliding slowly down the slope beside the school. The back gate is closed as a precaution.',
            ],
            'high' => [
                'The hill road is completely blocked by earth and boulders. More soil is coming down, so do not try to climb over it.',
                'The ground has given way below a row of houses and one porch has collapsed. Residents have been moved out.',
            ],
            'critical' => [
                'A slope has collapsed onto houses at the foot of the hill and people may be trapped. Rescue teams need the access road kept clear.',
                'A large landslide has buried part of the road with vehicles on it. The slope is still moving and rescuers are on their way.',
            ],
        ],
        'hurricane' => [
            'low' => [
                'Strong wind has brought down small branches and a few signboards. Roads are open.',
                'Loose roof sheets are rattling in the wind at the market. Stallholders are tying them down.',
            ],
            'medium' => [
                'A fallen tree is blocking the road into the housing area. One car is damaged, but no one is hurt.',
                'The storm has knocked out power to several streets. Traffic lights are off at the main junction, so take care.',
                'Wind has torn roof tiles off about ten houses. Residents are covering the holes with canvas before more rain comes.',
            ],
            'high' => [
                'Power lines are down across the road and sparking. Stay well away until the electricity crew has made them safe.',
                'The storm has ripped the roof off a school hall and around 40 houses are damaged. A relief centre has opened nearby.',
            ],
            'critical' => [
                'A large tree has crushed two occupied cars and more trees are leaning over the road. Rescuers are cutting people free.',
                'Several buildings have partly collapsed in very strong wind and debris is still flying. Police have closed the town centre.',
            ],
        ],
        'earthquake' => [
            'low' => [
                'Light shaking for about five seconds. Hanging lamps moved, but there is no damage.',
                'Felt a brief tremor on the upper floors. People went outside to check and have since gone back in.',
            ],
            'medium' => [
                'Shaking lasted around 15 seconds and items fell off shelves. There are thin cracks in some walls.',
                'A strong tremor sent everyone out of the office block. The lifts are switched off until engineers have checked them.',
            ],
            'high' => [
                'Strong shaking cracked walls and pillars in several shop houses. People are staying outside because of aftershocks.',
                'Rocks have fallen onto the mountain road after the quake. Hikers are being told to come down and stay off the trails.',
            ],
            'critical' => [
                'An older building has partly collapsed after violent shaking and people may be inside. Aftershocks are continuing.',
            ],
        ],
    ];

    public function run(): void
    {
        $scenarios = $this->scenarios();

        for ($i = 0; $i < self::COUNT; $i++) {
            // Use every description once before any is repeated.
            [$type, $severity, $description] = $scenarios[$i % count($scenarios)];
            $place = array_rand(Arr::where(
                self::PLACES,
                fn ($place) => in_array($type, [...$place[3], 'fire', 'hurricane'], true)
            ));
            [$state, $latitude, $longitude] = self::PLACES[$place];

            // A third in the past three days, a third this month, the rest over the past year.
            $minutesAgo = match ($i % 3) {
                0 => random_int(20, 3 * 1440),
                1 => random_int(3 * 1440, 28 * 1440),
                2 => random_int(28 * 1440, 360 * 1440),
            };
            $happened = now()->subMinutes($minutesAgo);
            $local = $happened->copy()->setTimezone('Asia/Kuala_Lumpur');

            // Older incidents have mostly been dealt with, recent ones mostly have not.
            $resolvedChance = match (true) {
                $minutesAgo < 1440 => 0,
                $minutesAgo < 3 * 1440 => 25,
                $minutesAgo < 28 * 1440 => 50,
                default => 100,
            };

            $report = new Report([
                'location' => $place,
                'state' => $state,
                'description' => $description,
                'latitude' => $latitude + random_int(-120, 120) / 10000,
                'longitude' => $longitude + random_int(-120, 120) / 10000,
                'disaster_type' => $type,
                'severity' => $severity,
                'date' => $local->toDateString(),
                'time' => $local->format('H:i:s'),
            ]);
            $report->status = random_int(1, 100) <= $resolvedChance ? 'done' : 'pending';
            $report->created_at = $happened->copy()->addMinutes(random_int(2, 15));
            $report->save();
        }
    }

    /** @return list<array{string, string, string}> type, severity and description, shuffled */
    private function scenarios(): array
    {
        $scenarios = [];
        foreach (self::DESCRIPTIONS as $type => $bySeverity) {
            foreach ($bySeverity as $severity => $descriptions) {
                foreach ($descriptions as $description) {
                    $scenarios[] = [$type, $severity, $description];
                }
            }
        }

        return Arr::shuffle($scenarios);
    }
}
