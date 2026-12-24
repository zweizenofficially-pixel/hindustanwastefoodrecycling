<?php

namespace App\Database\Migrations;

use App\Database\Seeds\SettingsSeeder;
use App\Libraries\Sections;
use CodeIgniter\Database\Migration;

/**
 * Moves a site that still shows the launch content to the December 2026 content: slider, "Why choose us",
 * gallery page, new SEO texts and Knowledge Centre articles. A page, SEO text or setting that an admin has
 * changed is recognised by its hash or value and left alone. Sections an admin has hidden stay hidden.
 * On a new installation there are no pages yet, so this does nothing and the seeders add the new content.
 */
class RefreshSiteContent extends Migration
{
    /** Launch content per page: md5 of its sections (without visibility) and of "h1|meta title|meta description". */
    private const LAUNCH = [
        'home'                               => ['52724662aa6013fbc35c0517378646e3', '4470bcdd281d0a44ba8a889dca36a193'],
        'about-us'                           => ['19d95a0f62bc39062f6821546d1468ba', 'd50142bb47ef281d77e9ba4a16323947'],
        'food-waste-collection'              => ['2362b24094b70a90a0a4b7f47c0e4712', '44cc83da3501592eb7be5e6b569dd3e8'],
        'food-waste-to-biogas'               => ['deb73c065f9486e03b6e79c3a050e3f7', 'ced82071e24846055445222c125f7462'],
        'organic-fertilizer-agriculture'     => ['68bb4f2c2d2cf0fed01abbb8912f71c6', 'a7af05f1dde9dcf330108255ac43f67c'],
        'industrial-commercial-partnerships' => ['b706e5c069f0f0f3217ae010d3fd4f7e', '78438c78d9efb21d1881b2fefffd6d49'],
        'contact-us'                         => ['82bdbc59da346d77a5aa2776dc8a2146', 'ca12f50a0524b6a4161577092f8be691'],
        'knowledge-centre'                   => ['d751713988987e9331980363e24189ce', 'b739ead4fefd59449466197ea84a9b21'],
    ];

    public function up()
    {
        $pages = $this->db->table('website_pages');
        if ($pages->countAllResults() === 0) {
            return;
        }
        $seeder = \Config\Database::seeder();
        $hidden = [];

        foreach ($this->db->table('website_pages')->get()->getResultArray() as $p) {
            [$sectionsHash, $seoHash] = self::LAUNCH[$p['slug']] ?? ['', ''];
            $sections = Sections::decode($p['sections_json']);
            $plain    = array_map(static function ($s) { unset($s['visible']); return $s; }, $sections);
            $data     = [];
            if (md5(json_encode($plain)) === $sectionsHash) {
                $data['sections_json'] = null; // refilled by PageSectionsSeeder below
                $hidden[$p['slug']]    = array_column(array_filter($sections, static fn ($s) => ($s['visible'] ?? '1') === '0'), 'title');
            }
            if (md5($p['h1'] . '|' . $p['meta_title'] . '|' . $p['meta_description']) === $seoHash) {
                $new = \App\Database\Seeds\PagesSeeder::pages()[$p['slug']];
                $data += ['h1' => $new[2], 'meta_title' => $new[3], 'meta_description' => $new[4]];
            }
            if ($data) {
                $this->db->table('website_pages')->where('id', $p['id'])->update($data + ['updated_at' => date('Y-m-d H:i:s')]);
            }
        }

        foreach ([
            'tagline'          => ['From Food Waste to Clean Energy & Organic Agriculture', "We don't just collect food waste. We transform it into a better tomorrow."],
            'service_areas'    => ['Kolkata', 'West Bengal and across India'],
            'whatsapp_message' => ['Hello, I am interested in giving my food waste to Hindustan Waste Food Recycling. Please share the collection process and details.', SettingsSeeder::WHATSAPP_MESSAGE],
        ] as $key => [$old, $new]) {
            $this->db->table('website_settings')->where(['key' => $key, 'value' => $old])->update(['value' => $new]);
        }
        service('settings')->flush();

        $seeder->call(\App\Database\Seeds\PagesSeeder::class);        // adds the gallery page
        $seeder->call(\App\Database\Seeds\PageSectionsSeeder::class); // fills pages without sections
        $seeder->call(\App\Database\Seeds\BlogSeeder::class);         // only when there are no posts

        foreach (array_filter($hidden) as $slug => $titles) {
            $row      = $this->db->table('website_pages')->where('slug', $slug)->get()->getRowArray();
            $sections = Sections::decode($row['sections_json']);
            foreach ($sections as &$s) {
                if (in_array($s['title'] ?? '', $titles, true) && $s['title'] !== '') {
                    $s['visible'] = '0';
                }
            }
            unset($s);
            $this->db->table('website_pages')->where('id', $row['id'])->update(['sections_json' => json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        }
        cache()->clean();
    }

    /** Content only, no schema change: restore the database backup taken before the update to go back. */
    public function down()
    {
    }
}
