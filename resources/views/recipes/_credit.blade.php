{{-- Attribution the photo's licence asks for: author, licence, source. --}}
Photo: {{ $photo['author'] }}, <a href="{{ $photo['license_url'] ?: $photo['source'] }}" target="_blank" rel="noopener license" class="underline">{{ $photo['license'] }}</a>,
via <a href="{{ $photo['source'] }}" target="_blank" rel="noopener" class="underline">Wikimedia Commons</a> (resized)
