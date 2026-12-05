<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
@if (filled($keywords))
<meta name="keywords" content="{{ $keywords }}">
@endif
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:locale" content="id_ID">
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:image" content="{{ $imageUrl }}">
<meta property="og:url" content="{{ $canonical }}">
<meta name="twitter:card" content="summary_large_image">
<link rel="canonical" href="{{ $canonical }}">
@if ($noindex)
<meta name="robots" content="noindex">
@endif
