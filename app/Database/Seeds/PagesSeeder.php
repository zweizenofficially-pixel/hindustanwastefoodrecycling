<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/** The public pages with SEO metadata. Their sections come from PageSectionsSeeder. */
class PagesSeeder extends Seeder
{
    /** slug => [slug, title, h1, meta title, meta description] in menu order */
    public static function pages(): array
    {
        $pages = [
            ['home', 'Home', "West Bengal's First-of-Its-Kind Food Waste Recycling Initiative", 'Food Waste Recycling West Bengal | Hindustan Waste Food Recycling', "West Bengal's first-of-its-kind food waste recycling initiative. We collect food waste from hotels, restaurants and industries and turn it into biogas."],
            ['about-us', 'About Us', 'A Food Waste Management Company Built for a Greener India', 'Food Waste Management Company in West Bengal | About Us', 'Meet Hindustan Waste Food Recycling, a West Bengal food waste management company turning food waste into biogas and organic resources for agriculture.'],
            ['food-waste-collection', 'Food Waste Collection', 'Commercial Food Waste Collection in West Bengal', 'Commercial Food Waste Collection West Bengal | Hotels, Restaurants', 'Food waste collection in West Bengal for hotels, restaurants, marriage halls, hospitals and industries, with handover and recycling certificates.'],
            ['food-waste-to-biogas', 'Food Waste to Biogas', 'Food Waste to Biogas: Clean Energy from Every Kitchen', 'Food Waste to Biogas | How Food Waste Becomes Clean Energy', 'See how food waste becomes renewable biogas through anaerobic digestion, step by step, and how your kitchen can be part of it.'],
            ['organic-fertilizer-agriculture', 'Organic Fertilizer & Agriculture', 'From Organic Waste to Agricultural Resources', 'Organic Waste Management for Agriculture | Digestate and Soil', 'After biogas, the digestate from food waste can be processed as an organic input for agriculture. Learn how organic waste management supports soil.'],
            ['industrial-commercial-partnerships', 'Industrial & Commercial Partnerships', 'Industrial Food Waste Recycling and Commercial Partnerships', 'Industrial Food Waste Recycling India | Commercial Partnerships', 'Industrial food waste recycling for food processors, hotel groups and institutions. Planned collection, certificates and one point of contact.'],
            ['gallery', 'Gallery', 'Food Waste Recycling Gallery', 'Food Waste Recycling Gallery | Collection, Biogas, Agriculture', 'Photographs that illustrate food waste collection, commercial kitchens, biogas plants, clean cooking gas and organic agriculture.'],
            ['contact-us', 'Contact Us', 'Contact Hindustan Waste Food Recycling', 'Contact Us | Request Food Waste Collection in West Bengal', 'Contact Hindustan Waste Food Recycling by phone, WhatsApp or form to request food waste collection or discuss an industrial partnership.'],
            ['knowledge-centre', 'Knowledge Centre', 'Food Waste Management Knowledge Centre', 'Food Waste Management Guides | Knowledge Centre', 'Practical guides on separating food waste, organic waste management, biogas and greener farming for kitchens, institutions and industries.'],
        ];

        return array_column($pages, null, 0);
    }

    public function run()
    {
        $now = date('Y-m-d H:i:s');
        $t   = $this->db->table('website_pages');
        $added = 0;
        foreach (array_values(self::pages()) as $i => [$slug, $title, $h1, $metaTitle, $metaDesc]) {
            if ($t->where('slug', $slug)->countAllResults() === 0) {
                $t->insert([
                    'slug' => $slug, 'title' => $title, 'h1' => $h1, 'meta_title' => $metaTitle,
                    'meta_description' => $metaDesc, 'status' => 'published', 'sort_order' => $i,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $added++;
            }
        }
        CLI::write("Pages: {$added} added");
    }
}
