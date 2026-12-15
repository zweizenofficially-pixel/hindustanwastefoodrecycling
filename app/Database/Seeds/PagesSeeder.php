<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/** The 8 public pages with SEO metadata. Body content comes in Phase 4 from the requirements document. */
class PagesSeeder extends Seeder
{
    public function run()
    {
        $pages = [
            ['home', 'Home', 'Food Waste Recycling & Collection in Kolkata', 'Food Waste Recycling Kolkata | Hindustan Waste Food Recycling', 'Commercial food waste collection in Kolkata for restaurants, hotels and institutions, processed into biogas and organic fertilizer.'],
            ['about-us', 'About Us', 'About Hindustan Waste Food Recycling', 'About Us | Hindustan Waste Food Recycling', 'Who we are and how we turn food waste from Kolkata businesses into clean energy and organic agriculture inputs.'],
            ['food-waste-collection', 'Food Waste Collection', 'Commercial Food Waste Collection in Kolkata', 'Commercial Food Waste Collection Kolkata | Hindustan Waste Food Recycling', 'Scheduled food waste collection for restaurants, hotels, hospitals, caterers and institutions in Kolkata. Request a collection.'],
            ['food-waste-to-biogas', 'Food Waste to Biogas', 'Food Waste to Biogas', 'Food Waste to Biogas | Hindustan Waste Food Recycling', 'How organic food waste is processed through anaerobic digestion to produce renewable biogas.'],
            ['organic-fertilizer-agriculture', 'Organic Fertilizer & Agriculture', 'Organic Fertilizer and Agriculture', 'Organic Fertilizer from Food Waste | Hindustan Waste Food Recycling', 'Processing digestate from food waste for potential use as organic fertilizer in agriculture.'],
            ['industrial-commercial-partnerships', 'Industrial & Commercial Partnerships', 'Industrial and Commercial Partnerships', 'Industrial Food Waste Partnerships | Hindustan Waste Food Recycling', 'Partner with us for large-volume organic and food waste management from industrial and commercial sites.'],
            ['contact-us', 'Contact Us', 'Contact Us', 'Contact Us | Hindustan Waste Food Recycling', 'Contact Hindustan Waste Food Recycling for food waste collection and partnership enquiries in Kolkata.'],
            ['knowledge-centre', 'Knowledge Centre', 'Knowledge Centre', 'Knowledge Centre | Food Waste Management Insights', 'Articles on food waste management, biogas and organic agriculture.'],
        ];

        $now = date('Y-m-d H:i:s');
        $t   = $this->db->table('website_pages');
        $added = 0;
        foreach ($pages as $i => [$slug, $title, $h1, $metaTitle, $metaDesc]) {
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
