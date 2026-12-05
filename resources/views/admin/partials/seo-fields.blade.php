<h3 class="form-subtitle field--full">SEO</h3>
<x-field name="seo_title" label="Judul SEO" :value="$seoModel->seo_title" :help="$seoTitleHelp" :full="true" maxlength="70" />
<x-field name="meta_description" label="Deskripsi SEO" type="textarea" :value="$seoModel->meta_description" :help="$seoDescriptionHelp" :full="true" rows="3" maxlength="160" />
<x-field name="meta_keywords" label="Kata kunci" :value="$seoModel->meta_keywords" help="Pisahkan dengan koma." :full="true" maxlength="255" placeholder="Misalnya budidaya lele, lele galon" />
<div class="thumb-field field--full">
    @if ($seoModel->og_image_path)
        <img class="thumb thumb--rounded" src="{{ $seoModel->ogImageUrl() }}" alt="" width="168" height="88">
    @endif
    <x-field name="og_image" label="Gambar untuk dibagikan" type="file" help="Ukuran ideal 1200 x 630 piksel." accept="image/jpeg,image/png,image/webp" />
</div>
@if ($seoModel->og_image_path)
    <x-checkbox name="remove_og_image" label="Hapus gambar" />
@endif
<x-checkbox name="noindex" label="Sembunyikan dari mesin pencari" :checked="$seoModel->noindex" />
