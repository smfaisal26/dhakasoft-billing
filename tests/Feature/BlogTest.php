<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'https://example.com';

    private const BILLING = 'https://billing.example.com';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['app.url' => self::BILLING, 'app.website_url' => self::SITE]);
        $this->admin = User::where('role', 'admin')->first();
    }

    /** @return array<string, mixed> */
    private function input(array $extra = []): array
    {
        return $extra + ['title' => 'How to Choose a Domain', 'description' => 'Short guide.', 'body' => 'Keep it short.', 'photo' => 'services/domain.jpg', 'status' => 'published'];
    }

    public function test_published_posts_are_on_the_website_and_in_the_sitemap(): void
    {
        $post = Post::factory()->create(['title' => 'Choosing a Domain', 'slug' => 'choosing-a-domain']);
        $url = self::SITE.'/blog/choosing-a-domain';

        $this->get(self::SITE)->assertOk()->assertSee('/blog"', false);
        $this->get(self::SITE.'/blog')->assertOk()->assertSee('Choosing a Domain')->assertSee('<link rel="canonical" href="'.self::SITE.'/blog">', false);
        $html = $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'">', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertDontSee('noindex')->getContent();
        preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $html, $schema);
        $this->assertSame($post->title, json_decode($schema[1], true)['@graph'][0]['headline']);

        $sitemap = simplexml_load_string($this->get(self::SITE.'/sitemap.xml')->assertOk()->getContent());
        $addresses = array_map(strval(...), $sitemap->xpath('//*[local-name()="loc"]'));
        $this->assertContains(self::SITE.'/blog', $addresses);
        $this->assertContains($url, $addresses);
    }

    public function test_drafts_and_scheduled_posts_are_hidden_from_visitors_but_an_admin_can_check_them(): void
    {
        $draft = Post::factory()->draft()->create();
        $scheduled = Post::factory()->scheduled()->create();

        $this->get(self::SITE)->assertDontSee('/blog"', false);
        $this->get(self::SITE.'/blog')->assertOk()->assertDontSee($scheduled->title)->assertSee('noindex');
        foreach ([$draft, $scheduled] as $post) {
            $this->get(self::SITE.'/blog/'.$post->slug)->assertNotFound();
            $this->assertStringNotContainsString($post->slug, $this->get(self::SITE.'/sitemap.xml')->getContent());
        }
        $this->actingAs($this->admin)->get(self::BILLING.'/blog/'.$draft->slug)->assertOk()->assertSee($draft->title)->assertSee('noindex');
        $this->actingAs(User::factory()->create())->get(self::BILLING.'/blog/'.$draft->slug)->assertNotFound();

        $this->travel(2)->days();
        $this->get(self::SITE.'/blog')->assertSee($scheduled->title)->assertDontSee($draft->title);
    }

    public function test_the_first_post_arrives_as_a_draft(): void
    {
        $post = Post::where('slug', 'bulk-sms-price-in-bangladesh')->sole();

        $this->assertFalse($post->isPublished());
        $this->actingAs($this->admin)->get(self::BILLING.'/blog/'.$post->slug)->assertOk()->assertSee('<table>', false);
    }

    public function test_html_and_unsafe_links_in_a_post_do_not_run(): void
    {
        $post = Post::factory()->create(['body' => "# Big heading\n\n<script>alert(1)</script>\n\n[click](javascript:alert(1))"]);

        $html = $this->get(self::SITE.'/blog/'.$post->slug)->assertOk()
            ->assertSee('<h2>Big heading</h2>', false)
            ->assertDontSee('<script>alert(1)', false)
            ->assertDontSee('javascript:alert', false)->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_admin_writes_publishes_and_unpublishes_a_post(): void
    {
        $this->freezeSecond();
        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->input(['status' => 'draft']))->assertRedirect(route('admin.posts'));
        $post = Post::where('slug', 'how-to-choose-a-domain')->sole();
        $this->assertNull($post->published_at);

        $this->post(route('admin.posts.update', $post), $this->input(['slug' => $post->slug, 'published_at' => '']));
        $this->assertTrue($post->fresh()->published_at->equalTo(now()));

        $this->post(route('admin.posts.update', $post), $this->input(['published_at' => now()->addWeek()->format('Y-m-d\TH:i')]));
        $this->assertFalse($post->fresh()->isPublished());

        $this->post(route('admin.posts.update', $post), $this->input(['status' => 'draft', 'published_at' => '2026-01-01T10:00']));
        $this->assertNull($post->fresh()->published_at);

        $this->get(route('admin.posts'))->assertOk()->assertSee('How to Choose a Domain');
        $this->get(route('admin.posts.edit', $post))->assertOk()->assertSee('Keep it short.');
        $this->get(route('admin.posts.create'))->assertOk();
    }

    public function test_two_posts_cannot_share_a_link_and_a_picture_must_be_one(): void
    {
        Post::factory()->create(['slug' => 'how-to-choose-a-domain']);
        $file = UploadedFile::fake()->create('page.php', 10, 'text/x-php');

        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->input(['upload' => $file, 'photo' => '../../.env']))
            ->assertSessionHasErrors(['photo', 'slug' => 'এই লিংকে আরেকটা পোস্ট আছে। অন্য লিংক দিন।', 'upload' => 'ছবিটা নেওয়া যায়নি। JPG, PNG বা WEBP ছবি দিন, সর্বোচ্চ ৪ MB।']);
    }

    public function test_an_uploaded_picture_is_kept_until_it_is_replaced_or_the_post_is_deleted(): void
    {
        $disk = Storage::fake('blog');
        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->input(['upload' => UploadedFile::fake()->image('shop.jpg')]));
        $post = Post::where('slug', 'how-to-choose-a-domain')->sole();
        $first = $post->upload();
        $disk->assertExists($first);

        $this->post(route('admin.posts.update', $post), $this->input(['photo' => '']));
        $this->assertSame($first, $post->fresh()->upload());

        $this->post(route('admin.posts.update', $post), $this->input(['photo' => '', 'upload' => UploadedFile::fake()->image('new.png')]));
        $second = $post->fresh()->upload();
        $disk->assertMissing($first)->assertExists($second);

        $this->post(route('admin.posts.delete', $post))->assertRedirect(route('admin.posts'));
        $this->assertModelMissing($post);
        $disk->assertMissing($second);
    }

    public function test_only_admins_manage_posts(): void
    {
        $this->post(route('admin.posts.store'), $this->input())->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post(route('admin.posts.store'), $this->input())->assertForbidden();
        $this->assertDatabaseMissing('posts', ['slug' => 'how-to-choose-a-domain']);
    }

    public function test_older_posts_are_on_a_page_of_their_own(): void
    {
        Post::factory()->count(12)->create();
        Post::factory()->create(['title' => 'The oldest post', 'published_at' => now()->subYear()]);

        $this->get(self::SITE.'/blog')->assertDontSee('The oldest post')->assertSee('Older posts');
        $this->get(self::SITE.'/blog?page=2')->assertSee('The oldest post')->assertSee('<link rel="canonical" href="'.self::SITE.'/blog?page=2">', false);
        $this->get(self::SITE.'/blog?page=3')->assertNotFound();
    }
}
