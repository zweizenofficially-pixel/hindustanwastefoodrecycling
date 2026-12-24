<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/** Starter Knowledge Centre articles, added only while there are no posts at all. General guidance, no company claims or figures. */
class BlogSeeder extends Seeder
{
    public function run()
    {
        if ($this->db->table('blog_posts')->countAllResults() > 0) {
            return;
        }
        $now = date('Y-m-d H:i:s');

        $categories = [];
        foreach ([
            'food-waste-management' => ['Food Waste Management', 'Guides on separating, storing and handing over food waste from kitchens, events and institutions.'],
            'biogas-clean-energy'   => ['Biogas and Clean Energy', 'How food waste becomes renewable biogas.'],
            'organic-agriculture'   => ['Organic Agriculture', 'How organic matter from food waste can support soil and farming.'],
        ] as $slug => [$name, $description]) {
            $row = $this->db->table('blog_categories')->where('slug', $slug)->get()->getRow();
            if (! $row) {
                $this->db->table('blog_categories')->insert([
                    'name' => $name, 'slug' => $slug, 'description' => $description, 'meta_title' => $name . ' | Knowledge Centre',
                    'meta_description' => $description, 'sort_order' => count($categories), 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $categories[$slug] = $row ? (int) $row->id : (int) $this->db->insertID();
        }

        foreach (self::posts() as $i => $p) {
            $this->db->table('blog_posts')->insert([
                'category_id' => $categories[$p['category']], 'title' => $p['title'], 'slug' => $p['slug'], 'excerpt' => $p['excerpt'], 'content' => $p['content'],
                'featured_image_id' => $this->photo($p['photo'], $p['alt'], $now), 'meta_title' => $p['meta_title'], 'meta_description' => $p['excerpt'],
                'status' => 'published', 'published_at' => date('Y-m-d H:i:s', strtotime($now) - 60 * ($i + 1)), 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        CLI::write('Knowledge Centre: ' . count(self::posts()) . ' articles added');
    }

    /** Media library row for a bundled photo, so that admins can pick it for posts. */
    private function photo(string $name, string $alt, string $now): ?int
    {
        $path = 'assets/images/photos/' . $name . '.jpg';
        $row  = $this->db->table('media_library')->where('path', $path)->where('deleted_at', null)->get()->getRow();
        if ($row) {
            return (int) $row->id;
        }
        if (! is_file(FCPATH . $path)) {
            return null;
        }
        [$width, $height] = getimagesize(FCPATH . $path);
        $this->db->table('media_library')->insert([
            'file_name' => $name . '.jpg', 'original_name' => $name . '.jpg', 'path' => $path, 'webp_path' => 'assets/images/photos/' . $name . '.webp',
            'mime_type' => 'image/jpeg', 'extension' => 'jpg', 'size_bytes' => filesize(FCPATH . $path), 'width' => $width, 'height' => $height,
            'alt_text' => $alt, 'created_at' => $now, 'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    private static function posts(): array
    {
        return [
            [
                'category' => 'food-waste-management', 'slug' => 'separate-food-waste-commercial-kitchen', 'photo' => 'peel-bucket', 'alt' => 'Bucket of vegetable peelings and kitchen scraps',
                'title' => 'How to Separate Food Waste in a Commercial Kitchen', 'meta_title' => 'How to Separate Food Waste in a Commercial Kitchen',
                'excerpt' => 'A practical routine for hotels, restaurants and canteens: where to put the bins, what goes in them and how to keep staff on board.',
                'content' => <<<'HTML'
                    <p>Food waste is only useful when it is clean. A bin that mixes vegetable peel with plastic wrap, bottle caps and foil is hard to recycle. The good news is that separation is mostly about layout and habit, not extra work.</p>
                    <h2>Put the bin where the waste is made</h2>
                    <p>Most kitchens create food waste in three places: the preparation counter, the cooking line and the dish-wash area. Place a covered food waste bin at each one. If the right bin is closer than the wrong bin, people will use it.</p>
                    <h2>Make the rule easy to remember</h2>
                    <p>Use one simple sentence: if it was food, it goes in the green bin. Add a picture label for staff who read different languages.</p>
                    <ul><li><strong>Yes:</strong> fruit and vegetable waste, rice, bread, cooked leftovers, tea leaves, spoiled dry food</li><li><strong>No:</strong> plastic, foil, glass, metal, cutlery, cleaning cloths, medical or chemical waste</li></ul>
                    <h2>Keep bins clean and covered</h2>
                    <ul><li>Drain excess liquid before food goes in the bin.</li><li>Keep lids closed to reduce smell and insects.</li><li>Move full bins to a shaded holding point away from food preparation.</li><li>Wash bins after every collection.</li></ul>
                    <h2>Give one person ownership</h2>
                    <p>Choose one person per shift to check the bins for a minute before they leave the kitchen. A quick check catches most mistakes, and new staff learn by watching.</p>
                    <h2>Then plan the handover</h2>
                    <p>Once separation is steady, note roughly how much food waste you produce on normal and busy days. That is what a collection team needs to plan with. You can share it in our <a href="food-waste-collection#request">food waste collection form</a>.</p>
                    HTML,
            ],
            [
                'category' => 'biogas-clean-energy', 'slug' => 'how-food-waste-becomes-biogas', 'photo' => 'digester-domes', 'alt' => 'Green digester tanks with domed gas holders',
                'title' => 'How Food Waste Becomes Biogas', 'meta_title' => 'How Food Waste Becomes Biogas: A Simple Guide',
                'excerpt' => 'From leftover rice to a blue cooking flame: a plain-language guide to anaerobic digestion and what biogas can be used for.',
                'content' => <<<'HTML'
                    <p>Leave food in a closed place without air and microorganisms start to break it down. As they work, they release gas. A biogas plant uses this natural process, but inside sealed tanks where the gas can be collected and used.</p>
                    <h2>Step 1: Checking and preparing</h2>
                    <p>Food waste is checked and anything that cannot be digested, such as plastic or metal, is taken out. The rest is shredded and mixed so that the microorganisms can reach all of it.</p>
                    <h2>Step 2: Digestion without oxygen</h2>
                    <p>The mixture goes into a digester, a sealed and warm tank. Different groups of microorganisms work one after another. The first groups break down starch, fat and protein into simpler substances. The last group turns those into biogas.</p>
                    <h2>Step 3: Collecting the gas</h2>
                    <p>Biogas rises to the top of the tank and is stored in a gas holder, often the dome you see on a biogas plant. It is mainly methane, which burns, and carbon dioxide. It is usually cleaned before use to remove moisture and unwanted gases.</p>
                    <h2>What can biogas do?</h2>
                    <ul><li>Burn in a stove for cooking</li><li>Heat water or buildings in a boiler</li><li>Run an engine that generates electricity</li><li>Be upgraded and compressed into vehicle or pipeline fuel</li></ul>
                    <h2>What is left?</h2>
                    <p>The material that remains is called digestate. It still holds organic matter and plant nutrients, so it can be processed further for <a href="organic-fertilizer-agriculture">agricultural use</a>.</p>
                    <p>Clean food waste makes the whole process work better. See <a href="food-waste-to-biogas">our food waste to biogas page</a> for the full picture.</p>
                    HTML,
            ],
            [
                'category' => 'food-waste-management', 'slug' => 'reduce-food-waste-weddings-large-events', 'photo' => 'hotel-kitchen', 'alt' => 'Hotel kitchen with a buffet counter',
                'title' => 'Managing Food Waste at Weddings and Large Events', 'meta_title' => 'Managing Food Waste at Weddings and Large Events',
                'excerpt' => 'A checklist for marriage halls, caterers and event teams: plan portions, separate leftovers and arrange the handover before guests arrive.',
                'content' => <<<'HTML'
                    <p>Large events create a lot of food waste in a few hours, usually late at night when the team is tired. A little planning before the event makes a real difference.</p>
                    <h2>Before the event</h2>
                    <ul><li>Confirm guest numbers as late as you can, and plan quantities by dish instead of adding the same margin to everything.</li><li>Use smaller serving bowls and refill them more often.</li><li>Decide where food waste bins will stand: behind the buffet, at plate return and in the kitchen.</li><li>Brief the service team in five minutes, with a picture of what goes in each bin.</li></ul>
                    <h2>During service</h2>
                    <p>Ask staff at the plate return point to scrape food into the food waste bin first, then put paper and plastic in a different bin. Keep untouched food apart from plate waste from the start, because safe surplus food should go to people first wherever local food safety rules allow.</p>
                    <h2>After the event</h2>
                    <ul><li>Close and label the bins.</li><li>Note how many bins were filled. This makes the next event easier to plan.</li><li>Keep the food waste in one place that a collection vehicle can reach.</li></ul>
                    <h2>Arrange collection early</h2>
                    <p>Event waste cannot wait. Marriage halls and caterers with regular bookings can share their calendar in advance so that collection can be planned around it. Start with our <a href="food-waste-collection#request">collection request form</a>.</p>
                    HTML,
            ],
            [
                'category' => 'organic-agriculture', 'slug' => 'from-kitchen-to-field-digestate-soil', 'photo' => 'soil', 'alt' => 'Hands placing a young plant in loose soil',
                'title' => 'From Kitchen to Field: What Digestate Can Do for Soil', 'meta_title' => 'From Kitchen to Field: What Digestate Can Do for Soil',
                'excerpt' => 'Digestate is what remains after food waste is turned into biogas. Here is what it contains, how it is processed and why testing matters.',
                'content' => <<<'HTML'
                    <p>When crops are harvested, nutrients leave the field and travel to our kitchens. When food waste is dumped, those nutrients are lost. Digestate is one way to bring some of them back.</p>
                    <h2>What digestate contains</h2>
                    <p>Digestion removes part of the carbon from food waste as biogas. Most of the nitrogen, phosphorus and potassium stays behind, together with organic matter that microorganisms did not break down.</p>
                    <h2>Why organic matter helps</h2>
                    <ul><li>It helps soil hold together in crumbs, so roots and air can move through it.</li><li>It helps soil hold water for longer.</li><li>It feeds the living organisms that keep soil healthy.</li></ul>
                    <h2>From digestate to a farm input</h2>
                    <p>Fresh digestate is wet and bulky. It is commonly separated into liquid and solid parts. The solid part can be dried or composted so that it becomes stable and easier to store and spread.</p>
                    <h2>Testing comes first</h2>
                    <p>The quality of digestate depends on what went into the digester. Before it is used on farmland it should be tested for nutrients and contaminants and meet the standards that apply. This is another reason why clean separation in the kitchen matters so much.</p>
                    <p>If you farm, run a nursery or work with growers and would like to know more, <a href="contact-us">contact us</a> or read about <a href="organic-fertilizer-agriculture">organic waste and agriculture</a>.</p>
                    HTML,
            ],
        ];
    }
}
