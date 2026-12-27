<?php

namespace Database\Seeders;

use App\Models\Advertisement;
use App\Models\Category;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Sample ads for testing and demos. Safe to run more than once: sample ads that
 * already exist only get a phone number if they have none, and other ads are
 * never touched.
 *
 * php artisan db:seed --class=AdvertisementSeeder
 */
class AdvertisementSeeder extends Seeder
{
    /** Picture background (two colours) and icon for each category. */
    private const STYLES = [
        'vehicles' => ['#2563eb', '#1e3a8a', '🚗'],
        'electronics' => ['#7c3aed', '#4c1d95', '📱'],
        'property' => ['#059669', '#064e3b', '🏠'],
        'services' => ['#4f46e5', '#312e81', '🛠️'],
        'jobs' => ['#d97706', '#78350f', '💼'],
        'pets' => ['#ea580c', '#7c2d12', '🐶'],
        'other' => ['#db2777', '#831843', '🎁'],
    ];

    /** Made-up numbers, one for each sample seller. */
    private const PHONES = ['077 000 0001', '077 000 0002', '077 000 0003'];

    public function run(): void
    {
        $this->call([RoleSeeder::class, CategorySeeder::class, LocationSeeder::class]);

        $categories = Category::pluck('id', 'slug');
        $locations = Location::pluck('id', 'slug');
        $sellers = $this->sellers();

        foreach ($this->ads() as $index => [$category, $location, $title, $price, $negotiable, $status, $description]) {
            $slug = 'sample-'.Str::slug($title);

            $seller = $index % count($sellers);
            $phone = self::PHONES[$seller];

            if ($existing = Advertisement::firstWhere('slug', $slug)) {
                if (! $existing->phone) {
                    $existing->update(['phone' => $phone]);
                }

                continue;
            }

            // Spread the dates out so sorting by newest / oldest can be tested
            $postedAt = now()->subHours($index * 7 + 1);

            $ad = Advertisement::forceCreate([
                'user_id' => $sellers[$seller]->id,
                'phone' => $phone,
                'category_id' => $categories[$category],
                'location_id' => $locations[$location],
                'title' => $title,
                'slug' => $slug,
                'description' => $description,
                'price' => $price,
                'is_negotiable' => $negotiable,
                'status' => $status,
                'published_at' => $status === 'active' ? $postedAt : null,
                'created_at' => $postedAt,
                'updated_at' => $postedAt,
            ]);

            foreach (['Front view', 'More details'] as $order => $caption) {
                $path = "ads/{$slug}-".($order + 1).'.svg';
                Storage::disk('public')->put($path, $this->picture($category, $title, $caption));

                $ad->images()->create([
                    'file_path' => $path,
                    'is_primary' => $order === 0,
                    'sort_order' => $order,
                ]);
            }
        }
    }

    /** Three sample sellers. Password for all of them: password */
    private function sellers(): array
    {
        $roleId = Role::where('slug', 'user')->value('id');

        return array_map(fn (string $name) => User::firstOrCreate(
            ['email' => Str::slug($name, '.').'@example.com'],
            ['name' => $name, 'password' => 'password', 'role_id' => $roleId, 'status' => 'active'],
        ), ['Kasun Perera', 'Nimali Silva', 'Ruwan Fernando']);
    }

