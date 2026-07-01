<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDiskonToTransactionTable extends Migration
{
    public function up()
    {
        // Menentukan definisi field 'diskon' yang akan ditambahkan
        $fields = [
            'diskon' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => 0.00,
                'null'       => false,
                'after'      => 'total_harga' // Menempatkan kolom setelah total_harga (sesuaikan dengan table Anda)
            ],
        ];

        // Menerapkan penambahan kolom ke table 'transaction'
        $this->forge->addColumn('transaction', $fields);
    }

    public function down()
    {
        // Menghapus kembali field 'diskon' jika melakukan rollback/refresh
        $this->forge->dropColumn('transaction', 'diskon');
    }
}