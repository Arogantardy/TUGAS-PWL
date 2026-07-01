<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="row">
    <div class="col-lg-6">
        <?= form_open('buy', 'class="row g-3"') ?>

        <?= form_hidden('username', session()->get('username')) ?>

        <?= form_input([
            'type' => 'hidden', 
            'name' => 'total_harga', 
            'id' => 'total_harga']) ?>

        <div class="col-12">
            <?= form_label('Nama', 'nama', ['class' => 'form-label']) ?>
            <?= form_input([
                'name'     => 'nama',
                'id'       => 'nama',
                'class'    => 'form-control',
                'value'    => session()->get('username'),
                'readonly' => true]) ?>
        </div>
        <div class="col-12">
            <?= form_label('Alamat', 'alamat', ['class' => 'form-label']) ?>
            <?= form_input([
                'name'  => 'alamat',
                'id'    => 'alamat',
                'class' => 'form-control']) ?>
        </div> 
        <div class="col-12"> 
            <?= form_label('Kelurahan', 'kelurahan', ['class' => 'form-label']) ?>
            <?= form_dropdown('kelurahan', [], '', ['id' => 'kelurahan', 'class' => 'form-control']) ?>
        </div>
        <div class="col-12"> 
            <?= form_label('Layanan', 'layanan', ['class' => 'form-label']) ?> 
            <?= form_dropdown('layanan', [], '', ['id' => 'layanan', 'class' => 'form-control']) ?>
        </div>
        <div class="col-12">
            <?= form_label('Ongkir', 'ongkir', ['class' => 'form-label']) ?>
            <?= form_input([
                'name'     => 'ongkir',
                'id'       => 'ongkir',
                'class'    => 'form-control',
                'readonly' => true]) ?>
        </div>
        
        <div class="col-12">
            <?= form_label('Kode Kupon', 'kupon_code', ['class' => 'form-label']) ?>
            <?= form_input([
                'name'        => 'kupon_code',
                'id'          => 'kupon_code',
                'class'       => 'form-control',
                'placeholder' => 'Contoh: Hemat20',
                'value'       => $kupon_code ?? ''
            ]) ?>
            <small class="text-muted">Tersedia: HEMAT20, HEMAT30, MEMBER25</small>
        </div>

        <div class="col-12 mt-3">
            <?= form_submit(
                'submit',
                'Buat Pesanan',
                ['class' => 'btn btn-primary w-100']) ?>
        </div>

        <?= form_close() ?> 
    </div>

    <div class="col-lg-6">
        <h5 class="mb-3">Ringkasan Pesanan</h5>
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">Harga</th>
                    <th scope="col">Jumlah</th>
                    <th scope="col">Sub Total</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if (!empty($items)) :
                    foreach ($items as $item) :
                ?>
                        <tr>
                            <td><?= $item['name'] ?></td>
                            <td><?= number_to_currency($item['price'], 'IDR') ?></td>
                            <td><?= $item['qty'] ?></td>
                            <td><?= number_to_currency($item['price'] * $item['qty'], 'IDR') ?></td>
                        </tr>
                <?php
                    endforeach;
                endif;
                ?>
                
                <tr>
                    <td colspan="2"></td>
                    <td style="font-weight: bold;">Subtotal</td>
                    <td><?= number_to_currency($total, 'IDR') ?></td>
                </tr>
                <tr style="color: red;">
                    <td colspan="2"></td>
                    <td style="font-weight: bold;">Diskon Kupon</td>
                    <td>-<span id="view_diskon">IDR 0</span> <span id="view_persen_diskon"></span></td>
                </tr>
                <tr>
                    <td colspan="2"></td>
                    <td style="font-weight: bold;">PPN (12%)</td>
                    <td><span id="view_ppn">IDR 0</span></td>
                </tr>
                <tr>
                    <td colspan="2"></td>
                    <td style="font-weight: bold;">Biaya Admin</td>
                    <td><span id="view_biaya_admin">IDR 0</span></td>
                </tr>
                <tr style="color: green; font-weight: bold;">
                    <td colspan="2"></td>
                    <td>Subtotal (+PPN+Admin-Kupon)</td>
                    <td><span id="subtotal_akhir">IDR 0</span></td>
                </tr>
                <tr style="font-weight: bold; font-size: 1.1rem; background-color: #f8f9fa;">
                    <td colspan="2"></td>
                    <td>Grand Total (incl. Ongkir)</td>
                    <td><span id="total" class="text-primary">IDR 0</span></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('script') ?>
