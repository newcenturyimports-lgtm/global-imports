{{-- The shop as a local business. Only facts that are on the site anyway:
     name, address, phone, hours. No ratings or reviews. --}}
<x-json-ld :data="[
    '@context' => 'https://schema.org',
    '@type' => 'GroceryStore',
    '@id' => route('home').'#store',
    'name' => config('store.trading_name'),
    'alternateName' => 'Global Market by New Century Imports',
    'description' => 'African, Caribbean and international grocery store in Overland Park, Kansas, run by New Century Imports Inc., an importer and distributor since 2005.',
    'url' => route('home'),
    'logo' => asset('images/brand/logo-global-market.svg'),
    'telephone' => '+1-913-227-9959',
    'email' => config('store.email'),
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => '9926 W 87th Street',
        'addressLocality' => 'Overland Park',
        'addressRegion' => 'KS',
        'postalCode' => '66212',
        'addressCountry' => 'US',
    ],
    'areaServed' => 'Kansas City metropolitan area',
    'openingHoursSpecification' => [[
        '@type' => 'OpeningHoursSpecification',
        'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
        'opens' => '10:00',
        'closes' => '20:00',
    ]],
    'parentOrganization' => [
        '@type' => 'Organization',
        'name' => config('store.legal_name'),
        'foundingDate' => '2005',
    ],
]" />
