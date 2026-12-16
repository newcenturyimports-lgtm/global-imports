<?php

/*
 * Long-form guides. Same rules as recipes.php: product slugs must exist
 * (CookbookTest checks), and facts stay conservative.
 */

return [

    'fufu-flour-guide' => [
        'title' => 'Cocoyam vs plantain vs cassava fufu flour: which should you buy?',
        'name' => 'Fufu flour guide',
        'description' => 'How cocoyam, plantain and cassava fufu flours differ in taste, texture and use, which soups they suit, and how to cook them.',
        'answer' => 'Cocoyam fufu flour gives the lightest, smoothest and most neutral fufu; plantain fufu flour is slightly sweeter, firmer and more filling; cassava fufu flour is the most stretchy and is the everyday fufu of Central Africa. All three are cooked the same way, by stirring the flour with water over heat, and all are eaten with soup. If you are new to fufu, start with cocoyam.',
        'sections' => [
            ['What is fufu flour?', [
                'Fufu flour is dried, finely milled starchy food (cocoyam, plantain, cassava, or a blend) that turns into fufu when cooked with water. It replaces the traditional method of boiling and pounding fresh tubers or plantains in a mortar, which takes an hour or more, with about 10 minutes at the stove.',
                'Many "instant" fufu flours are blends: for example a plantain fufu may also contain cassava or potato starch for smoothness. The ingredient list on each pack tells you exactly what is inside.',
            ]],
            ['Which fufu flour suits which soup?', [
                'Cocoyam fufu is the closest to Ghanaian-style pounded fufu and is the classic partner for light soup and palm nut soup. Plantain fufu holds its shape well with thick, heavy soups such as groundnut soup. Cassava fufu (fufu blanc) is the usual choice in Cameroon and Central Africa for sauces such as ndolé and eru, and its stretch suits drawy soups like okra and ogbono.',
            ]],
        ],
        'table' => [
            'head' => ['', 'Cocoyam fufu', 'Plantain fufu', 'Cassava fufu'],
            'rows' => [
                ['Taste', 'Mild, neutral', 'Slightly sweet', 'Mild, a little tangy'],
                ['Texture', 'Very smooth and light', 'Firmer, denser', 'Stretchy and elastic'],
                ['Colour', 'Off-white to grey', 'Cream to light brown', 'White'],
                ['Popular in', 'Ghana', 'Ghana, Nigeria', 'Cameroon, DR Congo, Central Africa'],
                ['Best with', 'Light soup, palm nut soup', 'Groundnut soup, palm nut soup', 'Okra, ogbono, ndolé, eru'],
            ],
        ],
        'products_heading' => 'Buy fufu flour',
        'products' => [
            'african-beauty-cocoyam-fufu', 'tropiway-cocoyam-fufu', 'mamas-choice-cocoyam-fufu',
            'mamas-choice-plantain-fufu', 'tropiway-plantain-fufu', 'golden-tropics-plantain-fufu', 'neat-plantain-fufu',
            'bonjour-afrique-fufu-blanc', 'kinazi-cassava-flour',
        ],
        'faqs' => [
            ['Is fufu flour the same as cassava flour?', 'Not always. Cassava flour sold for baking is a plain flour, while fufu flour is milled and sometimes blended specifically to cook into a smooth dough. Fine cassava flour such as Kinazi can be cooked into fufu (ugali ya muhogo in East Africa) but it behaves differently from instant fufu blends.'],
            ['How much water does fufu flour need?', 'Roughly 1 to 1¼ cups of water per cup of flour, but brands differ, so follow the pack. Add the water gradually while stirring; you can always add more, but you cannot take it out.'],
            ['Can fufu flour be stored?', 'Yes. Keep it sealed in a cool, dry place. It keeps for months; check the best-before date on the pack.'],
        ],
        'recipes' => ['fufu', 'palm-nut-soup', 'okra-soup', 'ogbono-soup'],
    ],

    'african-pantry-glossary' => [
        'title' => 'African & Caribbean pantry glossary: what is gari, ogbono, iru, banga and more?',
        'name' => 'Pantry glossary',
        'description' => 'Plain-English definitions of African and Caribbean ingredients (gari, ogbono, iru, banga, kokonte, ogi, suya spice, uji, ackee, browning) and how to cook with them.',
        'answer' => 'This glossary explains the African and Caribbean ingredients we sell in plain English: what each one is, where it comes from, and what it is cooked into. Each entry links to the product in our store and to a recipe that uses it.',
        'glossary' => [
            'West Africa' => [
                ['Gari', 'garri', 'Granules of peeled cassava that has been grated, fermented, pressed and roasted until dry and crisp. Stirred into hot water it becomes eba; soaked in cold water with sugar and milk it is a snack ("soakings"). Yellow gari has palm oil added during roasting; Ijebu gari, named after the Ijebu area of south-west Nigeria, is finer and sourer.', ['traditional-taste-white-gari', 'traditional-taste-yellow-gari', 'traditional-taste-ijebu-gari'], 'eba'],
                ['Fufu flour', null, 'Dried, milled cocoyam, plantain or cassava (often blended) that cooks into fufu, the smooth dough eaten with soup across West and Central Africa.', ['african-beauty-cocoyam-fufu', 'mamas-choice-plantain-fufu', 'bonjour-afrique-fufu-blanc'], 'fufu'],
                ['Banku mix', null, 'Flour made from fermented corn dough and cassava dough, for making banku, Ghana\'s tangy swallow, without fermenting it at home.', ['madam-jas-banku-mix', 'alpraze-banku-flour', 'maame-yaa-quick-banku'], 'banku'],
                ['Kokonte', 'abete, lapiwa', 'Flour made from sun-dried cassava pieces. Cooks into a brownish, earthy Ghanaian swallow eaten with groundnut or palm nut soup.', ['madam-jas-kokonte-flour', 'dahzah-kokonte-cassava-flour'], 'kokonte'],
                ['Ogi', 'pap, akamu, koko', 'Fermented corn (or millet or sorghum) starch, cooked with boiling water into a smooth, slightly sour breakfast porridge.', ['oloye-fermented-corn-flour'], 'ogi-pap'],
                ['Ogbono', 'apon, African bush mango seed', 'The dried, ground seeds of the African bush mango. Used to thicken soup, giving it a slippery, stretchy ("drawy") texture and nutty taste.', ['traditional-taste-ground-ogbono'], 'ogbono-soup'],
                ['Iru', 'dawadawa, ogiri okpei', 'Fermented locust beans: a pungent, savoury seasoning used in small amounts in Yoruba soups and stews, and across the Sahel as dawadawa.', ['caygy-spices-locust-beans'], 'ogbono-soup'],
                ['Ground crayfish', 'oporo', 'Dried, smoked crayfish ground into a powder. Adds a deep, smoky seafood savouriness to almost every Nigerian soup.', ['traditional-foods-oporo'], 'okra-soup'],
                ['Palm oil', 'red palm oil', 'Oil pressed from the flesh of the oil palm fruit, naturally red-orange from carotenes. It is the base fat of many West African soups and stews.', ['dahzah-red-palm-oil', 'princebrim-zomi-palm-oil', 'lum-palm-oil'], 'ogbono-soup'],
                ['Palm nut cream', 'abenkwan base, banga, moambe, palm butter', 'Concentrated cream extracted from boiled palm fruits, used to make palm nut soup (Ghana), banga soup (Niger Delta), palm butter (Liberia) and moambe (Central Africa).', ['ghanafresh-palmnut-cream', 'pally-agro-banga', 'liberian-fresh-palm-cream', 'nkulenus-palm-soup-base'], 'palm-nut-soup'],
                ['Prekese and abedru', 'aidan fruit; turkey berry', 'Prekese is the dried pod of Tetrapleura tetraptera, a fragrant spice for Ghanaian soups; abedru are small, slightly bitter turkey berries. Both appear in palm soup bases.', ['nkulenus-prekese-abedru', 'praise-abemudro-palm-cream'], 'palm-nut-soup'],
                ['Garden eggs', 'African eggplant', 'Small, round, slightly bitter eggplants, eaten raw with peanut paste or cooked in stews and palm nut soup.', ['ghana-fresh-eggs-aubergines'], 'palm-nut-soup'],
                ['Ukazi', 'okazi, afang, eru', 'Shredded leaves of the Gnetum africanum vine, firm and slightly chewy. Used in Igbo ofe okazi, Efik/Ibibio afang soup and Cameroonian eru.', ['traditional-taste-ukazi-leaves'], null],
                ['Suya spice', 'yaji', 'A spicy blend based on ground roasted peanuts and dried chili, rubbed on grilled meat (suya) in Northern Nigeria. Contains peanuts.', ['madam-jas-suya-powder'], 'suya'],
                ['Pepper soup spice', null, 'A blend of aromatic West African spices, often including calabash nutmeg and alligator pepper, for light, hot pepper soup.', ['caygy-spices-pepper-soup-mix'], 'pepper-soup'],
                ['Cameroon pepper', null, 'Dried, very hot chili peppers, ground to a dark red powder with a smoky taste. Use sparingly.', ['dahzah-cameroon-pepper'], 'banga-soup'],
                ['Okra powder', 'gombo sec', 'Sun-dried okra ground to a powder. Thickens soups and sauces in minutes.', ['bonjour-afrique-okra-powder'], 'okra-soup'],
                ['Baobab powder', null, 'The dried, powdered fruit pulp of the baobab tree: tangy and citrusy, used in drinks, porridges and smoothies.', ['traditional-foods-baobab'], null],
                ['Malt drink', 'malta', 'A sweet, non-alcoholic carbonated drink brewed from barley malt and hops, widely loved in West Africa and the Caribbean.', ['malta-guinness', 'vita-malt-classic', 'power-malt-6-pack'], null],
            ],
            'East Africa' => [
                ['Ugali flour', 'maize meal, sembe', 'Finely milled white maize, cooked with water into ugali, the firm staple eaten across Kenya and Tanzania.', ['tembo-white-corn-meal'], 'ugali'],
                ['Uji flour', 'wimbi', 'Flour of finger millet (wimbi), sorghum or a mix, cooked into thin, nourishing porridge. "Sour" uji mixes give the fermented tang some families prefer.', ['famila-wimbi-porridge', 'famila-ujimix-porridge', 'tembo-plain-uji'], 'uji'],
                ['Njahi', 'black beans, lablab beans', 'Small black lablab beans from central Kenya, cooked into stew or mashed with bananas. Traditionally cooked for new mothers in Kikuyu homes.', ['tembo-njahi-black-beans'], 'njahi-stew'],
                ['Pilau masala', null, 'The spice blend (typically cumin, cardamom, cinnamon, cloves and black pepper) that flavours Swahili pilau rice.', ['tropical-heat-pilau-masala'], 'pilau'],
                ['Royco Mchuzi Mix', null, 'A Kenyan seasoning and gravy mix ("mchuzi" means stew or sauce in Swahili), stirred into stews to flavour and thicken them.', ['royco-mchuzi-mix-beef', 'royco-mchuzi-mix-chicken'], 'njahi-stew'],
                ['Akabanga', null, 'Rwanda\'s famous chili oil, made from very hot peppers. Used a drop at a time.', ['sina-akabanga-chili-oil'], null],
                ['Kenyan tea', null, 'Strong black tea from Kenya\'s highlands (such as Kericho), usually boiled with milk and sugar as chai.', ['kericho-gold-black-tea', 'fahari-ya-kenya-black-tea', 'ketepa-pride-masala'], 'kenyan-chai'],
            ],
            'Caribbean' => [
                ['Ackee', null, 'The buttery yellow flesh of a West African fruit that became Jamaica\'s national fruit. Sold canned, ready to heat with saltfish.', ['grace-ackees'], 'ackee-and-saltfish'],
                ['Jerk seasoning', null, 'A hot, aromatic Jamaican paste of scotch bonnet peppers, allspice (pimento), thyme and scallions for marinating meat before grilling.', ['walkerswood-jerk-mild', 'walkerswood-jerk-hot', 'grace-jerk-seasoning-hot'], 'jerk-chicken'],
                ['Browning', 'burnt sugar', 'A dark, slightly bitter caramel sauce that gives Caribbean stews and black cake their deep brown colour.', ['blue-mountain-burnt-sugar'], 'brown-stew-chicken'],
                ['Jamaican curry powder', null, 'A curry blend rich in turmeric, with allspice; it is milder and more golden than many Indian curry powders.', ['blue-mountain-curry-powder'], 'jamaican-curry-chicken'],
                ['Solomon Gundy', null, 'A Jamaican spread of pickled smoked herring with peppers and spices, eaten on crackers.', ['kennys-best-solomon-gundy'], null],
            ],
        ],
        'faqs' => [],
        'recipes' => ['eba', 'ogbono-soup', 'ugali', 'jerk-chicken'],
    ],
];
