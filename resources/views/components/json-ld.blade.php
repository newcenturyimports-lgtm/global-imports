@props(['data'])
{{-- JSON_HEX_TAG turns < and > into < / >, so no text inside the
     data can close the script tag early. --}}
<script type="application/ld+json">{!! json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
