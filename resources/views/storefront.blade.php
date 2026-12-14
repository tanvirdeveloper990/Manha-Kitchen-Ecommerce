<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@php($storeGtmId = $page['props']['storeSettings']['gtm_container_id'] ?? '')
@php($hasStoreGtm = is_string($storeGtmId) && preg_match('/^GTM-[A-Z0-9]{4,20}$/D', $storeGtmId))
@if($hasStoreGtm)
<script>
(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer',@json($storeGtmId));
</script>
@endif
@php($storeFavicon = \App\Models\SiteSetting::current()['favicon'] ?? null)
@if($storeFavicon)
<link rel="icon" href="{{ $storeFavicon }}">
@endif
<meta name="description" content="{{ $page['props']['settings']['company_name'] ?? 'Store' }} — Explore our latest collections.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Montserrat:wght@400;500;600;700&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&display=swap" rel="stylesheet">
@vite('resources/js/storefront.js')
<link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
@inertiaHead
</head>
<body>
@if($hasStoreGtm)
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $storeGtmId }}" height="0" width="0" style="display:none;visibility:hidden" title="Google Tag Manager"></iframe></noscript>
@endif
@inertia
</body>
</html>
