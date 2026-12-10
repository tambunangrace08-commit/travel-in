<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cities = [
            ['Bandar Lampung', 'Lampung', -5.4292, 105.2610],
            ['Metro', 'Lampung', -5.1131, 105.3067],
            ['Kotabumi', 'Lampung', -4.8251, 104.8817],
            ['Terbanggi Besar', 'Lampung', -4.8672, 105.2180],
            ['Bakauheni', 'Lampung', -5.8700, 105.7500],
            ['Palembang', 'Sumatera Selatan', -2.9761, 104.7754],
            ['Prabumulih', 'Sumatera Selatan', -3.4345, 104.2300],
            ['Lubuklinggau', 'Sumatera Selatan', -3.2967, 102.8617],
            ['Lahat', 'Sumatera Selatan', -3.7860, 103.5428],
            ['Bengkulu', 'Bengkulu', -3.8004, 102.2655],
            ['Jambi', 'Jambi', -1.6101, 103.6131],
            ['Pekanbaru', 'Riau', 0.5071, 101.4478],
            ['Dumai', 'Riau', 1.6666, 101.4002],
            ['Padang', 'Sumatera Barat', -0.9471, 100.4172],
            ['Bukittinggi', 'Sumatera Barat', -0.3050, 100.3692],
            ['Medan', 'Sumatera Utara', 3.5952, 98.6722],
            ['Pematangsiantar', 'Sumatera Utara', 2.9595, 99.0687],
            ['Banda Aceh', 'Aceh', 5.5483, 95.3238],
            ['Jakarta', 'DKI Jakarta', -6.2088, 106.8456],
            ['Bogor', 'Jawa Barat', -6.5971, 106.8060],
            ['Depok', 'Jawa Barat', -6.4025, 106.7942],
            ['Bekasi', 'Jawa Barat', -6.2383, 106.9756],
            ['Cikarang', 'Jawa Barat', -6.3079, 107.1721],
            ['Karawang', 'Jawa Barat', -6.3016, 107.3079],
            ['Bandung', 'Jawa Barat', -6.9175, 107.6191],
            ['Cimahi', 'Jawa Barat', -6.8722, 107.5425],
            ['Cirebon', 'Jawa Barat', -6.7320, 108.5523],
            ['Sukabumi', 'Jawa Barat', -6.9277, 106.9290],
            ['Tasikmalaya', 'Jawa Barat', -7.3274, 108.2207],
            ['Semarang', 'Jawa Tengah', -6.9667, 110.4167],
            ['Tegal', 'Jawa Tengah', -6.8694, 109.1402],
            ['Pekalongan', 'Jawa Tengah', -6.8898, 109.6753],
            ['Purwokerto', 'Jawa Tengah', -7.4243, 109.2396],
            ['Surakarta', 'Jawa Tengah', -7.5755, 110.8243],
            ['Magelang', 'Jawa Tengah', -7.4797, 110.2177],
            ['Yogyakarta', 'DI Yogyakarta', -7.7956, 110.3695],
            ['Sleman', 'DI Yogyakarta', -7.7162, 110.3555],
            ['Surabaya', 'Jawa Timur', -7.2575, 112.7521],
            ['Malang', 'Jawa Timur', -7.9666, 112.6326],
            ['Kediri', 'Jawa Timur', -7.8480, 112.0178],
            ['Madiun', 'Jawa Timur', -7.6298, 111.5239],
            ['Jember', 'Jawa Timur', -8.1724, 113.7000],
            ['Probolinggo', 'Jawa Timur', -7.7764, 113.2037],
            ['Banyuwangi', 'Jawa Timur', -8.2191, 114.3691],
        ];

        foreach ($cities as [$name, $province, $latitude, $longitude]) {
            City::updateOrCreate(
                ['name' => $name, 'province' => $province],
                ['latitude' => $latitude, 'longitude' => $longitude],
            );
        }
    }
}
