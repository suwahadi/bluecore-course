<x-field name="title" label="Judul" :value="$course->title" required maxlength="150" placeholder="Judul kursus" />
<x-slug-field :value="$course->slug" :auto="! $course->exists" />
<x-field name="category_id" label="Kategori" type="select" :options="['' => 'Pilih kategori'] + $categoryOptions" :value="$course->category_id" :full="true" required />
<x-field name="level" label="Level (opsional)" :value="$course->level" maxlength="40" placeholder="Misalnya Pemula" />
<x-field name="badge" label="Label sorotan di kartu (opsional)" :value="$course->badge" maxlength="30" placeholder="Misalnya Terlaris" />
<x-field name="rating" label="Rating di kartu (opsional)" type="number" :value="$course->rating" min="1" max="5" step="0.1" inputmode="decimal" placeholder="Misalnya 4.8" />
<x-field name="fish_type" label="Jenis ikan di kartu (opsional)" :value="$course->fish_type" maxlength="40" placeholder="Misalnya Ikan Lele" />
<x-field name="price" label="Harga (rupiah)" type="number" :value="$course->price" required min="1" step="1" inputmode="numeric" />
<x-field name="compare_at_price" label="Harga coret (opsional)" type="number" :value="$course->compare_at_price" min="1" step="1" inputmode="numeric" />
<x-field name="short_description" label="Deskripsi singkat" type="textarea" :value="$course->short_description" :full="true" rows="3" maxlength="300" />
<x-field name="card_text" label="Teks di kartu kursus (opsional)" type="textarea" :value="$course->card_text" :full="true" rows="2" maxlength="300" />
<x-field name="buy_box_note" label="Kalimat ajakan di kotak beli (opsional)" :value="$course->buy_box_note" :full="true" maxlength="200" />
<x-field name="description" label="Deskripsi lengkap" type="textarea" :value="$course->description" help='Markdown: "### Judul" untuk subjudul, "- " untuk daftar, "**tebal**".' :full="true" rows="12" maxlength="20000" />
<div class="thumb-field field--full">
    @if ($course->thumbnail_path)
        <img class="thumb thumb--rounded" src="{{ Storage::disk('public')->url($course->thumbnail_path) }}" alt="" width="168" height="95">
    @else
        <x-thumbnail-placeholder :title="$course->title ?: 'Sampul kursus'" class="thumb--rounded" />
    @endif
    <x-field name="thumbnail" label="Gambar sampul" type="file" accept="image/jpeg,image/png,image/webp" />
</div>
@if ($course->exists)
    @include('admin.partials.seo-fields', ['seoModel' => $course, 'seoTitleHelp' => 'Kosongkan untuk memakai judul kursus.', 'seoDescriptionHelp' => 'Kosongkan untuk memakai deskripsi singkat.'])
@endif
