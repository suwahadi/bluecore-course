<x-admin.layout title="Pengaturan">
    <x-form method="PUT" :action="route('admin.settings.update')" class="settings-form" enctype="multipart/form-data">
        <section class="panel">
            <h2 class="panel-title">Identitas</h2>
            <div class="form-grid form-grid--2">
                <x-field name="site_name" label="Nama situs" :value="$settings['site_name']" required maxlength="60" />
                <x-field name="site_slogan" label="Slogan (di bawah nama situs pada logo dan footer)" :value="$settings['site_slogan']" maxlength="120" />
                <x-field name="site_description" label="Deskripsi singkat (meta)" type="textarea" :value="$settings['site_description']" :full="true" rows="3" maxlength="300" />
                <x-field name="company_name" label="Nama perusahaan untuk hak cipta" :value="$settings['company_name']" help="Kosongkan untuk memakai nama situs." maxlength="120" />
                <x-field name="footer_disclaimer" label="Disclaimer di footer" type="textarea" :value="$settings['footer_disclaimer']" :full="true" rows="3" maxlength="600" />
                <div class="logo-field field--full">
                    <img class="logo-field__preview" src="{{ \App\Support\SiteLogo::url() }}" alt="Logo saat ini" height="56">
                    <div class="form-grid">
                        <x-field name="logo_upload" label="Logo" type="file" accept="image/jpeg,image/png,image/webp" />
                        @if ($settings['logo'])
                            <x-checkbox name="remove_logo" label="Hapus logo" />
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section class="panel">
            <h2 class="panel-title">Kontak</h2>
            <div class="form-grid form-grid--2">
                <x-field name="address" label="Alamat" :value="$settings['address']" maxlength="200" />
                <x-field name="phone" label="Telepon" type="tel" :value="$settings['phone']" maxlength="30" inputmode="tel" />
                <x-field name="whatsapp" label="WhatsApp" :value="$settings['whatsapp']" inputmode="numeric" />
                <x-field name="email" label="Email" type="email" :value="$settings['email']" maxlength="150" />
            </div>
        </section>

        <section class="panel">
            <h2 class="panel-title">Sosial</h2>
            <div class="form-grid form-grid--2">
                <x-field name="instagram_url" label="Tautan Instagram" type="url" :value="$settings['instagram_url']" placeholder="https://" inputmode="url" />
                <x-field name="youtube_url" label="Tautan YouTube" type="url" :value="$settings['youtube_url']" placeholder="https://" inputmode="url" />
                <x-field name="tiktok_url" label="Tautan TikTok" type="url" :value="$settings['tiktok_url']" placeholder="https://" inputmode="url" />
            </div>
        </section>

        <section class="panel">
            <h2 class="panel-title">Marketplace</h2>
            <p class="field__help">Tautan toko untuk daftar Sosial Media di footer. Kosongkan jika belum punya toko di marketplace tersebut.</p>
            <div class="form-grid form-grid--2">
                <x-field name="shopee_url" label="Tautan Shopee" type="url" :value="$settings['shopee_url']" placeholder="https://" inputmode="url" />
                <x-field name="tokopedia_url" label="Tautan Tokopedia" type="url" :value="$settings['tokopedia_url']" placeholder="https://" inputmode="url" />
                <x-field name="tiktokshop_url" label="Tautan TikTok Shop" type="url" :value="$settings['tiktokshop_url']" placeholder="https://" inputmode="url" />
            </div>
        </section>

        <section class="panel">
            <h2 class="panel-title">Pembayaran</h2>
            <div class="form-grid form-grid--2">
                <x-field name="admin_fee" label="Biaya admin per pesanan (rupiah)" type="number" :value="$settings['admin_fee']" help="Ditambahkan ke setiap pesanan kursus berbayar." required min="0" max="1000000" step="1" inputmode="numeric" />
            </div>
        </section>

        <section class="panel">
            <h2 class="panel-title">Beranda</h2>
            <div class="form-grid form-grid--2">
                <x-field name="hero_eyebrow" label="Teks kecil di atas judul hero" :value="$settings['hero_eyebrow']" maxlength="60" />
                <x-field name="hero_title" label="Judul hero" :value="$settings['hero_title']" maxlength="120" />
                <x-field name="hero_subtitle" label="Subjudul hero" :value="$settings['hero_subtitle']" :full="true" maxlength="200" />
                <x-field name="featured_course_id" label="Kursus unggulan di hero" type="select" :options="['' => 'Otomatis: kursus terbit terbaru'] + $publishedCourses" :value="$settings['featured_course_id']" help="Kursus ini tampil di hero beranda dan menjadi tujuan tombol BELI KURSUS SEKARANG." />
                <x-field name="home_courses_text" label="Teks di bawah daftar kursus" type="textarea" :value="$settings['home_courses_text']" help='Markdown: "- " untuk daftar, "**tebal**".' :full="true" rows="6" maxlength="2000" />
                <x-field name="testimonials_title" label="Judul bagian testimoni" :value="$settings['testimonials_title']" maxlength="120" />
                <x-field name="cta_title" label="Judul ajakan penutup" :value="$settings['cta_title']" :full="true" maxlength="120" />
                <x-field name="cta_text" label="Teks ajakan penutup" type="textarea" :value="$settings['cta_text']" :full="true" rows="2" maxlength="300" />
            </div>
        </section>

        <section class="panel">
            <h2 class="panel-title">Video gratis</h2>
            <div class="form-grid form-grid--2">
                <x-field name="free_video_page_id" label="Landing untuk tombol video gratis" type="select" :options="['' => 'Tidak ada, sembunyikan tombol'] + $landingPages" :value="$settings['free_video_page_id']" help="Buat landing di menu Halaman dengan mengisi Tautan YouTube." />
            </div>
        </section>

        <section class="panel">
            <h2 class="panel-title">SEO</h2>
            <p class="field__help">Kosongkan untuk memakai nama dan deskripsi situs.</p>
            @foreach (['home' => 'Beranda', 'courses' => 'Katalog kursus', 'contact' => 'Kontak'] as $seoPage => $seoLabel)
                <div class="form-grid form-grid--2">
                    <h3 class="form-subtitle field--full">{{ $seoLabel }}</h3>
                    <x-field :name="'seo_'.$seoPage.'_title'" label="Judul SEO" :value="$settings['seo_'.$seoPage.'_title']" :full="true" maxlength="70" />
                    <x-field :name="'seo_'.$seoPage.'_description'" label="Deskripsi SEO" type="textarea" :value="$settings['seo_'.$seoPage.'_description']" :full="true" rows="2" maxlength="160" />
                    <x-field :name="'seo_'.$seoPage.'_keywords'" label="Kata kunci" :value="$settings['seo_'.$seoPage.'_keywords']" help="Pisahkan dengan koma." :full="true" maxlength="255" />
                    <div class="thumb-field field--full">
                        @if ($settings['seo_'.$seoPage.'_image'])
                            <img class="thumb thumb--rounded" src="{{ Storage::disk('public')->url($settings['seo_'.$seoPage.'_image']) }}" alt="" width="168" height="88">
                        @endif
                        <x-field :name="'seo_'.$seoPage.'_image_upload'" label="Gambar untuk dibagikan" type="file" help="Ukuran ideal 1200 x 630 piksel." accept="image/jpeg,image/png,image/webp" />
                    </div>
                    @if ($settings['seo_'.$seoPage.'_image'])
                        <x-checkbox :name="'remove_seo_'.$seoPage.'_image'" label="Hapus gambar" />
                    @endif
                </div>
            @endforeach
        </section>

        <section class="panel">
            <h2 class="panel-title">Pelacakan</h2>
            <p class="field__help">Jika GA4 atau Meta Pixel sudah dipasang lewat Google Tag Manager, kosongkan ID-nya di sini agar data tidak tercatat dua kali.</p>
            <div class="form-grid form-grid--2">
                <x-field name="gtm_container_id" label="ID Google Tag Manager" :value="$settings['gtm_container_id']" placeholder="GTM-XXXXXXX" autocapitalize="characters" spellcheck="false" />
                <x-field name="ga4_measurement_id" label="ID pengukuran Google Analytics 4" :value="$settings['ga4_measurement_id']" placeholder="G-XXXXXXXXXX" autocapitalize="characters" spellcheck="false" />
                <x-field name="meta_pixel_id" label="ID Meta Pixel" :value="$settings['meta_pixel_id']" inputmode="numeric" />
            </div>
        </section>

        <div class="btn-row">
            <button type="submit" class="btn btn--brand">Simpan pengaturan</button>
            <span class="muted small">Perubahan langsung berlaku di seluruh halaman tanpa deploy ulang.</span>
        </div>
    </x-form>
</x-admin.layout>
