<?php

namespace App\Database\Seeds;

use App\Libraries\Sections;
use CodeIgniter\Database\Seeder;

/**
 * Fills website_pages.sections_json with the standard page content, for pages
 * that have no sections yet (it never overwrites admin edits). Text uses {service_areas}, which
 * is replaced with Settings > Service areas when the page is shown.
 */
class PageSectionsSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');
        foreach ($this->db->table('website_pages')->where('deleted_at', null)->get()->getResultArray() as $page) {
            if (Sections::decode($page['sections_json']) !== []) {
                continue;
            }
            $sections = self::pages($page)[$page['slug']] ?? null;
            if ($sections === null) {
                continue;
            }
            $this->db->table('website_pages')->where('id', $page['id'])->update([
                'sections_json' => json_encode(Sections::normalize($sections), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at'    => $now,
            ]);
        }
    }

    /** Values in posted form: lines as newline-separated text, items as lists of rows. */
    public static function pages(array $page): array
    {
        $h1    = static fn (string $d) => ($page['h1'] ?? '') ?: $d;
        $intro = static fn (string $d) => ($page['content'] ?? '') ?: $d;
        $img   = static fn (string $name) => 'assets/images/photos/' . $name . '.jpg';
        $s     = static fn (string $type, array $v) => ['type' => $type, 'visible' => '1'] + $v;
        $hero  = static fn (array $v) => $s('hero', $v + ['variant' => 'inner']);
        $cta   = static fn (string $title, string $text, string $label = 'Request Food Waste Collection', string $link = 'food-waste-collection#request') => $s('cta', ['eyebrow' => 'Get started', 'title' => $title, 'text' => $text, 'btn_label' => $label, 'btn_link' => $link, 'whatsapp' => '1']);
        $card  = static fn (string $icon, string $title, string $text, string $link = '', string $motif = '', string $link_text = '') => compact('icon', 'title', 'text', 'link', 'motif', 'link_text');
        $photo = static fn (string $image, string $image_alt, string $title, string $text, string $link = '', string $link_text = '') => ['image' => $img($image)] + compact('image_alt', 'title', 'text', 'link', 'link_text');
        $faq   = static fn (string $title, array $qa) => $s('faq', ['bg' => 'natural', 'eyebrow' => 'Questions', 'title' => $title, 'items' => array_map(static fn ($r) => ['q' => $r[0], 'a' => $r[1]], $qa)]);

        // Home figures used to be Settings; carry over any that were filled in.
        $stats = [];
        for ($i = 1; $i <= 4; $i++) {
            $stats[] = ['value' => (string) setting('home_stat_' . $i . '_value', ''), 'label' => (string) setting('home_stat_' . $i . '_label', '')];
        }

        $request = ['btn1_label' => 'Request Food Waste Collection', 'btn1_link' => 'food-waste-collection#request'];

        return [
            'home' => [
                $s('slider', ['seconds' => '7', 'whatsapp' => '1', 'items' => [
                    ['image' => $img('food-scraps'), 'image_alt' => 'Fruit and vegetable scraps separated for organic recycling', 'eyebrow' => 'Food waste recycling · West Bengal',
                        'title' => $h1("West Bengal's First-of-Its-Kind Food Waste Recycling Initiative"),
                        'text' => $intro('We collect food waste from businesses and institutions and turn it into renewable biogas. The organic material that remains can support agriculture.'),
                        'btn2_label' => 'How it works', 'btn2_link' => '#how-it-works'] + $request,
                    ['image' => $img('hotel-kitchen'), 'image_alt' => 'Chefs at work in a busy hotel kitchen', 'eyebrow' => 'For hotels, restaurants and industries',
                        'title' => 'Responsible Food Waste Collection for Hotels, Restaurants and Industries',
                        'text' => 'Fast, planned collection that fits your kitchen or production hours, with handover and recycling certificates for participating companies.',
                        'btn2_label' => 'See what we collect', 'btn2_link' => 'food-waste-collection'] + $request,
                    ['image' => $img('biogas-fields'), 'image_alt' => 'Domed biogas digesters behind a green field', 'eyebrow' => 'Your food waste can generate clean energy',
                        'title' => 'Transforming Food Waste into Renewable Biogas',
                        'text' => 'Inside sealed digesters, natural microorganisms break food waste down and release biogas, a renewable fuel for heat, cooking and power.',
                        'btn1_label' => 'Food waste to biogas', 'btn1_link' => 'food-waste-to-biogas', 'btn2_label' => 'Request collection', 'btn2_link' => 'food-waste-collection#request'],
                    ['image' => $img('crop-rows'), 'image_alt' => 'Rows of green crops growing in red soil', 'eyebrow' => 'Back to the soil',
                        'title' => 'Turning Processed Organic Waste into Agricultural Resources',
                        'text' => 'What is left after digestion still holds organic matter and plant nutrients. Suitably processed, it can go back to the land.',
                        'btn1_label' => 'Organic agriculture', 'btn1_link' => 'organic-fertilizer-agriculture', 'btn2_label' => 'View the gallery', 'btn2_link' => 'gallery'],
                    ['image' => $img('paddy-sunset'), 'image_alt' => 'Sunset over a newly planted paddy field in Bengal', 'eyebrow' => 'Clean India, Green India',
                        'title' => 'Together Towards a Cleaner and Greener India',
                        'text' => 'Join our mission to make India cleaner and greener. Every kitchen that separates its food waste brings that future closer.',
                        'btn1_label' => 'Partner with us', 'btn1_link' => 'industrial-commercial-partnerships', 'btn2_label' => 'About our mission', 'btn2_link' => 'about-us'],
                ]]),
                $s('stats', ['items' => $stats]),
                $s('cards', [
                    'eyebrow' => 'Our promise', 'title' => "We don't just collect food waste. We transform it into a better tomorrow.",
                    'intro' => "Don't throw it away. Give your food waste a new purpose.", 'center' => '1', 'style' => 'service', 'columns' => '4',
                    'items' => [
                        $photo('restaurant-kitchen', 'Staff at work in an open restaurant kitchen', 'We collect', 'Food waste is picked up from hotels, restaurants, industries and institutions.', 'food-waste-collection', 'Food waste collection'),
                        $photo('digester', 'Biogas digester with a dark domed roof', 'We create biogas', 'It is digested in sealed tanks to produce renewable biogas.', 'food-waste-to-biogas', 'Food waste to biogas'),
                        $photo('soil', 'Hands planting a seedling in dark soil', 'We support agriculture', 'The remaining organic material can be processed for use on farmland.', 'organic-fertilizer-agriculture', 'Organic agriculture'),
                        $photo('food-factory', 'Workers inside a food processing plant', 'We document it', 'Participating companies receive waste handover and recycling certificates.', 'industrial-commercial-partnerships', 'For companies'),
                    ],
                ]),
                $s('cards', [
                    'eyebrow' => 'What we do', 'title' => 'From food waste to clean energy and organic agriculture', 'intro' => 'One managed chain, from your kitchen or facility to renewable energy and agricultural inputs.',
                    'center' => '1', 'style' => 'service', 'columns' => '4', 'flow_nodes' => "truck|Collection\nrecycle|Processing\nflame|Biogas\nsprout|Digestate",
                    'items' => [
                        $card('truck', 'Food Waste Collection', 'Planned collection of food waste from restaurants, hotels, hospitals, caterers, institutions and food businesses.', 'food-waste-collection'),
                        $card('recycle', 'Scientific Processing', 'Organic waste is received, checked and prepared for controlled biological treatment instead of landfill.', 'food-waste-to-biogas'),
                        $card('flame', 'Renewable Biogas', 'Anaerobic digestion breaks down organic matter in sealed digesters to produce biogas, a renewable fuel.', 'food-waste-to-biogas'),
                        $card('sprout', 'Organic Fertilizer', 'The digestate left after digestion is processed for potential agricultural applications.', 'organic-fertilizer-agriculture'),
                    ],
                ]),
                self::whyChooseUs(),
                $s('cards', [
                    'eyebrow' => 'What we collect', 'title' => 'Almost any food waste can have a second life', 'intro' => 'Keep it separate from plastic, glass and other rubbish, and we will take care of the rest.',
                    'style' => 'service', 'columns' => '3',
                    'items' => self::wasteTypes($photo),
                    'note' => 'Not sure about a material? Tell us what you have. Accepted waste types are confirmed for each site before collection starts.',
                ]),
                $s('split', [
                    'bg' => 'natural', 'anchor' => 'how-it-works', 'eyebrow' => 'How it works', 'title' => 'A simple process for your team', 'intro' => 'We keep it practical for busy kitchens and facilities.',
                    'list_style' => 'steps', 'aside' => 'scene', 'scene' => 'collection', 'side' => 'right', 'width' => '6',
                    'items' => [
                        $card('', 'Tell us about your site', 'Share your establishment type, location and approximate daily food waste.', '', 'site'),
                        $card('', 'Agree a collection plan', 'We confirm the waste types and a collection time that suits your operations.', '', 'plan'),
                        $card('', 'Separate and hand over', 'Your team keeps food waste apart from other waste. We collect it.', '', 'segregate'),
                        $card('', 'Recycled and documented', 'It goes for biogas and organic processing, and participating companies receive their certificates.', '', 'process'),
                    ],
                    'btn_label' => 'Request Food Waste Collection', 'btn_link' => 'food-waste-collection#request',
                ]),
                $s('cards', [
                    'eyebrow' => 'Who we serve', 'title' => 'Food waste collection for every kind of kitchen', 'intro' => 'If your organisation produces food waste regularly, we would like to hear from you.',
                    'style' => 'tile', 'columns' => '3',
                    'items' => [
                        $card('check', 'Hotels and restaurants', 'Kitchen, buffet and plate waste from daily service.'),
                        $card('check', 'Marriage halls and caterers', 'Leftover food and preparation waste from weddings and events.'),
                        $card('check', 'Hospitals and educational institutions', 'Canteens, hostels and mess kitchens.'),
                        $card('check', 'Food processing industries', 'Organic by-products and off-specification food.'),
                        $card('check', 'Corporate offices and commercial establishments', 'Staff canteens, food courts, shops and markets.'),
                        $card('check', 'Residential societies', 'Separated kitchen waste from apartments and housing complexes.'),
                    ],
                ]),
                $s('split', [
                    'bg' => 'forest', 'eyebrow' => 'Why it matters', 'title' => 'Food waste is a resource, not rubbish',
                    'body' => '<p>Food left to rot in a dump releases gas and odour with no benefit to anyone. Processed through anaerobic digestion, the same material can produce renewable energy and an organic residue that can be put to further use.</p>',
                    'text_scene' => 'cycle', 'aside' => 'tiles', 'side' => 'right', 'width' => '7',
                    'items' => [
                        $card('recycle', 'Kept out of landfill', 'Organic waste goes to a treatment process instead of a dump site.'),
                        $card('flame', 'Renewable energy', 'Biogas can replace conventional fuels for heat or power.'),
                        $card('sprout', 'Back to the soil', 'Processed digestate has potential as an organic agricultural input.'),
                        $card('document', 'Clear records', 'Handover and recycling certificates support your waste-management records.'),
                    ],
                ]),
                $s('split', [
                    'eyebrow' => 'For industry', 'title' => 'Industrial and commercial partnerships', 'intro' => 'Food processors, hospitality groups and institutions with larger or multi-site volumes can work with us on a structured programme.',
                    'list_style' => 'motif_list', 'aside' => 'scene', 'scene' => 'network', 'side' => 'left', 'width' => '6',
                    'btn_label' => 'Explore partnerships', 'btn_link' => 'industrial-commercial-partnerships', 'btn_style' => 'outline',
                    'items' => [
                        $card('', 'Collection planning matched to your production schedule', '', '', 'factory'),
                        $card('', 'Guidance on separating food waste at source', '', '', 'segregate'),
                        $card('', 'A single point of contact for your sites', '', '', 'network'),
                    ],
                ]),
                $s('gallery', [
                    'bg' => 'natural', 'eyebrow' => 'Gallery', 'title' => 'The journey of food waste in pictures', 'intro' => 'Illustrative photographs of each stage, from kitchen to digester to field.', 'columns' => '3',
                    'items' => array_values(array_intersect_key(self::galleryPhotos(), array_flip(['chef-kitchen', 'vegetables', 'biogas-tanks', 'gas-flame', 'seedlings', 'paddy-field']))),
                    'btn_label' => 'View the full gallery', 'btn_link' => 'gallery',
                ]),
                $s('faq', ['eyebrow' => 'Questions', 'title' => 'Food waste recycling: common questions', 'items' => [
                    ['q' => 'Which areas do you serve?', 'a' => 'We are based in West Bengal and offer Pan-India service, subject to operational availability. Send us your location and we will confirm whether we can collect there.'],
                    ['q' => 'What kinds of food waste do you collect?', 'a' => 'Discarded fruits and vegetables, wet and dry food waste, leftover food and other suitable biodegradable food materials. Plastic, glass, metal and medical waste must be kept out.'],
                    ['q' => 'Will my company receive a certificate?', 'a' => 'Yes. Participating companies receive a waste handover certificate and a recycling certificate for their records.'],
                    ['q' => 'What happens to the food waste?', 'a' => 'It is processed through anaerobic digestion to produce biogas. The digestate that remains is processed for potential use in agriculture.'],
                    ['q' => 'How do I start?', 'a' => 'Fill in the food waste collection form or message us on WhatsApp with your establishment type, location and approximate daily quantity.'],
                ]]),
                $cta('Your food waste can generate clean energy', 'Tell us about your site and we will share the collection process and details.'),
            ],

            'about-us' => [
                $hero(['scene' => 'cycle', 'eyebrow' => 'About us', 'title' => $h1('A Food Waste Management Company Built for a Greener India'),
                    'text' => $intro("Hindustan Waste Food Recycling is West Bengal's first-of-its-kind food waste recycling initiative. We help businesses and institutions turn a daily problem into clean energy and useful organic material."),
                    'image' => $img('biogas-tanks'), 'image_alt' => 'White gas holder and storage tanks at a biogas plant'] + $request),
                $s('split', [
                    'eyebrow' => 'Who we are', 'title' => 'We give food waste a new purpose',
                    'body' => '<p>Every day, good organic material leaves kitchens, banquet halls, markets and factories and ends up mixed with rubbish. We started Hindustan Waste Food Recycling to change that.</p><p>Our model joins three steps that are usually handled separately: dependable <a href="food-waste-collection">food waste collection</a>, biological processing that produces <a href="food-waste-to-biogas">renewable biogas</a>, and processing of the remaining digestate for <a href="organic-fertilizer-agriculture">agricultural use</a>.</p><p>The aim is simple: less food waste in landfill, more renewable energy, and organic matter returned to the soil.</p>',
                    'aside' => 'image', 'image' => $img('about'), 'image_alt' => 'Hands planting a young seedling in dark soil',
                ]),
                $s('columns', ['bg' => 'natural', 'items' => [
                    ['eyebrow' => 'Our mission', 'title' => 'Make responsible food waste management the easy choice', 'text' => 'For a busy hotel, hospital or factory, food waste is a daily task. We want recycling it to be as simple as any other service, with a result everyone can be proud of.'],
                    ['eyebrow' => 'Our vision', 'title' => 'A cleaner, greener and healthier India', 'text' => 'We stand with the spirit of Clean India and Green India: cleaner surroundings, less landfill, renewable energy from waste and healthier soil.'],
                ]]),
                self::whyChooseUs('white'),
                $s('cards', [
                    'bg' => 'natural', 'eyebrow' => 'Our approach', 'title' => 'How we work', 'center' => '1', 'style' => 'service', 'columns' => '4',
                    'items' => [
                        $photo('chef-kitchen', 'Chef cooking in a professional kitchen', 'Reliable collection', "Collection plans built around each site's hours, volumes and location.", 'food-waste-collection'),
                        $photo('vegetables', 'Sorted vegetables and fruit laid out on a table', 'Separation first', 'Clean, separated food waste is the starting point for good processing.'),
                        $photo('biogas-equipment', 'Pipes and control panels inside a biogas plant', 'Scientific processing', 'Anaerobic digestion is a proven way to turn organic waste into biogas.', 'food-waste-to-biogas'),
                        $photo('seedlings', 'Seedlings pushing up through soil', 'Circular outcomes', 'Digestate is processed for potential agricultural use instead of being discarded.', 'organic-fertilizer-agriculture'),
                    ],
                ]),
                $s('split', [
                    'eyebrow' => 'Where we work', 'title' => 'Rooted in West Bengal, ready for all of India',
                    'body' => '<p>Our work begins in West Bengal. We also offer Pan-India service to companies and institutions, subject to operational availability.</p><p>Tell us where your site is and we will let you know plainly what we can do there.</p>',
                    'btn_label' => 'Contact us', 'btn_link' => 'contact-us', 'aside' => 'image', 'side' => 'left', 'image' => $img('paddy-field'), 'image_alt' => 'Ripening paddy field with palm trees on the horizon',
                ]),
                $cta('Join our mission to make India cleaner and greener', 'Talk to us about collecting your food waste or about a partnership for larger volumes.'),
            ],

            'food-waste-collection' => [
                $hero(['scene' => 'collection', 'eyebrow' => 'Food waste collection', 'title' => $h1('Commercial Food Waste Collection in West Bengal'),
                    'text' => $intro("Don't throw it away. We collect food waste from hotels, restaurants, marriage halls, hospitals and industries, and send it for biogas and organic processing."),
                    'image' => $img('restaurant-kitchen'), 'image_alt' => 'Staff at work in an open restaurant kitchen', 'btn1_label' => 'Request Food Waste Collection', 'btn1_link' => '#request', 'whatsapp' => '1',
                    'points' => "Fast and efficient collection\nHandover and recycling certificates\nPan-India service, subject to operational availability"]),
                $s('split', [
                    'eyebrow' => 'The service', 'title' => 'Collection that fits your operations',
                    'body' => '<p>We collect separated food waste directly from your premises on an agreed plan. Instead of being mixed with general waste, it goes for biological processing and becomes <a href="food-waste-to-biogas">renewable biogas</a>.</p>',
                    'bullets' => "Collection planned around your volumes and working hours\nGuidance for your staff on separating food waste\nWaste handover certificate and recycling certificate for participating companies\nOne contact for scheduling and queries, for one site or many",
                    'btn_label' => 'Request Food Waste Collection', 'btn_link' => '#request',
                    'aside' => 'image', 'image' => $img('kitchen'), 'image_alt' => 'Cooks at work in a commercial kitchen',
                ]),
                $s('cards', [
                    'bg' => 'natural', 'eyebrow' => 'What we collect', 'title' => 'Food waste we collect', 'intro' => 'Wet or dry, raw or cooked: if it is food and it is biodegradable, ask us.', 'center' => '1', 'style' => 'service', 'columns' => '3',
                    'items' => self::wasteTypes($photo),
                    'note' => 'Accepted waste types and any minimum quantity are confirmed for each site. Keep plastic, packaging, glass, metal and hazardous or medical waste out of the food waste bins.',
                ]),
                $s('cards', [
                    'eyebrow' => 'Who it is for', 'title' => 'Establishments we collect from', 'center' => '1', 'style' => 'tile', 'columns' => '3',
                    'items' => [
                        $card('check', 'Hotel food waste management', 'Kitchens, buffets, banquets and staff canteens.'),
                        $card('check', 'Restaurant food waste collection', 'Restaurants, cafés, cloud kitchens and food courts.'),
                        $card('check', 'Marriage halls and catering companies', 'Leftover food and preparation waste from events.'),
                        $card('check', 'Hospitals and educational institutions', 'Canteens, hostels and mess halls (food waste only).'),
                        $card('check', 'Food processing industries', 'Organic by-products and off-specification food.'),
                        $card('check', 'Offices, commercial sites and residential societies', 'Regular, separated food waste from shared kitchens and homes.'),
                    ],
                ]),
                $s('cards', [
                    'bg' => 'natural', 'eyebrow' => 'Process', 'title' => 'How collection works', 'style' => 'flow',
                    'items' => [
                        $card('', 'Request', 'Send your establishment type, location and approximate daily quantity.', '', 'enquiry'),
                        $card('', 'Plan', 'We confirm the waste types and agree a suitable collection plan.', '', 'plan'),
                        $card('', 'Separate', 'Your team keeps food waste apart from plastic, glass and other waste.', '', 'segregate'),
                        $card('', 'Handover', 'We collect the food waste, and the handover is recorded.', '', 'site'),
                        $card('', 'Recycling', 'It goes for processing, and participating companies receive their certificates.', '', 'process'),
                    ],
                ]),
                $s('split', [
                    'anchor' => 'request', 'eyebrow' => 'Request collection', 'title' => 'Give your food waste a new purpose', 'intro' => 'Fill in the form and our team will contact you with the collection process and details.',
                    'bullets' => "Takes about two minutes\nNo need to know the exact quantity\nPrefer to chat? Use the WhatsApp button",
                    'text_scene' => 'cycle',
                    'aside' => 'form', 'form' => 'collection', 'width' => '7', 'form_title' => 'Request food waste collection',
                    'form_intro' => 'Tell us about your establishment and your food waste.',
                ]),
                $faq('Questions about food waste collection', [
                    ['How quickly can collection start?', 'It depends on your location, quantity and waste type. Once we have those details we will tell you the earliest suitable date.'],
                    ['How should we store food waste before collection?', 'Use covered bins kept only for food waste, away from food preparation areas, and drain excess liquid where you can.'],
                    ['Do you collect cooked and raw food waste together?', 'Often, yes. Tell us the mix you usually have and we will confirm it for your site.'],
                    ['Do you collect outside West Bengal?', 'Yes, we offer Pan-India service, subject to operational availability. Share your location in the form and we will confirm.'],
                ]),
                $cta('Larger volumes or several sites?', 'See how industrial food waste recycling and commercial partnerships work.', 'Partnerships', 'industrial-commercial-partnerships'),
            ],

            'food-waste-to-biogas' => [
                $hero(['scene' => 'biogas', 'eyebrow' => 'Food waste to biogas', 'title' => $h1('Food Waste to Biogas: Clean Energy from Every Kitchen'),
                    'text' => $intro('Your food waste can generate clean energy. Anaerobic digestion is a natural process, carried out under controlled conditions, that turns organic waste into renewable biogas.'),
                    'image' => $img('biogas-hero'), 'image_alt' => 'Two domed biogas digesters in a green field'] + $request),
                $s('split', [
                    'eyebrow' => 'The science', 'title' => 'What is anaerobic digestion?',
                    'body' => '<p>In anaerobic digestion, microorganisms break down organic material without oxygen, inside sealed tanks called digesters. As they digest food waste they release biogas, a mixture made up mainly of methane and carbon dioxide.</p><p>The process is used around the world to treat food and other organic waste. Because it is enclosed and controlled, the gas is captured for use instead of escaping, as it does when food waste rots in a landfill.</p>',
                    'aside' => 'image', 'image' => $img('digester-domes'), 'image_alt' => 'Green digester tanks with domed gas holders',
                ]),
                $s('cards', [
                    'bg' => 'natural', 'eyebrow' => 'Process', 'title' => 'From food waste to energy, step by step', 'style' => 'flow',
                    'items' => [
                        $card('', 'Receiving and checking', 'Collected food waste is received and checked, and anything that is not organic is removed.'),
                        $card('', 'Preparation', 'It is prepared, typically shredded and mixed, into an even feedstock for the digester.'),
                        $card('', 'Digestion', 'In sealed digesters, microorganisms break it down without oxygen and produce biogas.'),
                        $card('', 'Gas capture and use', 'Biogas is collected and can be used for heating, cooking or electricity.'),
                        $card('', 'Digestate', 'What remains still contains nutrients and is processed further for potential agricultural use.'),
                    ],
                ]),
                $s('cards', [
                    'eyebrow' => 'Inside a biogas plant', 'title' => 'The equipment behind clean energy', 'intro' => 'Illustrative photographs of typical biogas equipment.', 'center' => '1', 'style' => 'service', 'columns' => '3',
                    'items' => [
                        $photo('digester-roof', 'Domed roof of a biogas digester', 'Digestion tanks', 'Sealed, stirred tanks give microorganisms the steady, oxygen-less conditions they need.'),
                        $photo('biogas-equipment', 'Gas pipes and control panels in a biogas plant', 'Gas handling', 'Pipes, valves and controls move the gas safely from the digester to where it is used.'),
                        $photo('biogas-stove', 'Two gas burners alight on a biogas stove', 'Biogas as cooking gas', 'Biogas burns with a clean blue flame and can be used for cooking and heating.'),
                    ],
                ]),
                $s('cards', [
                    'bg' => 'forest', 'eyebrow' => 'Benefits', 'title' => 'Why biogas from food waste makes sense', 'style' => 'tile', 'columns' => '4',
                    'items' => [
                        $card('flame', 'Renewable fuel', 'Biogas comes from waste, not fossil sources, and can replace conventional fuels.'),
                        $card('recycle', 'Less landfill', 'Food waste is treated instead of being dumped, where it would decompose uncontrolled.'),
                        $card('sprout', 'Nutrients recovered', 'Digestate keeps much of the original nutrient content for potential use on land.'),
                        $card('factory', 'Proven technology', 'Anaerobic digestion is a widely used, well-understood treatment process.'),
                    ],
                ]),
                $s('split', [
                    'eyebrow' => 'Your role', 'title' => 'Better separation, better biogas',
                    'body' => '<p>Digestion works best with clean food waste. Plastic, glass and metal cannot be digested and have to be removed. Good separation in your kitchen directly improves what the process can recover.</p><p>New to it? Read <a href="knowledge-centre/separate-food-waste-commercial-kitchen">how to separate food waste in a commercial kitchen</a>.</p>',
                    'btn_label' => 'See how collection works', 'btn_link' => 'food-waste-collection',
                    'aside' => 'image', 'side' => 'left', 'image' => $img('peel-bucket'), 'image_alt' => 'Bucket of vegetable peelings and kitchen scraps',
                ]),
                $cta('Send your food waste to biogas, not landfill', 'Set up food waste collection for your kitchen or facility.'),
            ],

            'organic-fertilizer-agriculture' => [
                $hero(['scene' => 'fertilizer', 'eyebrow' => 'Organic fertilizer and agriculture', 'title' => $h1('From Organic Waste to Agricultural Resources'),
                    'text' => $intro('After biogas is produced, the remaining digestate can be processed as an organic input for agriculture. Food returns to the soil it came from.'),
                    'image' => $img('agriculture-hero'), 'image_alt' => 'Rows of crops in evening light']),
                $s('split', [
                    'eyebrow' => 'Digestate', 'title' => 'What is left after digestion',
                    'body' => '<p>Anaerobic digestion converts part of the organic matter in food waste into <a href="food-waste-to-biogas">biogas</a>. The material that remains, called digestate, still contains organic matter and plant nutrients such as nitrogen, phosphorus and potassium.</p><p>Digestate can be separated, dried, stabilised or composted so that it becomes a material that may be suitable for agriculture.</p>',
                    'aside' => 'image', 'image' => $img('compost-bay'), 'image_alt' => 'Organic material maturing in a brick compost bay',
                ]),
                $s('cards', [
                    'bg' => 'natural', 'eyebrow' => 'Potential applications', 'title' => 'How processed digestate can be used', 'center' => '1', 'style' => 'service', 'columns' => '3',
                    'items' => [
                        $photo('soil', 'Hands placing a young plant in loose soil', 'Soil conditioning', 'Organic matter can help improve soil structure and water retention.'),
                        $photo('seed-tray', 'Seed tray filled with dark growing mix', 'Nutrient recycling', 'Nutrients from food are returned to the land instead of being lost.'),
                        $photo('greenhouse', 'Vegetables growing in rows inside a polytunnel', 'Organic farming', 'Suitably processed and tested material may complement organic farming practices.'),
                    ],
                    'note' => 'Fertilizer products must meet applicable quality standards and regulations, and suitability depends on testing of the processed material. Availability and specifications will be published here once confirmed.',
                ]),
                $s('split', [
                    'eyebrow' => 'Why soil matters', 'title' => 'Healthy soil, healthier India', 'intro' => 'Farmland needs organic matter as well as nutrients. Food waste is one of the most natural places to find both.',
                    'list_style' => 'motif_list', 'aside' => 'image', 'image' => $img('buffalo-plough'), 'image_alt' => 'Farmer ploughing a paddy field with water buffalo in Bardhaman, West Bengal',
                    'items' => [
                        $card('sprout', 'Organic matter returned to farmland', ''),
                        $card('recycle', 'Less waste sent to dump sites', ''),
                        $card('flame', 'Clean energy recovered first', ''),
                    ],
                ]),
                $s('split', [
                    'bg' => 'natural', 'eyebrow' => 'Farmers and agri businesses', 'title' => 'Interested in organic inputs?',
                    'body' => '<p>If you are a farmer, farmer producer organisation, nursery or agri-business interested in organic inputs from food waste, register your interest and we will keep you informed.</p>',
                    'btn_label' => 'Register interest', 'btn_link' => 'contact-us',
                    'aside' => 'image', 'side' => 'left', 'image' => $img('farm'), 'image_alt' => 'Patchwork of green farm plots seen from above',
                ]),
                $cta('Every collection starts the cycle', 'Food waste collected from your site becomes biogas and organic material.'),
            ],

            'industrial-commercial-partnerships' => [
                $hero(['scene' => 'industry', 'eyebrow' => 'Industrial and commercial partnerships', 'title' => $h1('Industrial Food Waste Recycling and Commercial Partnerships'),
                    'text' => $intro('A structured, documented food waste programme for food processors, hotel groups, institutions and other large generators.'),
                    'image' => $img('food-factory'), 'image_alt' => 'Workers and equipment inside a food processing plant', 'btn1_label' => 'Partner with us', 'btn1_link' => '#partner', 'whatsapp' => '1']),
                $s('cards', [
                    'eyebrow' => 'Who we partner with', 'title' => 'Organisations with significant food waste', 'center' => '1', 'style' => 'service', 'columns' => '4',
                    'items' => [
                        $card('', 'Food and beverage processing', 'Organic by-products and off-specification food from production lines.', '', 'factory'),
                        $card('', 'Hospitality groups', 'Hotels, restaurant chains, marriage halls and caterers across several sites.', '', 'network'),
                        $card('', 'Institutions and campuses', 'Hospitals, universities, corporate campuses and residential societies.', '', 'campus'),
                        $card('', 'Retail and markets', 'Supermarkets, wholesale markets and food distribution centres.', '', 'market'),
                    ],
                ]),
                $s('split', [
                    'bg' => 'natural', 'eyebrow' => 'What a partnership includes', 'title' => 'A programme, not just a pickup',
                    'bullets' => "Review of your waste streams, volumes and sites\nCollection planned around production or service hours\nGuidance for your staff on separating food waste\nOne point of contact for all locations\nWaste handover and recycling certificates for participating companies",
                    'aside' => 'scene', 'scene' => 'network',
                ]),
                $s('cards', [
                    'eyebrow' => 'Certification and records', 'title' => 'Documentation your compliance team can use', 'intro' => 'Responsible recycling should leave a clear paper trail.', 'center' => '1', 'style' => 'service', 'columns' => '3',
                    'items' => [
                        $card('shield', 'Pollution Control Board certification/authorisation', 'We operate with the relevant West Bengal Pollution Control Board certification/authorisation.'),
                        $card('document', 'Waste handover certificate', 'Confirms the food waste your company has handed over to us.'),
                        $card('recycle', 'Recycling certificate', 'Confirms that the food waste was sent for recycling.'),
                    ],
                ]),
                $s('split', [
                    'bg' => 'forest', 'eyebrow' => 'Your brand and the environment', 'title' => 'Show customers and staff what you stand for',
                    'body' => '<p>Guests, clients and employees notice how a company treats its waste. A food waste recycling programme is a practical step they can understand: less landfill, more clean energy and support for greener farming.</p>',
                    'aside' => 'image', 'image' => $img('industrial'), 'image_alt' => 'Meal trays on a production line in a food facility',
                ]),
                $s('cards', [
                    'eyebrow' => 'Getting started', 'title' => 'How a partnership begins', 'style' => 'flow',
                    'items' => [
                        $card('', 'Initial enquiry', 'Share your company, industry, locations, daily quantity and waste type.', '', 'enquiry'),
                        $card('', 'Discussion', 'We review your requirements and the waste streams involved.', '', 'discuss'),
                        $card('', 'Proposal', 'We propose a collection plan suited to your operation.', '', 'proposal'),
                        $card('', 'Onboarding', 'Separation is set up at your site, then collection begins.', '', 'onboard'),
                    ],
                ]),
                $s('split', [
                    'bg' => 'natural', 'anchor' => 'partner', 'eyebrow' => 'Partner with us', 'title' => 'Tell us about your requirement',
                    'intro' => 'We offer Pan-India service, subject to operational availability. Share your locations and we will confirm what is possible.',
                    'bullets' => "Single sites and multi-site groups\nRegular or seasonal volumes\nA direct reply from our team",
                    'aside' => 'form', 'form' => 'industrial', 'width' => '7', 'form_title' => 'Industrial partnership enquiry', 'form_intro' => 'Give us the basics and we will arrange a discussion.',
                ]),
            ],

            'gallery' => [
                $hero(['eyebrow' => 'Gallery', 'title' => $h1('Food Waste Recycling Gallery'),
                    'text' => $intro('Follow food waste from the kitchen and the market to the digester, the flame and the field.'),
                    'image' => $img('biogas-village'), 'image_alt' => 'Green biogas domes beside farm buildings and solar roofs'] + $request),
                $s('gallery', [
                    'title' => 'From kitchen to clean energy to field', 'intro' => 'Choose a category, or select any photo to see it larger.', 'columns' => '3', 'items' => array_values(self::galleryPhotos()),
                    'note' => 'About these photographs: they are licensed or public domain images used to illustrate food waste recycling, biogas and agriculture. They do not show the premises, equipment, staff or customers of Hindustan Waste Food Recycling. Images were resized and compressed.',
                ]),
                $s('rich_text', [
                    'bg' => 'natural', 'anchor' => 'credits', 'spacing' => 'compact', 'title' => 'Photo credits',
                    'body' => '<p>The credit under each photo links to its source page. Licences used: <a href="https://unsplash.com/license">Unsplash License</a>, <a href="https://creativecommons.org/licenses/by/2.0/">CC BY 2.0</a>, <a href="https://creativecommons.org/licenses/by/2.5/dk/deed.en">CC BY 2.5 DK</a>, <a href="https://creativecommons.org/licenses/by/3.0/">CC BY 3.0</a>, <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a> and public domain (<a href="https://creativecommons.org/publicdomain/zero/1.0/">CC0</a>).</p>',
                ]),
                $cta('Your kitchen can be the first picture', 'Start with one request and give your food waste a new purpose.'),
            ],

            'contact-us' => [
                $hero(['eyebrow' => 'Contact', 'title' => $h1('Contact Hindustan Waste Food Recycling'),
                    'text' => $intro('Ready to give your food waste a new purpose? Call, message us on WhatsApp or send the form. We are happy to help.'),
                    'image' => $img('greenhouse'), 'image_alt' => 'Vegetables growing in rows inside a polytunnel']),
                $s('contact_cards', ['spacing' => 'compact']),
                $s('split', [
                    'spacing' => 'none', 'eyebrow' => 'How can we help?', 'title' => 'Choose the right enquiry', 'list_style' => 'link_tiles',
                    'items' => [
                        $card('truck', 'Request food waste collection', 'For hotels, restaurants, marriage halls, hospitals, institutions and societies.', 'food-waste-collection#request'),
                        $card('factory', 'Industrial partnership', 'For food processors and large or multi-site generators.', 'industrial-commercial-partnerships#partner'),
                        $card('sprout', 'Learn about food waste', 'Practical guides in our Knowledge Centre.', 'knowledge-centre'),
                    ],
                    'aside' => 'form', 'form' => 'contact', 'width' => '7', 'form_title' => 'General enquiry', 'form_intro' => 'For anything else, including organic inputs, media or general questions.',
                ]),
            ],

            'knowledge-centre' => [
                $hero(['eyebrow' => 'Knowledge Centre', 'title' => $h1('Food Waste Management Knowledge Centre'),
                    'text' => $intro('Practical articles on separating food waste, organic waste management, biogas and greener farming.'),
                    'image' => $img('seedlings'), 'image_alt' => 'Seedlings pushing up through soil']),
                $cta('Ready to put it into practice?', 'Tell us about your kitchen or facility and we will share the collection process and details.'),
            ],
        ];
    }

    private static function whyChooseUs(string $bg = 'natural'): array
    {
        $card = static fn (string $icon, string $title, string $text) => compact('icon', 'title', 'text');

        return ['type' => 'cards', 'visible' => '1', 'bg' => $bg, 'anchor' => 'why-choose-us', 'eyebrow' => 'Your trusted partner for responsible food waste management', 'title' => 'Why choose Hindustan Waste Food Recycling?',
            'center' => '1', 'style' => 'service', 'columns' => '3', 'items' => [
                $card('award', 'First-of-its-kind initiative in West Bengal', 'A dedicated effort that links food waste collection, biogas and agriculture in one chain.'),
                $card('shield', 'Pollution Control Board certification/authorisation', 'We operate with the relevant West Bengal Pollution Control Board certification/authorisation.'),
                $card('document', 'Waste handover and recycling certificates', 'Participating companies receive certificates for their records and reporting.'),
                $card('clock', 'Fast and efficient collection', 'Collection is planned around your working hours, so your kitchen or plant keeps moving.'),
                $card('basket', 'Collection of various food waste categories', 'Fruits, vegetables, wet and dry food waste, leftovers and other suitable biodegradable food.'),
                $card('map', 'Pan-India service', 'We serve West Bengal and support sites across India, subject to operational availability.'),
            ]];
    }

    private static function wasteTypes(callable $photo): array
    {
        return [
            $photo('fruit-market', 'Traders with heaps of green fruit at a Kolkata fruit market', 'Discarded fruits', 'Overripe, damaged or surplus fruit from markets, shops, hotels and juice counters.'),
            $photo('vegetable-market', 'Baskets of vegetables at an Indian market', 'Discarded vegetables', 'Peelings, trimmings and spoiled vegetables from kitchens and markets.'),
            $photo('food-scraps', 'Mixed fruit and vegetable scraps', 'Wet food waste', 'Moist kitchen waste such as peels, pulp and preparation waste.'),
            $photo('industrial', 'Meal trays on a food production line', 'Dry food waste', 'Bread, bakery items, grains and other dry food that can no longer be used.'),
            $photo('hotel-kitchen', 'Hotel kitchen with a buffet counter', 'Leftover food', 'Cooked food and plate waste from hotels, events and canteens.'),
            $photo('orange-peel', 'Orange peel on a compost heap', 'Other biodegradable food materials', 'Other suitable organic food waste, confirmed with you before collection.'),
        ];
    }

    /** Illustrative stock photos, never the company's own sites. Keys are file names in assets/images/photos (sources: PHOTO_CREDITS.md). */
    private static function galleryPhotos(): array
    {
        $u = 'https://unsplash.com/photos/';
        $w = 'https://commons.wikimedia.org/wiki/File:';
        $r = 'https://www.rawpixel.com/image/';
        // category => [file => [alt text, caption, credit, source page]]
        $groups = [
            'Food waste collection' => [
                'food-scraps' => ['Fruit and vegetable scraps separated for recycling', 'Separated fruit and vegetable waste', 'rawpixel, CC0', $r . '5905852/photo-image-public-domain-free-vegetable'],
                'peel-bucket' => ['Bucket of vegetable peelings and kitchen scraps', 'Kitchen scraps collected in a bucket', 'Benitronne, CC0', $w . 'Bio_seau.jpg'],
                'collection' => ['Bag of orange peels held against the sky', 'Orange peels ready for recycling', 'Salah Ait Mokhtar, Unsplash', $u . 'geeR2XMZSSk'],
                'orange-peel' => ['Orange peel on a compost heap', 'Fruit peel beginning to break down', 'cogdogblog, CC BY 2.0', $w . '2010-365-76_I%27m_Not_Compost_Yet_(4441756301).jpg'],
            ],
            'Fruits and vegetables' => [
                'fruit-market' => ['Traders with heaps of green fruit at a Kolkata fruit market', 'Fruit market in Kolkata', 'Abhijit Kar Gupta, CC BY 2.0', $w . 'The_activity_at_Fruit_Market_(7280868146).jpg'],
                'vegetable-market' => ['Baskets of vegetables at an Indian market', 'Vegetable market in the Andaman Islands', 'Vyacheslav Argenberg, CC BY 4.0', $w . 'Vegetable_market,_Havelock_Island,_Andamans.jpg'],
                'vegetables' => ['Sorted vegetables and fruit laid out on a table', 'Edible fruit and vegetables rescued from a retailer\'s bin', 'PizzaToast, CC0', $w . 'Edible_food_from_a_food_retailer%27s_container.jpg'],
            ],
            'Commercial kitchens' => [
                'hotel-kitchen' => ['Chefs at work in a hotel kitchen', 'Hotel kitchen and buffet counter', 'P1898, CC BY 4.0', $w . 'Kitchen_at_Brasserie_on_3_foods_December_17_2026_Conrad_Manila_Pasay_03.jpg'],
                'chef-kitchen' => ['Chef cooking in a professional kitchen', 'Chef at the stove in a professional kitchen', 'Colin and Sarah Northway, CC BY 2.0', $w . 'Cape_Town_(15627484307).jpg'],
                'restaurant-kitchen' => ['Staff at work in an open restaurant kitchen', 'Open kitchen in a restaurant', 'Harrison Keely, CC BY 4.0', $w . 'A_Seasons_52_restaurant_at_The_Summit_in_Birmingham,_Alabama_02.jpg'],
                'kitchen' => ['Cooks at work in a commercial kitchen', 'Commercial kitchen during service', 'Adhitya Sibikumar, Unsplash', $u . 'YFK5dBI6Ftc'],
            ],
            'Food industry' => [
                'food-factory' => ['Workers and equipment inside a food processing plant', 'Food processing plant', 'USDA, CC BY 2.0', $w . 'The_processing_plant_at_Lakota_Foods_(15690553980).jpg'],
                'industrial' => ['Meal trays on a production line in a food facility', 'Meals on a production line', 'Holzke Menü, Unsplash', $u . '69xMOSSOgLI'],
                'industrial-hero' => ['Row of tall storage silos under a blue sky', 'Industrial storage silos', 'Waldemar Brandt, Unsplash', $u . '7kSnMLGoR9w'],
            ],
            'Biogas plants' => [
                'home-hero' => ['Biogas digesters seen from above', 'Biogas digesters from above', 'Julia Koblitz, Unsplash', $u . 'JJkwsqNv4d0'],
                'digester' => ['Biogas digester with a dark domed roof', 'Domed digester and storage tank', 'Roger Starnes Sr, Unsplash', $u . 'zkbLq_1aXgM'],
                'digester-domes' => ['Green digester tanks with domed gas holders', 'Digestion tanks with gas holders', 'TUBS, public domain', $w . '2010-10-19_Gut_B%C3%B6ckel_Biogasanlage_R%C3%B6dinghausen_(14).jpg'],
                'digester-roof' => ['Domed roof of a biogas digester', 'Gas holder roof on a digester', 'TUBS, public domain', $w . '2010-10-19_Gut_B%C3%B6ckel_Biogasanlage_R%C3%B6dinghausen_(3).jpg'],
                'biogas-tanks' => ['White gas holder and storage tanks at a biogas plant', 'Gas holder and process tanks', 'Johannes Jansson, CC BY 2.5 DK', $w . 'Biogasanlaggning._Utflykt_med_BSPC_19_Mariehamn_aland_(2).jpg'],
                'biogas-equipment' => ['Gas pipes and control panels in a biogas plant', 'Gas handling pipes and controls', 'Johannes Jansson, CC BY 2.5 DK', $w . 'Biogasanlaggning._Utflykt_med_BSPC_19_Mariehamn_aland_(1).jpg'],
                'biogas-boiler' => ['Boiler inside a building beside a blue tank', 'Boiler room at a biogas plant', 'Johannes Jansson, CC BY 2.5 DK', $w . 'Biogasanlaggning._Utflykt_med_BSPC_19_Mariehamn_aland.jpg'],
                'biogas-hero' => ['Two domed digesters in a green field', 'Digesters in farmland', 'Ari Shojaei, Unsplash', $u . '9ZsTW8KH5CE'],
                'biogas-fields' => ['Red-domed biogas digesters behind a green field', 'Biogas plant beside growing crops', 'Dieter Grebe, CC BY 3.0', $w . 'Biogasanlage_Berstadt_-_panoramio_(1).jpg'],
                'biogas-village' => ['Green biogas domes beside farm buildings and solar roofs', 'Village biogas plant', 'Aschroet, CC0', $w . 'Bernsgr%C3%BCn_6.jpg'],
            ],
            'Cooking gas' => [
                'biogas-stove' => ['Two gas burners alight on a biogas stove', 'Biogas used for cooking', 'SuSanA Secretariat, CC BY 2.0', $w . 'Biogas_cooker_at_Gachoire_Girls_High_School_(3503743373).jpg'],
                'biogas-burner' => ['Round burner with a biogas flame', 'Biogas burner with a blue flame', 'SuSanA Secretariat, CC BY 2.0', $w . 'Blue_flame_is_typical_for_a_well_adjusted_biogas_flame_(5363272595).jpg'],
                'gas-flame' => ['Blue gas flame under a pan', 'A clean blue cooking flame', 'rawpixel, CC0', $r . '5970744/gas-stove-cooker'],
            ],
            'Agriculture' => [
                'compost-bay' => ['Organic material maturing in a brick compost bay', 'Organic material maturing before use on soil', 'SuSanA Secretariat, CC BY 2.0', $w . 'Compost_(5268651622).jpg'],
                'soil' => ['Hands placing a young plant in loose soil', 'Planting in healthy soil', 'Ana Jovanovski, Unsplash', $u . 'MdA-AwgUYy0'],
                'about' => ['Hands planting a seedling in dark soil', 'A seedling goes into the ground', 'GreenForce Staffing, Unsplash', $u . 'bYZn_C-RswQ'],
                'seed-tray' => ['Seed tray filled with dark growing mix', 'Seed tray ready for sowing', 'Dwight Sipler, CC BY 2.0', $w . 'Dibbled_flat_(6811070258).jpg'],
                'seedlings' => ['Seedlings pushing up through soil', 'New seedlings', 'Dwight Sipler, CC BY 2.0', $w . 'Eggplant_070416_(462076285).jpg'],
                'greenhouse' => ['Vegetables growing in rows inside a polytunnel', 'Vegetables under cover', 'USDA, public domain', $w . '20130610-OC-RBN-9485_Agriculture_in_the_United_States_(United_States_Department_of_Agriculture)_USDA_images.jpg'],
                'crop-rows' => ['Rows of green crops growing in red soil', 'Crops in neat rows', 'rawpixel, CC0', $r . '6065543/free-public-domain-cc0-photo'],
                'agriculture-hero' => ['Rows of crops in evening light', 'Field at sunset', 'Dan Meyers, Unsplash', $u . 'IQVFVH0ajag'],
                'farm' => ['Patchwork of green farm plots seen from above', 'Farm plots from the air', '安 崔士, Unsplash', $u . 'EEYeXlO2vkQ'],
            ],
            'Rural Bengal' => [
                'paddy-field' => ['Ripening paddy field with palm trees on the horizon', 'Paddy field', 'Biswarup Ganguly, CC BY 3.0', $w . 'Paddy_Field_20020400_3.jpg'],
                'paddy-sunset' => ['Sunset over a newly planted paddy field', 'Newly planted paddy at sunset', 'Abhijit Kar Gupta, CC BY 2.0', $w . 'End_of_Winter._New_plantation._Paddy_field._Sunset_(16527970625).jpg'],
                'buffalo-plough' => ['Farmer ploughing a paddy field with water buffalo', 'Ploughing in Bardhaman, West Bengal', 'Biswarup Ganguly, CC BY 3.0', $w . 'Ploughing_with_Water_Buffalo_-_Kairapur_-_Bardhaman_2014-06-28_5103.JPG'],
            ],
        ];

        $out = [];
        foreach ($groups as $category => $photos) {
            foreach ($photos as $file => [$alt, $caption, $credit, $credit_link]) {
                $out[$file] = ['image' => 'assets/images/photos/' . $file . '.jpg'] + compact('alt', 'caption', 'category', 'credit', 'credit_link');
            }
        }

        return $out;
    }
}
