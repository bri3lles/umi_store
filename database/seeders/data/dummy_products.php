<?php

/**
 * DATA DUMMY produk Umi Store (14 produk: 7 kategori x 2 produk).
 * Dipakai oleh ProductDummySeeder dan ReviewDummySeeder.
 *
 * - 'colors'  : warna pertama = warna yang disebut di nama produk (foto utama).
 * - 'newest'  : true => masuk "Koleksi Terbaru" beranda (maksimal 4 produk).
 * - 'reviews' : tepat 3 ulasan per produk: [rating, komentar, pakai_foto]. Hanya 1 ulasan berfoto.
 * - 'photo_url': foto asli dari Pexels (hotlink, tanpa unduh). Kalau null / dihapus, dipakai ilustrasi lokal
 *   di database/seeders/dummy-images/. Ganti URL-nya di sini bila ada foto yang kurang cocok.
 */
return [
    // ------------------------------------------------------------------ KAOS
    [
        'name' => 'Kaos Oversize Cotton Combed Hitam', 'sku' => 'KOS-OV-01', 'category' => 'Kaos',
        'photo_url' => 'https://images.pexels.com/photos/9558567/pexels-photo-9558567.jpeg?auto=compress&cs=tinysrgb&w=800',
        'material' => 'Cotton Combed 30s', 'label' => 'Best Seller', 'featured' => true,
        'description' => "Kaos oversize berbahan cotton combed 30s yang halus, adem, dan menyerap keringat. Warna hitam pekat tidak mudah pudar walau sering dicuci.\n\nKeunggulan Produk:\n• Potongan oversize yang modern\n• Jahitan rantai rapi, kerah tidak mudah melar\n• Cocok untuk harian maupun layering",
        'fit' => 'Oversized fit', 'thickness' => 'Sedang (150 - 160 gsm)', 'stitch' => 'Jahitan rantai standar distro',
        'advantages' => ['Kain halus, dingin, dan menyerap keringat.', 'Warna hitam pekat tidak mudah pudar.', 'Kerah rib tebal, tidak mudah melar.'],
        'colors' => ['Hitam Jetblack', 'Cream'], 'sizes' => ['M', 'L', 'XL'],
        'price' => 79000, 'promo_price' => 69000, 'weight' => 220, 'sold' => 312,
        'reviews' => [
            [5, 'Bahan cotton combed-nya tebal tapi adem, hitamnya pekat dan tidak pudar setelah dicuci 3x. Potongan oversize-nya pas!', true],
            [4, 'Kualitas bagus untuk harga segini. Ukuran L pas buat tinggi 160 cm, agak panjang sedikit tapi enak dimasukkan ke celana kulot.', false],
            [5, 'Sudah beli dua, satu hitam satu cream. Jahitan rapi dan kerahnya tidak melar.', false],
        ],
    ],
    [
        'name' => 'Kaos Lengan Panjang Basic Cream', 'sku' => 'KOS-LP-02', 'category' => 'Kaos',
        'photo_url' => 'https://images.pexels.com/photos/8939791/pexels-photo-8939791.jpeg?auto=compress&cs=tinysrgb&w=800',
        'material' => 'Cotton Spandex', 'label' => null,
        'description' => "Kaos lengan panjang basic berbahan cotton spandex yang lembut dan sedikit stretch. Pas untuk dalaman gamis, layering, maupun dipakai sendiri.\n\nKeunggulan Produk:\n• Lengan panjang sampai pergelangan tangan\n• Bahan stretch, nyaman bergerak\n• Tidak menerawang",
        'fit' => 'Regular fit', 'thickness' => 'Sedang, tidak menerawang', 'stitch' => 'Jahitan rantai, ujung lengan rib',
        'advantages' => ['Bahan stretch yang nyaman bergerak.', 'Lengan panjang menutup sampai pergelangan.', 'Pas untuk dalaman maupun dipakai sendiri.'],
        'colors' => ['Cream', 'Dusty Pink'], 'sizes' => ['S', 'M', 'L', 'XL'],
        'price' => 89000, 'weight' => 240, 'sold' => 188,
        'reviews' => [
            [5, 'Warna cream-nya lembut banget, mirip di foto. Bahan stretch jadi nyaman dipakai sebagai dalaman gamis.', false],
            [4, 'Lengannya panjang pas sampai pergelangan dan tidak menerawang. Cuma ujung lengannya agak ketat buat aku.', true],
            [5, 'Dipakai layering sama pinafore cantik banget. Bahannya halus dan tidak bikin gerah.', false],
        ],
    ],

    // ---------------------------------------------------------------- KEMEJA
    [
        'name' => 'Kemeja Linen Oversize Sage Green', 'sku' => 'KMJ-LN-03', 'category' => 'Kemeja',
        'photo_url' => 'https://images.pexels.com/photos/4841964/pexels-photo-4841964.jpeg?auto=compress&cs=tinysrgb&w=800',
        'material' => 'Katun Linen', 'label' => 'Koleksi Terbaru', 'newest' => true, 'featured' => true,
        'description' => "Kemeja oversize berbahan katun linen yang ringan dan jatuh. Warna sage green yang kalem mudah dipadukan dengan celana maupun rok.\n\nKeunggulan Produk:\n• Bahan adem dan tidak panas\n• Potongan oversize, nyaman bergerak\n• Kancing depan kuat dan jahitan rapi",
        'fit' => 'Oversize loose fit', 'thickness' => 'Tipis, ringan, tidak menerawang', 'stitch' => 'Jahitan rantai, kerah dan lengan rapi',
        'advantages' => ['Bahan adem dan jatuh.', 'Potongan oversize yang nyaman.', 'Mudah dipadukan untuk gaya formal maupun kasual.'],
        'colors' => ['Sage Green', 'Cream'], 'sizes' => ['S', 'M', 'L', 'XL'],
        'price' => 159000, 'weight' => 280, 'sold' => 142,
        'reviews' => [
            [5, 'Warna sage green-nya cantik banget dan kalem. Bahan linennya adem dan jatuh, cocok untuk ke kantor.', true],
            [5, 'Oversize-nya pas, tidak kebesaran berlebihan. Kancingnya kuat dan jahitannya rapi.', false],
            [4, 'Bagus, tapi memang agak mudah kusut khas linen. Setelah disetrika tampilannya rapi lagi.', false],
        ],
    ],
    [
        'name' => 'Kemeja Flanel Kotak Maroon', 'sku' => 'KMJ-FL-04', 'category' => 'Kemeja',
        'photo_url' => 'https://images.pexels.com/photos/3821967/pexels-photo-3821967.jpeg?auto=compress&cs=tinysrgb&w=800',
        'material' => 'Katun Flanel', 'label' => null,
        'description' => "Kemeja flanel motif kotak warna maroon. Bahan tebal, lembut, dan hangat, bisa dipakai sebagai atasan maupun outer.\n\nKeunggulan Produk:\n• Motif kotak tegas dan klasik\n• Bahan flanel lembut dan tidak gatal\n• Bisa dipakai sebagai outer",
        'fit' => 'Regular fit', 'thickness' => 'Tebal, hangat', 'stitch' => 'Jahitan rantai, motif kotak sejajar',
        'advantages' => ['Bahan flanel lembut dan hangat.', 'Motif kotak sejajar di bagian kancing.', 'Bisa dipakai sebagai atasan atau outer.'],
        'colors' => ['Maroon'], 'sizes' => ['M', 'L', 'XL'],
        'price' => 169000, 'promo_price' => 149000, 'weight' => 320, 'sold' => 97,
        'reviews' => [
            [5, 'Motif kotak maroon-nya keren, bahan flanel tebal tapi lembut. Cocok dipakai sebagai outer juga.', false],
            [4, 'Bahannya tebal dan hangat, enak dipakai di ruangan AC. Ukuran L pas.', false],
            [5, 'Motif kotaknya nyambung rapi di bagian kancing. Worth it!', true],
        ],
    ],

    // --------------------------------------------------------------- CELANA
    [
        'name' => 'Celana Kulot Crepe Navy', 'sku' => 'CLN-KC-05', 'category' => 'Celana',
        'photo_url' => 'https://images.pexels.com/photos/914667/pexels-photo-914667.jpeg?auto=compress&cs=tinysrgb&w=800',
        'material' => 'Crepe Premium', 'label' => null, 'featured' => true,
        'description' => "Celana kulot berbahan crepe premium dengan pinggang karet yang nyaman. Jatuh, lebar, dan tidak transparan.\n\nKeunggulan Produk:\n• Bahan jatuh dan tidak mudah kusut\n• Pinggang karet full lingkar\n• Mudah dipadukan dengan berbagai atasan",
        'fit' => 'Kulot lebar, highwaist', 'thickness' => 'Sedang, tidak transparan', 'stitch' => 'Jahitan rapi, pinggang karet penuh',
        'advantages' => ['Bahan jatuh dan tidak mudah kusut.', 'Pinggang karet nyaman, tidak menekan perut.', 'Tidak transparan.'],
        'colors' => ['Navy', 'Hitam Jetblack'], 'sizes' => ['All Size'],
        'price' => 149000, 'weight' => 330, 'sold' => 265,
        'reviews' => [
            [5, 'Jatuhnya bagus banget, lebar dan tidak menerawang. Pinggang karetnya nyaman dipakai seharian.', false],
            [4, 'Warna navy-nya elegan dan gampang dipadukan. Panjangnya pas untuk tinggi 155 cm.', true],
            [5, 'Bahan crepe-nya adem dan tidak mudah kusut, dipakai kerja nyaman banget.', false],
        ],
    ],
    [
        'name' => 'Celana Cargo Twill Olive', 'sku' => 'CLN-CG-06', 'category' => 'Celana',
        'photo_url' => 'https://images.pexels.com/photos/13203662/pexels-photo-13203662.jpeg?auto=compress&cs=tinysrgb&w=800',
        'material' => 'Katun Twill', 'label' => 'Edisi Santai',
        'description' => "Celana cargo berbahan katun twill dengan kantong samping yang lega. Model lurus yang nyaman untuk aktivitas harian.\n\nKeunggulan Produk:\n• Kantong cargo muat banyak\n• Bahan twill tebal dan kuat\n• Pinggang dengan tali penyesuaian",
        'fit' => 'Straight fit', 'thickness' => 'Tebal, kuat', 'stitch' => 'Jahitan ganda, kantong cargo kuat',
        'advantages' => ['Kantong cargo yang lega.', 'Bahan twill kuat dan awet.', 'Pinggang bisa disesuaikan dengan tali.'],
        'colors' => ['Olive', 'Hitam Jetblack'], 'sizes' => ['M', 'L', 'XL'],
        'price' => 189000, 'weight' => 480, 'sold' => 121,
        'reviews' => [
            [5, 'Kantong cargonya muat banyak, bahan twill tebal dan kuat. Warna olive-nya keren.', true],
            [4, 'Model lurus dan nyaman dipakai jalan. Pinggang agak longgar tapi ada tali penyesuaian.', false],
            [5, 'Jahitan oke, kantong sampingnya dalam. Sudah dicuci beberapa kali warnanya masih bagus.', false],
        ],
    ],

    // ------------------------------------------------------------------ ROK
    [
        'name' => 'Rok Plisket Premium Mocca', 'sku' => 'RKP-PL-07', 'category' => 'Rok',
        'photo_url' => 'https://images.pexels.com/photos/5478513/pexels-photo-5478513.jpeg?auto=compress&cs=tinysrgb&w=800',
        'material' => 'Voal Ultrafine', 'label' => 'Best Seller', 'featured' => true,
        'description' => "Rok plisket premium dengan lipit rapi yang tahan lama. Tampilan formal namun tetap nyaman untuk kegiatan harian.\n\nKeunggulan Produk:\n• Lipit tidak mudah kusut\n• Bahan ringan dan adem\n• Pinggang karet belakang",
        'fit' => 'A-line, jatuh lurus', 'thickness' => 'Tipis, ringan, tidak menerawang', 'stitch' => 'Lipit rapi, pinggang karet belakang',
        'advantages' => ['Lipitan awet setelah dicuci.', 'Bahan ringan dan adem.', 'Pinggang nyaman dan mudah dipadukan.'],
        'colors' => ['Mocca Warm', 'Hitam Jetblack'], 'sizes' => ['All Size'],
        'price' => 119000, 'weight' => 260, 'sold' => 298,
        'reviews' => [
            [5, 'Plisketnya rapi dan awet walau sudah dicuci. Warna mocca-nya cantik dan mewah.', false],
            [5, 'Pinggang karetnya nyaman, panjangnya sampai mata kaki. Ringan dipakai seharian.', true],
            [4, 'Bahan ringan dan jatuh. Waktu datang agak kusut tapi lipitnya kembali setelah digantung.', false],
        ],
    ],
    [
        'name' => 'Rok Payung Katun Dusty Pink', 'sku' => 'RKP-PY-08', 'category' => 'Rok',
        'photo_url' => 'https://images.pexels.com/photos/19069923/pexels-photo-19069923.jpeg?auto=compress&cs=tinysrgb&w=800',
        'material' => 'Katun Rayon', 'label' => null,
        'description' => "Rok payung berbahan katun rayon dengan model mengembang yang feminin. Warna dusty pink yang lembut cocok untuk acara santai maupun semi formal.\n\nKeunggulan Produk:\n• Model payung mengembang cantik\n• Bahan adem dan tidak transparan\n• Pinggang karet nyaman",
        'fit' => 'Payung (flare)', 'thickness' => 'Sedang, tidak transparan', 'stitch' => 'Hem rapi, pinggang karet penuh',
        'advantages' => ['Mengembang cantik saat dipakai.', 'Bahan adem dan tidak transparan.', 'Pinggang karet nyaman.'],
        'colors' => ['Dusty Pink', 'Navy'], 'sizes' => ['All Size'],
        'price' => 129000, 'promo_price' => 109000, 'weight' => 300, 'sold' => 176,
        'reviews' => [
            [5, 'Rok payungnya mengembang cantik, warna dusty pink-nya lembut banget. Suka!', false],
            [4, 'Bahan katunnya adem dan tidak transparan. Ukuran all size muat di pinggang 70 cm.', false],
            [5, 'Dipakai untuk acara keluarga banyak yang muji. Jahitan hem rapi.', true],
        ],
    ],

    // ---------------------------------------------------------------- DRESS
    [
        'name' => 'Gamis Katun Rayon Zafira Sage Green', 'sku' => 'DRS-GM-09', 'category' => 'Dress',
        'photo_url' => 'https://images.pexels.com/photos/7249214/pexels-photo-7249214.jpeg?auto=compress&cs=tinysrgb&w=800',
        'material' => 'Katun Rayon Twill', 'label' => 'Koleksi Terbaru', 'newest' => true, 'featured' => true,
        'description' => "Gamis katun rayon Zafira yang anggun, adem, dan nyaman. Cocok untuk pengajian, silaturahmi keluarga, maupun acara formal.\n\nKeunggulan Produk:\n• Bahan lembut dan tidak mudah kusut\n• Busui friendly\n• Jahitan rapi dan kuat",
        'fit' => 'Longgar (A-line)', 'thickness' => 'Sedang, tidak menerawang', 'stitch' => 'Jahitan rapi dengan obras dalam',
        'advantages' => ['Bahan lembut, adem, dan tidak mudah kusut.', 'Busui friendly.', 'Jatuh anggun dan nyaman dipakai seharian.'],
        'colors' => ['Sage Green', 'Dusty Pink'], 'sizes' => ['M', 'L', 'XL'],
        'price' => 245000, 'promo_price' => 225000, 'weight' => 400, 'sold' => 356,
        'reviews' => [
            [5, 'Gamisnya adem dan jatuh, busui friendly juga. Warna sage green-nya persis seperti di foto.', true],
            [5, 'Bahan katun rayonnya lembut dan tidak panas, cocok dipakai ke pengajian.', false],
            [4, 'Ukuran L pas, panjangnya sampai mata kaki. Pengiriman agak lama tapi barang sesuai deskripsi.', false],
        ],
    ],
    [
        'name' => 'Midi Dress Satin Maroon', 'sku' => 'DRS-MD-10', 'category' => 'Dress',
        'photo_url' => 'https://images.pexels.com/photos/7881299/pexels-photo-7881299.jpeg?auto=compress&cs=tinysrgb&w=800',
        'material' => 'Satin Silk', 'label' => 'Edisi Pesta',
        'description' => "Midi dress satin dengan siluet pinggang yang mempertegas bentuk badan. Warna maroon yang mewah cocok untuk kondangan dan acara malam.\n\nKeunggulan Produk:\n• Satin berkilau lembut dan jatuh\n• Dilengkapi furing, tidak menerawang\n• Siluet pinggang yang cantik",
        'fit' => 'Fit & flare', 'thickness' => 'Sedang, berfuring', 'stitch' => 'Jahitan rapi dengan furing dalam',
        'advantages' => ['Satin berkilau lembut.', 'Berfuring, tidak menerawang.', 'Siluet pinggang yang cantik untuk acara formal.'],
        'colors' => ['Maroon', 'Navy'], 'sizes' => ['S', 'M', 'L'],
        'price' => 275000, 'weight' => 420, 'readiness' => 'po', 'sold' => 84,
        'reviews' => [
            [5, 'Satinnya berkilau lembut dan jatuh cantik. Warna maroon-nya mewah, cocok untuk kondangan.', false],
            [4, 'Potongan pinggangnya bikin siluet bagus. Bahan agak licin, hati-hati waktu dicuci.', true],
            [5, 'Tidak menerawang dan ada furing di dalam. Banyak yang tanya belinya di mana!', false],
        ],
    ],

    // -------------------------------------------------------------- SWEATER
    [
        'name' => 'Sweater Rajut Crewneck Cream', 'sku' => 'SWT-CN-11', 'category' => 'Sweater',
        'photo_url' => 'https://images.pexels.com/photos/7760243/pexels-photo-7760243.jpeg?auto=compress&cs=tinysrgb&w=800',
        'material' => 'Rajut Premium', 'label' => 'Koleksi Terbaru', 'newest' => true,
        'description' => "Sweater rajut crewneck dengan tekstur halus yang hangat dan lembut di kulit. Warna cream yang netral mudah dipadukan.\n\nKeunggulan Produk:\n• Rajutan halus, tidak gatal\n• Rib leher, lengan, dan bawahan kuat\n• Hangat tetapi tetap bernapas",
        'fit' => 'Regular fit', 'thickness' => 'Tebal, hangat', 'stitch' => 'Rajutan rapat, bagian rib kuat',
        'advantages' => ['Rajutan halus dan tidak gatal.', 'Hangat tetapi tetap bernapas.', 'Rib kuat, tidak mudah melar.'],
        'colors' => ['Cream', 'Mocca Warm'], 'sizes' => ['M', 'L', 'XL'],
        'price' => 179000, 'weight' => 400, 'sold' => 133,
        'reviews' => [
            [5, 'Rajutannya halus dan hangat, tidak gatal di kulit. Warna cream-nya cantik.', false],
            [4, 'Tebal dan nyaman untuk ruangan AC. Ukuran M sedikit longgar tapi justru enak.', false],
            [5, 'Bagian rib di leher dan lengan kuat, tidak melar setelah dicuci.', true],
        ],
    ],
    [
        'name' => 'Sweater Turtleneck Rajut Mocca', 'sku' => 'SWT-TN-12', 'category' => 'Sweater',
        'photo_url' => 'https://images.pexels.com/photos/7219389/pexels-photo-7219389.jpeg?auto=compress&cs=tinysrgb&w=800',
        'material' => 'Rajut Premium', 'label' => null,
        'description' => "Sweater turtleneck rajut dengan kerah tinggi yang hangat. Warna mocca yang hangat cocok untuk cuaca sejuk dan ruangan ber-AC.\n\nKeunggulan Produk:\n• Kerah turtleneck tinggi dan nyaman\n• Rajutan rapat, tidak mudah berbulu\n• Cocok untuk cuaca sejuk",
        'fit' => 'Slim regular fit', 'thickness' => 'Tebal, hangat', 'stitch' => 'Rajutan rapat, kerah rib ganda',
        'advantages' => ['Kerah tinggi yang hangat.', 'Rajutan rapat dan tidak mudah berbulu.', 'Cocok untuk cuaca sejuk dan ruangan AC.'],
        'colors' => ['Mocca Warm', 'Hitam Jetblack'], 'sizes' => ['S', 'M', 'L'],
        'price' => 199000, 'promo_price' => 179000, 'weight' => 420, 'sold' => 76,
        'reviews' => [
            [5, 'Kerah turtleneck-nya tinggi dan nyaman, tidak bikin gerah. Warna mocca-nya hangat.', true],
            [4, 'Rajutan rapat dan tidak mudah berbulu. Cocok dipakai di dataran tinggi.', false],
            [3, 'Bahannya bagus tapi bagian lengan sedikit kecil. Sebaiknya naik satu ukuran.', false],
        ],
    ],

    // --------------------------------------------------------------- HOODIE
    [
        'name' => 'Hoodie Fleece Pullover Navy', 'sku' => 'HDE-PO-13', 'category' => 'Hoodie',
        'photo_url' => 'https://images.pexels.com/photos/19461567/pexels-photo-19461567.jpeg?auto=compress&cs=tinysrgb&w=800',
        'material' => 'Cotton Fleece', 'label' => 'Koleksi Terbaru', 'newest' => true, 'featured' => true,
        'description' => "Hoodie pullover berbahan cotton fleece tebal dengan kantong kanguru dan tudung yang rapi. Warna navy pekat yang mudah dipadukan.\n\nKeunggulan Produk:\n• Bagian dalam fleece lembut dan hangat\n• Jahitan ganda yang kuat\n• Kantong kanguru yang lega",
        'fit' => 'Oversized fit', 'thickness' => 'Tebal (280 - 320 gsm)', 'stitch' => 'Jahitan ganda, kantong kanguru',
        'advantages' => ['Bagian dalam lembut dan hangat.', 'Jahitan kuat dan tahan lama.', 'Kantong kanguru yang lega.'],
        'colors' => ['Navy', 'Hitam Jetblack'], 'sizes' => ['M', 'L', 'XL'],
        'price' => 219000, 'weight' => 620, 'sold' => 204,
        'reviews' => [
            [5, 'Bagian dalam fleece-nya lembut dan hangat. Warna navy-nya pekat, tudungnya tebal.', false],
            [5, 'Kantong kangurunya dalam dan muat HP. Jahitan gandanya terasa kuat.', true],
            [4, 'Oversize-nya pas dan tidak mudah melar. Tali tudung agak pendek tapi tidak masalah.', false],
        ],
    ],
    [
        'name' => 'Hoodie Zipper Fleece Olive', 'sku' => 'HDE-ZP-14', 'category' => 'Hoodie',
        'photo_url' => 'https://images.pexels.com/photos/2144383/pexels-photo-2144383.jpeg?auto=compress&cs=tinysrgb&w=800',
        'material' => 'Cotton Fleece', 'label' => null,
        'description' => "Hoodie zipper berbahan cotton fleece dengan resleting depan yang halus. Warna olive yang kalem cocok untuk aktivitas harian dan bepergian.\n\nKeunggulan Produk:\n• Resleting depan halus dan kuat\n• Kantong samping yang lega\n• Bahan fleece tebal tapi tidak gerah",
        'fit' => 'Regular fit', 'thickness' => 'Tebal (280 - 320 gsm)', 'stitch' => 'Jahitan ganda, resleting kuat',
        'advantages' => ['Resleting depan halus dan kuat.', 'Kantong samping yang lega.', 'Praktis dipakai dan dilepas.'],
        'colors' => ['Olive', 'Cream'], 'sizes' => ['M', 'L', 'XL'],
        'price' => 239000, 'promo_price' => 219000, 'weight' => 640, 'sold' => 109,
        'reviews' => [
            [5, 'Resletingnya halus dan kuat, warna olive-nya keren. Cocok untuk naik motor.', false],
            [5, 'Bahan fleece tebal tapi tidak gerah. Kantong sampingnya lega.', false],
            [4, 'Kualitas bagus untuk harga segini. Ukuran L pas, panjangnya sampai pinggul.', true],
        ],
    ],
];
