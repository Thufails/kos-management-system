<?php
return [
 'required'=>':attribute wajib diisi.', 'string'=>':attribute harus berupa teks.', 'integer'=>':attribute harus berupa bilangan bulat.',
 'numeric'=>':attribute harus berupa angka.', 'email'=>'Alamat email tidak valid.', 'confirmed'=>'Konfirmasi :attribute belum cocok.',
 'current_password'=>'Kata sandi saat ini belum cocok.', 'unique'=>':attribute sudah digunakan.', 'exists'=>'Pilihan :attribute tidak ditemukan.',
 'date'=>':attribute harus berupa tanggal.', 'date_format'=>'Format :attribute harus :format.', 'after_or_equal'=>':attribute harus pada atau setelah :date.',
 'before_or_equal'=>':attribute harus pada atau sebelum :date.', 'in'=>'Pilihan :attribute tidak valid.', 'uuid'=>'ID permintaan tidak valid.',
 'prohibited'=>':attribute tidak dapat diubah dengan peran ini.', 'regex'=>'Format :attribute tidak valid.', 'boolean'=>'Pilihan :attribute tidak valid.',
 'accepted'=>':attribute harus dikonfirmasi.', 'file'=>'Pilih file yang akan diunggah.', 'array'=>'Pilihan :attribute tidak valid.',
 'different'=>':attribute harus berbeda dari :other.',
 'between'=>['numeric'=>':attribute harus antara :min dan :max.'],
 'min'=>['numeric'=>':attribute minimal :min.','string'=>':attribute minimal :min karakter.','array'=>'Pilih minimal :min untuk :attribute.'],
 'max'=>['numeric'=>':attribute maksimal :max.','string'=>':attribute maksimal :max karakter.','file'=>'Ukuran file maksimal :max KB.'],
 'attributes'=>['name'=>'Nama','phone'=>'Nomor HP','number'=>'Nomor kamar','room_id'=>'Kamar','email'=>'Email','password'=>'Kata sandi','rate'=>'Tarif','type'=>'Tipe','status'=>'Status','date'=>'Tanggal','start_date'=>'Tanggal masuk','amount'=>'Nominal','note'=>'Catatan','reason'=>'Alasan','paid_at'=>'Tanggal pembayaran','due_date'=>'Jatuh tempo','due_day'=>'Hari jatuh tempo','billing_day'=>'Hari penerbitan','period'=>'Periode','request_id'=>'ID permintaan','archive'=>'Arsip','active'=>'Status akun','role'=>'Peran','confirm'=>'Pemulihan','methods'=>'Metode pembayaran','q'=>'Pencarian','kos_name'=>'Nama kos','contact'=>'Kontak','default_ac'=>'Tarif AC','default_nonac'=>'Tarif Non-AC','partial_payments'=>'Kebijakan cicilan','retention'=>'Retensi','time'=>'Waktu','frequency'=>'Frekuensi','weekday'=>'Hari','from'=>'Tanggal mulai','to'=>'Tanggal akhir'],
];
