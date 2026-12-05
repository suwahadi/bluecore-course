<?php

$httpsUrl = ['nullable', 'url', 'starts_with:https://', 'max:255'];

return [
    'site_name' => [
        'type' => 'string',
        'default' => 'Bluecore Course',
        'rules' => ['required', 'string', 'max:60'],
    ],
    'site_slogan' => [
        'type' => 'string',
        'default' => 'Naik Kelas Bersama Bluecore',
        'rules' => ['nullable', 'string', 'max:120'],
    ],
    'site_description' => [
        'type' => 'string',
        'default' => 'Belajar budidaya lebih terarah melalui materi berbasis praktik, perhitungan, dan evaluasi.',
        'rules' => ['nullable', 'string', 'max:300'],
    ],
    'company_name' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:120'],
    ],
    'footer_disclaimer' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:600'],
    ],
    'hero_eyebrow' => [
        'type' => 'string',
        'default' => 'VIDEO GRATIS UNTUK PEMULA',
        'rules' => ['nullable', 'string', 'max:60'],
    ],
    'hero_title' => [
        'type' => 'string',
        'default' => 'Keuntungan Maksimal Sejak Panen Pertama.',
        'rules' => ['nullable', 'string', 'max:120'],
    ],
    'hero_subtitle' => [
        'type' => 'string',
        'default' => 'Nonton Video Gratis Ini Agar Budidaya Tidak Rugi',
        'rules' => ['nullable', 'string', 'max:200'],
    ],
    'home_courses_text' => [
        'type' => 'string',
        'default' => "Di kursus lengkap, kamu akan menjalankannya: merakit galon, menebar bibit, mengatur pakan dan air, sampai panen. Setelah itu, hasilmu dicocokkan dengan hitungan awal.\n\n- Peralatan apa di rumahmu yang bisa dipakai, dan apa yang tidak perlu dibeli?\n- Kenapa bibit sehat pun bisa stres jika salah ditebar?\n- Berapa pakan yang tepat, dan tanda apa pada air yang muncul sebelum ikan sakit?\n- Kapan ikan siap dipanen, dan bagaimana menghitung SR serta FCR milikmu sendiri?",
        'rules' => ['nullable', 'string', 'max:2000'],
    ],
    'testimonials_title' => [
        'type' => 'string',
        'default' => 'Bukan Cuma Berani Mulai, Tapi Tahu Apa yang Harus Dilakukan.',
        'rules' => ['nullable', 'string', 'max:120'],
    ],
    'cta_title' => [
        'type' => 'string',
        'default' => 'Galon Bekas di Rumah Sudah Siap? Tinggal Kamu yang Mulai.',
        'rules' => ['nullable', 'string', 'max:120'],
    ],
    'cta_text' => [
        'type' => 'string',
        'default' => 'Tonton video gratisnya terlebih dahulu, atau langsung lihat kursus lengkap.',
        'rules' => ['nullable', 'string', 'max:300'],
    ],
    'logo' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:255'],
    ],
    'address' => [
        'type' => 'string',
        'default' => 'Bogor',
        'rules' => ['nullable', 'string', 'max:200'],
    ],
    'phone' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:30'],
    ],
    'whatsapp' => [
        'type' => 'string',
        'default' => '6281818182878',
        'rules' => ['nullable', 'regex:/^62[0-9]{8,13}$/'],
    ],
    'email' => [
        'type' => 'string',
        'default' => 'support@bluecore.co.id',
        'rules' => ['nullable', 'email', 'max:150'],
    ],
    'instagram_url' => [
        'type' => 'string',
        'default' => 'https://instagram.com/bluecore.official',
        'rules' => $httpsUrl,
    ],
    'youtube_url' => [
        'type' => 'string',
        'default' => 'https://youtube.com/@BlueCore.official',
        'rules' => $httpsUrl,
    ],
    'tiktok_url' => [
        'type' => 'string',
        'default' => 'https://tiktok.com/@bluecore.id',
        'rules' => $httpsUrl,
    ],
    'shopee_url' => [
        'type' => 'string',
        'default' => null,
        'rules' => $httpsUrl,
    ],
    'tokopedia_url' => [
        'type' => 'string',
        'default' => null,
        'rules' => $httpsUrl,
    ],
    'tiktokshop_url' => [
        'type' => 'string',
        'default' => null,
        'rules' => $httpsUrl,
    ],
    'admin_fee' => [
        'type' => 'int',
        'default' => 0,
        'rules' => ['required', 'integer', 'min:0', 'max:1000000'],
    ],
    'featured_course_id' => [
        'type' => 'int',
        'default' => null,
        'rules' => ['nullable', 'integer', 'exists:courses,id'],
    ],
    'free_video_page_id' => [
        'type' => 'int',
        'default' => null,
        'rules' => ['nullable', 'integer'],
    ],
    'seo_home_title' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:70'],
    ],
    'seo_home_description' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:160'],
    ],
    'seo_home_keywords' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:255'],
    ],
    'seo_home_image' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:255'],
    ],
    'seo_courses_title' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:70'],
    ],
    'seo_courses_description' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:160'],
    ],
    'seo_courses_keywords' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:255'],
    ],
    'seo_courses_image' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:255'],
    ],
    'seo_contact_title' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:70'],
    ],
    'seo_contact_description' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:160'],
    ],
    'seo_contact_keywords' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:255'],
    ],
    'seo_contact_image' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'string', 'max:255'],
    ],
    'gtm_container_id' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'regex:/^GTM-[A-Z0-9]{4,12}$/'],
    ],
    'ga4_measurement_id' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'regex:/^G-[A-Z0-9]{4,12}$/'],
    ],
    'meta_pixel_id' => [
        'type' => 'string',
        'default' => null,
        'rules' => ['nullable', 'regex:/^[0-9]{10,20}$/'],
    ],
];