    /** category, location, title, price (LKR), negotiable, status, description */
    private function ads(): array
    {
        return [
            ['vehicles', 'colombo', 'Toyota Corolla 2015', 8750000, true, 'active', 'Well maintained Toyota Corolla with full service records. Automatic, petrol, 78,000 km. New tyres and battery fitted this year.'],
            ['electronics', 'kandy', 'Samsung Galaxy S23 256GB', 185000, true, 'active', 'Used for eight months and in excellent condition. Comes with the original box, charger and a protective case.'],
            ['property', 'gampaha', '3 Bedroom House in Gampaha', 24500000, true, 'active', 'Two-storey house with three bedrooms, two bathrooms and parking for two vehicles. Close to schools and the railway station.'],
            ['services', 'colombo', 'Home Cleaning Service', 6500, false, 'active', 'Professional home and office cleaning by a trained team. All equipment and cleaning products are included in the price.'],
            ['jobs', 'colombo', 'Junior Web Developer', 95000, false, 'active', 'Full-time position for a junior developer with basic Laravel and JavaScript knowledge. The price shown is the monthly salary.'],
            ['pets', 'galle', 'Golden Retriever Puppies', 65000, true, 'active', 'Healthy and playful eight-week-old puppies. First vaccination and deworming are done. Parents can be seen on request.'],
            ['other', 'matara', 'Acoustic Guitar with Bag', 28000, true, 'active', 'Full-size acoustic guitar with a warm sound, ideal for beginners. Includes a padded bag, picks and a spare set of strings.'],
            ['vehicles', 'kurunegala', 'Honda Dio Scooter 2019', 485000, true, 'active', 'Single-owner Honda Dio in very good running condition. 21,000 km, new brake pads, and all documents are up to date.'],
            ['electronics', 'colombo', 'Dell Inspiron 15 Laptop', 210000, true, 'active', 'Core i5 laptop with 16GB RAM and a 512GB SSD. Good battery life, suitable for students and office work.'],
            ['property', 'kandy', '10 Perch Land near Kandy', 9800000, true, 'active', 'Flat 10 perch land in a quiet residential area with water, electricity and wide road access. Clear title deeds available.'],
            ['services', 'jaffna', 'Wedding Photography', 120000, true, 'active', 'Full-day wedding photography with two photographers, an edited digital album and a printed storybook for the couple.'],
            ['jobs', 'kandy', 'Hotel Receptionist', 60000, false, 'active', 'Friendly receptionist needed for a busy hotel. Good spoken English is required. The price shown is the monthly salary.'],
            ['pets', 'colombo', 'Persian Kittens', 45000, false, 'active', 'Two fluffy Persian kittens, ten weeks old and litter trained. Looking for a caring family that can give them a good home.'],
            ['other', 'gampaha', 'Wooden Study Table', 18500, true, 'active', 'Solid wooden study table with two drawers and a book shelf. Only a few light marks. The buyer must arrange transport.'],
            ['electronics', 'galle', 'Sony 43 inch Smart TV', 135000, false, 'active', 'Full HD smart TV with a clear picture and built-in Wi-Fi. Works perfectly and comes with the remote and wall bracket.'],
            ['services', 'matara', 'Maths Tuition for O/L', 3500, false, 'active', 'Individual and small group maths classes for O/L students, with past paper practice. The price shown is for each month.'],
            // Waiting for approval: use these to try the moderation page
            ['vehicles', 'galle', 'Suzuki Alto 2016', 3950000, true, 'pending', 'Economical family car with 62,000 km on the clock. Air conditioning, new seat covers and a recently completed full service.'],
            ['pets', 'kurunegala', 'Aquarium with Fish', 22000, true, 'pending', 'Three-foot glass aquarium with a filter, lights and ten healthy fish. Everything needed to start the hobby is included.'],
            ['jobs', 'gampaha', 'Delivery Rider', 70000, false, 'pending', 'Delivery rider needed with a valid licence and own motorcycle. Fuel allowance is paid. The price shown is the monthly salary.'],
            // Rejected
            ['property', 'jaffna', 'Room for Rent in Jaffna', 15000, false, 'rejected', 'Furnished room for one person with a shared kitchen and bathroom. Monthly rent, with water and electricity included.'],
            ['other', 'colombo', 'Mixed Household Items', 5000, true, 'rejected', 'Assorted household items being sold together because we are moving house. Please contact us for the full list of items.'],
        ];
    }

    private function picture(string $category, string $title, string $caption): string
    {
        [$from, $to, $icon] = self::STYLES[$category];
        $title = e($title);

        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="900" height="600" viewBox="0 0 900 600">
                <defs>
                    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="{$from}"/>
                        <stop offset="1" stop-color="{$to}"/>
                    </linearGradient>
                </defs>
                <rect width="900" height="600" fill="url(#bg)"/>
                <circle cx="780" cy="90" r="190" fill="#fff" opacity=".08"/>
                <circle cx="110" cy="540" r="150" fill="#fff" opacity=".08"/>
                <g text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" fill="#fff">
                    <text x="450" y="300" font-size="150">{$icon}</text>
                    <text x="450" y="400" font-size="46" font-weight="700">{$title}</text>
                    <text x="450" y="450" font-size="26" opacity=".8">{$caption}</text>
                </g>
            </svg>
            SVG;
    }
}
