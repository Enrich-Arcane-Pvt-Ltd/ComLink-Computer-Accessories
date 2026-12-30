<?php

namespace App\Support;

class SriLankaLocations
{
    /**
     * Complete Sri Lanka 9 Provinces and their major cities/towns.
     *
     * @return array<string, list<string>>
     */
    public static function provincesWithCities(): array
    {
        return [
            'Western Province' => [
                'Colombo', 'Dehiwala-Mount Lavinia', 'Moratuwa', 'Sri Jayawardenepura Kotte', 'Maharagama',
                'Kesbewa', 'Homagama', 'Kaduwela', 'Kolonnawa', 'Piliyandala', 'Nugegoda', 'Boralesgamuwa',
                'Padukka', 'Avissawella', 'Hanwella', 'Negombo', 'Gampaha', 'Wattala', 'Ja-Ela', 'Kadawatha',
                'Kelaniya', 'Peliyagoda', 'Ragama', 'Kandana', 'Katunayake', 'Seeduwa', 'Minuwangoda',
                'Divulapitiya', 'Mirigama', 'Nittambuwa', 'Veyangoda', 'Kiribathgoda', 'Biyagama', 'Dompe',
                'Kalutara', 'Panadura', 'Horana', 'Beruwala', 'Aluthgama', 'Matugama', 'Bandaragama',
                'Wadduwa', 'Ingiriya', 'Bulathsinhala', 'Agalawatta',
            ],
            'Central Province' => [
                'Kandy', 'Peradeniya', 'Katugastota', 'Gampola', 'Nawalapitiya', 'Wattegama', 'Kadugannawa',
                'Pilimathalawa', 'Digana', 'Kundasale', 'Teldeniya', 'Akurana', 'Galagedara', 'Gelioya',
                'Matale', 'Dambulla', 'Galewela', 'Ukuwela', 'Rattota', 'Sigiriya', 'Naula', 'Palapathwela',
                'Nuwara Eliya', 'Hatton', 'Talawakelle', 'Nanu Oya', 'Maskeliya', 'Ginigathena', 'Ragala',
                'Walapane', 'Kotagala', 'Pundaluoya',
            ],
            'Southern Province' => [
                'Galle', 'Ambalangoda', 'Hikkaduwa', 'Elpitiya', 'Karapitiya', 'Baddegama', 'Ahangama',
                'Koggala', 'Bentota', 'Balapitiya', 'Udugama', 'Matara', 'Weligama', 'Akuressa', 'Dikwella',
                'Hakmana', 'Kamburupitiya', 'Deniyaya', 'Mirissa', 'Hambantota', 'Tangalle', 'Tissamaharama',
                'Ambalantota', 'Beliatta', 'Walasmulla', 'Weeraketiya', 'Kataragama', 'Sooriyawewa',
            ],
            'North Western Province' => [
                'Kurunegala', 'Kuliyapitiya', 'Narammala', 'Pannala', 'Polgahawela', 'Alawwa', 'Wariyapola',
                'Mawathagama', 'Ibbagamuwa', 'Nikaweratiya', 'Galgamuwa', 'Maho', 'Bingiriya', 'Puttalam',
                'Chilaw', 'Wennappuwa', 'Marawila', 'Dankotuwa', 'Nattandiya', 'Anamaduwa', 'Kalpitiya',
                'Madampe', 'Mundel',
            ],
            'Sabaragamuwa Province' => [
                'Ratnapura', 'Embilipitiya', 'Balangoda', 'Pelmadulla', 'Eheliyagoda', 'Kuruwita', 'Kahawatta',
                'Rakwana', 'Godakawela', 'Nivitigala', 'Kalawana', 'Kegalle', 'Mawanella', 'Warakapola',
                'Rambukkana', 'Ruwanwella', 'Dehiowita', 'Deraniyagala', 'Yatiyantota', 'Galigamuwa', 'Kitulgala',
            ],
            'North Central Province' => [
                'Anuradhapura', 'Kekirawa', 'Tambuttegama', 'Eppawala', 'Medawachchiya', 'Mihintale',
                'Nochchiyagama', 'Talawa', 'Galenbindunuwewa', 'Kahatagasdigiliya', 'Horowpothana',
                'Padaviya', 'Polonnaruwa', 'Kaduruwela', 'Hingurakgoda', 'Medirigiriya', 'Minneriya',
                'Manampitiya', 'Bakamuna', 'Aralaganwila',
            ],
            'Uva Province' => [
                'Badulla', 'Bandarawela', 'Haputale', 'Welimada', 'Ella', 'Mahiyanganaya', 'Passara',
                'Hali-Ela', 'Diyatalawa', 'Demodara', 'Lunugala', 'Monaragala', 'Wellawaya', 'Bibile',
                'Buttala', 'Kataragama', 'Siyambalanduwa', 'Tanamalwila', 'Medagama',
            ],
            'Eastern Province' => [
                'Trincomalee', 'Kinniya', 'Kantale', 'Muttur', 'Kuchchaveli', 'Batticaloa', 'Kattankudy',
                'Eravur', 'Valaichchenai', 'Kalmunai', 'Ampara', 'Akkaraipattu', 'Sammanthurai', 'Sainthamaruthu',
                'Pottuvil', 'Uhana', 'Dehiattakandiya', 'Mahaoya',
            ],
            'Northern Province' => [
                'Jaffna', 'Nallur', 'Chavakachcheri', 'Point Pedro', 'Valvettithurai', 'Kodikamam', 'Chunnakam',
                'Manipay', 'Kilinochchi', 'Pallai', 'Paranthan', 'Mannar', 'Murunkan', 'Pesalai', 'Vavuniya',
                'Cheddikulam', 'Mullaitivu', 'Puthukkudiyiruppu', 'Oddusuddan',
            ],
        ];
    }

    /**
     * Flat associative array of [city => city] sorted alphabetically for Select inputs.
     *
     * @return array<string, string>
     */
    public static function allCityOptions(): array
    {
        $cities = [];
        foreach (self::provincesWithCities() as $list) {
            foreach ($list as $city) {
                $cities[$city] = $city;
            }
        }
        ksort($cities);

        return $cities;
    }

    public static function provinceForCity(?string $city): ?string
    {
        if (! $city) {
            return null;
        }

        $needle = strtolower(trim($city));
        foreach (self::provincesWithCities() as $province => $cities) {
            foreach ($cities as $c) {
                if (strtolower($c) === $needle) {
                    return $province;
                }
            }
        }

        return null;
    }
}