<script>
$(document).ready(function() {
    let ongkir = 0;
    let subtotal = <?= $total ?>; // Mengambil total belanja mentah dari Cart
    
    // Panggil fungsi kalkulasi pertama kali saat halaman dimuat
    hitungTotal();

    // LISTENERS: Berfungsi mengubah angka secara real-time saat kupon diketik
    $("#kupon_code").on('input change', function() {
        hitungTotal();
    });

    function hitungTotal() {
        let kupon = $("#kupon_code").val().toUpperCase().trim();
        let persenDiskon = 0;
        let teksPersen = "";

        // 1. Hitung Diskon Kupon
        if (kupon === 'HEMAT20') {
            persenDiskon = 0.20;
            teksPersen = "(20%)";
        } else if (kupon === 'HEMAT30') {
            persenDiskon = 0.30;
            teksPersen = "(30%)";
        } else if (kupon === 'MEMBER25') {
            persenDiskon = 0.25;
            teksPersen = "(25%)";
        }

        let diskonKupon = subtotal * persenDiskon;

        // 2. Hitung PPN 12% sesuai ketentuan dokumen UAS
        let ppn = subtotal * 0.12;

        // 3. Hitung Biaya Admin Berjenjang
        let tarifAdmin = 0;
        if (subtotal <= 15000000) {
            tarifAdmin = 0.005;
        } else if (subtotal > 15000000 && subtotal <= 35000000) {
            tarifAdmin = 0.007;
        } else if (subtotal > 35000000) {
            tarifAdmin = 0.009;
        }
        let biayaAdmin = subtotal * tarifAdmin;

        // 4. Hitung Subtotal Komponen Tambahan & Grand Total Akhir
        let subtotalAkhir = (subtotal - diskonKupon) + ppn + biayaAdmin;
        let grandTotal = subtotalAkhir + ongkir;

        // RENDER: Memasukkan hasil hitungan ke ID Element HTML masing-masing
        $("#view_diskon").text(`IDR ${diskonKupon.toLocaleString('id-ID')}`);
        $("#view_persen_diskon").text(teksPersen);
        $("#view_ppn").text(`IDR ${ppn.toLocaleString('id-ID')}`);
        $("#view_biaya_admin").text(`IDR ${biayaAdmin.toLocaleString('id-ID')}`);
        $("#subtotal_akhir").text(`IDR ${subtotalAkhir.toLocaleString('id-ID')}`);
        
        $("#total").text(`IDR ${grandTotal.toLocaleString('id-ID')}`);
        $("#total_harga").val(grandTotal); // Mengisi input hidden untuk dilempar ke Controller buy()
    }
    
    $('#kelurahan').select2({
        placeholder: 'Cari daerah tujuan',
        minimumInputLength: 3,
        ajax: {
            url: '<?= site_url('ajax/destinations') ?>',
            dataType: 'json',
            delay: 300,
            data: function(params) {
                return { q: params.term };
            },
            processResults: function(data) {
                return data;
            },
            cache: true
        } 
    });

    $("#kelurahan").on('change', function () {
        let id_kelurahan = $(this).val();

        $("#layanan").empty();
        ongkir = 0;
        hitungTotal(); 

        $.ajax({
            url: "<?= site_url('ajax/costs') ?>", 
            dataType: "json",
            data: { destination: id_kelurahan },
            success: function (data) { 
                data.forEach(function (item) {
                    $("#layanan").append(
                        $('<option>', {
                            value: item.cost,
                            text: `${item.description} (${item.service}) : estimasi ${item.etd}`
                        })
                    );
                });
            }
        });
    });

    $("#layanan").on('change', function() {
        ongkir = parseInt($(this).val()) || 0;
        $("#ongkir").val(ongkir);
        hitungTotal();
    }); 
});
</script>
<?= $this->endSection() ?>