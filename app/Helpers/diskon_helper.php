<?php

if (! function_exists('hitung_diskon')) {
    /**
     * Menghitung nilai diskon bertingkat berdasarkan aturan Skenario Promo
     * * @param int $total_unit
     * @param float $total_harga
     * @return float
     */
    function hitung_diskon($total_unit, $total_harga)
    {
        $persen_diskon = 0;

        // Aturan Skenario Promo berdasarkan Total Unit (Qty)
        if ($total_unit == 1) {
            $persen_diskon = 0;       // 1 unit = 0%
        } elseif ($total_unit == 2) {
            $persen_diskon = 0.05;    // 2 unit = 5%
        } elseif ($total_unit >= 3 && $total_unit <= 4) {
            $persen_diskon = 0.10;    // 3 - 4 unit = 10%
        } elseif ($total_unit >= 5) {
            $persen_diskon = 0.15;    // 5 unit ke atas = 15%
        }

        // Hitung nominal diskonnya
        return $total_harga * $persen_diskon;
    }
}