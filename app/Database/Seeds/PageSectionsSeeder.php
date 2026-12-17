<?php

namespace App\Database\Seeds;

use App\Libraries\Sections;
use CodeIgniter\Database\Seeder;

/**
 * Fills website_pages.sections_json with the page content the site launched with, for pages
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
        $s     = static fn (string $type, array $v) => ['type' => $type, 'visible' => '1'] + $v;
        $hero  = static fn (array $v) => $s('hero', $v + ['variant' => 'inner']);
        $cta   = static fn (string $title, string $text, string $label = 'Request Collection', string $link = 'food-waste-collection#request') => $s('cta', ['eyebrow' => 'Get started', 'title' => $title, 'text' => $text, 'btn_label' => $label, 'btn_link' => $link, 'whatsapp' => '1']);
        $card  = static fn (string $icon, string $title, string $text, string $link = '', string $motif = '') => compact('icon', 'title', 'text', 'link', 'motif');

        // Home figures used to be Settings; carry over any that were filled in.
        $stats = [];
        for ($i = 1; $i <= 4; $i++) {
            $stats[] = ['value' => (string) setting('home_stat_' . $i . '_value', ''), 'label' => (string) setting('home_stat_' . $i . '_label', '')];
        }

        return [
            'home' => [
                $s('hero', [
                    'variant' => 'home', 'eyebrow' => 'Food waste collection & recycling · {service_areas}',
                    'title' => $h1('Food Waste Recycling & Collection in Kolkata'),
                    'text' => $intro('We collect food waste from businesses and institutions, process it scientifically, and turn it into renewable biogas, with the remaining digestate processed for potential use in agriculture.'),
                    'image' => 'assets/images/photos/home-hero.jpg', 'image_alt' => 'Anaerobic digestion tanks at a biogas facility',
                    'btn1_label' => 'Request Collection', 'btn1_link' => 'food-waste-collection#request', 'whatsapp' => '1',
                    'points' => "Scheduled commercial collection\nScientific organic processing\nRenewable biogas", 'flow_card' => '1',
                ]),
                $s('stats', ['items' => $stats]),
                $s('cards', [
                    'eyebrow' => 'What we do', 'title' => 'From food waste to clean energy and organic agriculture', 'intro' => 'One managed chain, from your kitchen or facility to renewable energy and agricultural inputs.',
                    'center' => '1', 'style' => 'service', 'columns' => '4', 'flow_nodes' => "truck|Collection\nrecycle|Processing\nflame|Biogas\nsprout|Digestate",
                    'items' => [
                        $card('truck', 'Food Waste Collection', 'Scheduled collection of food waste from restaurants, hotels, hospitals, caterers, institutions and food businesses.', 'food-waste-collection'),
                        $card('recycle', 'Scientific Processing', 'Organic waste is received, checked and prepared for controlled biological treatment instead of landfill.', 'food-waste-to-biogas'),
                        $card('flame', 'Renewable Biogas', 'Anaerobic digestion breaks down organic matter in sealed digesters to produce biogas, a renewable fuel.', 'food-waste-to-biogas'),
                        $card('sprout', 'Organic Fertilizer', 'The digestate left after digestion is processed for potential agricultural applications.', 'organic-fertilizer-agriculture'),
                    ],
                ]),
                $s('split', [
                    'bg' => 'natural', 'eyebrow' => 'How it works', 'title' => 'A simple process for your team', 'intro' => 'We keep it practical for busy kitchens and facilities.',
                    'list_style' => 'steps', 'aside' => 'scene', 'scene' => 'collection', 'side' => 'right', 'width' => '6',
                    'items' => [
                        $card('', 'Tell us about your site', 'Share your establishment type, location and approximate daily food waste.', '', 'site'),
                        $card('', 'Agree a collection plan', 'We confirm accepted waste types and a collection frequency that suits your operations.', '', 'plan'),
                        $card('', 'Segregate and hand over', 'Your team keeps food waste separate; we collect it on schedule.', '', 'segregate'),
                        $card('', 'Processed, not dumped', 'Collected waste goes to biological processing for biogas and digestate.', '', 'process'),
                    ],
                ]),
                $s('cards', [
                    'eyebrow' => 'Who we serve', 'title' => 'Built for commercial and institutional food waste', 'intro' => 'If your organisation produces food waste every day, we can help you manage it responsibly.',
                    'style' => 'tile', 'columns' => '3',
                    'items' => [
                        $card('check', 'Restaurants & cafés', 'Kitchen preparation waste and plate waste from daily service.'),
                        $card('check', 'Hotels & banquets', 'Kitchens, buffets and event catering with variable volumes.'),
                        $card('check', 'Hospitals & institutions', 'Canteens and kitchens at hospitals, colleges, offices and hostels.'),
                        $card('check', 'Caterers & cloud kitchens', 'High-volume production kitchens with regular output.'),
                        $card('check', 'Food processing & retail', 'Organic by-products from food manufacturing and retail.'),
                        $card('check', 'Markets & bulk generators', 'Larger organic waste streams that need a dependable outlet.'),
                    ],
                ]),
                $s('split', [
                    'bg' => 'forest', 'eyebrow' => 'Why it matters', 'title' => 'Food waste is a resource, not rubbish',
                    'body' => '<p>When food waste is landfilled it decomposes without control. Processed through anaerobic digestion, the same material can produce renewable energy and an organic residue that can be put to further use.</p>',
                    'text_scene' => 'cycle', 'aside' => 'tiles', 'side' => 'right', 'width' => '7',
                    'items' => [
                        $card('recycle', 'Diverted from landfill', 'Organic waste goes to a treatment process instead of a dump site.'),
                        $card('flame', 'Renewable energy', 'Biogas can replace conventional fuels for heat or power.'),
                        $card('sprout', 'Back to the soil', 'Processed digestate has potential as an organic agricultural input.'),
                        $card('factory', 'Easier compliance', 'Segregation and documented collection support your waste-management responsibilities.'),
                    ],
                ]),
                $s('split', [
                    'eyebrow' => 'For industry', 'title' => 'Industrial and commercial partnerships', 'intro' => 'Food processors, hospitality groups and institutions with larger or multi-site volumes can work with us on a structured programme.',
                    'list_style' => 'motif_list', 'aside' => 'scene', 'scene' => 'network', 'side' => 'left', 'width' => '6',
                    'btn_label' => 'Explore partnerships', 'btn_link' => 'industrial-commercial-partnerships', 'btn_style' => 'outline',
                    'items' => [
                        $card('', 'Collection planning matched to your production schedule', '', '', 'factory'),
                        $card('', 'Guidance on segregation at source', '', '', 'segregate'),
                        $card('', 'A single point of contact for your sites', '', '', 'network'),
                    ],
                ]),
                $cta('Have food waste every day? Let\'s plan a collection.', 'Tell us about your site in {service_areas} and we will share the collection process and details.'),
            ],

            'about-us' => [
                $hero(['scene' => 'cycle', 'eyebrow' => 'About us', 'title' => $h1('About Hindustan Waste Food Recycling'),
                    'text' => $intro('An environmental services business focused on one problem: making sure food waste from businesses and institutions becomes a resource instead of landfill.'),
                    'image' => 'assets/images/photos/about-hero.jpg']),
                $s('split', [
                    'eyebrow' => 'Who we are', 'title' => 'Turning a daily waste stream into value',
                    'body' => '<p>Hindustan Waste Food Recycling works with commercial kitchens, food businesses and institutions in {service_areas} to collect their food waste and send it for scientific processing.</p><p>Our model connects three steps that are usually handled separately: dependable collection from the source, biological processing that produces renewable biogas, and processing of the remaining digestate for potential agricultural use.</p><p>The aim is simple: less food waste in landfill, more renewable energy, and organic matter returned to productive use.</p>',
                    'aside' => 'image', 'image' => 'assets/images/photos/about.jpg', 'image_alt' => 'Commercial kitchen staff separating food waste',
                ]),
                $s('cards', [
                    'bg' => 'natural', 'eyebrow' => 'Our approach', 'title' => 'How we work', 'center' => '1', 'style' => 'service', 'columns' => '4',
                    'items' => [
                        $card('truck', 'Reliable collection', 'Collection plans built around each client\'s operating hours, volumes and location.'),
                        $card('recycle', 'Segregation first', 'Clean, separated food waste is the starting point for good processing, so we help teams get it right at source.'),
                        $card('flame', 'Scientific processing', 'Anaerobic digestion is a proven biological process for converting organic waste into biogas.'),
                        $card('sprout', 'Circular outcomes', 'Digestate is processed for potential agricultural applications instead of being discarded.'),
                    ],
                ]),
                $s('columns', ['items' => [
                    ['eyebrow' => 'Our mission', 'title' => 'Make responsible food waste management the easy choice', 'text' => 'For a busy restaurant, hotel or hospital, food waste is a daily operational task. We want handing it over for recycling to be as straightforward as any other service, and for the result to be renewable energy and useful organic material.'],
                    ['eyebrow' => 'Where we work', 'title' => 'Serving {service_areas}', 'text' => 'We currently serve businesses and institutions in {service_areas}. If you are outside this area, contact us and we will tell you honestly whether we can help.', 'link' => 'contact-us', 'link_text' => 'Contact us'],
                ]]),
                $cta('Work with us', 'Talk to us about collecting your food waste or about a partnership for larger volumes.'),
            ],

            'food-waste-collection' => [
                $hero(['scene' => 'collection', 'eyebrow' => 'Food waste collection', 'title' => $h1('Commercial Food Waste Collection in Kolkata'),
                    'text' => $intro('Scheduled food waste collection for restaurants, hotels, hospitals, caterers and institutions in {service_areas}, with the waste sent for biogas and organic processing.'),
                    'image' => 'assets/images/photos/collection-hero.jpg', 'btn1_label' => 'Request Collection', 'btn1_link' => '#request']),
                $s('split', [
                    'eyebrow' => 'The service', 'title' => 'Collection that fits your operations',
                    'body' => '<p>We collect segregated food waste directly from your premises on an agreed schedule. Instead of mixing with general waste and ending up in landfill, it goes for biological processing.</p>',
                    'bullets' => "Collection frequency planned around your volumes and hours\nGuidance for your staff on separating food waste at source\nSuitable for single sites and organisations with several locations\nOne contact for scheduling and queries",
                    'aside' => 'image', 'image' => 'assets/images/photos/kitchen.jpg', 'image_alt' => 'Busy commercial kitchen during food preparation',
                ]),
                $s('cards', [
                    'bg' => 'natural', 'eyebrow' => 'Who it is for', 'title' => 'Establishments we collect from', 'center' => '1', 'style' => 'tile', 'columns' => '3',
                    'items' => [
                        $card('check', 'Restaurants, cafés & QSRs', 'Preparation waste and plate waste.'),
                        $card('check', 'Hotels & banquet halls', 'Kitchens, buffets and events.'),
                        $card('check', 'Hospitals & healthcare', 'Patient and staff kitchens and canteens (food waste only).'),
                        $card('check', 'Colleges, hostels & offices', 'Canteens and mess halls.'),
                        $card('check', 'Caterers & cloud kitchens', 'High-volume production kitchens.'),
                        $card('check', 'Food businesses & markets', 'Food processing and retail organic waste.'),
                    ],
                ]),
                $s('cards', [
                    'eyebrow' => 'Process', 'title' => 'How collection works', 'style' => 'flow',
                    'items' => [
                        $card('', 'Enquiry', 'Tell us your establishment type, address and approximate daily quantity.'),
                        $card('', 'Site assessment', 'We confirm the waste types we can accept and the right collection frequency.'),
                        $card('', 'Segregation', 'Your team keeps food waste separate from plastics, glass and other waste.'),
                        $card('', 'Scheduled pickup', 'We collect on the agreed schedule and send the waste for processing.'),
                    ],
                ]),
                $s('split', [
                    'bg' => 'natural', 'anchor' => 'request', 'eyebrow' => 'What we collect', 'title' => 'Food waste we handle',
                    'bullets' => "Cooked food and plate waste\nRaw kitchen and vegetable preparation waste\nFruit and vegetable waste\nOther organic food waste, subject to confirmation",
                    'note' => 'Accepted waste types and any minimum quantity are confirmed for each site during the assessment. Non-food items such as plastic, packaging, glass, metal and hazardous or medical waste must be kept out of food waste bins.',
                    'aside' => 'form', 'form' => 'collection', 'width' => '6', 'form_title' => 'Request a collection',
                    'form_intro' => 'Share your establishment type, location and approximate daily quantity, and we will explain the collection process and details.',
                ]),
                $cta('Larger volumes or several sites?', 'See how industrial and commercial partnerships work.', 'Partnerships', 'industrial-commercial-partnerships'),
            ],

            'food-waste-to-biogas' => [
                $hero(['scene' => 'biogas', 'eyebrow' => 'Food waste to biogas', 'title' => $h1('Food Waste to Biogas'),
                    'text' => $intro('Anaerobic digestion is a natural biological process, carried out under controlled conditions, that turns organic food waste into renewable biogas.'),
                    'image' => 'assets/images/photos/biogas-hero.jpg']),
                $s('split', [
                    'eyebrow' => 'The science', 'title' => 'What is anaerobic digestion?',
                    'body' => '<p>In anaerobic digestion, microorganisms break down organic material in the absence of oxygen, inside sealed tanks called digesters. As they digest food waste, they release biogas, a mixture made up mainly of methane and carbon dioxide.</p><p>The process is well established worldwide for treating food and other organic waste. Because it is enclosed and controlled, the gas is captured for use instead of escaping as it would when food waste rots in a landfill.</p>',
                    'aside' => 'image', 'image' => 'assets/images/photos/digester.jpg', 'image_alt' => 'Anaerobic digester tanks with gas holder domes',
                ]),
                $s('cards', [
                    'bg' => 'natural', 'eyebrow' => 'Process', 'title' => 'From food waste to energy, step by step', 'style' => 'flow',
                    'items' => [
                        $card('', 'Receiving & checking', 'Collected food waste is received and checked so that non-organic contamination is removed.'),
                        $card('', 'Preparation', 'The waste is prepared, typically shredded and mixed into a consistent feedstock for the digester.'),
                        $card('', 'Digestion', 'In sealed digesters, microorganisms break the material down without oxygen and produce biogas.'),
                        $card('', 'Gas capture & use', 'Biogas is collected and can be used as a fuel for heating, cooking or electricity generation.'),
                        $card('', 'Digestate', 'What remains is a nutrient-containing digestate, processed further for potential agricultural use.'),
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
                    'eyebrow' => 'Your role', 'title' => 'Better segregation, better biogas',
                    'body' => '<p>Digestion works best with clean food waste. Plastic, glass, metal and other non-organic items cannot be digested and have to be removed. Good segregation in your kitchen directly improves what the process can recover.</p>',
                    'btn_label' => 'See how collection works', 'btn_link' => 'food-waste-collection',
                    'aside' => 'image', 'side' => 'left', 'image' => 'assets/images/photos/renewable.jpg', 'image_alt' => 'Renewable energy infrastructure at an industrial facility',
                ]),
                $cta('Send your food waste to biogas, not landfill', 'Set up scheduled collection for your kitchen or facility.'),
            ],

            'organic-fertilizer-agriculture' => [
                $hero(['scene' => 'fertilizer', 'eyebrow' => 'Organic fertilizer & agriculture', 'title' => $h1('Organic Fertilizer and Agriculture'),
                    'text' => $intro('After biogas is produced, the remaining digestate is processed for potential use as an organic input for agriculture, closing the loop from food to soil.'),
                    'image' => 'assets/images/photos/agriculture-hero.jpg']),
                $s('split', [
                    'eyebrow' => 'Digestate', 'title' => 'What is left after digestion',
                    'body' => '<p>Anaerobic digestion converts part of the organic matter in food waste into biogas. The material that remains, called digestate, still contains organic matter and plant nutrients such as nitrogen, phosphorus and potassium.</p><p>Rather than treating digestate as waste, it can be processed by separating, drying, stabilising or composting it, so that it becomes a material that may be suitable for agricultural applications.</p>',
                    'aside' => 'image', 'image' => 'assets/images/photos/soil.jpg', 'image_alt' => 'Hands holding dark organic soil with a young seedling',
                ]),
                $s('cards', [
                    'bg' => 'natural', 'eyebrow' => 'Potential applications', 'title' => 'How processed digestate can be used', 'center' => '1', 'style' => 'service', 'columns' => '3',
                    'items' => [
                        $card('sprout', 'Soil conditioning', 'Organic matter can help improve soil structure and water retention.'),
                        $card('recycle', 'Nutrient recycling', 'Nutrients from food are returned to the land instead of being lost.'),
                        $card('check', 'Organic farming inputs', 'Suitably processed and tested material may complement organic farming practices.'),
                    ],
                    'note' => 'Any product sold as fertilizer must meet applicable quality standards and regulations, and its suitability depends on testing of the processed material. Product availability and specifications will be published here once confirmed.',
                ]),
                $s('split', [
                    'eyebrow' => 'Farmers & agri businesses', 'title' => 'Interested in organic inputs?',
                    'body' => '<p>If you are a farmer, farmer producer organisation, nursery or agri-business interested in organic inputs from food waste, register your interest and we will keep you informed.</p>',
                    'btn_label' => 'Register interest', 'btn_link' => 'contact-us',
                    'aside' => 'image', 'side' => 'left', 'image' => 'assets/images/photos/farm.jpg', 'image_alt' => 'Green crop rows on an organic farm',
                ]),
                $cta('Every collection starts the cycle', 'Food waste collected from your site becomes biogas and organic material.'),
            ],

            'industrial-commercial-partnerships' => [
                $hero(['scene' => 'industry', 'eyebrow' => 'Industrial & commercial partnerships', 'title' => $h1('Industrial and Commercial Partnerships'),
                    'text' => $intro('For food processors, hospitality groups, institutions and other large organic waste generators that need a structured, dependable programme.'),
                    'image' => 'assets/images/photos/industrial-hero.jpg', 'btn1_label' => 'Partner with us', 'btn1_link' => '#partner']),
                $s('cards', [
                    'eyebrow' => 'Who we partner with', 'title' => 'Organisations with significant food waste', 'center' => '1', 'style' => 'service', 'columns' => '4',
                    'items' => [
                        $card('', 'Food & beverage processing', 'Organic by-products and off-specification food from production lines.', '', 'factory'),
                        $card('', 'Hospitality groups', 'Hotels, restaurant chains and banquet operators across several sites.', '', 'network'),
                        $card('', 'Institutions & campuses', 'Hospitals, universities, corporate campuses and residential institutions.', '', 'campus'),
                        $card('', 'Retail & markets', 'Supermarkets, wholesale markets and food distribution centres.', '', 'market'),
                    ],
                ]),
                $s('split', [
                    'bg' => 'natural', 'eyebrow' => 'What a partnership includes', 'title' => 'A programme, not just a pickup',
                    'bullets' => "Assessment of your waste streams, volumes and sites\nCollection schedules aligned with production or service hours\nSegregation guidance and training support for your staff\nA dedicated point of contact for all locations\nCollection records to support your waste-management reporting",
                    'aside' => 'scene', 'scene' => 'network',
                ]),
                $s('cards', [
                    'eyebrow' => 'Getting started', 'title' => 'How a partnership begins', 'style' => 'flow',
                    'items' => [
                        $card('', 'Initial enquiry', 'Share your company, industry, locations, daily quantity and waste type.', '', 'enquiry'),
                        $card('', 'Discussion', 'We review your requirements and the waste streams involved.', '', 'discuss'),
                        $card('', 'Proposal', 'We propose a collection plan and terms suited to your operation.', '', 'proposal'),
                        $card('', 'Onboarding', 'Segregation set-up at site, then scheduled collection begins.', '', 'onboard'),
                    ],
                ]),
                $s('split', [
                    'bg' => 'natural', 'anchor' => 'partner', 'eyebrow' => 'Partner with us', 'title' => 'Tell us about your requirement',
                    'intro' => 'Company name, contact person, industry, business location, daily waste quantity and waste type help us respond quickly.',
                    'aside' => 'form', 'form' => 'industrial', 'width' => '7', 'form_title' => 'Industrial partnership enquiry', 'form_intro' => 'Contact us directly and we will arrange a discussion.',
                ]),
            ],

            'contact-us' => [
                $hero(['eyebrow' => 'Contact', 'title' => $h1('Contact Us'),
                    'text' => $intro('Questions about food waste collection, partnerships or organic inputs? Reach us on any of the channels below.')]),
                $s('contact_cards', ['spacing' => 'compact']),
                $s('split', [
                    'spacing' => 'none', 'eyebrow' => 'How can we help?', 'title' => 'Choose the right enquiry', 'list_style' => 'link_tiles',
                    'items' => [
                        $card('truck', 'Food waste collection', 'For restaurants, hotels, hospitals, caterers and institutions.', 'food-waste-collection#request'),
                        $card('factory', 'Industrial partnership', 'For food processors and large or multi-site generators.', 'industrial-commercial-partnerships#partner'),
                    ],
                    'aside' => 'form', 'form' => 'contact', 'width' => '7', 'form_title' => 'General enquiry', 'form_intro' => 'For anything else, including organic inputs, media or general questions.',
                ]),
            ],
        ];
    }
}
